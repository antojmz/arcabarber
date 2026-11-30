import { formatMoney, formatPercent } from '@/lib/money';
import type { DiscountType } from '@/types';

type Discount = {
    discount_type: DiscountType;
    discount_value: number | string;
};

/**
 * Mirror of App\Support\PromotionDiscount, used only to preview the discount
 * while filling the form. The backend always recalculates the final figures.
 *
 * A percentage is applied to each service; a fixed amount is capped at the
 * services total and shared in proportion to each price.
 */
export function distributeDiscount(
    prices: number[],
    discount: Discount | null | undefined,
): number[] {
    if (!discount) {
        return prices.map(() => 0);
    }

    const value = Number(discount.discount_value);

    if (discount.discount_type === 'percentage') {
        return prices.map((price) => Math.round((price * value) / 100));
    }

    const subtotal = prices.reduce((total, price) => total + price, 0);

    if (subtotal === 0) {
        return prices.map(() => 0);
    }

    const total = Math.min(Math.round(value), subtotal);
    let cumulativePrice = 0;
    let assigned = 0;

    return prices.map((price) => {
        cumulativePrice += price;
        const share =
            Math.round((total * cumulativePrice) / subtotal) - assigned;
        assigned += share;

        return share;
    });
}

/**
 * Short label of a discount, e.g. "20 %" or "− $2.000".
 */
export function formatDiscount(discount: Discount): string {
    return discount.discount_type === 'percentage'
        ? formatPercent(discount.discount_value)
        : `− ${formatMoney(discount.discount_value)}`;
}
