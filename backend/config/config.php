<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'food_delivery_db');

// JWT Secret Key
define('JWT_SECRET', 'your-secret-key-change-in-production');
define('JWT_EXPIRY', 86400 * 7); // 7 days

// API Base URL
define('API_URL', 'http://localhost/food_delivery_api/api');

// Upload directories
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('FOOD_IMAGES_DIR', UPLOAD_DIR . 'foods/');
define('USER_IMAGES_DIR', UPLOAD_DIR . 'users/');

// Create upload directories if they don't exist
if (!file_exists(FOOD_IMAGES_DIR)) {
    mkdir(FOOD_IMAGES_DIR, 0777, true);
}
if (!file_exists(USER_IMAGES_DIR)) {
    mkdir(USER_IMAGES_DIR, 0777, true);
}
