<?php

namespace App\Shared\Enums;

/**
 * Master-data lifecycle: records are archived, never deleted.
 */
enum RecordStatus: string
{
    case Active = 'active';
    case Archived = 'archived';

    public function label(): string
    {
        return __('ui.record_statuses.'.$this->value);
    }
}
