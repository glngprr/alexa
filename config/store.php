<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Store Configuration & Placeholders
    |--------------------------------------------------------------------------
    |
    | Any UI item whose value is null (or false / empty) will not render.
    | Fill these values when store policies and contact details are finalized.
    |
    */

    'shippingMinSpend' => null,   // string, e.g. 'Rp 500.000'
    'warrantyDays' => null,       // int, e.g. 365
    'dispatchHours' => null,      // int, e.g. 24
    'paymentMethods' => null,     // string, e.g. 'QRIS · Transfer · E-wallet'
    'contactEmail' => null,       // string, e.g. 'hello@alexa.id'
    'newsletterEnabled' => false, // bool, keep false until a real endpoint exists
    'helpLinks' => [],            // array of ['label' => string, 'href' => string]
];
