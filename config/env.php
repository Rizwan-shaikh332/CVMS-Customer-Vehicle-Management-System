<?php
/**
 * Environment Configuration
 * Loads environment variables from .env file
 */

function loadEnv() {
    $envFile = __DIR__ . '/../.env';
    
    if (!file_exists($envFile)) {
        die('Error: .env file not found!');
    }
    
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue; // Skip comments
        }
        
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

// Load environment variables
loadEnv();

// Export as constants for easier access
define('DB_HOST', getenv('DB_HOST'));
define('DB_USER', getenv('DB_USER'));
define('DB_PASS', getenv('DB_PASS'));
define('DB_NAME', getenv('DB_NAME'));
define('WB_API_KEY', getenv('WB_API_KEY'));
define('WB_API_URL', getenv('WB_API_URL'));
define('APP_NAME', getenv('APP_NAME'));
define('APP_URL', getenv('APP_URL'));
define('APP_ENV', getenv('APP_ENV'));
