<?php
function logAction($connection, $userId, $action, $regNumber = null, $description = '') {
    $query = "INSERT INTO logs (user_id, action, reg_number, description) VALUES (?, ?, ?, ?)";
    $stmt = $connection->prepare($query);
    
    if (!$stmt) {
        error_log("Failed to prepare log statement: " . $connection->error);
        return false;
    }
    
    $stmt->bind_param('isss', $userId, $action, $regNumber, $description);
    $result = $stmt->execute();
    
    if (!$result) {
        error_log("Failed to log action: " . $stmt->error);
    }
    
    $stmt->close();
    return $result;
}
?>
