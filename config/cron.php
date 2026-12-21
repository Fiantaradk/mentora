<?php

return [
    'auto_cleanup_token' => env('CRON_AUTO_CLEANUP_TOKEN', env('AWS_CRON_SECRET', 'kpta_cron_cleanup_secret_key_2026')),
];
