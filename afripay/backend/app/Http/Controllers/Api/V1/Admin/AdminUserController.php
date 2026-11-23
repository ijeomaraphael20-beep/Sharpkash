<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\WalletResource;
use App\Models\AuditLog;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::with('country', 'roles')->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('kyc_level')) {
            $query->where('kyc_level', (int) $request->input('kyc_level'));
        }
        if ($request->filled('role')) {
            $role = $request->input('role');
            $query->whereHas('roles', fn ($q) => $q->where('slug', $role));
        }

        $paginator = $query->paginate((int) $request->input('per_page', 20));

        return $this->paginated($paginator, UserResource::collection($paginator->items()));
    }

    public function show(int $userId): JsonResponse
    {
        $user = User::with('country', 'profile', 'roles', 'wallets.currency')->findOrFail($userId);
        return $this->success(new UserResource($user));
    }

    public function updateStatus(Request $request, int $userId): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended,banned'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $user      = User::findOrFail($userId);
        $oldStatus = $user->status;

        $user->status = $validated['status'];
        $user->save();

        if ($validated['status'] !== 'active') {
            $user->tokens()->delete();
        }

        AuditLog::create([
            'user_id'    => $user->id,
            'admin_id'   => $request->user()->id,
            'action'     => 'admin.user.status_updated',
            'model_type' => User::class,
            'model_id'   => $user->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $user->status, 'reason' => $validated['reason'] ?? null],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return $this->success(new UserResource($user), "User status updated to {$user->status}.");
    }

    public function suspend(Request $request, int $userId): JsonResponse
    {
        $request->merge(['status' => 'suspended']);
        return $this->updateStatus($request, $userId);
    }

    public function activate(Request $request, int $userId): JsonResponse
    {
        $request->merge(['status' => 'active']);
        return $this->updateStatus($request, $userId);
    }

    public function transactions(Request $request, int $userId): JsonResponse
    {
        User::findOrFail($userId);
        $paginator = Transaction::where('user_id', $userId)
            ->latest()
            ->paginate((int) $request->input('per_page', 20));

        return $this->paginated($paginator, TransactionResource::collection($paginator->items()));
    }

    public function wallets(int $userId): JsonResponse
    {
        $user = User::with('wallets.currency')->findOrFail($userId);
        return $this->success(WalletResource::collection($user->wallets));
    }
}
