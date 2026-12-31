<?php
// Copy this file to config.php ON THE SERVER ONLY and fill real values.
// Never commit config.php with real credentials.
return [
    'db_host' => 'localhost',
    'db_name' => 'CHANGE_ME_DB_NAME',
    'db_user' => 'CHANGE_ME_DB_USER',
    'db_pass' => 'CHANGE_ME_DB_PASSWORD',
    // Random long string used to hash IPs (privacy). Generate on server.
    'ip_salt' => 'CHANGE_ME_LONG_RANDOM_STRING',
];
