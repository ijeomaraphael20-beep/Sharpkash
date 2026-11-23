<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\KycService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KycController extends Controller
{
    public function __construct(
        protected readonly KycService $kycService
    ) {}

    public function status(Request $request): JsonResponse
    {
        return $this->success($this->kycService->getStatus($request->user()));
    }

    public function submit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'level'         => ['sometimes', 'integer', 'between:1,3'],
            'bvn'           => ['sometimes', 'nullable', 'digits:11'],
            'nin'           => ['sometimes', 'nullable', 'digits:11'],
            'date_of_birth' => ['sometimes', 'nullable', 'date', 'before:today'],
            'address'       => ['sometimes', 'nullable', 'string', 'max:500'],
            'city'          => ['sometimes', 'nullable', 'string', 'max:100'],
            'state'         => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        try {
            $verification = $this->kycService->submit($request->user(), $validated);
            return $this->created($verification, 'KYC verification submitted.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function uploadDocument(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document_type'   => ['required', 'in:national_id,passport,drivers_license,voters_card,utility_bill,bank_statement,selfie'],
            'document_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'country'         => ['sometimes', 'string', 'size:2'],
            'front_image'     => ['required_without_all:document,file', 'nullable', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:5120'],
            'document'        => ['required_without_all:front_image,file', 'nullable', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:5120'],
            'file'            => ['required_without_all:front_image,document', 'nullable', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:5120'],
            'back_image'      => ['sometimes', 'nullable', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:5120'],
            'selfie_image'    => ['sometimes', 'nullable', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
        ]);

        $frontFile = $request->file('front_image') ?? $request->file('document') ?? $request->file('file');

        try {
            $doc = $this->kycService->uploadDocument(
                $request->user(),
                $validated,
                $frontFile,
                $request->file('back_image'),
                $request->file('selfie_image')
            );

            return $this->created([
                'id'            => $doc->id,
                'document_type' => $doc->document_type,
                'status'        => $doc->status,
                'created_at'    => $doc->created_at?->toIso8601String(),
            ], 'Document uploaded securely and queued for review.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function documents(Request $request): JsonResponse
    {
        $docs = $request->user()->documents()->latest()->get()->map(fn ($doc) => [
            'id'               => $doc->id,
            'document_type'    => $doc->document_type,
            'status'           => $doc->status,
            'rejection_reason' => $doc->rejection_reason,
            'reviewed_at'      => $doc->reviewed_at?->toIso8601String(),
            'created_at'       => $doc->created_at?->toIso8601String(),
        ]);

        return $this->success($docs);
    }
}
