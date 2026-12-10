<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\BusinessProfile;
use App\Models\User;
use App\Services\DocumentVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BusinessProfileController extends Controller
{
    private const PRIVACY_NOTICE_VERSION = '2026-11-26-v1';

    private const BUSINESS_TYPES = [
        'Sole Proprietorship',
        'Partnership',
        'Corporation',
        'Cooperative',
    ];

    private const BUSINESS_ACTIVITIES = [
        'Production',
        'Sales',
        'Services',
        'Agriculture',
        'Manufacturing',
        'Retail',
        'Food',
        'Other',
    ];

    private const CHALLENGES = [
        'Financing',
        'Manpower',
        'Market access',
        'Raw materials',
        'Technology',
        'Logistics',
        'Other',
    ];

    private const PRODUCTION_INPUTS = [
        'Raw materials',
        'Skills',
        'Technology',
        'Equipment',
        'Financing',
        'Other',
    ];

    public function index(): View
    {
        return view('admin.businesses.index', [
            'businesses' => BusinessProfile::query()
                ->with('user')
                ->orderByDesc('updated_at')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.businesses.form', [
            'businessProfile' => new BusinessProfile,
            'users' => User::query()
                ->where('role', 'user')
                ->whereDoesntHave('businessProfile')
                ->orderBy('business_name')
                ->get(),
            'businessTypes' => self::BUSINESS_TYPES,
            'businessActivities' => self::BUSINESS_ACTIVITIES,
            'challenges' => self::CHALLENGES,
            'productionInputs' => self::PRODUCTION_INPUTS,
            'agencies' => Agency::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, DocumentVerificationService $documentVerification): RedirectResponse
    {
        $validated = $this->validateProfile($request, true);
        $createdAccount = empty($validated['user_id']);

        DB::transaction(function () use ($validated, $request, $documentVerification): void {
            $user = isset($validated['user_id'])
                ? User::query()->findOrFail($validated['user_id'])
                : User::query()->create([
                    'name' => trim($validated['owner_given_name'].' '.$validated['owner_last_name']),
                    'given_name' => $validated['owner_given_name'],
                    'last_name' => $validated['owner_last_name'],
                    'business_name' => $validated['business_name'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'role' => 'user',
                    'account_approved' => true,
                ]);
            $user->update(['business_name' => $validated['business_name']]);

            $profile = $user->businessProfile()->create($this->profileAttributes($validated) + [
                'documents' => ['other_certifications' => []],
                'privacy_notice_accepted_at' => now(),
                'privacy_notice_version' => self::PRIVACY_NOTICE_VERSION,
            ]);
            $profile->update([
                'documents' => $documentVerification->storeUploads($request, $profile, $profile->documents ?? []),
            ]);
            $profile->usedAgencies()->sync($validated['agency_ids'] ?? []);
        });

        return redirect()->route('admin.businesses.index')->with(
            'status',
            $createdAccount
                ? 'Business profile and owner login created.'
                : 'Business profile created.'
        );
    }

    public function edit(BusinessProfile $businessProfile): View
    {
        $usedAgencyIds = $businessProfile->usedAgencies()->pluck('agencies.id');

        return view('admin.businesses.form', [
            'businessProfile' => $businessProfile->load('user'),
            'users' => collect(),
            'businessTypes' => self::BUSINESS_TYPES,
            'businessActivities' => self::BUSINESS_ACTIVITIES,
            'challenges' => self::CHALLENGES,
            'productionInputs' => self::PRODUCTION_INPUTS,
            'agencies' => Agency::query()
                ->where(static fn ($query) => $query->where('is_active', true)->orWhereIn('id', $usedAgencyIds))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(
        Request $request,
        BusinessProfile $businessProfile,
        DocumentVerificationService $documentVerification,
    ): RedirectResponse {
        $validated = $this->validateProfile($request, false, $businessProfile);

        DB::transaction(function () use ($businessProfile, $validated, $request, $documentVerification): void {
            $businessProfile->user->update(['business_name' => $validated['business_name']]);
            $businessProfile->update($this->profileAttributes($validated));
            $businessProfile->update([
                'documents' => $documentVerification->storeUploads(
                    $request,
                    $businessProfile,
                    $businessProfile->documents ?? [],
                ),
            ]);
            $businessProfile->usedAgencies()->sync($validated['agency_ids'] ?? []);
        });

        return redirect()->route('admin.businesses.index')->with('status', 'Business profile updated.');
    }

    public function downloadDocument(BusinessProfile $businessProfile, string $document): StreamedResponse
    {
        $documents = $businessProfile->documents ?? [];
        $path = null;

        if (in_array($document, ['permit', 'registration', 'owner_id', 'bmbe', 'bir'], true)) {
            $path = $documents[$document] ?? null;
        } elseif (preg_match('/^other_certification_(\d+)$/D', $document, $matches) === 1) {
            $path = $documents['other_certifications'][(int) $matches[1]] ?? null;
        }

        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, basename($path));
    }

    public function destroy(Request $request, BusinessProfile $businessProfile): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $owner = User::query()->findOrFail($businessProfile->getAttribute('user_id'));
        $accountFiles = $this->accountStoredFiles($owner->id);

        DB::transaction(function () use ($owner, $accountFiles): void {
            $this->deleteOwnerAccountData($owner, $accountFiles);
        });

        return redirect()->route('admin.businesses.index')
            ->with('status', 'Business owner account and all associated data were deleted.');
    }

    private function validateProfile(Request $request, bool $creating, ?BusinessProfile $businessProfile = null): array
    {
        $agencyRule = Rule::exists('agencies', 'id');
        if ($creating) {
            $agencyRule->where('is_active', true);
        } elseif ($businessProfile !== null) {
            $usedAgencyIds = $businessProfile->usedAgencies()->pluck('agencies.id');
            $agencyRule->where(static fn ($query) => $query->where('is_active', true)->orWhereIn('id', $usedAgencyIds));
        }

        $rules = [
            'business_name' => ['required', 'string', 'max:255'],
            'business_type' => ['required', Rule::in(self::BUSINESS_TYPES)],
            'established_year' => ['required', 'integer', 'between:1800,'.now()->year],
            'total_assets' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'annual_gross_sales' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'employee_count' => ['required', 'integer', 'min:0', 'max:1000000'],
            'business_activity' => ['required', Rule::in(self::BUSINESS_ACTIVITIES)],
            'business_activity_other' => ['nullable', 'required_if:business_activity,Other', 'string', 'max:255'],
            'main_market' => ['required', Rule::in(['Local', 'Regional', 'Export'])],
            'challenges' => ['nullable', 'array'],
            'challenges.*' => [Rule::in(self::CHALLENGES)],
            'challenge_other' => ['nullable', 'string', 'max:255'],
            'product_service_updates' => ['nullable', 'string', 'max:5000'],
            'production_inputs' => ['nullable', 'array'],
            'production_inputs.*' => [Rule::in(self::PRODUCTION_INPUTS)],
            'production_input_other' => ['nullable', 'string', 'max:255'],
            'agency_ids' => ['nullable', 'array'],
            'agency_ids.*' => ['integer', 'distinct', $agencyRule],
            'documents.permit' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.registration' => [$creating ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.owner_id' => [$creating ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.bmbe' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.bir' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'other_certifications' => ['nullable', 'array', 'max:10'],
            'other_certifications.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];

        if ($creating) {
            $rules['user_id'] = [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', 'user'),
                Rule::unique('business_profiles', 'user_id'),
            ];
            $rules['owner_given_name'] = ['required_without:user_id', 'nullable', 'string', 'max:255', 'regex:/^[\pL\s]+$/u'];
            $rules['owner_last_name'] = ['required_without:user_id', 'nullable', 'string', 'max:255', 'regex:/^[\pL\s]+$/u'];
            $rules['email'] = ['required_without:user_id', 'nullable', 'email', 'max:255', 'unique:users'];
            $rules['password'] = ['required_without:user_id', 'nullable', 'string', 'min:8', 'confirmed'];
            $rules['privacy_consent'] = ['accepted'];
        }

        return Validator::make($request->all(), $rules)
            ->after(function ($validator) use ($request): void {
                foreach ([
                    'challenges' => ['Other', 'challenge_other'],
                    'production_inputs' => ['Other', 'production_input_other'],
                ] as $field => [$option, $otherField]) {
                    $options = $request->input($field, []);
                    if (is_array($options) && in_array($option, $options, true) && blank($request->input($otherField))) {
                        $validator->errors()->add($otherField, 'Please specify the other option.');
                    }
                }
            })
            ->validate();
    }

    private function profileAttributes(array $validated): array
    {
        return [
            'business_type' => $validated['business_type'],
            'established_year' => $validated['established_year'],
            'total_assets' => $validated['total_assets'],
            'annual_gross_sales' => $validated['annual_gross_sales'],
            'employee_count' => $validated['employee_count'],
            'business_activity' => $validated['business_activity'],
            'business_activity_other' => $validated['business_activity_other'] ?? null,
            'main_market' => $validated['main_market'],
            'key_challenges' => $validated['challenges'] ?? [],
            'challenge_other' => $validated['challenge_other'] ?? null,
            'product_service_updates' => $validated['product_service_updates'] ?? null,
            'production_inputs' => $validated['production_inputs'] ?? [],
            'production_input_other' => $validated['production_input_other'] ?? null,
        ];
    }

    private function accountStoredFiles(int $userId): array
    {
        $disk = Storage::disk('local');
        $paths = [];

        foreach (["business-documents/{$userId}", "user-profile-images/{$userId}"] as $directory) {
            foreach ($disk->allFiles($directory) as $path) {
                if (str_starts_with($path, $directory.'/')) {
                    $paths[] = $path;
                }
            }
        }

        return array_values(array_unique($paths));
    }

    private function deleteOwnerAccountData(User $owner, array $accountFiles): void
    {
        $owner->notifications()->delete();
        DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))
            ->where('email', $owner->email)
            ->delete();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $owner->id)
                ->delete();
        }

        $owner->delete();
        $this->deleteStoredFiles($accountFiles);
    }

    private function deleteStoredFiles(array $paths): void
    {
        $disk = Storage::disk('local');
        foreach ($paths as $path) {
            if ($disk->exists($path) && ! $disk->delete($path)) {
                throw new RuntimeException('Unable to delete an owner account file.');
            }
        }
    }
}
