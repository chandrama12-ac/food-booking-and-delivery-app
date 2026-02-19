<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';

$db = new Database();
$conn = $db->getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        if ($action === 'popular') {
            getPopularFoods($conn);
        } elseif ($action === 'special') {
            getSpecialFoods($conn);
        } elseif (isset($_GET['id'])) {
            getFoodDetails($conn, $_GET['id']);
        } else {
            getFoods($conn);
        }
        break;
    case 'POST':
        Auth::requireAdmin();
        createFood($conn);
        break;
    case 'PUT':
        Auth::requireAdmin();
        updateFood($conn);
        break;
    case 'DELETE':
        Auth::requireAdmin();
        deleteFood($conn);
        break;
    default:
        sendResponse(false, 'Method not allowed', null, 405);
}

function getFoods($conn) {
    $categoryId = $_GET['category_id'] ?? null;
    $search = $_GET['search'] ?? null;
    $limit = $_GET['limit'] ?? 50;
    $offset = $_GET['offset'] ?? 0;
    
    $sql = "SELECT f.*, c.name as category_name, r.name as restaurant_name 
            FROM foods f 
            LEFT JOIN categories c ON f.category_id = c.id 
            LEFT JOIN restaurants r ON f.restaurant_id = r.id 
            WHERE f.is_active = 1";
    $params = [];
    $types = '';
    
    if ($categoryId) {
        $sql .= " AND f.category_id = ?";
        $params[] = $categoryId;
        $types .= 'i';
    }
    
    if ($search) {
        $sql .= " AND (f.name LIKE ? OR f.description LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= 'ss';
    }
    
    $sql .= " ORDER BY f.rating DESC, f.review_count DESC LIMIT ? OFFSET ?";
    $params[] = (int)$limit;
    $params[] = (int)$offset;
    $types .= 'ii';
    
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $foods = [];
    while ($row = $result->fetch_assoc()) {
        $row['add_ons'] = getAddOns($conn, $row['id']);
        $foods[] = $row;
    }
    
    sendResponse(true, '', $foods);
}

function getFoodDetails($conn, $id) {
    $stmt = $conn->prepare("SELECT f.*, c.name as category_name, r.name as restaurant_name 
                            FROM foods f 
                            LEFT JOIN categories c ON f.category_id = c.id 
                            LEFT JOIN restaurants r ON f.restaurant_id = r.id 
                            WHERE f.id = ? AND f.is_active = 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendResponse(false, 'Food not found', null, 404);
    }
    
    $food = $result->fetch_assoc();
    $food['add_ons'] = getAddOns($conn, $id);
    
    sendResponse(true, '', $food);
}

function getPopularFoods($conn) {
    $stmt = $conn->prepare("SELECT f.*, c.name as category_name, r.name as restaurant_name 
                            FROM foods f 
                            LEFT JOIN categories c ON f.category_id = c.id 
                            LEFT JOIN restaurants r ON f.restaurant_id = r.id 
                            WHERE f.is_active = 1 AND f.is_popular = 1 
                            ORDER BY f.rating DESC 
                            LIMIT 10");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $foods = [];
    while ($row = $result->fetch_assoc()) {
        $row['add_ons'] = getAddOns($conn, $row['id']);
        $foods[] = $row;
    }
    
    sendResponse(true, '', $foods);
}

function getSpecialFoods($conn) {
    $stmt = $conn->prepare("SELECT f.*, c.name as category_name, r.name as restaurant_name 
                            FROM foods f 
                            LEFT JOIN categories c ON f.category_id = c.id 
                            LEFT JOIN restaurants r ON f.restaurant_id = r.id 
                            WHERE f.is_active = 1 AND f.is_special = 1 
                            ORDER BY f.rating DESC 
                            LIMIT 10");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $foods = [];
    while ($row = $result->fetch_assoc()) {
        $row['add_ons'] = getAddOns($conn, $row['id']);
        $foods[] = $row;
    }
    
    sendResponse(true, '', $foods);
}

function getAddOns($conn, $foodId) {
    $stmt = $conn->prepare("SELECT id, name, price FROM add_ons WHERE food_id = ? AND is_active = 1");
    $stmt->bind_param("i", $foodId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $addOns = [];
    while ($row = $result->fetch_assoc()) {
        $addOns[] = $row;
    }
    
    return $addOns;
}

function createFood($conn) {
    $data = getRequestBody();
    validateRequired($data, ['name', 'price', 'category_id']);
    
    $name = sanitize($data['name']);
    $description = isset($data['description']) ? sanitize($data['description']) : '';
    $price = (float)$data['price'];
    $discountPrice = isset($data['discount_price']) ? (float)$data['discount_price'] : null;
    $categoryId = (int)$data['category_id'];
    $restaurantId = isset($data['restaurant_id']) ? (int)$data['restaurant_id'] : null;
    $isPopular = isset($data['is_popular']) ? (int)$data['is_popular'] : 0;
    $isSpecial = isset($data['is_special']) ? (int)$data['is_special'] : 0;
    
    $stmt = $conn->prepare("INSERT INTO foods (name, description, price, discount_price, category_id, restaurant_id, is_popular, is_special) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssddiii", $name, $description, $price, $discountPrice, $categoryId, $restaurantId, $isPopular, $isSpecial);
    
    if ($stmt->execute()) {
        $foodId = $conn->insert_id;
        
        // Add add-ons if provided
        if (isset($data['add_ons']) && is_array($data['add_ons'])) {
            foreach ($data['add_ons'] as $addOn) {
                $addOnName = sanitize($addOn['name']);
                $addOnPrice = (float)$addOn['price'];
                
                $addOnStmt = $conn->prepare("INSERT INTO add_ons (food_id, name, price) VALUES (?, ?, ?)");
                $addOnStmt->bind_param("isd", $foodId, $addOnName, $addOnPrice);
                $addOnStmt->execute();
            }
        }
        
        sendResponse(true, 'Food created successfully', ['id' => $foodId], 201);
    } else {
        sendResponse(false, 'Failed to create food', null, 500);
    }
}

function updateFood($conn) {
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        sendResponse(false, 'Food ID required', null, 400);
    }
    
    $data = getRequestBody();
    $updates = [];
    $params = [];
    $types = '';
    
    $fields = ['name', 'description', 'image'];
    foreach ($fields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = sanitize($data[$field]);
            $types .= 's';
        }
    }
    
    $numericFields = ['price', 'discount_price', 'category_id', 'restaurant_id', 'is_popular', 'is_special'];
    foreach ($numericFields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = $data[$field];
            $types .= strpos($field, 'price') !== false ? 'd' : 'i';
        }
    }
    
    if (empty($updates)) {
        sendResponse(false, 'No data to update', null, 400);
    }
    
    $sql = "UPDATE foods SET " . implode(', ', $updates) . " WHERE id = ?";
    $params[] = $id;
    $types .= 'i';
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        sendResponse(true, 'Food updated successfully');
    } else {
        sendResponse(false, 'Failed to update food', null, 500);
    }
}

function deleteFood($conn) {
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        sendResponse(false, 'Food ID required', null, 400);
    }
    
    $stmt = $conn->prepare("UPDATE foods SET is_active = 0 WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        sendResponse(true, 'Food deleted successfully');
    } else {
        sendResponse(false, 'Failed to delete food', null, 500);
    }
}
