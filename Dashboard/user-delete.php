<?php
session_start();
include('connection.php');
include('includes/logging.php');

$id = isset($_GET['userId']) ? intval($_GET['userId']) : 0;
if ($id <= 0) {
    echo "<script>window.location.href='add_user.php'</script>";
    exit;
}

// Get user info before deleting
$userQuery = "SELECT names FROM users WHERE id = ?";
$stmt = $connection->prepare($userQuery);
$stmt->bind_param('i', $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Delete the user
$updateQuery = "UPDATE users SET deleted = 'yes' WHERE id = ?";
$stmt = $connection->prepare($updateQuery);
$stmt->bind_param('i', $id);
$ok = $stmt->execute();

if ($ok) {
    // Log the action
    $action = 'user_delete';
    $description = "Deleted user: " . ($user['names'] ?? 'Unknown') . " (ID: $id)";
    logAction($connection, $_SESSION['id'] ?? 0, $action, null, $description);
    
    echo "<script>alert('User deleted successfully')</script>";
} else {
    echo "<script>alert('Error deleting user')</script>";
}

echo "<script>window.location.href='add_user.php'</script>";