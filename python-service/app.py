from __future__ import annotations

import difflib
import io
import logging
import os
import re
import secrets
from datetime import date, datetime
from functools import lru_cache
from typing import Any

import cv2
import easyocr
import numpy as np
import pypdfium2 as pdfium
from fastapi import FastAPI, File, Form, HTTPException, Request, UploadFile
from PIL import Image

MAX_FILE_BYTES = 10 * 1024 * 1024
MAX_PDF_PAGES = 10
ALLOWED_SUFFIXES = {".pdf", ".jpg", ".jpeg", ".png"}

app = FastAPI(title="MSME Document Review", docs_url=None, redoc_url=None)
logger = logging.getLogger(__name__)


@lru_cache(maxsize=1)
def get_reader() -> easyocr.Reader:
    return easyocr.Reader(["en"], gpu=False)


def decode_pages(raw: bytes, suffix: str) -> list[np.ndarray]:
    if suffix == ".pdf":
        try:
            document = pdfium.PdfDocument(raw)
        except Exception as exc:
            raise HTTPException(status_code=422, detail="The PDF could not be opened.") from exc

        if len(document) == 0:
            raise HTTPException(status_code=422, detail="The PDF contains no pages.")
        if len(document) > MAX_PDF_PAGES:
            raise HTTPException(status_code=422, detail=f"PDFs may contain at most {MAX_PDF_PAGES} pages.")

        pages = []
        for index in range(len(document)):
            bitmap = document[index].render(scale=1.8)
            rgb_image = np.asarray(bitmap.to_numpy())
            pages.append(cv2.cvtColor(rgb_image, cv2.COLOR_RGB2BGR))
        return pages

    image = cv2.imdecode(np.frombuffer(raw, dtype=np.uint8), cv2.IMREAD_COLOR)
    if image is None:
        raise HTTPException(status_code=422, detail="The image could not be decoded.")
    return [image]


def enhance_and_inspect(image: np.ndarray) -> tuple[np.ndarray, dict[str, Any]]:
    height, width = image.shape[:2]
    if max(height, width) > 2400:
        scale = 2400 / max(height, width)
        image = cv2.resize(image, (int(width * scale), int(height * scale)), interpolation=cv2.INTER_AREA)

    gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
    blur_score = float(cv2.Laplacian(gray, cv2.CV_64F).var())
    enhanced = cv2.createCLAHE(clipLimit=2.0, tileGridSize=(8, 8)).apply(gray)

    edges = cv2.Canny(enhanced, 50, 150)
    contours, _ = cv2.findContours(edges, cv2.RETR_LIST, cv2.CHAIN_APPROX_SIMPLE)
    image_area = float(image.shape[0] * image.shape[1])
    boundary_found = False
    for contour in sorted(contours, key=cv2.contourArea, reverse=True)[:20]:
        perimeter = cv2.arcLength(contour, True)
        polygon = cv2.approxPolyDP(contour, 0.02 * perimeter, True)
        area = cv2.contourArea(polygon)
        if len(polygon) == 4 and image_area * 0.15 <= area <= image_area * 0.98:
            boundary_found = True
            break

    quality = "poor" if min(image.shape[:2]) < 400 or blur_score < 45 else (
        "fair" if blur_score < 100 else "good"
    )
    return enhanced, {
        "blur_score": round(blur_score, 2),
        "image_quality": quality,
        "document_boundary_detected": boundary_found,
    }


def detect_possible_alterations(raw: bytes, suffix: str) -> list[str]:
    if suffix not in {".jpg", ".jpeg", ".png"}:
        return []

    try:
        image = Image.open(io.BytesIO(raw))
        software = str(image.getexif().get(305, "")).strip()
    except (OSError, ValueError):
        return []

    if software and re.search(r"photoshop|gimp|affinity|canva|lightroom", software, re.I):
        return [
            f"Image metadata names editing software ({software[:80]}). This can be caused by ordinary image handling and is not proof of alteration."
        ]
    return []


