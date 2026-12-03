<?php

namespace App\Modules\Sales\Enums;

enum SalesChannel: string
{
    /** Pharmacy cash sale (Phase 4A). */
    case Wholesale = 'wholesale';

    /** Website COD order, entered manually by staff in Phase 4 (imports in Phase 7). */
    case Website = 'website';

    public function label(): string
    {
        return __('sales::wholesale.channels.'.$this->value);
    }
}
