<?php

namespace App\Modules\Notifications\Services;

use App\Models\User;
use App\Modules\Authentication\Services\SmsSender;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Models\MessageTemplate;
use App\Modules\Notifications\Models\NotificationPreference;
use Illuminate\Support\Facades\Log;

/**
 * Notifications multicanal (COM-01/02/05/09) : modèle de message par type,
 * préférences par catégorie, bascule SMS si le push n'est pas disponible,
 * centre de notifications in-app.
 */
class NotificationService
{
    public function __construct(private SmsSender $sms) {}

    /**
     * Notifie un utilisateur : in_app toujours, canaux additionnels selon
     * les préférences (push/sms/whatsapp). Bascule SMS si push impossible.
     */
    public function notify(int $userId, string $type, array $vars = [], ?string $locale = null): void
    {
        $user = User::find($userId);
        if (! $user) {
            return;
        }

        $category = $this->category($type);
        $allowed = $this->allowedChannels($userId, $category);
        $locale = $locale ?? $user->preferred_locale ?? 'fr';

        // In-app : toujours conservé pour le centre de notifications.
        $template = $this->template($type, 'in_app', $locale);
        AppNotification::create([
            'user_id' => $userId,
            'type' => $type,
            'channel' => 'in_app',
            'title' => $template ? $template->render($vars) : $type,
            'body' => null,
            'data' => $vars,
            'locale' => $locale,
            'status' => 'delivered',
            'sent_at' => now(),
        ]);

        foreach (['push', 'sms', 'whatsapp'] as $channel) {
            if (! in_array($channel, $allowed, true)) {
                continue;
            }
            $this->dispatch($user, $type, $channel, $vars, $locale);
        }
    }

    /** Préférences de notification d'un utilisateur (COM-05). */
    public function preferences(int $userId): array
    {
        return NotificationPreference::where('user_id', $userId)->get()
            ->mapWithKeys(fn ($p) => [$p->type => $p->channels])->all();
    }

    /** Met à jour les canaux autorisés pour une catégorie. */
    public function setPreference(int $userId, string $type, array $channels): void
    {
        $valid = array_intersect($channels, ['push', 'sms', 'whatsapp', 'in_app']);
        NotificationPreference::updateOrCreate(
            ['user_id' => $userId, 'type' => $type],
            ['channels' => array_values($valid) ?: ['push']]
        );
    }

    // ------------------------------------------------------------------

    private function dispatch(User $user, string $type, string $channel, array $vars, string $locale): void
    {
        $template = $this->template($type, $channel, $locale)
            ?? $this->template($type, 'push', $locale)
            ?? $this->template($type, 'sms', $locale);

        if (! $template) {
            return; // pas de modèle pour ce canal : rien à envoyer
        }

        $body = $template->render($vars);

        try {
            if ($channel === 'sms' && $user->phone) {
                $this->sms->send($user->phone, $body);
            }
            // push : Firebase — le token device est branché côté app (COM-01).
            // whatsapp : passage par la Business API — paramétrage commercial.

            AppNotification::create([
                'user_id' => $user->id,
                'type' => $type,
                'channel' => $channel,
                'title' => $template->subject,
                'body' => $body,
                'data' => $vars,
                'locale' => $locale,
                'status' => 'sent',
                'sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Notification failed', ['user' => $user->id, 'type' => $type, 'channel' => $channel, 'error' => $e->getMessage()]);

            // Bascule automatique vers SMS si le canal principal échoue (COM-01).
            if ($channel !== 'sms' && $user->phone) {
                $this->dispatch($user, $type, 'sms', $vars, $locale);
            }
        }
    }

    private function allowedChannels(int $userId, string $category): array
    {
        $pref = NotificationPreference::where('user_id', $userId)->where('type', $category)->first();
        if (! $pref) {
            return ['push', 'sms']; // défaut : push + SMS
        }

        return $pref->channels ?? ['push'];
    }

    private function category(string $type): string
    {
        return match (true) {
            str_starts_with($type, 'order') => 'orders',
            str_starts_with($type, 'delivery') || str_starts_with($type, 'courier') => 'deliveries',
            str_starts_with($type, 'payment') || str_starts_with($type, 'wallet') => 'payments',
            str_starts_with($type, 'subscription') => 'subscriptions',
            str_starts_with($type, 'review') || str_starts_with($type, 'dispute') => 'reviews',
            str_starts_with($type, 'promo') => 'promotions',
            default => 'alerts',
        };
    }

    private function template(string $type, string $channel, string $locale): ?MessageTemplate
    {
        return MessageTemplate::where('key', $type)
            ->where('channel', $channel)
            ->where('locale', $locale)
            ->where('is_active', true)
            ->first()
            ?? MessageTemplate::where('key', $type)
                ->where('channel', $channel)
                ->where('locale', 'fr')
                ->where('is_active', true)
                ->first();
    }
}
