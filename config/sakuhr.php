<?php

return [

    'version' => '1.0.0',

    'hide_enterprise_hints' => (bool) env('SAKUHR_HIDE_ENTERPRISE_HINTS', false),

    /*
    |--------------------------------------------------------------------------
    | Blind Index Key
    |--------------------------------------------------------------------------
    |
    | Optional HMAC-SHA256 secret used for deterministic PII blind indexes
    | (such as employees.nik_hash). Consumers fall back to config('app.key')
    | when this value is unset so key changes and config caching work cleanly.
    |
    */

    'blind_index_key' => env('SAKUHR_BLIND_INDEX_KEY'),

];
