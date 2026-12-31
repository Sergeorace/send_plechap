<?php

namespace App\Console\Commands;

use App\Modules\Subscriptions\Services\SubscriptionService;
use Illuminate\Console\Command;

/**
 * Renouvellements, fins d'essai et expirations d'abonnements (ABO-04/06).
 * Planifié quotidiennement via routes/console.php.
 */
class ProcessSubscriptions extends Command
{
    protected $signature = 'subscriptions:process';

    protected $description = 'Traite les échéances d\'abonnements (renouvellement, grâce, expiration)';

    public function handle(SubscriptionService $subscriptions): int
    {
        $stats = $subscriptions->processDue();
        $this->info(sprintf(
            '%d facture(s), %d expiration(s), %d changement(s) d\'offre.',
            $stats['invoiced'], $stats['expired'], $stats['downgraded']
        ));

        return self::SUCCESS;
    }
}
