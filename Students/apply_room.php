<?php
session_start();
include("connection.php");

// Enable error logging
ini_set('log_errors', 1);
ini_set('error_log', '/var/log/php_errors.log');

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to apply for a room', 'timestamp' => time()]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['room_id']) && isset($_POST['hostel_id']) && isset($_POST['timestamp'])) {
    $room_id = (int)$_POST['room_id'];
    $hostel_id = (int)$_POST['hostel_id'];
    $student_id = $_SESSION['student_id'];
    $student_regnumber = $_SESSION['student_regnumber'];
    $timestamp = (int)$_POST['timestamp'];

    // Validate timestamp
    $current_time = time();
    if ($current_time - $timestamp > 300) { // 5-minute threshold
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Room information is outdated. Please refresh and try again.',
            'timestamp' => $current_time
        ]);
        exit();
    }

    // Start transaction
    $connection->begin_transaction();

    try {
        // Check if student already has an application (lock table)
        $check_query = "SELECT id FROM applications WHERE regnumber = ? AND status != 'rejected' FOR UPDATE";
        $check_stmt = $connection->prepare($check_query);
        if (!$check_stmt) {
            throw new Exception("Failed to prepare application check query.");
        }
        $check_stmt->bind_param("s", $student_regnumber);
        $check_stmt->execute();
        $existing_application = $check_stmt->get_result();

        if ($existing_application->num_rows > 0) {
            throw new Exception("You already have a pending or approved application.");
        }

        // Check room availability and lock the room
        $room_query = "SELECT r.remain, r.number_of_beds, 
                       (SELECT COUNT(*) FROM applications a WHERE a.room_id = r.id AND a.status = 'pending' AND a.created_at > DATE_SUB(NOW(), INTERVAL 48 HOUR)) as current_applications
                       FROM rooms r 
                       JOIN hostels h ON r.hostel_id = h.id 
                       WHERE r.id = ? AND r.hostel_id = ? AND r.remain > 0 AND r.status = 'published'
                       FOR UPDATE";
        $room_stmt = $connection->prepare($room_query);
        if (!$room_stmt) {
            throw new Exception("Failed to prepare room query.");
        }
        $room_stmt->bind_param("ii", $room_id, $hostel_id);
        $room_stmt->execute();
        $room = $room_stmt->get_result()->fetch_assoc();

        if (!$room) {
            throw new Exception("Room is no longer available or invalid hostel.");
        }

        // Double-check availability
        if ($room['remain'] <= 0 || $room['current_applications'] >= $room['number_of_beds']) {
            throw new Exception("Room has reached maximum capacity.");
        }

        // Insert application
        $current_time = date('Y-m-d H:i:s');
        $insert_query = "INSERT INTO applications (regnumber, room_id, status, created_at, updated_at) 
                         VALUES (?, ?, 'pending', ?, ?)";
        $insert_stmt = $connection->prepare($insert_query);
        if (!$insert_stmt) {
            throw new Exception("Failed to prepare application insert query.");
        }
        $insert_stmt->bind_param("siss", $student_regnumber, $room_id, $current_time, $current_time);
        $insert_stmt->execute();

        // Update room availability
        $update_query = "UPDATE rooms SET remain = remain - 1 WHERE id = ? AND remain > 0";
        $update_stmt = $connection->prepare($update_query);
        if (!$update_stmt) {
            throw new Exception("Failed to prepare room update query.");
        }
        $update_stmt->bind_param("i", $room_id);
        $update_stmt->execute();

        if ($update_stmt->affected_rows === 0) {
            throw new Exception("Room is no longer available.");
        }

        // Commit transaction
        $connection->commit();

        // Return JSON response
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Application submitted successfully! Please upload your bank receipt to complete your application.',
            'room_id' => $room_id,
            'timestamp' => time()
        ]);

    } catch (Exception $e) {
        // Rollback transaction on error
        $connection->rollback();
        error_log("Application error for student $student_regnumber, room $room_id: " . $e->getMessage());

        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'timestamp' => time()
        ]);
    } finally {
        // Close statements
        if (isset($check_stmt)) $check_stmt->close();
        if (isset($room_stmt)) $room_stmt->close();
        if (isset($insert_stmt)) $insert_stmt->close();
        if (isset($update_stmt)) $update_stmt->close();
    }
} else {
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method or missing parameters',
        'timestamp' => time()
    ]);
}
exit();
?>