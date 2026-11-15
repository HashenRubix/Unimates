<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewVerificationRequest;
use App\Http\Resources\VerificationResource;
use App\Models\StudentVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentVerificationController extends Controller
{
    // GET /api/admin/verifications?status=pending|approved|rejected
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');

        abort_unless(in_array($status, ['pending', 'approved', 'rejected'], true), 422, 'Invalid status filter.');

        $items = StudentVerification::with('user') // eager load = no N+1 queries
            ->where('status', $status)
            ->latest()
            ->paginate(15);

        return VerificationResource::collection($items);
    }

    // GET /api/admin/verifications/{id}/document
    // The file lives on the PRIVATE disk, so this authorised route is the
    // only way to see it.
    public function document(StudentVerification $verification): StreamedResponse
    {
        $path = $verification->document_path;

        if (! $path || $verification->document_deleted_at || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',          // browser must trust the real type
            'Cache-Control'          => 'private, no-store', // do not cache sensitive documents
        ]);
    }

    public function approve(ReviewVerificationRequest $request, StudentVerification $verification): JsonResponse
    {
        return $this->review($request, $verification, 'approved');
    }

    public function reject(ReviewVerificationRequest $request, StudentVerification $verification): JsonResponse
    {
        return $this->review($request, $verification, 'rejected');
    }

    private function review(ReviewVerificationRequest $request, StudentVerification $verification, string $decision): JsonResponse
    {
        // A decision can only be made once.
        if ($verification->status !== 'pending') {
            return response()->json(['message' => 'This verification was already reviewed.'], 409);
        }

        DB::transaction(function () use ($request, $verification, $decision) {
            // forceFill on purpose: only SERVER code may set these fields.
            $verification->forceFill([
                'status'      => $decision,
                'reviewed_by' => $request->user()->id, // taken from the session, never from the request
                'reviewed_at' => now(),
                'review_note' => $request->validated('note'),
            ])->save();

            $verification->user->forceFill(['status' => $decision])->save();
        });

        return (new VerificationResource($verification->fresh('user')))->response();
    }
}