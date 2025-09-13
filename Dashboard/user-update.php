<?php
session_start();
include('connection.php');
include('includes/logging.php');

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

// Get and validate input
$userId = isset($_POST['userId']) ? intval($_POST['userId']) : 0;
$names = trim($_POST['names'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$role = trim($_POST['role'] ?? '');
$campus = isset($_POST['campus']) ? intval($_POST['campus']) : null;
$active = isset($_POST['active']) ? 1 : 0;

if ($userId <= 0 || empty($names) || empty($email)) {
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit;
}

// Get old user data for logging
$oldDataQuery = "SELECT names, email, phone, role, campus, active FROM users WHERE id = ?";
$stmt = $connection->prepare($oldDataQuery);
$stmt->bind_param('i', $userId);
$stmt->execute();
$oldData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$oldData) {
    echo json_encode(['success' => false, 'error' => 'User not found']);
    exit;
}

// Prepare update query and parameters
$updateFields = [];
$params = [];
$types = '';

if ($names !== $oldData['names']) {
    $updateFields[] = 'names = ?';
    $params[] = $names;
    $types .= 's';
}

if ($email !== $oldData['email']) {
    $updateFields[] = 'email = ?';
    $params[] = $email;
    $types .= 's';
}

if ($phone !== $oldData['phone']) {
    $updateFields[] = 'phone = ?';
    $params[] = $phone;
    $types .= 's';
}

if ($role !== $oldData['role']) {
    $updateFields[] = 'role = ?';
    $params[] = $role;
    $types .= 's';
}

if ($campus != $oldData['campus']) {
    $updateFields[] = 'campus = ?';
    $params[] = $campus;
    $types .= 'i';
}

if ($active != $oldData['active']) {
    $updateFields[] = 'active = ?';
    $params[] = $active;
    $types .= 'i';
}

// If no fields to update
if (empty($updateFields)) {
    echo json_encode(['success' => true, 'message' => 'No changes detected']);
    exit;
}

// Add user ID to params
$params[] = $userId;
$types .= 'i';

// Build and execute update query
$updateQuery = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
$stmt = $connection->prepare($updateQuery);
$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
    // Log the action
    $action = 'user_update';
    $changes = [];
    
    if ($names !== $oldData['names']) $changes[] = "name: {$oldData['names']} → $names";
    if ($email !== $oldData['email']) $changes[] = "email: {$oldData['email']} → $email";
    if ($phone !== $oldData['phone']) $changes[] = "phone: {$oldData['phone']} → $phone";
    if ($role !== $oldData['role']) $changes[] = "role: {$oldData['role']} → $role";
    if ($campus != $oldData['campus']) $changes[] = "campus: {$oldData['campus']} → $campus";
    if ($active != $oldData['active']) {
        $status = $active ? 'active' : 'inactive';
        $oldStatus = $oldData['active'] ? 'active' : 'inactive';
        $changes[] = "status: $oldStatus → $status";
    }
    
    $description = "Updated user: $names (ID: $userId). Changes: " . implode(', ', $changes);
    
    // Get reg_number for logging
    $regNumberQuery = "SELECT reg_number FROM users WHERE id = ?";
    $regStmt = $connection->prepare($regNumberQuery);
    $regStmt->bind_param('i', $userId);
    $regStmt->execute();
    $regResult = $regStmt->get_result();
    $regNumber = $regResult->num_rows > 0 ? $regResult->fetch_assoc()['reg_number'] : null;
    $regStmt->close();
    
    logAction($connection, $_SESSION['id'], $action, $regNumber, $description);
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to update user: ' . $stmt->error]);
}

$stmt->close();
$connection->close();
?>
