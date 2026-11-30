<?php

namespace App\Actions\Transactions;

use App\Models\Transaction;
use App\Support\PromotionDiscount;
use App\Support\RevenueSplit;
use Illuminate\Support\Facades\DB;

class SaveTransactionWithItems
{
    /**
     * Save a transaction together with its services. The promotion of the
     * transaction, if any, is shared among the services first; then each
     * service gets its own split of the discounted amount with the rates of
     * the transaction. The transaction amounts are the sum of its services
     * so reports can keep reading from transactions.
     *
     * @param  list<array{service_id: int, service_name: string, service_base_price: int, price: int}>  $items
     */
    public function handle(Transaction $transaction, array $items): Transaction
    {
        $discounts = $transaction->discount_type !== null
            ? PromotionDiscount::distribute(array_column($items, 'price'), $transaction->discount_type, $transaction->discount_value)
            : array_fill(0, count($items), 0);

        $items = array_map(function (array $item, int $discount) use ($transaction): array {
            $amount = $item['price'] - $discount;
            $split = RevenueSplit::calculate($amount, $transaction->iva_rate, $transaction->barber_commission_rate);

            return [
                'service_id' => $item['service_id'],
                'service_name' => $item['service_name'],
                'service_base_price' => $item['service_base_price'],
                'amount' => $amount,
                'discount_amount' => $discount,
                'iva_amount' => $split->iva,
                'barber_amount' => $split->barber,
                'shop_amount' => $split->shop,
            ];
        }, $items, $discounts);

        foreach (['amount', 'discount_amount', 'iva_amount', 'barber_amount', 'shop_amount'] as $column) {
            $transaction->{$column} = array_sum(array_column($items, $column));
        }

        return DB::transaction(function () use ($transaction, $items): Transaction {
            $transaction->save();
            $transaction->items()->delete();
            $transaction->items()->createMany($items);

            return $transaction->load('items');
        });
    }
}
