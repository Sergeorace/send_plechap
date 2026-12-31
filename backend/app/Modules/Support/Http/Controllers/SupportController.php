<?php

namespace App\Modules\Support\Http\Controllers;

use App\Modules\Support\Models\SupportTicket;
use App\Modules\Support\Models\TicketMessage;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Support (SUP-01/02/03/06) : FAQ par profil, tickets avec pièces jointes,
 * messagerie de suivi, contacts rapides.
 */
class SupportController extends ApiController
{
    /** GET /support/faq — questions fréquentes par profil (SUP-01/06). */
    public function faq(Request $request): JsonResponse
    {
        $profile = $request->validate(['profile' => ['sometimes', Rule::in(['client', 'merchant', 'courier', 'all'])]])['profile'] ?? 'all';

        return $this->ok(config("support.faq.{$profile}", config('support.faq.all')));
    }

    /** GET /support/contact — canaux de contact rapide (SUP-03). */
    public function contact(): JsonResponse
    {
        return $this->ok(config('support.contact'));
    }

    /** POST /support/tickets — création d'un ticket (SUP-02). */
    public function storeTicket(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(['order', 'payment', 'delivery', 'account', 'other'])],
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:4000'],
            'priority' => ['sometimes', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:10240'],
        ]);

        $paths = [];
        foreach ($request->file('attachments', []) as $file) {
            $paths[] = $file->store('tickets', 'local');
        }

        $ticket = SupportTicket::create([
            'reference' => $this->reference(),
            'user_id' => $request->user()->id,
            'category' => $data['category'],
            'subject' => $data['subject'],
            'description' => $data['description'],
            'attachments' => $paths ?: null,
            'priority' => $data['priority'] ?? 'normal',
            'status' => 'open',
        ]);

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'author_id' => $request->user()->id,
            'author_type' => 'customer',
            'body' => $data['description'],
        ]);

        return $this->created($this->payload($ticket->load('messages')));
    }

    /** GET /support/tickets — mes tickets. */
    public function myTickets(Request $request): JsonResponse
    {
        $tickets = SupportTicket::where('user_id', $request->user()->id)
            ->withCount('messages')
            ->latest()->paginate(20);

        return $this->ok($tickets->through(fn (SupportTicket $t) => $this->payload($t)));
    }

    /** GET /support/tickets/{ticket} — détail + historique. */
    public function showTicket(Request $request, SupportTicket $ticket): JsonResponse
    {
        abort_unless($ticket->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        return $this->ok($this->payload($ticket->load('messages.author:id,name')));
    }

    /** POST /support/tickets/{ticket}/messages — réponse client. */
    public function reply(Request $request, SupportTicket $ticket): JsonResponse
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);
        abort_if(in_array($ticket->status, ['resolved', 'closed'], true), 422, 'Ticket clôturé.');

        $data = $request->validate(['body' => ['required', 'string', 'max:4000']]);

        $message = TicketMessage::create([
            'ticket_id' => $ticket->id,
            'author_id' => $request->user()->id,
            'author_type' => 'customer',
            'body' => $data['body'],
        ]);

        if ($ticket->status === 'waiting_customer') {
            $ticket->update(['status' => 'open']);
        }

        return $this->created([
            'id' => $message->id,
            'author_type' => $message->author_type,
            'body' => $message->body,
            'created_at' => $message->created_at?->toIso8601String(),
        ]);
    }

    // ------------------------------------------------------------------

    private function payload(SupportTicket $t): array
    {
        return [
            'id' => $t->id,
            'reference' => $t->reference,
            'category' => $t->category,
            'subject' => $t->subject,
            'status' => $t->status,
            'priority' => $t->priority,
            'first_response_at' => $t->first_response_at?->toIso8601String(),
            'resolved_at' => $t->resolved_at?->toIso8601String(),
            'attachments' => $t->attachments ?? [],
            'messages_count' => $t->relationLoaded('messages') ? $t->messages->count() : ($t->messages_count ?? null),
            'messages' => $t->relationLoaded('messages')
                ? $t->messages->map(fn (TicketMessage $m) => [
                    'id' => $m->id,
                    'author_type' => $m->author_type,
                    'author' => $m->relationLoaded('author') ? ['id' => $m->author->id, 'name' => $m->author->name] : null,
                    'body' => $m->body,
                    'is_internal' => $m->is_internal,
                    'created_at' => $m->created_at?->toIso8601String(),
                ])->values()
                : [],
            'created_at' => $t->created_at?->toIso8601String(),
        ];
    }

    private function reference(): string
    {
        do {
            $ref = 'TCK-'.now()->format('ymd').'-'.strtoupper(Str::random(6));
        } while (SupportTicket::where('reference', $ref)->exists());

        return $ref;
    }
}
