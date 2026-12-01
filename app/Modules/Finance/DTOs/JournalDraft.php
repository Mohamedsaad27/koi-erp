<?php

namespace App\Modules\Finance\DTOs;

/**
 * Posting request handed to PostJournal by the owning module. The source
 * reference, purpose and version form the idempotency key (AR-LED-03).
 */
final readonly class JournalDraft
{
    /**
     * @param  list<JournalLineDraft>  $lines
     */
    public function __construct(
        public string $sourceType,
        public int $sourceId,
        public string $purpose,
        public string $businessDate,
        public array $lines,
        public int $version = 1,
        public ?string $description = null,
    ) {}
}
