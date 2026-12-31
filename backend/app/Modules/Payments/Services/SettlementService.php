<?php

namespace App\Modules\Payments\Services;

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Commission;
use App\Modules\Payments\Models\Escrow;
use App\Modules\Payments\Models\Payment;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Modules\Wallet\Models\LedgerAccount;
use App\Modules\Wallet\Models\LedgerEntry;
use App\Modules\Wallet\Models\LedgerTransaction;
use App\Modules\Wallet\Models\Wallet;
use App\Modules\Wallet\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Règlement à la livraison (PAI-02/07/08, ABO-08) :
 * libère le séquestre, calcule la commission selon l'offre du commerçant,
 * crédite le portefeuille boutique et écrit le journal comptable.
 * Idempotent : une commande déjà réglée n'est pas retraitée.
 */
class SettlementService
{
    public function __construct(private SubscriptionService $subscriptions) {}

    /** Réglé la commande après livraison confirmée. */
    public function settleOrder(Order $order, ?int $actorId = null): void
    {
        // Garde-fou idempotent : une commission de type order existe déjà.
        $already = Commission::where('commissionable_type', 'order')
            ->where('commissionable_id', $order->id)
            ->where('beneficiary_type', 'platform')
            ->exists();

        if ($already) {
            return;
        }

        DB::transaction(function () use ($order) {
            $payment = Payment::where('payable_type', 'order')
                ->where('payable_id', $order->id)
                ->where('status', Payment::STATUS_SUCCEEDED)
                ->latest()->first();

            // Libère le séquestre prépayé.
            $escrow = $payment ? Escrow::where('payment_id', $payment->id)->where('status', 'held')->first() : null;
            if ($escrow) {
                $escrow->update([
                    'status' => 'released',
                    'released_at' => now(),
                    'release_reason' => 'Livraison confirmée',
                ]);
            }

            // Montant reversé au commerçant : total hors frais de livraison
            // (les frais courent la livraison, encaissés par le livreur/plateforme).
            $merchantBase = max(0, $order->total_xof - $order->delivery_fee_xof);
            if ($merchantBase <= 0) {
                return;
            }

            $rate = $this->subscriptions->commissionRateForShop($order->shop_id);
            $commissionXof = (int) round($merchantBase * $rate / 100);
            $netXof = $merchantBase - $commissionXof;

            Commission::create([
                'commissionable_type' => 'order',
                'commissionable_id' => $order->id,
                'beneficiary_type' => 'platform',
                'beneficiary_id' => null,
                'base_xof' => $merchantBase,
                'rate_percent' => $rate,
                'amount_xof' => $commissionXof,
                'status' => 'applied',
            ]);

            $wallet = Wallet::firstOrCreate(
                ['owner_type' => 'shop', 'owner_id' => $order->shop_id],
                ['currency' => 'XOF', 'balance_xof' => 0]
            );

            WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'credit',
                'category' => 'order_payout',
                'amount_xof' => $netXof,
                'balance_after_xof' => $wallet->balance_xof + $netXof,
                'reference_type' => 'order',
                'reference_id' => $order->id,
                'description' => 'Règlement commande '.$order->order_number,
                'idempotency_key' => 'settle-order-'.$order->id,
            ]);
            $wallet->increment('balance_xof', $netXof);

            $this->ledger("Règlement commande {$order->order_number}", $order, [
                ['account' => '2000', 'debit' => $merchantBase],
                ['account' => '3000', 'credit' => $commissionXof],
                ['account' => '1000', 'credit' => $netXof],
            ]);
        });
    }

    /** Journal comptable en écritures équilibrées (PAI-10). */
    private function ledger(string $description, Order $order, array $lines): void
    {
        $reference = 'LED-'.strtoupper(Str::random(10));
        while (LedgerTransaction::where('reference', $reference)->exists()) {
            $reference = 'LED-'.strtoupper(Str::random(10));
        }

        $tx = LedgerTransaction::create([
            'reference' => $reference,
            'description' => $description,
            'source_type' => 'order',
            'source_id' => $order->id,
        ]);

        foreach ($lines as $line) {
            $account = LedgerAccount::where('code', $line['account'])->first();
            if (! $account) {
                continue;
            }
            LedgerEntry::create([
                'ledger_transaction_id' => $tx->id,
                'ledger_account_id' => $account->id,
                'debit_xof' => $line['debit'] ?? 0,
                'credit_xof' => $line['credit'] ?? 0,
                'memo' => $description,
            ]);
        }
    }
}