def extract_fields(text: str) -> dict[str, str | None]:
    lines = [re.sub(r"\s+", " ", line).strip(" :-\t") for line in text.splitlines()]

    def find_value(pattern: str) -> str | None:
        regex = re.compile(pattern, re.I)
        for line in lines:
            match = regex.search(line)
            if match:
                value = match.group(1).strip(" :-\t")
                if value:
                    return value[:255]
        return None

    date_match = re.compile(
        r"\b(?:\d{1,2}[/-]\d{1,2}[/-]\d{2,4}|\d{4}[/-]\d{1,2}[/-]\d{1,2}|"
        r"(?:Jan(?:uary)?|Feb(?:ruary)?|Mar(?:ch)?|Apr(?:il)?|May|Jun(?:e)?|"
        r"Jul(?:y)?|Aug(?:ust)?|Sep(?:t(?:ember)?)?|Oct(?:ober)?|Nov(?:ember)?|"
        r"Dec(?:ember)?)\s+\d{1,2},?\s+\d{4})\b",
        re.I,
    )

    def find_date(label_pattern: str) -> str | None:
        for line in lines:
            if re.search(label_pattern, line, re.I):
                match = date_match.search(line)
                if match:
                    return match.group(0)
        return None

    return {
        "business_name": find_value(
            r"(?:business|registered|company)\s+name\s*[:\-]\s*(.+)"
        ),
        "owner_name": find_value(
            r"(?:owner|proprietor|registered owner|name of owner)\s*[:\-]\s*(.+)"
        ),
        "registration_number": find_value(
            r"(?:registration|registr(?:ation)?\s*(?:no|number)|business\s*name\s*no)\s*[:#\-]?\s*([A-Z0-9][A-Z0-9\-/. ]{2,})"
        ),
        "certificate_number": find_value(
            r"(?:certificate|cert)\s*(?:no|number)\s*[:#\-]?\s*([A-Z0-9][A-Z0-9\-/. ]{2,})"
        ),
        "issue_date": find_date(r"\b(?:date\s+of\s+issue|issued\s+on|issue\s+date)\b"),
        "expiration_date": find_date(r"\b(?:expiration|expiry|valid\s+until|expires)\b"),
    }


def parse_date(value: str | None) -> date | None:
    if not value:
        return None
    formats = (
        "%m/%d/%Y",
        "%m/%d/%y",
        "%m-%d-%Y",
        "%m-%d-%y",
        "%Y/%m/%d",
        "%Y-%m-%d",
        "%B %d, %Y",
        "%b %d, %Y",
    )
    for format_string in formats:
        try:
            return datetime.strptime(value, format_string).date()
        except ValueError:
            continue
    return None


def classify_document(text: str, expected: str) -> tuple[str | None, bool | None]:
    lowered = text.lower()
    keywords = {
        "permit": ("mayor's permit", "mayors permit", "barangay clearance", "business clearance"),
        "registration": ("dti", "sec", "cda", "business name registration", "certificate of registration"),
        "owner_id": ("passport", "driver's license", "drivers license", "umid", "national id", "identity card"),
        "bmbe": ("bmbe", "barangay micro business enterprise"),
        "bir": ("bureau of internal revenue", "bir", "form 2303", "certificate of registration"),
        "other_certification": ("accreditation", "award", "certificate of participation", "certificate of completion"),
    }
    matches = [
        category
        for category, terms in keywords.items()
        if any(term in lowered for term in terms)
    ]
    detected = matches[0] if len(set(matches)) == 1 else None
    if detected is None:
        return None, None
    return detected, detected == expected


def compare_name(label: str, observed: str | None, expected: str | None) -> list[str]:
    if not observed or not expected:
        return []
    normalize = lambda value: re.sub(r"[^a-z0-9]", "", value.lower())
    similarity = difflib.SequenceMatcher(None, normalize(observed), normalize(expected)).ratio()
    if similarity < 0.72:
        return [f"Extracted {label} may not match the profile ({observed}). Please verify manually."]
    return []


