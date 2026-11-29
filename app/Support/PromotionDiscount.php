<?php

namespace App\Support;

use App\Enums\DiscountType;

/**
 * Splits the discount of a promotion among the services of a visit. A
 * percentage is applied to each service, while a fixed amount is capped at
 * the services total and shared in proportion to each price, so every
 * service gets between zero and its own price and the shares add up exactly.
 */
final class PromotionDiscount
{
    /**
     * @param  list<int>  $prices
     * @return list<int>
     */
    public static function distribute(array $prices, DiscountType $type, float|string $value): array
    {
        if ($type === DiscountType::Percentage) {
            return array_map(fn (int $price) => (int) round($price * (float) $value / 100), $prices);
        }

        $subtotal = array_sum($prices);

        if ($subtotal === 0) {
            return array_map(fn () => 0, $prices);
        }

        $total = min((int) round((float) $value), $subtotal);
        $cumulativePrice = 0;
        $assigned = 0;

        return array_map(function (int $price) use ($total, $subtotal, &$cumulativePrice, &$assigned): int {
            $cumulativePrice += $price;
            $share = (int) round($total * $cumulativePrice / $subtotal) - $assigned;
            $assigned += $share;

            return $share;
        }, $prices);
    }
}
