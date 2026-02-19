<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';

$db = new Database();
$conn = $db->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            getRestaurantDetails($conn, $_GET['id']);
        } else {
            getRestaurants($conn);
        }
        break;
    case 'POST':
        Auth::requireAdmin();
        createRestaurant($conn);
        break;
    case 'PUT':
        Auth::requireAdmin();
        updateRestaurant($conn);
        break;
    case 'DELETE':
        Auth::requireAdmin();
        deleteRestaurant($conn);
        break;
    default:
        sendResponse(false, 'Method not allowed', null, 405);
}

function getRestaurants($conn) {
    $search = $_GET['search'] ?? null;
    $limit = $_GET['limit'] ?? 20;
    $offset = $_GET['offset'] ?? 0;
    
    $sql = "SELECT * FROM restaurants WHERE is_active = 1";
    $params = [];
    $types = '';
    
    if ($search) {
        $sql .= " AND (name LIKE ? OR cuisines LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= 'ss';
    }
    
    $sql .= " ORDER BY rating DESC, review_count DESC LIMIT ? OFFSET ?";
    $params[] = (int)$limit;
    $params[] = (int)$offset;
    $types .= 'ii';
    
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $restaurants = [];
    while ($row = $result->fetch_assoc()) {
        if ($row['cuisines']) {
            $row['cuisines'] = explode(', ', $row['cuisines']);
        }
        $restaurants[] = $row;
    }
    
    sendResponse(true, '', $restaurants);
}

function getRestaurantDetails($conn, $id) {
    $stmt = $conn->prepare("SELECT * FROM restaurants WHERE id = ? AND is_active = 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendResponse(false, 'Restaurant not found', null, 404);
    }
    
    $restaurant = $result->fetch_assoc();
    
    if ($restaurant['cuisines']) {
        $restaurant['cuisines'] = explode(', ', $restaurant['cuisines']);
    }
    
    // Get restaurant foods
    $stmt = $conn->prepare("SELECT * FROM foods WHERE restaurant_id = ? AND is_active = 1 ORDER BY is_popular DESC, rating DESC");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $foodResult = $stmt->get_result();
    
    $restaurant['foods'] = [];
    while ($food = $foodResult->fetch_assoc()) {
        $restaurant['foods'][] = $food;
    }
    
    sendResponse(true, '', $restaurant);
}

function createRestaurant($conn) {
    $data = getRequestBody();
    validateRequired($data, ['name', 'address']);
    
    $name = sanitize($data['name']);
    $address = sanitize($data['address']);
    $phone = isset($data['phone']) ? sanitize($data['phone']) : null;
    $email = isset($data['email']) ? sanitize($data['email']) : null;
    $deliveryTime = isset($data['delivery_time']) ? sanitize($data['delivery_time']) : '20-30 min';
    $deliveryFee = isset($data['delivery_fee']) ? (float)$data['delivery_fee'] : 0;
    $cuisines = isset($data['cuisines']) ? sanitize($data['cuisines']) : null;
    
    $stmt = $conn->prepare("INSERT INTO restaurants (name, address, phone, email, delivery_time, delivery_fee, cuisines) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssds", $name, $address, $phone, $email, $deliveryTime, $deliveryFee, $cuisines);
    
    if ($stmt->execute()) {
        sendResponse(true, 'Restaurant created successfully', ['id' => $conn->insert_id], 201);
    } else {
        sendResponse(false, 'Failed to create restaurant', null, 500);
    }
}

function updateRestaurant($conn) {
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        sendResponse(false, 'Restaurant ID required', null, 400);
    }
    
    $data = getRequestBody();
    $updates = [];
    $params = [];
    $types = '';
    
    $stringFields = ['name', 'address', 'phone', 'email', 'delivery_time', 'cuisines', 'image'];
    foreach ($stringFields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = sanitize($data[$field]);
            $types .= 's';
        }
    }
    
    $numericFields = ['delivery_fee', 'is_open'];
    foreach ($numericFields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = $data[$field];
            $types .= $field === 'delivery_fee' ? 'd' : 'i';
        }
    }
    
    if (empty($updates)) {
        sendResponse(false, 'No data to update', null, 400);
    }
    
    $sql = "UPDATE restaurants SET " . implode(', ', $updates) . " WHERE id = ?";
    $params[] = $id;
    $types .= 'i';
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        sendResponse(true, 'Restaurant updated successfully');
    } else {
        sendResponse(false, 'Failed to update restaurant', null, 500);
    }
}

function deleteRestaurant($conn) {
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        sendResponse(false, 'Restaurant ID required', null, 400);
    }
    
    $stmt = $conn->prepare("UPDATE restaurants SET is_active = 0 WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        sendResponse(true, 'Restaurant deleted successfully');
    } else {
        sendResponse(false, 'Failed to delete restaurant', null, 500);
    }
}
