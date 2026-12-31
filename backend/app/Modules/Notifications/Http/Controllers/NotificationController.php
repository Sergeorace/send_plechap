<?php

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Services\NotificationService;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Centre de notifications (COM-09) : historique, lu/non lu, préférences.
 */
class NotificationController extends ApiController
{
    public function __construct(private NotificationService $notifications) {}

    /** GET /notifications — centre de notifications (in_app). */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'unread_only' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $notifications = AppNotification::where('user_id', $request->user()->id)
            ->where('channel', 'in_app')
            ->when($data['unread_only'] ?? false, fn ($q) => $q->whereNull('read_at'))
            ->latest()
            ->paginate((int) ($data['per_page'] ?? 30));

        return $this->ok($notifications->through(fn (AppNotification $n) => [
            'id' => $n->id,
            'type' => $n->type,
            'title' => $n->title,
            'data' => $n->data,
            'read_at' => $n->read_at?->toIso8601String(),
            'created_at' => $n->created_at?->toIso8601String(),
        ]));
    }

    /** POST /notifications/{notification}/read — marque comme lu. */
    public function markRead(Request $request, AppNotification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        $notification->update(['read_at' => now(), 'status' => 'read']);

        return $this->ok(['read' => true]);
    }

    /** POST /notifications/read-all — tout marquer lu. */
    public function markAllRead(Request $request): JsonResponse
    {
        AppNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')->update(['read_at' => now(), 'status' => 'read']);

        return $this->ok(['read' => true]);
    }

    /** GET /notifications/preferences — canaux par catégorie (COM-05). */
    public function preferences(Request $request): JsonResponse
    {
        return $this->ok($this->notifications->preferences($request->user()->id));
    }

    /** PUT /notifications/preferences — {type: channels[]} */
    public function updatePreferences(Request $request): JsonResponse
    {
        $data = $request->validate([
            'preferences' => ['required', 'array'],
            'preferences.*' => ['array'],
            'preferences.*.*' => [Rule::in(['push', 'sms', 'whatsapp', 'in_app'])],
        ]);

        foreach ($data['preferences'] as $type => $channels) {
            $this->notifications->setPreference($request->user()->id, $type, $channels);
        }

        return $this->ok($this->notifications->preferences($request->user()->id));
    }
}
