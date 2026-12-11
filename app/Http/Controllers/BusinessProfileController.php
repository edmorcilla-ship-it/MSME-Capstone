<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\AuditLog;
use App\Models\BusinessProfile;
use App\Models\User;
use App\Services\BusinessServiceRecommender;
use App\Services\DocumentVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BusinessProfileController extends Controller
{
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

    private const PRIVACY_NOTICE_VERSION = '2026-11-26-v1';

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->isAdmin() || $request->user()->businessProfile()->exists()) {
            return redirect()->route('dashboard');
        }

        return view('business-profile.create', [
            'businessTypes' => self::BUSINESS_TYPES,
            'businessActivities' => self::BUSINESS_ACTIVITIES,
            'markets' => ['Local', 'Regional', 'Export'],
            'challenges' => self::CHALLENGES,
            'productionInputs' => self::PRODUCTION_INPUTS,
            'agencies' => Agency::query()->where('is_active', true)->orderBy('name')->get(),
            'currentYear' => now()->year,
        ]);
    }

    public function store(
        Request $request,
        DocumentVerificationService $documentVerification,
        BusinessServiceRecommender $recommendations,
    ): RedirectResponse
    {
        if ($request->user()->isAdmin() || $request->user()->businessProfile()->exists()) {
            return redirect()->route('dashboard');
        }

        $validated = Validator::make($request->all(), [
            'business_type' => ['required', Rule::in(self::BUSINESS_TYPES)],
            'year_established' => ['required', 'date', 'before_or_equal:today'],
            'total_assets' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'annual_gross_sales' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'employee_count' => ['required', 'integer', 'min:0', 'max:1000000'],
            'business_activity' => ['required', Rule::in(self::BUSINESS_ACTIVITIES)],
            'business_activity_other' => ['required_if:business_activity,Other', 'nullable', 'string', 'max:255'],
            'main_market' => ['required', Rule::in(['Local', 'Regional', 'Export'])],
            'challenges' => ['nullable', 'array'],
            'challenges.*' => [Rule::in(self::CHALLENGES)],
            'challenge_other' => ['nullable', 'string', 'max:255'],
            'product_service_updates' => ['nullable', 'string', 'max:5000'],
            'production_inputs' => ['nullable', 'array'],
            'production_inputs.*' => [Rule::in(self::PRODUCTION_INPUTS)],
            'production_input_other' => ['nullable', 'string', 'max:255'],
            'agency_ids' => ['nullable', 'array'],
            'agency_ids.*' => ['integer', 'distinct', Rule::exists('agencies', 'id')->where('is_active', true)],
            'documents.permit' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.registration' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.owner_id' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.bmbe' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.bir' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'other_certifications' => ['nullable', 'array', 'max:10'],
            'other_certifications.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'privacy_consent' => ['accepted'],
        ])->after(function ($validator) use ($request): void {
            $challenges = $request->input('challenges', []);
            if (\is_array($challenges) && \in_array('Other', $challenges, true) && blank($request->input('challenge_other'))) {
                $validator->errors()->add('challenge_other', 'Please specify the other key challenge.');
            }

            $productionInputs = $request->input('production_inputs', []);
            if (\is_array($productionInputs) && \in_array('Other', $productionInputs, true) && blank($request->input('production_input_other'))) {
                $validator->errors()->add('production_input_other', 'Please specify the other production input.');
            }
        })->validate();

        $user = $request->user();
        DB::transaction(function () use ($request, $validated, $user, $documentVerification): void {
            $profile = $user->businessProfile()->create([
                'business_type' => $validated['business_type'],
                'established_year' => (int) date('Y', strtotime($validated['year_established'])),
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
                'documents' => ['other_certifications' => []],
                'privacy_notice_accepted_at' => now(),
                'privacy_notice_version' => self::PRIVACY_NOTICE_VERSION,
            ]);
            $profile->update([
                'documents' => $documentVerification->storeUploads($request, $profile, $profile->documents ?? []),
            ]);
            $profile->usedAgencies()->sync($validated['agency_ids'] ?? []);
            AuditLog::query()->create([
                'agency_id' => null,
                'user_id' => $user->id,
                'entity_type' => BusinessProfile::class,
                'entity_id' => $profile->id,
                'action' => 'msme.profile_created',
                'changes' => ['after' => $this->profileAuditSnapshot($user, $profile)],
            ]);
        });

        $recommendations->notifyNewRecommendations($user, $user->businessProfile()->firstOrFail());

        return redirect()->route('dashboard')->with('status', 'Your business profile has been saved.');
    }

    public function edit(Request $request): View
    {
        abort_if($request->user()->isAdmin(), 404);

        $profile = $request->user()->businessProfile()->firstOrFail();

        return view('business-profile.edit', [
            'profile' => $profile->load([
                'documentVerifications' => static fn ($query) => $query
                    ->where('is_current', true)
                    ->orderBy('created_at'),
            ]),
            'businessTypes' => self::BUSINESS_TYPES,
            'businessActivities' => self::BUSINESS_ACTIVITIES,
            'markets' => ['Local', 'Regional', 'Export'],
            'challenges' => self::CHALLENGES,
            'productionInputs' => self::PRODUCTION_INPUTS,
        ]);
    }

    public function update(
        Request $request,
        DocumentVerificationService $documentVerification,
        BusinessServiceRecommender $recommendations,
    ): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 404);

        $profile = $user->businessProfile()->firstOrFail();
        $previousRecommendations = $recommendations->recommendedIds($profile);
        $before = $this->profileAuditSnapshot($user, $profile);

        $validated = Validator::make($request->all(), [
            'given_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s]+$/u'],
            'last_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s]+$/u'],
            'suffix' => ['nullable', Rule::in(['Jr.', 'Sr.', 'II', 'III', 'IV', 'V'])],
            'business_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'mobile_number' => ['required', 'string', 'regex:/^[0-9]{11}$/'],
            'province' => ['required', 'string', 'max:255'],
            'municipality' => ['required', 'string', 'max:255'],
            'barangay' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'business_type' => ['required', Rule::in(self::BUSINESS_TYPES)],
            'year_established' => ['required', 'integer', 'min:1', 'max:'.now()->year],
            'total_assets' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'annual_gross_sales' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'employee_count' => ['required', 'integer', 'min:0', 'max:1000000'],
            'business_activity' => ['required', Rule::in(self::BUSINESS_ACTIVITIES)],
            'business_activity_other' => ['required_if:business_activity,Other', 'nullable', 'string', 'max:255'],
            'main_market' => ['required', Rule::in(['Local', 'Regional', 'Export'])],
            'challenges' => ['nullable', 'array'],
            'challenges.*' => ['distinct', Rule::in(self::CHALLENGES)],
            'challenge_other' => ['nullable', 'string', 'max:255'],
            'product_service_updates' => ['nullable', 'string', 'max:5000'],
            'production_inputs' => ['nullable', 'array'],
            'production_inputs.*' => ['distinct', Rule::in(self::PRODUCTION_INPUTS)],
            'production_input_other' => ['nullable', 'string', 'max:255'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'background_picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'documents.permit' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.registration' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.owner_id' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.bmbe' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.bir' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'other_certifications' => ['nullable', 'array', 'max:10'],
            'other_certifications.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ])->after(function ($validator) use ($request): void {
            $challenges = $request->input('challenges', []);
            if (\is_array($challenges) && \in_array('Other', $challenges, true) && blank($request->input('challenge_other'))) {
                $validator->errors()->add('challenge_other', 'Please specify the other key challenge.');
            }

            $productionInputs = $request->input('production_inputs', []);
            if (\is_array($productionInputs) && \in_array('Other', $productionInputs, true) && blank($request->input('production_input_other'))) {
                $validator->errors()->add('production_input_other', 'Please specify the other production input.');
            }
        })->validate();

        $oldProfilePicturePath = $user->profile_picture_path;
        $oldBackgroundPicturePath = $user->profile_background_path;
        $newImagePaths = [];
        $profilePicturePath = null;
        $backgroundPicturePath = null;

        try {
            if ($request->hasFile('profile_picture')) {
                $profilePicturePath = $this->storeProfileImage($request->file('profile_picture'), $user->id);
                $newImagePaths[] = $profilePicturePath;
            }

            if ($request->hasFile('background_picture')) {
                $backgroundPicturePath = $this->storeProfileImage($request->file('background_picture'), $user->id);
                $newImagePaths[] = $backgroundPicturePath;
            }

            DB::transaction(function () use ($profile, $user, $validated, $profilePicturePath, $backgroundPicturePath, $request, $documentVerification, $before): void {
                $profile->update([
                    'business_type' => $validated['business_type'],
                    'established_year' => (int) $validated['year_established'],
                    'total_assets' => $validated['total_assets'],
                    'annual_gross_sales' => $validated['annual_gross_sales'],
                    'employee_count' => $validated['employee_count'],
                    'business_activity' => $validated['business_activity'],
                    'business_activity_other' => $validated['business_activity'] === 'Other'
                        ? ($validated['business_activity_other'] ?? null)
                        : null,
                    'main_market' => $validated['main_market'],
                    'key_challenges' => $validated['challenges'] ?? [],
                    'challenge_other' => \in_array('Other', $validated['challenges'] ?? [], true)
                        ? ($validated['challenge_other'] ?? null)
                        : null,
                    'product_service_updates' => $validated['product_service_updates'] ?? null,
                    'production_inputs' => $validated['production_inputs'] ?? [],
                    'production_input_other' => \in_array('Other', $validated['production_inputs'] ?? [], true)
                        ? ($validated['production_input_other'] ?? null)
                        : null,
                ]);

                $name = trim(implode(' ', array_filter([
                    $validated['given_name'],
                    $validated['last_name'],
                    $validated['suffix'] ?? null,
                ])));
                $userAttributes = [
                    'name' => $name,
                    'given_name' => $validated['given_name'],
                    'last_name' => $validated['last_name'],
                    'suffix' => $validated['suffix'] ?? null,
                    'business_name' => $validated['business_name'],
                    'email' => $validated['email'],
                    'mobile_number' => $validated['mobile_number'],
                    'province' => $validated['province'],
                    'municipality' => $validated['municipality'],
                    'barangay' => $validated['barangay'],
                    'latitude' => $validated['latitude'] ?? null,
                    'longitude' => $validated['longitude'] ?? null,
                ];
                if ($profilePicturePath !== null) {
                    $userAttributes['profile_picture_path'] = $profilePicturePath;
                }
                if ($backgroundPicturePath !== null) {
                    $userAttributes['profile_background_path'] = $backgroundPicturePath;
                }

                $user->update($userAttributes);

                $profile->update([
                    'documents' => $documentVerification->storeUploads(
                        $request,
                        $profile,
                        $profile->documents ?? [],
                    ),
                ]);
                AuditLog::query()->create([
                    'agency_id' => null,
                    'user_id' => $user->id,
                    'entity_type' => BusinessProfile::class,
                    'entity_id' => $profile->id,
                    'action' => 'msme.profile_updated',
                    'changes' => [
                        'before' => $before,
                        'after' => $this->profileAuditSnapshot($user, $profile),
                    ],
                ]);
            });
        } catch (\Throwable $exception) {
            foreach ($newImagePaths as $newImagePath) {
                if (Storage::disk('local')->exists($newImagePath) && ! Storage::disk('local')->delete($newImagePath)) {
                    throw new \RuntimeException('Unable to clean up a profile image after the profile update failed.', previous: $exception);
                }
            }

            throw $exception;
        }

        $oldImagePaths = array_filter([
            $profilePicturePath !== null ? $oldProfilePicturePath : null,
            $backgroundPicturePath !== null ? $oldBackgroundPicturePath : null,
        ]);
        foreach ($oldImagePaths as $oldImagePath) {
            if (Storage::disk('local')->exists($oldImagePath) && ! Storage::disk('local')->delete($oldImagePath)) {
                throw new \RuntimeException('Unable to remove a replaced profile image.');
            }
        }

        $recommendations->notifyNewRecommendations(
            $user,
            $profile->load('user'),
            $previousRecommendations,
        );

        return redirect()->route('business-profile.show')->with('status', 'Your business profile has been updated.');
    }

    public function image(Request $request, string $imageType): BinaryFileResponse
    {
        abort_if($request->user()->isAdmin(), 404);

        $path = match ($imageType) {
            'profile' => $request->user()->profile_picture_path,
            'background' => $request->user()->profile_background_path,
            default => null,
        };

        abort_if(! \is_string($path) || ! Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function updateAgencyUsage(Request $request): RedirectResponse
    {
        $profile = $request->user()->businessProfile;
        abort_if($profile === null, 404);

        $usedAgencyIds = $profile->usedAgencies()->pluck('agencies.id');
        $validated = $request->validate([
            'agency_ids' => ['nullable', 'array'],
            'agency_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('agencies', 'id')->where(
                    static fn ($query) => $query->where('is_active', true)->orWhereIn('id', $usedAgencyIds)
                ),
            ],
        ]);

        $profile->usedAgencies()->sync($validated['agency_ids'] ?? []);

        return redirect()->route('business-support.agencies')->with('status', 'Your reported agency use has been updated.');
    }

    private function storeProfileImage(UploadedFile $file, int $userId): string
    {
        $path = $file->store("user-profile-images/{$userId}", 'local');

        if ($path === false) {
            throw new \RuntimeException('Unable to store a business profile image.');
        }

        return $path;
    }

    private function profileAuditSnapshot(User $user, BusinessProfile $profile): array
    {
        return [
            'owner' => $user->only([
                'given_name', 'last_name', 'suffix', 'business_name', 'email', 'mobile_number',
                'province', 'municipality', 'barangay', 'latitude', 'longitude',
            ]),
            'business' => $profile->only([
                'business_type', 'established_year', 'total_assets', 'annual_gross_sales', 'employee_count',
                'business_activity', 'business_activity_other', 'main_market', 'key_challenges',
                'challenge_other', 'product_service_updates', 'production_inputs', 'production_input_other',
                'documents',
            ]),
        ];
    }
}
