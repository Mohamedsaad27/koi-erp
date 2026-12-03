<?php

/*
| KOI ERP business configuration. Values here are proposed defaults until the
| owner and accountant approve them (docs/DECISIONS.md).
*/

return [

    'money' => [
        // Functional currency (EGP only in v1).
        'currency' => 'EGP',

        // Proposed default (ACCOUNTING_RULES.md AR-VAL-14), pending accountant approval.
        // One of: half_up, half_even, half_down.
        'rounding' => env('KOI_MONEY_ROUNDING', 'half_up'),
    ],

    // Contact details printed in the footer of printed documents.
    'contact' => [
        'whatsapp' => '+201043123151',
        'website' => 'koi-cosmetics.com',
    ],

];
