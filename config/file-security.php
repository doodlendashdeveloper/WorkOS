<?php

return [
    // Base64-encoded 32-byte AES-256 key. Generate: php artisan tinker --execute="echo base64_encode(random_bytes(32));"
    'master_key' => env('FILE_ENCRYPTION_KEY'),
    'key_id' => env('FILE_ENCRYPTION_KEY_ID', 'k1'),
    'disk' => 'secure-files',
    'vault_ttl_minutes' => env('FILE_VAULT_TTL', 15),
    'vault_max_attempts' => 5,
    'vault_lockout_minutes' => 5,
];
