<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\SupportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function __construct(
        protected readonly SupportService $supportService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = SupportTicket::with([
            'messages' => function ($q) {
                $q->where('is_internal', false)
                    ->with('sender:id,first_name,last_name,is_admin')
                    ->orderBy('created_at');
            },
        ])
            ->withCount('messages')
            ->where('user_id', $request->user()->id)
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return $this->paginated($query->paginate((int) $request->input('per_page', 15)));
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->filled('category')) {
            $raw = strtolower(trim((string) $request->input('category')));
            $categoryMap = [
                'wallet & transfers' => 'transaction',
                'crypto & usdt'      => 'crypto',
                'flight bookings'    => 'flights',
                'bills & airtime'    => 'bills',
                'bills & utilities'  => 'bills',
                'kyc & verification' => 'kyc',
                'kyc & account'      => 'kyc',
                'account security'   => 'account',
            ];
            if (isset($categoryMap[$raw])) {
                $request->merge(['category' => $categoryMap[$raw]]);
            }
        }

        $validated = $request->validate([
            'subject'     => ['required', 'string', 'max:200'],
            'category'    => ['sometimes', 'in:account,transaction,kyc,crypto,flights,bills,technical,general'],
            'priority'    => ['sometimes', 'in:low,normal,high,urgent'],
            'message'     => ['required_without:description', 'nullable', 'string', 'max:5000'],
            'description' => ['required_without:message', 'nullable', 'string', 'max:5000'],
        ]);

        $ticket = $this->supportService->createTicket($request->user(), $validated);
        $ticket->load(['messages' => fn ($q) => $q->with('sender:id,first_name,last_name,is_admin')->orderBy('created_at')]);

        return $this->created($ticket, 'Support ticket created successfully.');
    }

    public function show(Request $request, string $uuidOrId): JsonResponse
    {
        $ticket = SupportTicket::with(['messages' => function ($q) use ($request) {
            if (!$request->user()->is_admin) {
                $q->where('is_internal', false);
            }
            $q->with('sender:id,first_name,last_name,is_admin')->orderBy('created_at');
        }])
            ->where(function ($q) use ($uuidOrId) {
                if (is_numeric($uuidOrId)) {
                    $q->where('id', (int) $uuidOrId);
                }
                $q->orWhere('uuid', $uuidOrId);
            })
            ->firstOrFail();

        if ($ticket->user_id !== $request->user()->id && !$request->user()->is_admin) {
            return $this->error('Forbidden.', 403);
        }

        return $this->success($ticket);
    }

    public function reply(Request $request, string $uuidOrId): JsonResponse
    {
        $validated = $request->validate([
            'message'     => ['required', 'string', 'max:5000'],
            'is_internal' => ['sometimes', 'boolean'],
        ]);

        $ticket = SupportTicket::where('uuid', $uuidOrId)
            ->when(is_numeric($uuidOrId), fn ($q) => $q->orWhere('id', (int) $uuidOrId))
            ->firstOrFail();

        if ($ticket->user_id !== $request->user()->id && !$request->user()->is_admin) {
            return $this->error('Forbidden.', 403);
        }

        $msg = $this->supportService->reply(
            $ticket,
            $request->user(),
            $validated['message'],
            null,
            (bool) ($validated['is_internal'] ?? false)
        );

        return $this->created($msg, 'Reply posted.');
    }

    public function close(Request $request, string $uuidOrId): JsonResponse
    {
        $ticket = SupportTicket::where('uuid', $uuidOrId)
            ->when(is_numeric($uuidOrId), fn ($q) => $q->orWhere('id', (int) $uuidOrId))
            ->firstOrFail();

        if ($ticket->user_id !== $request->user()->id && !$request->user()->is_admin) {
            return $this->error('Forbidden.', 403);
        }

        return $this->success($this->supportService->close($ticket), 'Ticket closed.');
    }
}
