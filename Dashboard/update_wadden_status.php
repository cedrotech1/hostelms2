<?php
include 'connection.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and has permission
if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get POST data
$wadden_id = isset($_POST['wadden_id']) ? intval($_POST['wadden_id']) : 0;
$status = isset($_POST['status']) ? intval($_POST['status']) : 0;

if ($wadden_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid wadden ID']);
    exit;
}

// Get current wadden data for logging
$wadden_query = "SELECT u.*, GROUP_CONCAT(h.name) as assigned_hostels 
                FROM users u 
                LEFT JOIN wadden_hostels wh ON u.id = wh.wadden_id 
                LEFT JOIN hostels h ON wh.hostel_id = h.id 
                WHERE u.id = ? AND u.role = 'wadden' 
                GROUP BY u.id";
$stmt = mysqli_prepare($connection, $wadden_query);
mysqli_stmt_bind_param($stmt, 'i', $wadden_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    echo json_encode(['success' => false, 'message' => 'Wadden not found']);
    exit;
}

$wadden = mysqli_fetch_assoc($result);
$current_status = $wadden['active'];

// Only proceed if status is actually changing
if ($current_status != $status) {
    // Update the status
    $update_query = "UPDATE users SET active = ? WHERE id = ? AND role = 'wadden'";
    $stmt = mysqli_prepare($connection, $update_query);
    mysqli_stmt_bind_param($stmt, 'ii', $status, $wadden_id);
    
    if (mysqli_stmt_execute($stmt)) {
        // Log the status change
        $action = 'wadden_status_change';
        $status_text = $status ? 'Activated' : 'Deactivated';
        $description = "$status_text wadden: {$wadden['names']} (ID: $wadden_id, Email: {$wadden['email']}). " .
                     "Previous status: " . ($current_status ? 'Active' : 'Inactive') . ". " .
                     "Assigned Hostels: " . (empty($wadden['assigned_hostels']) ? 'None' : $wadden['assigned_hostels']);
        
        $logStmt = $connection->prepare("INSERT INTO logs (user_id, action, reg_number, description) VALUES (?, ?, NULL, ?)");
        $logStmt->bind_param("iss", $_SESSION['id'], $action, $description);
        $logStmt->execute();
        
        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update status: ' . mysqli_error($connection)]);
    }
} else {
    // Status not changing, no need to update
    echo json_encode(['success' => true, 'message' => 'No change in status']);
}

// Close connection
mysqli_close($connection);
?>
