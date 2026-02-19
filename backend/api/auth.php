<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';

$db = new Database();
$conn = $db->getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'register':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        register($conn);
        break;
        
    case 'login':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        login($conn);
        break;
        
    case 'profile':
        $user = Auth::requireAuth();
        if ($method === 'GET') {
            getProfile($conn, $user['id']);
        } elseif ($method === 'PUT') {
            updateProfile($conn, $user['id']);
        } else {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        break;
        
    case 'change-password':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        $user = Auth::requireAuth();
        changePassword($conn, $user['id']);
        break;
        
    default:
        sendResponse(false, 'Invalid action', null, 400);
}

function register($conn) {
    $data = getRequestBody();
    validateRequired($data, ['name', 'email', 'password']);
    
    $name = sanitize($data['name']);
    $email = sanitize($data['email']);
    $password = $data['password'];
    $phone = isset($data['phone']) ? sanitize($data['phone']) : null;
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendResponse(false, 'Invalid email format', null, 422);
    }
    
    // Validate password length
    if (strlen($password) < 6) {
        sendResponse(false, 'Password must be at least 6 characters', null, 422);
    }
    
    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        sendResponse(false, 'Email already registered', null, 409);
    }
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert user
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $hashedPassword, $phone);
    
    if ($stmt->execute()) {
        $userId = $conn->insert_id;
        
        // Generate token
        $token = JWT::generate([
            'id' => $userId,
            'email' => $email,
            'role' => 'user'
        ]);
        
        sendResponse(true, 'Registration successful', [
            'user' => [
                'id' => $userId,
                'name' => $name,
                'email' => $email,
                'phone' => $phone
            ],
            'token' => $token
        ], 201);
    } else {
        sendResponse(false, 'Registration failed', null, 500);
    }
}

function login($conn) {
    $data = getRequestBody();
    validateRequired($data, ['email', 'password']);
    
    $email = sanitize($data['email']);
    $password = $data['password'];
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendResponse(false, 'Invalid email or password', null, 401);
    }
    
    $user = $result->fetch_assoc();
    
    if (!password_verify($password, $user['password'])) {
        sendResponse(false, 'Invalid email or password', null, 401);
    }
    
    // Generate token
    $token = JWT::generate([
        'id' => $user['id'],
        'email' => $user['email'],
        'role' => $user['role']
    ]);
    
    sendResponse(true, 'Login successful', [
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'address' => $user['address'],
            'profile_image' => $user['profile_image']
        ],
        'token' => $token
    ]);
}

function getProfile($conn, $userId) {
    $stmt = $conn->prepare("SELECT id, name, email, phone, address, profile_image, created_at FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendResponse(false, 'User not found', null, 404);
    }
    
    $user = $result->fetch_assoc();
    sendResponse(true, '', $user);
}

function updateProfile($conn, $userId) {
    $data = getRequestBody();
    
    $updates = [];
    $params = [];
    $types = '';
    
    if (isset($data['name'])) {
        $updates[] = "name = ?";
        $params[] = sanitize($data['name']);
        $types .= 's';
    }
    
    if (isset($data['phone'])) {
        $updates[] = "phone = ?";
        $params[] = sanitize($data['phone']);
        $types .= 's';
    }
    
    if (isset($data['address'])) {
        $updates[] = "address = ?";
        $params[] = sanitize($data['address']);
        $types .= 's';
    }
    
    if (empty($updates)) {
        sendResponse(false, 'No data to update', null, 400);
    }
    
    $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
    $params[] = $userId;
    $types .= 'i';
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        getProfile($conn, $userId);
    } else {
        sendResponse(false, 'Failed to update profile', null, 500);
    }
}

function changePassword($conn, $userId) {
    $data = getRequestBody();
    validateRequired($data, ['current_password', 'new_password']);
    
    $currentPassword = $data['current_password'];
    $newPassword = $data['new_password'];
    
    if (strlen($newPassword) < 6) {
        sendResponse(false, 'New password must be at least 6 characters', null, 422);
    }
    
    // Verify current password
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (!password_verify($currentPassword, $user['password'])) {
        sendResponse(false, 'Current password is incorrect', null, 401);
    }
    
    // Update password
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->bind_param("si", $hashedPassword, $userId);
    
    if ($stmt->execute()) {
        sendResponse(true, 'Password changed successfully');
    } else {
        sendResponse(false, 'Failed to change password', null, 500);
    }
}
