<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';

$db = new Database();
$conn = $db->getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'POST':
        if ($action === 'apply') {
            $user = Auth::requireAuth();
            applyCoupon($conn);
        } else {
            Auth::requireAdmin();
            createCoupon($conn);
        }
        break;
    case 'GET':
        Auth::requireAdmin();
        getCoupons($conn);
        break;
    case 'DELETE':
        Auth::requireAdmin();
        deleteCoupon($conn);
        break;
    default:
        sendResponse(false, 'Method not allowed', null, 405);
}

function applyCoupon($conn) {
    $data = getRequestBody();
    validateRequired($data, ['code']);
    
    $code = sanitize($data['code']);
    $subtotal = isset($data['subtotal']) ? (float)$data['subtotal'] : 0;
    
    $stmt = $conn->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (start_date IS NULL OR start_date <= CURDATE()) AND (end_date IS NULL OR end_date >= CURDATE())");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendResponse(false, 'Invalid or expired coupon code', null, 404);
    }
    
    $coupon = $result->fetch_assoc();
    
    // Check minimum order amount
    if ($subtotal < $coupon['min_order_amount']) {
        sendResponse(false, "Minimum order amount is \${$coupon['min_order_amount']}", null, 400);
    }
    
    // Check usage limit
    if ($coupon['usage_limit'] && $coupon['used_count'] >= $coupon['usage_limit']) {
        sendResponse(false, 'Coupon usage limit reached', null, 400);
    }
    
    // Calculate discount
    if ($coupon['discount_type'] === 'percentage') {
        $discount = $subtotal * ($coupon['discount_value'] / 100);
        if ($coupon['max_discount'] && $discount > $coupon['max_discount']) {
            $discount = $coupon['max_discount'];
        }
    } else {
        $discount = $coupon['discount_value'];
    }
    
    sendResponse(true, 'Coupon applied successfully', [
        'code' => $coupon['code'],
        'discount' => $discount,
        'discount_type' => $coupon['discount_type'],
        'discount_value' => $coupon['discount_value']
    ]);
}

function getCoupons($conn) {
    $stmt = $conn->prepare("SELECT * FROM coupons ORDER BY created_at DESC");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $coupons = [];
    while ($row = $result->fetch_assoc()) {
        $coupons[] = $row;
    }
    
    sendResponse(true, '', $coupons);
}

function createCoupon($conn) {
    $data = getRequestBody();
    validateRequired($data, ['code', 'discount_type', 'discount_value']);
    
    $code = strtoupper(sanitize($data['code']));
    $discountType = sanitize($data['discount_type']);
    $discountValue = (float)$data['discount_value'];
    $minOrderAmount = isset($data['min_order_amount']) ? (float)$data['min_order_amount'] : 0;
    $maxDiscount = isset($data['max_discount']) ? (float)$data['max_discount'] : null;
    $usageLimit = isset($data['usage_limit']) ? (int)$data['usage_limit'] : null;
    $startDate = isset($data['start_date']) ? $data['start_date'] : null;
    $endDate = isset($data['end_date']) ? $data['end_date'] : null;
    
    // Check if code exists
    $stmt = $conn->prepare("SELECT id FROM coupons WHERE code = ?");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        sendResponse(false, 'Coupon code already exists', null, 409);
    }
    
    $stmt = $conn->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount, usage_limit, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssddiss", $code, $discountType, $discountValue, $minOrderAmount, $maxDiscount, $usageLimit, $startDate, $endDate);
    
    if ($stmt->execute()) {
        sendResponse(true, 'Coupon created successfully', ['id' => $conn->insert_id], 201);
    } else {
        sendResponse(false, 'Failed to create coupon', null, 500);
    }
}

function deleteCoupon($conn) {
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        sendResponse(false, 'Coupon ID required', null, 400);
    }
    
    $stmt = $conn->prepare("UPDATE coupons SET is_active = 0 WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        sendResponse(true, 'Coupon deleted successfully');
    } else {
        sendResponse(false, 'Failed to delete coupon', null, 500);
    }
}
