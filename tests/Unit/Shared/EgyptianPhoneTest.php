<?php

namespace Tests\Unit\Shared;

use App\Shared\Support\EgyptianPhone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EgyptianPhoneTest extends TestCase
{
    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function phones(): array
    {
        return [
            'local' => ['01001234567', '01001234567'],
            'plus twenty with spaces' => ['+20 100 123 4567', '01001234567'],
            'double zero prefix' => ['00201151234567', '01151234567'],
            'twenty without plus' => ['201201234567', '01201234567'],
            'dashes and parentheses' => ['(015) 5123-4567', '01551234567'],
            'arabic-indic digits' => ['٠١٠٠١٢٣٤٥٦٧', '01001234567'],
            'landline' => ['0223456789', null],
            'unknown mobile prefix' => ['01301234567', null],
            'too short' => ['0100123456', null],
            'letters' => ['abc', null],
            'null' => [null, null],
        ];
    }

    #[DataProvider('phones')]
    public function test_normalize(?string $input, ?string $expected): void
    {
        $this->assertSame($expected, EgyptianPhone::normalize($input));
    }
}
