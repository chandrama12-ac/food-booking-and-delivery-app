<?php
/**
 * Food Delivery API Router
 * 
 * Routes:
 * - /api/auth.php?action=register (POST) - Register new user
 * - /api/auth.php?action=login (POST) - User login
 * - /api/auth.php?action=profile (GET/PUT) - Get/Update profile
 * - /api/auth.php?action=change-password (POST) - Change password
 * 
 * - /api/categories.php (GET) - Get all categories
 * - /api/categories.php (POST) - Create category (Admin)
 * - /api/categories.php?id=X (PUT) - Update category (Admin)
 * - /api/categories.php?id=X (DELETE) - Delete category (Admin)
 * 
 * - /api/foods.php (GET) - Get foods (with filters)
 * - /api/foods.php?id=X (GET) - Get food details
 * - /api/foods.php?action=popular (GET) - Get popular foods
 * - /api/foods.php?action=special (GET) - Get special foods
 * - /api/foods.php (POST) - Create food (Admin)
 * - /api/foods.php?id=X (PUT) - Update food (Admin)
 * - /api/foods.php?id=X (DELETE) - Delete food (Admin)
 * 
 * - /api/restaurants.php (GET) - Get all restaurants
 * - /api/restaurants.php?id=X (GET) - Get restaurant details
 * - /api/restaurants.php (POST) - Create restaurant (Admin)
 * - /api/restaurants.php?id=X (PUT) - Update restaurant (Admin)
 * - /api/restaurants.php?id=X (DELETE) - Delete restaurant (Admin)
 * 
 * - /api/orders.php (GET) - Get user orders
 * - /api/orders.php?id=X (GET) - Get order details
 * - /api/orders.php?action=track&order_number=X (GET) - Track order
 * - /api/orders.php (POST) - Create order
 * - /api/orders.php?action=cancel&id=X (POST) - Cancel order
 * 
 * - /api/coupons.php?action=apply (POST) - Apply coupon
 * - /api/coupons.php (GET) - Get all coupons (Admin)
 * - /api/coupons.php (POST) - Create coupon (Admin)
 * - /api/coupons.php?id=X (DELETE) - Delete coupon (Admin)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$requestUri = $_SERVER['REQUEST_URI'];
$path = parse_url($requestUri, PHP_URL_PATH);

// Simple health check
if (strpos($path, '/health') !== false) {
    echo json_encode(['status' => 'ok', 'message' => 'Food Delivery API is running']);
    exit;
}

// API info
echo json_encode([
    'name' => 'Food Delivery API',
    'version' => '1.0.0',
    'endpoints' => [
        'auth' => '/api/auth.php',
        'categories' => '/api/categories.php',
        'foods' => '/api/foods.php',
        'restaurants' => '/api/restaurants.php',
        'orders' => '/api/orders.php',
        'coupons' => '/api/coupons.php'
    ],
    'documentation' => 'See API documentation in README.md'
]);
