<?php

namespace App\Modules\Support\Http\Controllers;

use App\Modules\Support\Models\SupportTicket;
use App\Modules\Support\Models\TicketMessage;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * File de tickets côté administration (SUP-04) : affectation, réponse,
 * clôture, suivi des délais de première réponse.
 */
class AdminSupportController extends ApiController
{
    /** GET /admin/support/tickets — file de tickets. */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'])],
            'category' => ['sometimes', 'string', 'max:30'],
            'unassigned' => ['sometimes', 'boolean'],
        ]);

        $tickets = SupportTicket::with(['user:id,name,phone', 'assignee:id,name'])
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($data['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
            ->when($data['unassigned'] ?? false, fn ($q) => $q->whereNull('assignee_id'))
            ->latest()->paginate(30);

        return $this->ok($tickets->through(fn (SupportTicket $t) => [
            'id' => $t->id,
            'reference' => $t->reference,
            'category' => $t->category,
            'subject' => $t->subject,
            'status' => $t->status,
            'priority' => $t->priority,
            'user' => $t->user ? ['id' => $t->user->id, 'name' => $t->user->name, 'phone' => $t->user->phone] : null,
            'assignee' => $t->assignee ? ['id' => $t->assignee->id, 'name' => $t->assignee->name] : null,
            'first_response_at' => $t->first_response_at?->toIso8601String(),
            'created_at' => $t->created_at?->toIso8601String(),
        ]));
    }

    /** POST /admin/support/tickets/{ticket}/assign — affectation. */
    public function assign(Request $request, SupportTicket $ticket): JsonResponse
    {
        $data = $request->validate(['assignee_id' => ['required', 'integer', 'exists:users,id']]);

        $ticket->update([
            'assignee_id' => $data['assignee_id'],
            'status' => $ticket->status === 'open' ? 'in_progress' : $ticket->status,
        ]);

        return $this->ok(['assignee_id' => $ticket->assignee_id, 'status' => $ticket->status]);
    }

    /** POST /admin/support/tickets/{ticket}/reply — réponse agent (+ note interne). */
    public function reply(Request $request, SupportTicket $ticket): JsonResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:4000'],
            'is_internal' => ['sometimes', 'boolean'],
        ]);

        $message = TicketMessage::create([
            'ticket_id' => $ticket->id,
            'author_id' => $request->user()->id,
            'author_type' => 'agent',
            'body' => $data['body'],
            'is_internal' => $data['is_internal'] ?? false,
        ]);

        $ticket->update([
            'first_response_at' => $ticket->first_response_at ?? now(),
            'status' => ($data['is_internal'] ?? false) ? $ticket->status : 'waiting_customer',
        ]);

        return $this->created([
            'id' => $message->id,
            'author_type' => $message->author_type,
            'is_internal' => $message->is_internal,
            'created_at' => $message->created_at?->toIso8601String(),
        ]);
    }

    /** POST /admin/support/tickets/{ticket}/close — résolution / clôture. */
    public function close(Request $request, SupportTicket $ticket): JsonResponse
    {
        $ticket->update([
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        return $this->ok(['status' => $ticket->status]);
    }

    /** POST /admin/support/tickets/{ticket}/reopen — réouverture client/agent. */
    public function reopen(SupportTicket $ticket): JsonResponse
    {
        abort_unless(in_array($ticket->status, ['resolved', 'closed'], true), 422);

        $ticket->update(['status' => 'open', 'resolved_at' => null]);

        return $this->ok(['status' => $ticket->status]);
    }
}
