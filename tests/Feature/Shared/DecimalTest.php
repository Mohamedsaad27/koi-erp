<?php

namespace Tests\Feature\Shared;

use App\Shared\Money\Decimal;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Feature test because the rounding policy is read from application config.
 */
class DecimalTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function halfUpMoney(): array
    {
        return [
            'rounds half up' => ['1.005', '1.01'],
            'rounds down below half' => ['2.344', '2.34'],
            'negative half rounds away from zero' => ['-1.005', '-1.01'],
            'pads to two decimals' => ['7', '7.00'],
            'large value keeps precision' => ['9999999999999999.995', '10000000000000000.00'],
        ];
    }

    #[DataProvider('halfUpMoney')]
    public function test_money_rounds_half_up_to_two_decimals(string $input, string $expected): void
    {
        $this->assertSame($expected, Decimal::money($input));
    }

    public function test_cost_rounds_half_up_to_four_decimals(): void
    {
        // T06 average cost 13000 / 150 = 86.666… rounds to 86.6667
        $this->assertSame('86.6667', Decimal::cost('86.66666666'));
    }

    public function test_rounding_policy_comes_from_configuration(): void
    {
        config(['koi.money.rounding' => 'half_even']);

        $this->assertSame('1.00', Decimal::money('1.005'));
        $this->assertSame('1.02', Decimal::money('1.015'));
    }

    #[TestWith([1.5])]
    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith(['1e3'])]
    #[TestWith(['1,000.00'])]
    #[TestWith(['abc'])]
    public function test_non_decimal_input_is_rejected(mixed $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        Decimal::of($value);
    }

    public function test_is_valid_enforces_the_maximum_scale(): void
    {
        $this->assertTrue(Decimal::isValid('10.25', 2));
        $this->assertFalse(Decimal::isValid('10.255', 2));
        $this->assertFalse(Decimal::isValid(10.25, 2));
    }

    public function test_sum_is_exact(): void
    {
        $this->assertSame('0.3', (string) Decimal::sum(['0.1', '0.2']));
    }

    #[TestWith(['1250', '1,250.00'])]
    #[TestWith(['1234567.5', '1,234,567.50'])]
    #[TestWith(['-1000', '-1,000.00'])]
    #[TestWith(['999.999', '1,000.00'])]
    #[TestWith(['0', '0.00'])]
    public function test_display_groups_thousands_with_two_decimals(string $input, string $expected): void
    {
        $this->assertSame($expected, Decimal::display($input));
    }
}
