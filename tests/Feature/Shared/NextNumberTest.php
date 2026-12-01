<?php

namespace Tests\Feature\Shared;

use App\Shared\Numbering\NextNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class NextNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_are_sequential_per_key(): void
    {
        $numbers = DB::transaction(fn () => [
            app(NextNumber::class)->handle('journal_entry:2026', 'JE-2026-'),
            app(NextNumber::class)->handle('journal_entry:2026', 'JE-2026-'),
            app(NextNumber::class)->handle('journal_entry:2027', 'JE-2027-'),
            app(NextNumber::class)->handle('sku', 'KOI-'),
        ]);

        $this->assertSame(['JE-2026-000001', 'JE-2026-000002', 'JE-2027-000001', 'KOI-000001'], $numbers);
    }

    public function test_a_rolled_back_transaction_leaves_no_gap(): void
    {
        try {
            DB::transaction(function () {
                app(NextNumber::class)->handle('journal_entry:2026', 'JE-2026-');

                throw new RuntimeException('Business operation failed.');
            });
        } catch (RuntimeException) {
            // Expected: the operation rolled back.
        }

        $number = DB::transaction(fn () => app(NextNumber::class)->handle('journal_entry:2026', 'JE-2026-'));

        $this->assertSame('JE-2026-000001', $number);
    }
}
