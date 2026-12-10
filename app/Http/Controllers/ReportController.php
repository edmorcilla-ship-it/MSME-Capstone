<?php

namespace App\Http\Controllers;

use App\Models\BusinessProfile;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function businessProgress(Request $request): StreamedResponse
    {
        $format = $request->query('format', 'pdf');
        if (! in_array($format, ['pdf', 'csv'], true)) {
            abort(422, 'Unsupported report format.');
        }

        $profile = $request->user()->businessProfile;
        abort_if($profile === null, 404);

        if ($format === 'csv') {
            return $this->csvResponse($profile);
        }

        return $this->pdfResponse(
            'Business Progress Report',
            $this->progressLines($request->user()->name, $request->user()->business_name, $profile),
            'business-progress-report.pdf'
        );
    }

    public function certificate(Request $request): StreamedResponse
    {
        $profile = $request->user()->businessProfile;
        abort_if($profile === null, 404);

        $lines = [
            'DIGITAL MSME PROFILE CERTIFICATE',
            '',
            $request->user()->business_name,
            'Enterprise classification: '.$profile->enterpriseSize(),
            'Business type: '.$profile->business_type,
            'Main market: '.$profile->main_market,
            'Issued: '.now()->format('F d, Y'),
        ];

        return $this->pdfResponse('Digital MSME Profile Certificate', $lines, 'digital-msme-profile-certificate.pdf');
    }

    private function progressLines(string $ownerName, string $businessName, BusinessProfile $profile): array
    {
        $activity = $profile->business_activity === 'Other'
            ? ($profile->business_activity_other ?: 'Other')
            : $profile->business_activity;

        $challenges = $profile->key_challenges
            ? implode(', ', $profile->key_challenges).($profile->challenge_other ? ' — '.$profile->challenge_other : '')
            : 'Not specified';

        return [
            'Business Progress Report',
            'Generated: '.now()->format('F d, Y'),
            '',
            'Business: '.$businessName,
            'Owner: '.$ownerName,
            'Business type: '.$profile->business_type,
            'Year established: '.$profile->established_year,
            'Enterprise size: '.$profile->enterpriseSize(),
            'Business activity: '.$activity,
            'Main market: '.$profile->main_market,
            'Annual gross sales: '.number_format((float) $profile->annual_gross_sales, 2),
            'Total assets: '.number_format((float) $profile->total_assets, 2),
            'Employees: '.number_format($profile->employee_count),
            'Key challenges: '.$challenges,
            'Product/service updates: '.($profile->product_service_updates ?: 'Not specified'),
        ];
    }

    private function csvResponse(BusinessProfile $profile): StreamedResponse
    {
        $rows = [
            ['Business Progress Report'],
            ['Generated', now()->format('Y-m-d')],
            ['Business', $profile->user->business_name],
            ['Owner', $profile->user->name],
            ['Business type', $profile->business_type],
            ['Year established', $profile->established_year],
            ['Enterprise size', $profile->enterpriseSize()],
            ['Business activity', $profile->business_activity === 'Other' ? $profile->business_activity_other : $profile->business_activity],
            ['Main market', $profile->main_market],
            ['Annual gross sales', number_format((float) $profile->annual_gross_sales, 2, '.', '')],
            ['Total assets', number_format((float) $profile->total_assets, 2, '.', '')],
            ['Employees', $profile->employee_count],
            ['Key challenges', $profile->key_challenges ? implode(', ', $profile->key_challenges) : 'Not specified'],
            ['Product/service updates', $profile->product_service_updates ?: 'Not specified'],
        ];

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }
            foreach ($rows as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        }, 'business-progress-report.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function pdfResponse(string $title, array $lines, string $filename): StreamedResponse
    {
        $pdf = $this->makePdf($lines);

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf;
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function makePdf(array $lines): string
    {
        $text = "BT\n/F1 12 Tf\n48 790 Td\n";
        foreach ($lines as $index => $line) {
            if ($index > 0) {
                $text .= "0 -18 Td\n";
            }
            $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $text .= '('.$safe.") Tj\n";
        }
        $text .= "ET\n";

        $objects = [];
        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>';
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[] = "<< /Length ".strlen($text)." >>\nstream\n".$text."endstream";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }
}
