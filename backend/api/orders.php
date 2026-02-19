<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';

$db = new Database();
$conn = $db->getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

$user = Auth::requireAuth();

switch ($method) {
    case 'GET':
        if ($action === 'track' && isset($_GET['order_number'])) {
            trackOrder($conn, $_GET['order_number'], $user['id']);
        } elseif (isset($_GET['id'])) {
            getOrderDetails($conn, $_GET['id'], $user['id']);
        } else {
            getOrders($conn, $user['id']);
        }
        break;
    case 'POST':
        if ($action === 'cancel') {
            cancelOrder($conn, $user['id']);
        } else {
            createOrder($conn, $user['id']);
        }
        break;
    default:
        sendResponse(false, 'Method not allowed', null, 405);
}

function getOrders($conn, $userId) {
    $stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $row['items'] = getOrderItems($conn, $row['id']);
        $orders[] = $row;
    }
    
    sendResponse(true, '', $orders);
}

function getOrderDetails($conn, $orderId, $userId) {
    $stmt = $conn->prepare("SELECT o.*, dp.name as delivery_person_name, dp.phone as delivery_person_phone, dp.rating as delivery_person_rating 
                            FROM orders o 
                            LEFT JOIN delivery_persons dp ON o.delivery_person_id = dp.id 
                            WHERE o.id = ? AND o.user_id = ?");
    $stmt->bind_param("ii", $orderId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendResponse(false, 'Order not found', null, 404);
    }
    
    $order = $result->fetch_assoc();
    $order['items'] = getOrderItems($conn, $orderId);
    
    if ($order['delivery_person_name']) {
        $order['delivery_person'] = [
            'id' => $order['delivery_person_id'],
            'name' => $order['delivery_person_name'],
            'phone' => $order['delivery_person_phone'],
            'rating' => $order['delivery_person_rating']
        ];
    }
    
    unset($order['delivery_person_name'], $order['delivery_person_phone'], $order['delivery_person_rating']);
    
    sendResponse(true, '', $order);
}

function trackOrder($conn, $orderNumber, $userId) {
    $stmt = $conn->prepare("SELECT o.*, dp.name as delivery_person_name, dp.phone as delivery_person_phone, dp.rating as delivery_person_rating 
                            FROM orders o 
                            LEFT JOIN delivery_persons dp ON o.delivery_person_id = dp.id 
                            WHERE o.order_number = ? AND o.user_id = ?");
    $stmt->bind_param("si", $orderNumber, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendResponse(false, 'Order not found', null, 404);
    }
    
    $order = $result->fetch_assoc();
    $order['items'] = getOrderItems($conn, $order['id']);
    
    if ($order['delivery_person_name']) {
        $order['delivery_person'] = [
            'id' => $order['delivery_person_id'],
            'name' => $order['delivery_person_name'],
            'phone' => $order['delivery_person_phone'],
            'rating' => $order['delivery_person_rating']
        ];
    }
    
    unset($order['delivery_person_name'], $order['delivery_person_phone'], $order['delivery_person_rating']);
    
    sendResponse(true, '', $order);
}

function getOrderItems($conn, $orderId) {
    $stmt = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->bind_param("i", $orderId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $items = [];
    while ($row = $result->fetch_assoc()) {
        if ($row['add_ons_json']) {
            $row['selected_add_ons'] = json_decode($row['add_ons_json'], true);
        }
        unset($row['add_ons_json']);
        $items[] = $row;
    }
    
    return $items;
}

function createOrder($conn, $userId) {
    $data = getRequestBody();
    validateRequired($data, ['items', 'delivery_address', 'payment_method']);
    
    $items = $data['items'];
    $deliveryAddress = sanitize($data['delivery_address']);
    $paymentMethod = sanitize($data['payment_method']);
    $couponCode = isset($data['coupon_code']) ? sanitize($data['coupon_code']) : null;
    
    if (empty($items)) {
        sendResponse(false, 'Cart is empty', null, 400);
    }
    
    // Calculate totals
    $subtotal = 0;
    $orderItems = [];
    
    foreach ($items as $item) {
        $foodId = (int)$item['food_id'];
        $quantity = (int)$item['quantity'];
        $addOns = $item['add_ons'] ?? [];
        $specialInstructions = isset($item['special_instructions']) ? sanitize($item['special_instructions']) : null;
        
        // Get food details
        $stmt = $conn->prepare("SELECT id, name, price, discount_price FROM foods WHERE id = ? AND is_active = 1");
        $stmt->bind_param("i", $foodId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(false, "Food item not found: $foodId", null, 404);
        }
        
        $food = $result->fetch_assoc();
        $foodPrice = $food['discount_price'] ?? $food['price'];
        
        // Calculate add-ons total
        $addOnsTotal = 0;
        $addOnsData = [];
        
        if (!empty($addOns)) {
            $placeholders = str_repeat('?,', count($addOns) - 1) . '?';
            $stmt = $conn->prepare("SELECT id, name, price FROM add_ons WHERE id IN ($placeholders) AND food_id = ?");
            $types = str_repeat('i', count($addOns)) . 'i';
            $params = array_merge($addOns, [$foodId]);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $addOnResult = $stmt->get_result();
            
            while ($addOn = $addOnResult->fetch_assoc()) {
                $addOnsTotal += $addOn['price'];
                $addOnsData[] = $addOn;
            }
        }
        
        $itemTotal = ($foodPrice + $addOnsTotal) * $quantity;
        $subtotal += $itemTotal;
        
        $orderItems[] = [
            'food_id' => $foodId,
            'food_name' => $food['name'],
            'food_price' => $foodPrice,
            'quantity' => $quantity,
            'add_ons_json' => json_encode($addOnsData),
            'special_instructions' => $specialInstructions,
            'item_total' => $itemTotal
        ];
    }
    
    // Calculate delivery fee
    $deliveryFee = $subtotal > 500 ? 0 : 40;
    
    // Apply coupon if provided
    $discount = 0;
    if ($couponCode) {
        $couponDiscount = applyCouponDiscount($conn, $couponCode, $subtotal);
        if ($couponDiscount !== false) {
            $discount = $couponDiscount;
        }
    }
    
    $total = $subtotal + $deliveryFee - $discount;
    
    // Generate order number
    $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));
    
    // Create order
    $stmt = $conn->prepare("INSERT INTO orders (order_number, user_id, subtotal, delivery_fee, discount, total, delivery_address, payment_method, coupon_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("siddddsss", $orderNumber, $userId, $subtotal, $deliveryFee, $discount, $total, $deliveryAddress, $paymentMethod, $couponCode);
    
    if (!$stmt->execute()) {
        sendResponse(false, 'Failed to create order', null, 500);
    }
    
    $orderId = $conn->insert_id;
    
    // Insert order items
    foreach ($orderItems as $item) {
        $stmt = $conn->prepare("INSERT INTO order_items (order_id, food_id, food_name, food_price, quantity, add_ons_json, special_instructions, item_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisdissd", $orderId, $item['food_id'], $item['food_name'], $item['food_price'], $item['quantity'], $item['add_ons_json'], $item['special_instructions'], $item['item_total']);
        $stmt->execute();
    }
    
    // Update coupon usage
    if ($couponCode && $discount > 0) {
        $conn->query("UPDATE coupons SET used_count = used_count + 1 WHERE code = '$couponCode'");
    }
    
    // Get created order
    getOrderDetails($conn, $orderId, $userId);
}

function applyCouponDiscount($conn, $code, $subtotal) {
    $stmt = $conn->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (start_date IS NULL OR start_date <= CURDATE()) AND (end_date IS NULL OR end_date >= CURDATE())");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return false;
    }
    
    $coupon = $result->fetch_assoc();
    
    // Check minimum order amount
    if ($subtotal < $coupon['min_order_amount']) {
        return false;
    }
    
    // Check usage limit
    if ($coupon['usage_limit'] && $coupon['used_count'] >= $coupon['usage_limit']) {
        return false;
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
    
    return $discount;
}

function cancelOrder($conn, $userId) {
    $orderId = $_GET['id'] ?? null;
    
    if (!$orderId) {
        sendResponse(false, 'Order ID required', null, 400);
    }
    
    // Check if order belongs to user and can be cancelled
    $stmt = $conn->prepare("SELECT status FROM orders WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $orderId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendResponse(false, 'Order not found', null, 404);
    }
    
    $order = $result->fetch_assoc();
    
    if (!in_array($order['status'], ['pending', 'confirmed'])) {
        sendResponse(false, 'Order cannot be cancelled at this stage', null, 400);
    }
    
    // Cancel order
    $stmt = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
    $stmt->bind_param("i", $orderId);
    
    if ($stmt->execute()) {
        sendResponse(true, 'Order cancelled successfully');
    } else {
        sendResponse(false, 'Failed to cancel order', null, 500);
    }
}
