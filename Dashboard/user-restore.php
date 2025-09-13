<?php
session_start();
include('connection.php');
include('includes/logging.php');
header('Content-Type: application/json');

if (!isset($_GET['userId'])) {
    echo json_encode(['success' => false, 'error' => 'User ID is required']);
    exit;
}

$userId = intval($_GET['userId']);

// First, check if the user exists and is deleted
$checkQuery = "SELECT id, names FROM users WHERE id = ? AND deleted = 'yes'";
$stmt = $connection->prepare($checkQuery);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    echo json_encode(['success' => false, 'error' => 'User not found or not deleted']);
    exit;
}

// Restore the user
$updateQuery = "UPDATE users SET deleted = 'no' WHERE id = ?";
$stmt = $connection->prepare($updateQuery);
$stmt->bind_param('i', $userId);

if ($stmt->execute()) {
    // Log the action
    $action = 'user_restore';
    $description = "Restored user: " . ($user['names'] ?? 'Unknown') . " (ID: $userId)";
    logAction($connection, $_SESSION['id'] ?? 0, $action, null, $description);
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to restore user: ' . $stmt->error]);
}

$stmt->close();
$connection->close();
?>
