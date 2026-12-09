<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Translation contact
    |--------------------------------------------------------------------------
    |
    | Optional email sent to the translation service so the daily quota is
    | counted per contact instead of per server address. It is not a secret.
    |
    */

    'translation_contact' => env('TRANSLATION_CONTACT'),

    /*
    |--------------------------------------------------------------------------
    | Alerts per page
    |--------------------------------------------------------------------------
    |
    | How many alerts the product list shows on one page. Invalid values fall
    | back to 25 in the alert service.
    |
    */

    'alerts_per_page' => env('ALERTS_PER_PAGE', 25),

];
