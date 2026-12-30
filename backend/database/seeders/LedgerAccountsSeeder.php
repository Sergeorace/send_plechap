<?php

namespace Database\Seeders;

use App\Modules\Wallet\Models\LedgerAccount;
use Illuminate\Database\Seeder;

class LedgerAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['code' => '1000', 'name' => 'Caisse mobile money', 'type' => LedgerAccount::TYPE_ASSET],
            ['code' => '1010', 'name' => 'Espèces livreurs (séquestre)', 'type' => LedgerAccount::TYPE_ASSET],
            ['code' => '1020', 'name' => 'Créances clients', 'type' => LedgerAccount::TYPE_ASSET],
            ['code' => '2000', 'name' => 'Dettes envers commerçants', 'type' => LedgerAccount::TYPE_LIABILITY],
            ['code' => '2010', 'name' => 'Dettes envers livreurs', 'type' => LedgerAccount::TYPE_LIABILITY],
            ['code' => '2020', 'name' => 'Fonds en séquestre', 'type' => LedgerAccount::TYPE_LIABILITY],
            ['code' => '3000', 'name' => 'Commissions plateforme', 'type' => LedgerAccount::TYPE_REVENUE],
            ['code' => '3010', 'name' => 'Frais de livraison', 'type' => LedgerAccount::TYPE_REVENUE],
            ['code' => '3020', 'name' => 'Abonnements', 'type' => LedgerAccount::TYPE_REVENUE],
            ['code' => '4000', 'name' => 'Remboursements', 'type' => LedgerAccount::TYPE_EXPENSE],
            ['code' => '4010', 'name' => 'Primes livreurs', 'type' => LedgerAccount::TYPE_EXPENSE],
        ];

        foreach ($accounts as $account) {
            LedgerAccount::updateOrCreate(['code' => $account['code']], $account);
        }
    }
}
