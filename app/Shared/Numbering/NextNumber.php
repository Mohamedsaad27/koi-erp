<?php

namespace App\Shared\Numbering;

use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Gap-free document numbers from the `number_sequences` table.
 *
 * The counter row is locked FOR UPDATE inside the caller's transaction, so a
 * rolled-back operation releases its number and concurrent callers queue on
 * the lock. Callers choose the key and prefix (e.g. key "journal_entry:2026",
 * prefix "JE-2026-"), which keeps Shared free of feature knowledge.
 */
class NextNumber
{
    public function handle(string $key, string $prefix, int $padLength = 6): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('NextNumber must run inside the business transaction.');
        }

        // Lock first: an insert that hits the duplicate key would take a shared lock,
        // and two callers upgrading shared locks deadlock. Insert only for a new key.
        $current = $this->lockedValue($key);

        if ($current === null) {
            DB::table('number_sequences')->insertOrIgnore([
                'key' => $key,
                'next_value' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $current = (int) $this->lockedValue($key);
        }

        DB::table('number_sequences')
            ->where('key', $key)
            ->update(['next_value' => $current + 1, 'updated_at' => now()]);

        return $prefix.str_pad((string) $current, $padLength, '0', STR_PAD_LEFT);
    }

    private function lockedValue(string $key): ?int
    {
        $value = DB::table('number_sequences')->where('key', $key)->lockForUpdate()->value('next_value');

        return $value === null ? null : (int) $value;
    }
}
