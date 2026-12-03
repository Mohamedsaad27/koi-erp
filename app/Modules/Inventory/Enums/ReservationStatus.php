<?php

namespace App\Modules\Inventory\Enums;

enum ReservationStatus: string
{
    /** Units held for the source document. */
    case Active = 'active';

    /** Units given back to free stock (order cancelled). */
    case Released = 'released';

    /** Units taken out by the dispatch of the source document. */
    case Consumed = 'consumed';
}
