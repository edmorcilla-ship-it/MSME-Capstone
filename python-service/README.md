# Local document verification service

This FastAPI service is called by the Laravel queue worker for each uploaded document. It runs OpenCV image checks and EasyOCR locally. OCR, category matching, and image heuristics are advisory only; they do not establish that a document is genuine or make the final verification decision.

## Requirements

- Python 3.10 or 3.11
- A machine with enough memory to run PyTorch and EasyOCR (4 GB RAM minimum recommended)

## Setup on Windows

From the MSME project directory, create and activate a virtual environment:

```powershell
py -3.11 -m venv python-service\.venv
python-service\.venv\Scripts\Activate.ps1
python -m pip install --upgrade pip
python -m pip install -r python-service\requirements.txt
```

Set the same private token for Laravel and the Python service. Generate one with:

```powershell
python -c "import secrets; print(secrets.token_urlsafe(32))"
```

Add it to the Laravel `.env`:

```dotenv
DOCUMENT_VERIFICATION_URL=http://127.0.0.1:8001
DOCUMENT_VERIFICATION_TOKEN=replace-with-generated-token
```

Set `DOCUMENT_VERIFICATION_TOKEN` to the same value in the terminal running FastAPI, then start the service:

```powershell
$env:DOCUMENT_VERIFICATION_TOKEN = "replace-with-generated-token"
python -m uvicorn app:app --app-dir python-service --host 127.0.0.1 --port 8001
```

The first OCR request downloads EasyOCR's English recognition models. Keep the service bound to localhost or a trusted private network; do not expose it directly to the public internet.

Start Laravel's database queue worker in another terminal:

```powershell
php artisan queue:work database --timeout=90 --tries=1
```

Uploads remain in Laravel's private `local` storage. When FastAPI is unavailable, times out, rejects a file, or returns an invalid response, Laravel retains the upload and marks it **Needs Review** for an administrator.

## Processing behavior

The API endpoint accepts one document per request and is protected with the shared bearer token. PDFs are rendered as images (up to 10 pages) before OCR. The response includes extracted text and fields, category match, image quality and blur measurements, boundary detection, possible alteration indicators, expiry assessment, and profile-name discrepancies. OCR extraction and comparison can be wrong or incomplete; administrator review is always required before a document becomes **Verified**.
