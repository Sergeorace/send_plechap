<?php

namespace Database\Seeders;

use App\Modules\Administration\Models\AppVersion;
use App\Modules\Administration\Models\FeatureFlag;
use App\Modules\Notifications\Models\MessageTemplate;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        // Modèles de messages (COM) — français par défaut.
        $templates = [
            ['key' => 'order_created_client', 'channel' => 'push', 'subject' => 'Commande reçue',
                'body' => 'Votre commande {order_number} chez {shop_name} a bien été enregistrée.'],
            ['key' => 'order_confirmed_client', 'channel' => 'push', 'subject' => 'Commande confirmée',
                'body' => 'Bonne nouvelle : {shop_name} a confirmé votre commande {order_number}.'],
            ['key' => 'order_rejected_client', 'channel' => 'push', 'subject' => 'Commande refusée',
                'body' => 'La boutique {shop_name} n\'a pas pu accepter votre commande {order_number}. Vous serez remboursé.'],
            ['key' => 'delivery_assigned_client', 'channel' => 'push', 'subject' => 'Livreur assigné',
                'body' => 'Un livreur a été assigné à votre livraison {tracking_number}.'],
            ['key' => 'delivery_in_transit_client', 'channel' => 'sms', 'subject' => null,
                'body' => 'Pléchap : votre colis {tracking_number} est en route. Suivi : {tracking_url}'],
            ['key' => 'delivery_delivered_client', 'channel' => 'push', 'subject' => 'Colis livré',
                'body' => 'Votre commande {order_number} a été livrée. Merci d\'utiliser Pléchap !'],
            ['key' => 'new_order_merchant', 'channel' => 'push', 'subject' => 'Nouvelle commande',
                'body' => 'Nouvelle commande {order_number} à confirmer.'],
            ['key' => 'low_stock_merchant', 'channel' => 'push', 'subject' => 'Stock bas',
                'body' => 'Le produit « {product_title} » de {shop_name} est presque épuisé (stock : {stock}).'],
            ['key' => 'otp_code', 'channel' => 'sms', 'subject' => null,
                'body' => 'Pléchap : votre code de vérification est {code}. Il expire dans {minutes} minutes.'],
            ['key' => 'subscription_reminder_5d', 'channel' => 'sms', 'subject' => null,
                'body' => 'Pléchap : votre abonnement {plan_name} arrive à échéance dans 5 jours.'],
            ['key' => 'subscription_reminder_1d', 'channel' => 'sms', 'subject' => null,
                'body' => 'Pléchap : votre abonnement {plan_name} expire demain.'],
        ];
        foreach ($templates as $t) {
            MessageTemplate::updateOrCreate(
                ['key' => $t['key'], 'channel' => $t['channel'], 'locale' => 'fr'],
                $t
            );
        }

        // Feature flags (MOB-13).
        foreach ([
            'offline_mode' => true,
            'data_saver' => true,
            'grouped_deliveries' => false,
            'masked_calls' => false,
            'courier_selfie_check' => false,
        ] as $key => $enabled) {
            FeatureFlag::updateOrCreate(['key' => $key], ['enabled' => $enabled]);
        }

        // Versions minimales des applications.
        foreach ([
            ['platform' => 'android', 'min_version' => '1.0.0', 'latest_version' => '1.0.0'],
            ['platform' => 'ios', 'min_version' => '1.0.0', 'latest_version' => '1.0.0'],
            ['platform' => 'web', 'min_version' => '1.0.0', 'latest_version' => '1.0.0'],
        ] as $v) {
            AppVersion::updateOrCreate(['platform' => $v['platform']], $v);
        }
    }
}
