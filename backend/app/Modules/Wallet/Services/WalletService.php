<?php

namespace App\Modules\Wallet\Services;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Wallet\Models\CourierCashbox;
use App\Modules\Wallet\Models\Remittance;
use App\Modules\Wallet\Models\Wallet;
use App\Modules\Wallet\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Portefeuilles et caisses (PAI-05/06, LVR-08/09) :
 * crédits idempotents, caisse livreur, reversements avec preuve.
 */
class WalletService
{
    /**
     * Crédite le portefeuille d'un livreur (gain de course, prime…).
     * Idempotent via `idempotency_key`.
     */
    public function creditCourier(int $courierId, int $amountXof, string $category, ?Delivery $delivery = null, ?string $key = null): WalletTransaction
    {
        return $this->credit('user', $this->courierUserId($courierId), $amountXof, $category, $delivery, $key);
    }

    /** Crédite le portefeuille d'une boutique. */
    public function creditShop(int $shopId, int $amountXof, string $category, ?object $reference = null, ?string $key = null): WalletTransaction
    {
        return $this->credit('shop', $shopId, $amountXof, $category, $reference, $key);
    }

    /** Débite le portefeuille (retrait, prélèvement abonnement ABO-13). */
    public function debit(string $ownerType, int $ownerId, int $amountXof, string $category, ?string $description = null): WalletTransaction
    {
        return DB::transaction(function () use ($ownerType, $ownerId, $amountXof, $category, $description) {
            $wallet = Wallet::where('owner_type', $ownerType)->where('owner_id', $ownerId)->lockForUpdate()->first()
                ?? Wallet::create(['owner_type' => $ownerType, 'owner_id' => $ownerId, 'currency' => 'XOF', 'balance_xof' => 0]);

            if ($wallet->balance_xof < $amountXof) {
                throw ValidationException::withMessages(['amount' => 'Solde insuffisant.']);
            }

            $tx = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'debit',
                'category' => $category,
                'amount_xof' => $amountXof,
                'balance_after_xof' => $wallet->balance_xof - $amountXof,
                'description' => $description,
            ]);
            $wallet->decrement('balance_xof', $amountXof);

            return $tx;
        });
    }

    /**
     * Caisse livreur (PAI-04/05) : enregistre l'encaissement COD et met à jour
     * espèces détenues / montant à reverser. Au-delà du plafond, la remise
     * est signalée (`remit_required`) — bloquante côté app.
     */
    public function recordCodCollection(Delivery $delivery, int $amountXof, string $method): array
    {
        return DB::transaction(function () use ($delivery, $amountXof, $method) {
            $delivery->update([
                'collected_amount_xof' => $amountXof,
                'collected_method' => $method,
                'cod_collected_at' => now(),
            ]);

            $cashbox = CourierCashbox::firstOrCreate(
                ['courier_id' => $delivery->courier_id],
                ['cash_held_xof' => 0, 'amount_to_remit_xof' => 0, 'ceiling_xof' => 50000]
            );

            // Seul l'argent liquide gonfle la caisse physique.
            if ($method === 'cash') {
                $cashbox->increment('cash_held_xof', $amountXof);
                $cashbox->increment('amount_to_remit_xof', $amountXof);
            }

            $cashbox->refresh();
            $expected = $delivery->cod_amount_xof ?? 0;

            return [
                'collected_amount_xof' => $amountXof,
                'expected_amount_xof' => $expected,
                'mismatch' => $amountXof !== $expected,
                'cashbox' => [
                    'cash_held_xof' => $cashbox->cash_held_xof,
                    'amount_to_remit_xof' => $cashbox->amount_to_remit_xof,
                    'ceiling_xof' => $cashbox->ceiling_xof,
                    'remit_required' => $cashbox->amount_to_remit_xof >= $cashbox->ceiling_xof,
                ],
            ];
        });
    }

    /**
     * Reversement des espèces / gains (PAI-06) : courier_to_platform,
     * courier_to_shop ou shop_payout, avec preuve de transaction.
     */
    public function remit(string $direction, string $payerType, int $payerId, int $amountXof, ?string $proofPath = null, ?string $period = null): Remittance
    {
        return DB::transaction(function () use ($direction, $payerType, $payerId, $amountXof, $proofPath, $period) {
            $remittance = Remittance::create([
                'reference' => $this->reference(),
                'direction' => $direction,
                'payer_type' => $payerType,
                'payer_id' => $payerId,
                'amount_xof' => $amountXof,
                'method' => 'mobile_money',
                'proof_path' => $proofPath,
                'status' => 'pending',
                'period' => $period,
            ]);

            // Débite la caisse livreur pour un reversement d'espèces.
            if ($payerType === 'courier' && $direction === 'courier_to_platform') {
                $cashbox = CourierCashbox::where('courier_id', $payerId)->lockForUpdate()->first();
                if ($cashbox && $cashbox->amount_to_remit_xof >= $amountXof) {
                    $cashbox->decrement('cash_held_xof', min($amountXof, $cashbox->cash_held_xof));
                    $cashbox->decrement('amount_to_remit_xof', $amountXof);
                }
            }

            return $remittance;
        });
    }

    /** Solde et historique du portefeuille d'un livreur. */
    public function courierSummary(Courier $courier): array
    {
        $wallet = Wallet::where('owner_type', 'user')->where('owner_id', $courier->user_id)->first();
        $cashbox = CourierCashbox::where('courier_id', $courier->id)->first();

        return [
            'balance_xof' => $wallet?->balance_xof ?? 0,
            'transactions' => $wallet?->transactions()->limit(50)->get()->map(fn (WalletTransaction $t) => [
                'id' => $t->id, 'type' => $t->type, 'category' => $t->category,
                'amount_xof' => $t->amount_xof, 'balance_after_xof' => $t->balance_after_xof,
                'description' => $t->description, 'created_at' => $t->created_at?->toIso8601String(),
            ]) ?? [],
            'cashbox' => $cashbox ? [
                'cash_held_xof' => $cashbox->cash_held_xof,
                'amount_to_remit_xof' => $cashbox->amount_to_remit_xof,
                'ceiling_xof' => $cashbox->ceiling_xof,
                'remit_required' => $cashbox->amount_to_remit_xof >= $cashbox->ceiling_xof,
            ] : null,
        ];
    }

    // ------------------------------------------------------------------

    private function credit(string $ownerType, int $ownerId, int $amountXof, string $category, ?object $reference, ?string $key): WalletTransaction
    {
        return DB::transaction(function () use ($ownerType, $ownerId, $amountXof, $category, $reference, $key) {
            if ($key) {
                $existing = WalletTransaction::where('idempotency_key', $key)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $wallet = Wallet::firstOrCreate(
                ['owner_type' => $ownerType, 'owner_id' => $ownerId],
                ['currency' => 'XOF', 'balance_xof' => 0]
            );
            $wallet = Wallet::whereKey($wallet->id)->lockForUpdate()->first();

            $tx = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'credit',
                'category' => $category,
                'amount_xof' => $amountXof,
                'balance_after_xof' => $wallet->balance_xof + $amountXof,
                'reference_type' => $reference ? $reference->getMorphClass() : null,
                'reference_id' => $reference?->id,
                'idempotency_key' => $key,
            ]);
            $wallet->increment('balance_xof', $amountXof);

            return $tx;
        });
    }

    private function courierUserId(int $courierId): int
    {
        return Courier::whereKey($courierId)->value('user_id')
            ?? throw ValidationException::withMessages(['courier' => 'Livreur introuvable.']);
    }

    private function reference(): string
    {
        do {
            $ref = 'REM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Remittance::where('reference', $ref)->exists());

        return $ref;
    }
}
