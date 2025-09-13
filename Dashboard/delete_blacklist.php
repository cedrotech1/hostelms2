<?php
include('connection.php');
include ('./includes/auth.php');
checkUserRole(['warefare']);

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // First, get the student's information before deleting
    $stmt = $connection->prepare("SELECT regnumber, names, reason FROM blacklist WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $student = $result->fetch_assoc();
        $regnumber = $student['regnumber'];
        $names = $student['names'];
        $reason = $student['reason'];
        
        // Now delete the blacklist entry
        $stmt = $connection->prepare("DELETE FROM blacklist WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            // Log the removal from blacklist
            $action = 'blacklist_remove';
            $description = "Removed student from blacklist: $names (Reg: $regnumber). Previous reason: $reason";
            $logStmt = $connection->prepare("INSERT INTO logs (user_id, action, reg_number, description) VALUES (?, ?, ?, ?)");
            $logStmt->bind_param("isss", $_SESSION['id'], $action, $regnumber, $description);
            $logStmt->execute();
            
            echo "<script>alert('Student removed from blacklist successfully.'); window.location.href='blacklist.php';</script>";
        } else {
            echo "<script>alert('Error removing student from blacklist. Please try again.'); window.location.href='blacklist.php';</script>";
        }
    } else {
        echo "<script>alert('Student not found in blacklist.'); window.location.href='blacklist.php';</script>";
    }
} else {
    echo "<script>alert('Invalid request. Please try again.'); window.location.href='blacklist.php';</script>";
}
?>
