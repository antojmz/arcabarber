<?php

namespace Tests\Unit;

use App\Enums\DiscountType;
use App\Support\PromotionDiscount;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PromotionDiscountTest extends TestCase
{
    public function test_a_percentage_is_applied_to_each_service()
    {
        $discounts = PromotionDiscount::distribute([10000, 6500], DiscountType::Percentage, '15.00');

        $this->assertSame([1500, 975], $discounts);
    }

    public function test_a_fixed_amount_is_shared_in_proportion_to_each_price()
    {
        $discounts = PromotionDiscount::distribute([10000, 5000], DiscountType::Fixed, 3000);

        $this->assertSame([2000, 1000], $discounts);
    }

    public function test_a_fixed_amount_is_capped_at_the_services_total()
    {
        $discounts = PromotionDiscount::distribute([3000, 1000], DiscountType::Fixed, 10000);

        $this->assertSame([3000, 1000], $discounts);
    }

    #[DataProvider('fixedDiscounts')]
    public function test_fixed_shares_add_up_exactly_and_never_exceed_each_price(array $prices, int $value)
    {
        $discounts = PromotionDiscount::distribute($prices, DiscountType::Fixed, $value);

        $this->assertSame(min($value, array_sum($prices)), array_sum($discounts));

        foreach ($discounts as $index => $discount) {
            $this->assertGreaterThanOrEqual(0, $discount);
            $this->assertLessThanOrEqual($prices[$index], $discount);
        }
    }

    /**
     * @return array<string, array{list<int>, int}>
     */
    public static function fixedDiscounts(): array
    {
        return [
            'uneven split' => [[3333, 3333, 3334], 1000],
            'one peso among three' => [[1, 1, 1], 1],
            'free last service' => [[1, 1, 0], 1],
            'nothing to discount' => [[0, 0], 2000],
        ];
    }
}
