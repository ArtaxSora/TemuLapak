<?php

return [
    'cleanup_secret' => env('CRON_SECRET'),
    'photo_storage' => env('LAPAK_PHOTO_STORAGE', 'local'),
    'supabase_url' => rtrim((string) env('SUPABASE_URL', ''), '/'),
    'supabase_key' => env('SUPABASE_SERVICE_ROLE_KEY'),
    'photo_bucket' => env('SUPABASE_STORAGE_BUCKET', 'lapak-photos'),
];
