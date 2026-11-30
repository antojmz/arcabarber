<?php

namespace Database\Factories;

use App\Enums\DiscountType;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promotion>
 */
class PromotionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'discount_type' => DiscountType::Percentage,
            'discount_value' => 10,
            'starts_on' => null,
            'ends_on' => null,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the promotion takes the given percentage off.
     */
    public function percentage(float $value): static
    {
        return $this->state(fn (array $attributes) => [
            'discount_type' => DiscountType::Percentage,
            'discount_value' => $value,
        ]);
    }

    /**
     * Indicate that the promotion takes a fixed amount off.
     */
    public function fixed(int $value): static
    {
        return $this->state(fn (array $attributes) => [
            'discount_type' => DiscountType::Fixed,
            'discount_value' => $value,
        ]);
    }

    /**
     * Indicate that the promotion is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the promotion ended yesterday.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_on' => today()->subMonth(),
            'ends_on' => today()->subDay(),
        ]);
    }

    /**
     * Indicate that the promotion starts tomorrow.
     */
    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_on' => today()->addDay(),
            'ends_on' => today()->addMonth(),
        ]);
    }
}
