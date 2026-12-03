<?php

namespace App\Modules\Sales\Enums;

/**
 * Inspection result of returned units (BR-RET-04).
 */
enum ReturnCondition: string
{
    /** Back to stock at the original cost. */
    case Saleable = 'saleable';

    /** Written off at once as a loss (Inventory write-offs 5100). */
    case Damaged = 'damaged';

    public function label(): string
    {
        return __('sales::returns.conditions.'.$this->value);
    }

    public function tone(): string
    {
        return $this === self::Saleable ? 'success' : 'danger';
    }
}