def verify_document(
    raw: bytes,
    suffix: str,
    expected_category: str,
    expected_business_name: str,
    expected_owner_name: str,
) -> dict[str, Any]:
    pages = decode_pages(raw, suffix)
    reader = get_reader()
    text_parts: list[str] = []
    confidences: list[float] = []
    quality_results = []

    for image in pages:
        enhanced, quality = enhance_and_inspect(image)
        quality_results.append(quality)
        results = reader.readtext(enhanced, detail=1, paragraph=False)
        for result in results:
            if len(result) >= 3 and result[1].strip():
                text_parts.append(result[1].strip())
                confidences.append(float(result[2]))

    text = "\n".join(text_parts)
    extracted = extract_fields(text)
    detected_category, category_match = classify_document(text, expected_category)
    expiry_date = parse_date(extracted["expiration_date"])
    expiry_status = "unknown"
    if expiry_date:
        expiry_status = "expired" if expiry_date < date.today() else "valid"

    discrepancies = compare_name("business name", extracted["business_name"], expected_business_name)
    discrepancies += compare_name("owner name", extracted["owner_name"], expected_owner_name)
    if category_match is False:
        discrepancies.append("The extracted text may not match the selected document category. Please verify manually.")
    if not text.strip():
        discrepancies.append("OCR could not confidently extract text from this file. Manual review is required.")

    alteration_indicators = []
    for page in pages:
        if len(page.shape) < 2 or min(page.shape[:2]) < 300:
            alteration_indicators.append("At least one page has low image resolution.")
            break
    alteration_indicators.extend(detect_possible_alterations(raw, suffix))

    average_blur = sum(result["blur_score"] for result in quality_results) / len(quality_results)
    quality_rank = {"poor": 0, "fair": 1, "good": 2}
    overall_quality = min(
        (result["image_quality"] for result in quality_results),
        key=lambda item: quality_rank[item],
    )

    return {
        "extracted_text": text[:100000],
        "extracted_data": extracted,
        "analysis": {
            "expected_category": expected_category,
            "detected_category": detected_category,
            "category_match": category_match,
            "image_quality": overall_quality,
            "blur_score": round(average_blur, 2),
            "document_boundary_detected": any(
                result["document_boundary_detected"] for result in quality_results
            ),
            "possible_alteration_indicators": alteration_indicators,
            "expiry_status": expiry_status,
            "discrepancies": discrepancies,
            "ocr_confidence": round(sum(confidences) / len(confidences), 3) if confidences else None,
            "manual_review_required": True,
            "automated_authenticity_check": "not_performed",
        },
    }


@app.post("/v1/verify")
async def verify(
    request: Request,
    file: UploadFile = File(...),
    expected_category: str = Form(...),
    expected_business_name: str = Form(""),
    expected_owner_name: str = Form(""),
) -> dict[str, Any]:
    token = os.environ.get("DOCUMENT_VERIFICATION_TOKEN", "")
    supplied_token = request.headers.get("authorization", "")
    if not token or not secrets.compare_digest(supplied_token, f"Bearer {token}"):
        raise HTTPException(status_code=401, detail="Unauthorized")

    if expected_category not in {"permit", "registration", "owner_id", "bmbe", "bir", "other_certification"}:
        raise HTTPException(status_code=422, detail="Unsupported document category.")
    suffix = os.path.splitext(file.filename or "")[1].lower()
    if suffix not in ALLOWED_SUFFIXES:
        raise HTTPException(status_code=415, detail="Only PDF, JPG, JPEG, and PNG documents are supported.")
    raw = await file.read(MAX_FILE_BYTES + 1)
    if not raw or len(raw) > MAX_FILE_BYTES:
        raise HTTPException(status_code=413, detail="Document size must be between 1 byte and 10 MB.")

    try:
        return verify_document(
            raw,
            suffix,
            expected_category,
            expected_business_name,
            expected_owner_name,
        )
    except HTTPException:
        raise
    except Exception as exc:
        logger.exception("Document processing failed.")
        raise HTTPException(status_code=422, detail="Document processing failed; request manual review.") from exc
