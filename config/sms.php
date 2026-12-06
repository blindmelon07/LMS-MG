<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default SMS Driver
    |--------------------------------------------------------------------------
    |
    | Supported: "log" (writes messages to the log, for development) and
    | "unisms" (UniSMS Philippine SMS gateway, configured in services.php).
    |
    */

    'driver' => env('SMS_DRIVER', 'log'),

    'log_channel' => env('SMS_LOG_CHANNEL', env('LOG_CHANNEL', 'stack')),

    /*
    |--------------------------------------------------------------------------
    | Temporary Password Lifetime
    |--------------------------------------------------------------------------
    |
    | Number of hours an SMS-distributed temporary password stays valid.
    |
    */

    'temporary_password_hours' => (int) env('TEMPORARY_PASSWORD_HOURS', 72),

];
