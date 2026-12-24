<?php

namespace App\Http\Controllers;

use App\Models\DisputeCase;
use App\Models\OutboxMessage;
use App\Services\Sandbox\OutboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function __construct(
        private OutboxService $outboxService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $channel = strtolower(trim((string) $request->query('channel', '')));
        if ($channel !== '' && ! in_array($channel, OutboxMessage::CHANNELS, true)) {
            $channel = '';
        }

        $allMessages = OutboxMessage::query()
            ->ownedBy($user)
            ->with(['disputeCase', 'complaint'])
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->get();

        $channelCounts = [];
        foreach (OutboxMessage::CHANNELS as $ch) {
            $channelCounts[$ch] = $allMessages->where('channel', $ch)->count();
        }

        $messages = $channel !== ''
            ? $allMessages->where('channel', $channel)->values()
            : $allMessages;

        return view('inbox.index', [
            'messages' => $messages,
            'channels' => OutboxMessage::CHANNELS,
            'channelCounts' => $channelCounts,
            'activeChannel' => $channel,
            'totalCount' => $allMessages->count(),
        ]);
    }

    public function reply(Request $request, string $caseNumber): RedirectResponse
    {
        $case = DisputeCase::query()->where('case_number', $caseNumber)->firstOrFail();
        Gate::authorize('reply', $case);

        $validated = $request->validate([
            'outcome' => ['required', 'in:ok,no,refunded,rejected'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'outcome.required' => 'Pilih hasil balasan simulasi.',
            'outcome.in' => 'Hasil balasan simulasi tidak valid.',
        ]);

        $result = $this->outboxService->simulateReply(
            $case,
            (string) $validated['outcome'],
            isset($validated['note']) ? (string) $validated['note'] : null,
        );

        $backToInbox = $request->input('redirect') === 'inbox';
        $redirect = $backToInbox
            ? redirect()->route('inbox.index')
            : redirect()->route('cases.show', $case->case_number);

        return $redirect->with(
            $result['outcome'] === 'refunded' ? 'success' : 'warning',
            $result['message']
        );
    }
}
