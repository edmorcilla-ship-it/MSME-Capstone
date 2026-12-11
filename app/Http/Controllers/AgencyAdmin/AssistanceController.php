<?php

namespace App\Http\Controllers\AgencyAdmin;

use App\Http\Controllers\Controller;
use App\Models\AssistanceRecord;
use App\Models\AuditLog;
use App\Models\MSME;
use App\Models\Referral;
use App\Notifications\BusinessAssistanceNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AssistanceController extends Controller
{
    public function index(Request $request): View
    {
        $agencyId = (int) $request->user()->agency_id;
        $records = AssistanceRecord::query()
            ->where('agency_id', $agencyId)
            ->with(['msme.user', 'service', 'referral'])
            ->when($request->filled('type'), fn ($query) => $query->where('type', (string) $request->string('type')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', (string) $request->string('status')))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = (string) $request->string('search');
                $query->whereHas('msme.user', fn ($userQuery) => $userQuery
                    ->where('business_name', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%"));
            })
            ->latest('provided_at')
            ->paginate(20)
            ->withQueryString();

        return view('agency-admin.assistance.index', [
            'records' => $records,
            'types' => AssistanceRecord::TYPES,
            'statuses' => ['provided', 'ongoing', 'completed', 'cancelled'],
        ]);
    }

    public function create(Request $request): View
    {
        $agencyId = (int) $request->user()->agency_id;
        $referral = null;
        if ($request->filled('referral_id')) {
            $referral = $this->ownedReferral($agencyId, (int) $request->query('referral_id'));
        }

        return view('agency-admin.assistance.form', [
            'record' => new AssistanceRecord,
            'referrals' => Referral::query()->where('agency_id', $agencyId)
                ->with(['msme.user', 'service'])->latest()->get(),
            'selectedReferral' => $referral,
            'types' => AssistanceRecord::TYPES,
            'statuses' => ['provided', 'ongoing', 'completed', 'cancelled'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $agencyId = (int) $request->user()->agency_id;
        $validated = $this->validated($request);
        $referral = $this->ownedReferral($agencyId, (int) $validated['referral_id']);

        $record = DB::transaction(function () use ($request, $validated, $agencyId, $referral): AssistanceRecord {
            $record = AssistanceRecord::query()->create($this->attributes($validated) + [
                'agency_id' => $agencyId,
                'referral_id' => $referral->id,
                'msme_id' => $referral->msme_id,
                'service_id' => $referral->service_id,
                'documents' => [],
            ]);
            $record->update(['documents' => $this->storeDocuments($request, $agencyId, $record->id)]);
            $this->audit($request, $agencyId, $record, 'assistance.created', $record->only([
                'referral_id', 'msme_id', 'service_id', 'type', 'description', 'amount_value', 'provided_at', 'status', 'notes', 'documents',
            ]));

            return $record;
        });

        $record->load(['msme.user', 'service', 'agency']);
        $record->msme->user->notify(new BusinessAssistanceNotification(
            $record->id,
            $record->service->name,
            $record->agency->name,
        ));

        return redirect()->route('agency-admin.assistance.edit', $record)->with('status', 'Assistance record created.');
    }

    public function edit(Request $request, int $record): View
    {
        $record = $this->ownedRecord($request, $record)->load(['msme.user', 'service']);

        return view('agency-admin.assistance.form', [
            'record' => $record,
            'referrals' => collect([$record->referral()->with(['msme.user', 'service'])->firstOrFail()]),
            'selectedReferral' => $record->referral,
            'types' => AssistanceRecord::TYPES,
            'statuses' => ['provided', 'ongoing', 'completed', 'cancelled'],
        ]);
    }

    public function update(Request $request, int $record): RedirectResponse
    {
        $record = $this->ownedRecord($request, $record);
        $validated = $this->validated($request);
        abort_unless((int) $record->referral_id === (int) $validated['referral_id'], 403);
        $agencyId = (int) $request->user()->agency_id;
        $before = $record->only([
            'type', 'description', 'amount_value', 'provided_at', 'status', 'notes', 'documents',
        ]);

        DB::transaction(function () use ($request, $validated, $agencyId, $record, $before): void {
            $record->update($this->attributes($validated));
            $documents = array_merge(
                $record->documents ?? [],
                $this->storeDocuments($request, $agencyId, $record->id)
            );
            $record->update(['documents' => $documents]);
            $this->audit($request, $agencyId, $record, 'assistance.updated', [
                'before' => $before,
                'after' => $record->fresh()->only(array_keys($before)),
            ]);
        });

        return redirect()->route('agency-admin.assistance.edit', $record)->with('status', 'Assistance record updated.');
    }

    public function history(Request $request, int $msme): View
    {
        $agencyId = (int) $request->user()->agency_id;
        $msmeRecord = MSME::query()->findOrFail($msme);
        abort_unless(
            AssistanceRecord::query()->where('agency_id', $agencyId)->where('msme_id', $msmeRecord->id)->exists(),
            403
        );

        return view('agency-admin.assistance.history', [
            'msme' => $msmeRecord->load('user'),
            'records' => AssistanceRecord::query()->where('agency_id', $agencyId)->where('msme_id', $msme)
                ->with(['service', 'referral'])->latest('provided_at')->get(),
        ]);
    }

    public function document(Request $request, int $record, int $document): BinaryFileResponse
    {
        $record = $this->ownedRecord($request, $record);
        $path = $record->documents[$document] ?? null;
        $prefix = "agency-assistance/{$request->user()->agency_id}/{$record->id}/";
        abort_unless(\is_string($path) && str_starts_with($path, $prefix), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->download(Storage::disk('local')->path($path), basename($path));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'referral_id' => ['required', 'integer'],
            'type' => ['required', 'in:'.implode(',', AssistanceRecord::TYPES)],
            'description' => ['required', 'string', 'max:5000'],
            'amount_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'provided_at' => ['required', 'date'],
            'status' => ['required', 'in:provided,ongoing,completed,cancelled'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
    }

    private function attributes(array $validated): array
    {
        return [
            'type' => $validated['type'],
            'description' => $validated['description'],
            'amount_value' => $validated['amount_value'] ?? null,
            'provided_at' => $validated['provided_at'],
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
        ];
    }

    private function ownedReferral(int $agencyId, int $referralId): Referral
    {
        $referral = Referral::query()->findOrFail($referralId);
        abort_unless((int) $referral->agency_id === $agencyId, 403);

        return $referral;
    }

    private function ownedRecord(Request $request, int $recordId): AssistanceRecord
    {
        $record = AssistanceRecord::query()->findOrFail($recordId);
        abort_unless((int) $record->agency_id === (int) $request->user()->agency_id, 403);

        return $record;
    }

    private function storeDocuments(Request $request, int $agencyId, int $recordId): array
    {
        $paths = [];
        foreach ($request->file('documents', []) ?? [] as $file) {
            $paths[] = $file->store("agency-assistance/{$agencyId}/{$recordId}", 'local');
        }

        return $paths;
    }

    private function audit(Request $request, int $agencyId, AssistanceRecord $record, string $action, array $changes): void
    {
        AuditLog::query()->create([
            'agency_id' => $agencyId,
            'user_id' => $request->user()->id,
            'entity_type' => AssistanceRecord::class,
            'entity_id' => $record->id,
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}
