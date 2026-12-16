<?php

namespace Tests\Unit;

use InvalidArgumentException;
use Modules\Core\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    #[DataProvider('amounts')]
    public function test_formats_with_indian_grouping(mixed $amount, string $expected): void
    {
        $this->assertSame($expected, Money::format($amount));
    }

    public static function amounts(): array
    {
        return [
            [0, '₹0.00'], [null, '₹0.00'], ['999.9', '₹999.90'], [1000, '₹1,000.00'], [99999.99, '₹99,999.99'],
            [100000, '₹1,00,000.00'], ['12345678.05', '₹1,23,45,678.05'], [-2500.5, '−₹2,500.50'], [0.005, '₹0.01'], [-0.001, '₹0.00'],
        ];
    }

    public function test_signed_format_marks_gains_but_not_zero(): void
    {
        $this->assertSame('+₹50.00', Money::format(50, true));
        $this->assertSame('−₹50.00', Money::format(-50, true));
        $this->assertSame('₹0.00', Money::format(0, true));
    }

    public function test_allocation_never_loses_a_paisa(): void
    {
        $this->assertSame([3334, 3333, 3333], Money::allocate(10000, [1, 1, 1]));
        $this->assertSame([1, 1, 0], Money::allocate(2, [1, 1, 1]));
        $this->assertSame(['a' => 3333, 'b' => 3333, 'c' => 3334], Money::allocate(10000, ['a' => 3333, 'b' => 3333, 'c' => 3334]));

        mt_srand(7);
        foreach (range(1, 500) as $ignored) {
            $total = mt_rand(1, 999999999);
            $weights = array_map(fn () => mt_rand(0, 10000), range(1, mt_rand(1, 25)));
            $weights[0]++;
            $parts = Money::allocate($total, $weights);

            $this->assertSame($total, array_sum($parts));
            $this->assertGreaterThanOrEqual(0, min($parts));
        }
    }

    public function test_allocation_needs_someone_to_allocate_to(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::allocate(100, [0, 0]);
    }
}
