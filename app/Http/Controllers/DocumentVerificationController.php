<?php

namespace App\Http\Controllers;

use App\Models\BusinessProfile;
use App\Models\DocumentVerification;
use App\Models\User;
use App\Services\DocumentVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentVerificationController extends Controller
{
    public function adminIndex(BusinessProfile $businessProfile): View
    {
        return view('admin.documents.index', [
            'businessProfile' => $businessProfile->load('user'),
            'verifications' => $businessProfile->documentVerifications()
                ->with('reviewer', 'history.actor')
                ->orderByDesc('is_current')
                ->orderByDesc('created_at')
                ->paginate(20),
        ]);
    }

    public function review(
        Request $request,
        DocumentVerification $verification,
        DocumentVerificationService $documentVerification,
    ): RedirectResponse {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject,request_resubmission'],
            'reason' => ['required_if:action,reject,request_resubmission', 'nullable', 'string', 'max:2000'],
        ]);
        $reviewer = $request->user();
        abort_unless($reviewer instanceof User && $reviewer->isAdmin(), 403);
        abort_unless($verification->is_current, 404);

        $documentVerification->review(
            $verification,
            $validated['action'],
            $validated['reason'] ?? null,
            $reviewer,
        );

        return back()->with('status', 'Document review saved and the business owner was notified.');
    }

    public function adminFile(Request $request, DocumentVerification $verification): BinaryFileResponse
    {
        abort_unless($request->user() instanceof User && $request->user()->isAdmin(), 403);

        return $this->fileResponse($verification);
    }

    public function ownerFile(Request $request, DocumentVerification $verification): BinaryFileResponse
    {
        $owner = $request->user();
        abort_unless(
            $owner instanceof User
                && $verification->businessProfile()->where('user_id', $owner->id)->exists(),
            404,
        );

        return $this->fileResponse($verification);
    }

    private function fileResponse(DocumentVerification $verification): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($verification->file_path), 404);

        return response()->file($disk->path($verification->file_path), [
            'Content-Type' => $verification->mime_type,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
