<?php

namespace App\Modules\Inventory\Enums;

enum LocationType: string
{
    /** KOI-owned goods physically held at a supplier. */
    case Supplier = 'supplier';

    /** Dispatched goods on the way to a customer (system location). */
    case Transit = 'transit';

    /** Returned goods awaiting inspection (system location). */
    case Returns = 'returns';

    /** A KOI-controlled place (office, own storage). */
    case Internal = 'internal';

    public function label(): string
    {
        return __('inventory::locations.types.'.$this->value);
    }

    /**
     * Types staff may create; transit and returns exist once, as seeded system locations.
     *
     * @return list<self>
     */
    public static function creatable(): array
    {
        return [self::Supplier, self::Internal];
    }
}
