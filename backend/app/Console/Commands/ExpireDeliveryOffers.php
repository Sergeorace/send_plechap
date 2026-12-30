<?php

namespace App\Console\Commands;

use App\Modules\Deliveries\Services\AttributionService;
use Illuminate\Console\Command;

/**
 * Expire les offres de course échues et enchaîne les vagues d'attribution (LIV-05/06).
 * Planifié chaque minute via routes/console.php.
 */
class ExpireDeliveryOffers extends Command
{
    protected $signature = 'deliveries:process-offers';

    protected $description = 'Expire les offres livreur échues et relance l\'attribution';

    public function handle(AttributionService $attribution): int
    {
        $processed = $attribution->processExpiredOffers();
        $this->info("{$processed} offre(s) expirée(s) traitée(s).");

        return self::SUCCESS;
    }
}
