<?php

namespace App\Http\Controllers\AgencyAdmin;

use App\Http\Controllers\Controller;
use App\Models\AssistanceRecord;
use App\Models\Referral;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $agencyId = (int) $request->user()->agency_id;
        $filters = $this->filters($request, $agencyId);
        $referrals = $this->referrals($agencyId, $filters);
        $assistance = $this->assistance($agencyId, $filters);
        $total = (clone $referrals)->count();

        return view('agency-admin.reports.index', [
            'filters' => $filters,
            'services' => Service::query()->where('agency_id', $agencyId)->orderBy('name')->get(['id', 'name']),
            'totalReferrals' => $total,
            'statusCounts' => (clone $referrals)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'popularServices' => (clone $referrals)->select('service_id', DB::raw('count(*) as total'))
                ->groupBy('service_id')->orderByDesc('total')->with('service:id,name')->get(),
            'assistanceByType' => (clone $assistance)->select('type', DB::raw('count(*) as total'), DB::raw('sum(amount_value) as amount'))
                ->groupBy('type')->orderBy('type')->get(),
            'completedRate' => $total === 0 ? 0 : (int) round(((clone $referrals)->where('status', 'completed')->count() / $total) * 100),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $agencyId = (int) $request->user()->agency_id;
        $filters = $this->filters($request, $agencyId);
        $referrals = $this->referrals($agencyId, $filters)
            ->with(['msme.user', 'service', 'referredBy'])
            ->orderBy('created_at')
            ->get();
        $assistanceRecords = $this->assistance($agencyId, $filters)
            ->with(['msme.user', 'service'])
            ->orderBy('provided_at')
            ->get();

        return response()->streamDownload(function () use ($referrals, $assistanceRecords): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Record type', 'ID', 'MSME', 'Business type', 'Service', 'Status / assistance type', 'Date', 'Value', 'Referring party']);
            foreach ($referrals as $referral) {
                fputcsv($output, [
                    'Referral',
                    $referral->id,
                    $referral->msme?->user?->business_name ?: $referral->msme?->user?->name,
                    $referral->msme?->business_type,
                    $referral->service?->name,
                    $referral->status,
                    $referral->created_at?->toDateTimeString(),
                    '',
                    $referral->referring_party ?: $referral->referredBy?->name,
                ]);
            }
            foreach ($assistanceRecords as $record) {
                fputcsv($output, [
                    'Assistance',
                    $record->id,
                    $record->msme?->user?->business_name ?: $record->msme?->user?->name,
                    $record->msme?->business_type,
                    $record->service?->name,
                    $record->type.' ('.$record->status.')',
                    $record->provided_at?->toDateString(),
                    $record->amount_value,
                    '',
                ]);
            }
            fclose($output);
        }, 'agency-referrals.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request, int $agencyId): array
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'service_id' => ['nullable', 'integer'],
        ]);

        if (! empty($filters['service_id'])) {
            $service = Service::query()->findOrFail($filters['service_id']);
            abort_unless((int) $service->agency_id === $agencyId, 403);
        }

        return $filters;
    }

    private function referrals(int $agencyId, array $filters): Builder
    {
        return Referral::query()
            ->where('agency_id', $agencyId)
            ->when($filters['service_id'] ?? null, fn ($query, int $id) => $query->where('service_id', $id))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '<=', $date));
    }

    private function assistance(int $agencyId, array $filters): Builder
    {
        return AssistanceRecord::query()
            ->where('agency_id', $agencyId)
            ->when($filters['service_id'] ?? null, fn ($query, int $id) => $query->where('service_id', $id))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('provided_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('provided_at', '<=', $date));
    }
}
