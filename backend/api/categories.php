<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';

$db = new Database();
$conn = $db->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        getCategories($conn);
        break;
    case 'POST':
        Auth::requireAdmin();
        createCategory($conn);
        break;
    case 'PUT':
        Auth::requireAdmin();
        updateCategory($conn);
        break;
    case 'DELETE':
        Auth::requireAdmin();
        deleteCategory($conn);
        break;
    default:
        sendResponse(false, 'Method not allowed', null, 405);
}

function getCategories($conn) {
    $stmt = $conn->prepare("SELECT * FROM categories WHERE is_active = 1 ORDER BY name");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $categories = [];
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
    
    sendResponse(true, '', $categories);
}

function createCategory($conn) {
    $data = getRequestBody();
    validateRequired($data, ['name']);
    
    $name = sanitize($data['name']);
    $icon = isset($data['icon']) ? sanitize($data['icon']) : null;
    $image = isset($data['image']) ? sanitize($data['image']) : null;
    
    $stmt = $conn->prepare("INSERT INTO categories (name, icon, image) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $icon, $image);
    
    if ($stmt->execute()) {
        sendResponse(true, 'Category created successfully', ['id' => $conn->insert_id], 201);
    } else {
        sendResponse(false, 'Failed to create category', null, 500);
    }
}

function updateCategory($conn) {
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        sendResponse(false, 'Category ID required', null, 400);
    }
    
    $data = getRequestBody();
    $updates = [];
    $params = [];
    $types = '';
    
    if (isset($data['name'])) {
        $updates[] = "name = ?";
        $params[] = sanitize($data['name']);
        $types .= 's';
    }
    
    if (isset($data['icon'])) {
        $updates[] = "icon = ?";
        $params[] = sanitize($data['icon']);
        $types .= 's';
    }
    
    if (isset($data['image'])) {
        $updates[] = "image = ?";
        $params[] = sanitize($data['image']);
        $types .= 's';
    }
    
    if (empty($updates)) {
        sendResponse(false, 'No data to update', null, 400);
    }
    
    $sql = "UPDATE categories SET " . implode(', ', $updates) . " WHERE id = ?";
    $params[] = $id;
    $types .= 'i';
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        sendResponse(true, 'Category updated successfully');
    } else {
        sendResponse(false, 'Failed to update category', null, 500);
    }
}

function deleteCategory($conn) {
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        sendResponse(false, 'Category ID required', null, 400);
    }
    
    $stmt = $conn->prepare("UPDATE categories SET is_active = 0 WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        sendResponse(true, 'Category deleted successfully');
    } else {
        sendResponse(false, 'Failed to delete category', null, 500);
    }
}
