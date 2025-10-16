<?php
// Database configuration
define('DB_HOST', 'db');
define('DB_PORT', '5432'); 
define('DB_NAME', 'nimonspedia');
define('DB_USER', 'nimon');
define('DB_PASS', 'nimon123');

// App configuration
define('APP_NAME', 'Nimonspedia');
define('SESSION_TIMEOUT', 3600); // 1 hour

// Error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Timezone
date_default_timezone_set('Asia/Jakarta');
