<?php
include('connection.php');

header('Content-Type: application/json');
$rejected_by = $_SESSION['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle waiting list deletion
    if (isset($_POST['action']) && $_POST['action'] === 'delete_waiting' && isset($_POST['regnumber']) && isset($_POST['hostel_id'])) {
        $regnumber = mysqli_real_escape_string($connection, $_POST['regnumber']);
        $hostel_id = (int)$_POST['hostel_id'];
        
        mysqli_begin_transaction($connection);
        
        try {           
            // Delete from waiting list
            $query = "DELETE FROM waiting_list WHERE regnumber = ? AND hostel_id = ?";
            $stmt = mysqli_prepare($connection, $query);
            
            if (!$stmt) {
                throw new Exception('Failed to prepare delete query: ' . mysqli_error($connection));
            }
            
            mysqli_stmt_bind_param($stmt, 'si', $regnumber, $hostel_id);
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to delete from waiting list: ' . mysqli_stmt_error($stmt));
            }
            
            // Log the delete_waiting action
            $log_query = "INSERT INTO logs (user_id, action, reg_number, description, created_at) VALUES (?, ?, ?, ?, NOW())";
            $log_stmt = mysqli_prepare($connection, $log_query);
            if (!$log_stmt) {
                throw new Exception('Failed to prepare log query: ' . mysqli_error($connection));
            }
            $action = 'delete_waiting';
            $description = "User ID $rejected_by deleted student with regnumber $regnumber from waiting list for hostel ID $hostel_id.";
            mysqli_stmt_bind_param($log_stmt, 'isss', $rejected_by, $action, $regnumber, $description);
            if (!mysqli_stmt_execute($log_stmt)) {
                throw new Exception('Failed to log delete_waiting action: ' . mysqli_stmt_error($log_stmt));
            }
            
            mysqli_commit($connection);
            echo json_encode(['success' => true]);
            exit();
            
        } catch (Exception $e) {
            mysqli_rollback($connection);
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
            exit();
        }
    }
    
    // Handle application approval/rejection
    if (isset($_POST['action']) && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $status = $_POST['action'] === 'approve' ? 'approved' : 'rejected';
        
        // Start transaction
        mysqli_begin_transaction($connection);
        
        try {
            // Get application details including student info, room details, and slep
            $query = "SELECT a.id, a.regnumber, a.room_id, a.status, a.slep, a.ReceptNumber, i.phone, i.names, r.room_code, r.hostel_id, h.name as hostel_name 
                     FROM applications a 
                     JOIN info i ON i.regnumber = a.regnumber 
                     JOIN rooms r ON r.id = a.room_id 
                     JOIN hostels h ON h.id = r.hostel_id 
                     WHERE a.id = ?";
            $stmt = mysqli_prepare($connection, $query);
            if (!$stmt) {
                throw new Exception('Failed to prepare select query: ' . mysqli_error($connection));
            }
            mysqli_stmt_bind_param($stmt, 'i', $id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to execute select query: ' . mysqli_stmt_error($stmt));
            }
            $result = mysqli_stmt_get_result($stmt);
            
            if (!$result || mysqli_num_rows($result) === 0) {
                throw new Exception('Application not found');
            }
            
            $application = mysqli_fetch_assoc($result);
            
            // Get slep value from application (this will be used as sleep in waiting_list)
            $sleep_value = isset($application['slep']) ? (int)$application['slep'] : 0;
            
            if ($status === 'approved') {
                // Update application status
                $query = "UPDATE applications SET status = 'approved', updated_at = NOW() WHERE id = ?";
                $stmt = mysqli_prepare($connection, $query);
                if (!$stmt) {
                    throw new Exception('Failed to prepare update query: ' . mysqli_error($connection));
                }
                mysqli_stmt_bind_param($stmt, 'i', $id);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception('Failed to update application: ' . mysqli_stmt_error($stmt));
                }
                
                // Log the approve action
                $log_query = "INSERT INTO logs (user_id, action, reg_number, description, created_at) VALUES (?, ?, ?, ?, NOW())";
                $log_stmt = mysqli_prepare($connection, $log_query);
                if (!$log_stmt) {
                    throw new Exception('Failed to prepare log query: ' . mysqli_error($connection));
                }
                $action = 'approve';
                $description = "User ID $rejected_by approved application ID $id for student {$application['regnumber']} (Name: {$application['names']}) for room {$application['room_code']} in hostel {$application['hostel_name']} (ID: {$application['hostel_id']}).";
                mysqli_stmt_bind_param($log_stmt, 'isss', $rejected_by, $action, $application['regnumber'], $description);
                if (!mysqli_stmt_execute($log_stmt)) {
                    throw new Exception('Failed to log approve action: ' . mysqli_stmt_error($log_stmt));
                }
                
            } else if ($status === 'rejected') {
                // Always increment remaining beds when rejecting
                $query = "UPDATE rooms r
                          JOIN applications a ON a.room_id = r.id
                          SET r.remain = r.remain + 1
                          WHERE a.id = ?";
                $stmt = mysqli_prepare($connection, $query);
                if (!$stmt) {
                    throw new Exception('Failed to prepare update rooms query: ' . mysqli_error($connection));
                }
                mysqli_stmt_bind_param($stmt, 'i', $id);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception('Failed to update room beds: ' . mysqli_stmt_error($stmt));
                }
                
                // Update info table to set current_application to rejected
                $query = "UPDATE info SET current_application = 'rejected' WHERE regnumber = ?";
                $stmt = mysqli_prepare($connection, $query);
                if (!$stmt) {
                    throw new Exception('Failed to prepare update info query: ' . mysqli_error($connection));
                }
                mysqli_stmt_bind_param($stmt, 's', $application['regnumber']);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception('Failed to update student info: ' . mysqli_stmt_error($stmt));
                }
                
                // Delete the application
                $query = "DELETE FROM applications WHERE id = ?";
                $stmt = mysqli_prepare($connection, $query);
                if (!$stmt) {
                    throw new Exception('Failed to prepare delete application query: ' . mysqli_error($connection));
                }
                mysqli_stmt_bind_param($stmt, 'i', $id);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception('Failed to delete application: ' . mysqli_stmt_error($stmt));
                }
                
                // Delete from claiming table
                $query = "DELETE FROM claiming WHERE regnumber = ?";
                $stmt = mysqli_prepare($connection, $query);
                if (!$stmt) {
                    throw new Exception('Failed to prepare delete claim query: ' . mysqli_error($connection));
                }
                mysqli_stmt_bind_param($stmt, 's', $application['regnumber']);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception('Failed to delete claim: ' . mysqli_stmt_error($stmt));
                }
                
                // First, check if user exists in waiting list and delete if found
                $check_query = "DELETE FROM waiting_list WHERE regnumber = ? AND hostel_id = ?";
                $check_stmt = mysqli_prepare($connection, $check_query);
                if (!$check_stmt) {
                    throw new Exception('Failed to prepare check query: ' . mysqli_error($connection));
                }
                
                // Debug: Check if we have the required fields
                if (!isset($application['hostel_id'])) {
                    throw new Exception('Missing hostel_id in application data');
                }
                if (!isset($application['room_id'])) {
                    throw new Exception('Missing room_id in application data');
                }
                
                // Bind parameters for delete
                mysqli_stmt_bind_param($check_stmt, 'si', 
                    $application['regnumber'],
                    $application['hostel_id']
                );
                
                // Execute delete if exists
                if (!mysqli_stmt_execute($check_stmt)) {
                    throw new Exception('Failed to clean up existing waiting list entry: ' . mysqli_stmt_error($check_stmt));
                }
                
                // Now insert the new waiting list entry
                $waiting_query = "INSERT INTO waiting_list (regnumber, hostel_id, room_id, created_at, status, rejected_by, sleep) 
                                 VALUES (?, ?, ?, NOW(), 'manually', ?, ?)";
                $stmt = mysqli_prepare($connection, $waiting_query);
                if (!$stmt) {
                    throw new Exception('Failed to prepare waiting list query: ' . mysqli_error($connection));
                }
                
                // Bind parameters for insert - 5 parameters (regnumber, hostel_id, room_id, rejected_by, sleep)
                mysqli_stmt_bind_param($stmt, 'siiis', 
                    $application['regnumber'],
                    $application['hostel_id'],
                    $application['room_id'],
                    $rejected_by,
                    $application['slep']
                );
                
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception('Failed to add to waiting list: ' . mysqli_stmt_error($stmt));
                }
                
                // Log the reject action
                $log_query = "INSERT INTO logs (user_id, action, reg_number, description, created_at) VALUES (?, ?, ?, ?, NOW())";
                $log_stmt = mysqli_prepare($connection, $log_query);
                if (!$log_stmt) {
                    throw new Exception('Failed to prepare log query: ' . mysqli_error($connection));
                }
                $action = 'reject';
                $slep_display = isset($slep_value) ? $slep_value : 'NULL';
                $description = "User ID $rejected_by rejected application ID $id for student {$application['regnumber']} (Name: {$application['names']}) for room {$application['room_code']} in hostel {$application['hostel_name']} (ID: {$application['hostel_id']}). Added to waiting list with sleep value $slep_display.";
                mysqli_stmt_bind_param($log_stmt, 'isss', $rejected_by, $action, $application['regnumber'], $description);
                if (!mysqli_stmt_execute($log_stmt)) {
                    throw new Exception('Failed to log reject action: ' . mysqli_stmt_error($log_stmt));
                }
            }
            
            mysqli_commit($connection);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            mysqli_rollback($connection);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Missing required parameters'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}
?>