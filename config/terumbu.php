<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo mode
    |--------------------------------------------------------------------------
    |
    | Turns on the "Coba demo" panel with demo logins and tracker codes on
    | the landing and login pages (PUB-006), and the demo reset command
    | (F15). Off everywhere except the judging deployment.
    |
    */

    'demo' => (bool) env('DEMO_MODE', false),

    'demo_password' => env('DEMO_PASSWORD', 'demo-terumbu-2027'),

];
