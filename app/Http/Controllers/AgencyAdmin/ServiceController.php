<?php

namespace App\Http\Controllers\AgencyAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EligibilityRequirement;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $agencyId = (int) $request->user()->agency_id;
        $services = Service::query()
            ->where('agency_id', $agencyId)
            ->with('eligibilityRequirements')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = (string) $request->string('search');
                $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%"));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', (string) $request->string('status')))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('agency-admin.services.index', compact('services'));
    }

    public function create(): View
    {
        return view('agency-admin.services.form', ['service' => new Service]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $agencyId = (int) $request->user()->agency_id;

        $service = DB::transaction(function () use ($validated, $request, $agencyId): Service {
            $service = Service::query()->create($this->serviceAttributes($validated) + [
                'agency_id' => $agencyId,
                'status' => Service::STATUS_ACTIVE,
            ]);
            $this->saveEligibilityRequirements($service, $validated['eligibility_requirements'] ?? []);
            $changes = $service->only([
                'name', 'description', 'category', 'required_documents', 'application_process', 'contact_person', 'status',
            ]);
            $changes['eligibility_requirements'] = $service->eligibilityRequirements()->pluck('criteria')->all();
            $this->audit($request, $agencyId, $service, 'service.created', $changes);

            return $service;
        });

        return redirect()->route('agency-admin.services.edit', $service)->with('status', 'Service created.');
    }

    public function edit(Request $request, int $service): View
    {
        $service = $this->ownedService($request, $service);

        return view('agency-admin.services.form', [
            'service' => $service->load('eligibilityRequirements'),
        ]);
    }

    public function update(Request $request, int $service): RedirectResponse
    {
        $service = $this->ownedService($request, $service);
        $validated = $this->validated($request);
        $agencyId = (int) $request->user()->agency_id;
        $before = $service->only([
            'name', 'description', 'category', 'required_documents', 'application_process', 'contact_person', 'status',
        ]);
        $before['eligibility_requirements'] = $service->eligibilityRequirements()
            ->pluck('criteria')
            ->all();

        DB::transaction(function () use ($service, $validated, $request, $agencyId, $before): void {
            $service->update($this->serviceAttributes($validated));
            $service->eligibilityRequirements()->delete();
            $this->saveEligibilityRequirements($service, $validated['eligibility_requirements'] ?? []);
            $after = $service->fresh()->only(array_keys($before));
            $after['eligibility_requirements'] = $service->eligibilityRequirements()
                ->pluck('criteria')
                ->all();
            $this->audit($request, $agencyId, $service, 'service.updated', [
                'before' => $before,
                'after' => $after,
            ]);
        });

        return redirect()->route('agency-admin.services.edit', $service)->with('status', 'Service updated.');
    }

    public function deactivate(Request $request, int $service): RedirectResponse
    {
        $service = $this->ownedService($request, $service);
        abort_if($service->status === Service::STATUS_INACTIVE, 422, 'This service is already inactive.');

        $service->update(['status' => Service::STATUS_INACTIVE]);
        $this->audit(
            $request,
            (int) $request->user()->agency_id,
            $service,
            'service.deactivated',
            ['status' => ['from' => Service::STATUS_ACTIVE, 'to' => Service::STATUS_INACTIVE]]
        );

        return redirect()->route('agency-admin.services.index')->with('status', 'Service deactivated.');
    }

    private function ownedService(Request $request, int $serviceId): Service
    {
        $service = Service::query()->findOrFail($serviceId);
        abort_unless((int) $service->agency_id === (int) $request->user()->agency_id, 403);

        return $service;
    }

    private function validated(Request $request): array
    {
        return Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'string', 'max:100'],
            'required_documents' => ['nullable', 'string', 'max:5000'],
            'application_process' => ['nullable', 'string', 'max:5000'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'eligibility_requirements' => ['nullable', 'array', 'max:20'],
            'eligibility_requirements.*.business_size' => ['nullable', 'string', 'max:100'],
            'eligibility_requirements.*.sector' => ['nullable', 'string', 'max:100'],
            'eligibility_requirements.*.location' => ['nullable', 'string', 'max:255'],
            'eligibility_requirements.*.min_years' => ['nullable', 'integer', 'min:0', 'max:200'],
            'eligibility_requirements.*.max_years' => ['nullable', 'integer', 'min:0', 'max:200'],
        ])->after(function ($validator) use ($request): void {
            foreach ($request->input('eligibility_requirements', []) as $index => $requirement) {
                if (! is_array($requirement)) {
                    continue;
                }

                $minimum = $requirement['min_years'] ?? null;
                $maximum = $requirement['max_years'] ?? null;
                if ($minimum !== null && $minimum !== '' && $maximum !== null && $maximum !== '' && (int) $maximum < (int) $minimum) {
                    $validator->errors()->add(
                        "eligibility_requirements.{$index}.max_years",
                        'Maximum years in operation must be greater than or equal to the minimum.'
                    );
                }
            }
        })->validate();
    }

    private function serviceAttributes(array $validated): array
    {
        return [
            'name' => $validated['name'],
            'description' => $validated['description'],
            'category' => $validated['category'],
            'required_documents' => array_values(array_filter(array_map(
                'trim',
                preg_split('/\R/', $validated['required_documents'] ?? '') ?: []
            ))),
            'application_process' => $validated['application_process'] ?? null,
            'contact_person' => $validated['contact_person'] ?? null,
        ];
    }

    private function saveEligibilityRequirements(Service $service, array $requirements): void
    {
        foreach ($requirements as $requirement) {
            $criteria = array_filter($requirement, static fn ($value): bool => $value !== null && $value !== '');
            if ($criteria !== []) {
                EligibilityRequirement::query()->create([
                    'service_id' => $service->id,
                    'criteria' => $criteria,
                ]);
            }
        }
    }

    private function audit(Request $request, int $agencyId, Service $service, string $action, array $changes): void
    {
        AuditLog::query()->create([
            'agency_id' => $agencyId,
            'user_id' => $request->user()->id,
            'entity_type' => Service::class,
            'entity_id' => $service->id,
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}
