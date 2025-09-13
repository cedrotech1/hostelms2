<?php
// Basic error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
session_start();

// Set JSON header
header('Content-Type: application/json');

// Function to send JSON response and exit
function sendJsonResponse($status, $message, $data = []) {
    http_response_code($status === 'error' ? 400 : 200);
    $response = [
        'status' => $status,
        'message' => $message,
        'data' => $data
    ];
    error_log('Sending response: ' . json_encode($response));
    echo json_encode($response);
    exit();
}

// Include DB connection
include_once 'connection.php';

// Check if database connection was successful
if (!isset($connection) || $connection->connect_error) {
    error_log('Database connection failed: ' . ($connection->connect_error ?? 'Unknown error'));
    sendJsonResponse('error', 'Database connection failed. Please try again later.');
}

// Check if it's an AJAX request
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// If not an AJAX request, return error
if (!$isAjax) {
    sendJsonResponse('error', 'Invalid request');
}

// Rate limiting configuration
define('MAX_REQUESTS', 15); // Max requests per 2 minutes
define('RATE_LIMIT_WINDOW', 120); // Time window in seconds

// Rate limiting function using database
function isRateLimited($connection, $key) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'];
        // Skip rate limiting for verified users in password reset flow or login after reset
        if (($key === 'set_password' || $key === 'login') && isset($_SESSION['reset_verified'])) {
            return false;
        }
        
        $current_time = time();
        
        // Create rate_limits table if it doesn't exist
        $createTable = "CREATE TABLE IF NOT EXISTS rate_limits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            rate_key VARCHAR(32) NOT NULL,
            ip VARCHAR(45) NOT NULL,
            request_time INT NOT NULL,
            INDEX (rate_key, ip, request_time)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        if (!$connection->query($createTable)) {
            error_log('Failed to create rate_limits table: ' . $connection->error);
            return false; // Don't block if we can't create the table
        }
        
        // Count requests within window
        $stmt = $connection->prepare("SELECT COUNT(*) as request_count, MIN(request_time) as first_request FROM rate_limits WHERE rate_key = ? AND ip = ? AND request_time > ?");
        if (!$stmt) {
            error_log('Prepare failed: ' . $connection->error);
            return false;
        }
        
        $rate_key = md5($key);
        $expire_time = $current_time - RATE_LIMIT_WINDOW;
        $stmt->bind_param("ssi", $rate_key, $ip, $expire_time);
        
        if (!$stmt->execute()) {
            error_log('Execute failed: ' . $stmt->error);
            $stmt->close();
            return false;
        }
        
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $count = $row['request_count'];
        $first_request = $row['first_request'];
        $stmt->close();
        
        if ($count >= MAX_REQUESTS) {
            $retry_after = RATE_LIMIT_WINDOW - ($current_time - $first_request);
            sendJsonResponse('error', "Too many requests. Please wait $retry_after seconds and try again.", ['retry_after' => $retry_after]);
        }
        
        // Clean up old entries
        $cleanup = $connection->prepare("DELETE FROM rate_limits WHERE request_time <= ?");
        if ($cleanup) {
            $cleanup->bind_param("i", $expire_time);
            $cleanup->execute();
            $cleanup->close();
        }
        
        // Insert new request
        $stmt = $connection->prepare("INSERT INTO rate_limits (rate_key, ip, request_time) VALUES (?, ?, ?)");
        if (!$stmt) {
            error_log('Prepare failed: ' . $connection->error);
            return false;
        }
        
        $stmt->bind_param("ssi", $rate_key, $ip, $current_time);
        $stmt->execute();
        $stmt->close();
        
        return false;
    } catch (Exception $e) {
        error_log('Rate limiting error: ' . $e->getMessage());
        return false; // Don't block if there's an error
    }
}

// Log the incoming request
error_log('Reset Password Request: ' . print_r($_POST, true));

// Check if step is provided
if (!isset($_POST['step'])) {
    sendJsonResponse('error', 'No action specified');
}

$step = $_POST['step'];

// Handle login
if ($step === 'login') {
    error_log('Processing login for regnumber: ' . ($_POST['regnumber'] ?? 'not provided'));
    try {
        $regnumber = trim($_POST['regnumber'] ?? '');
        $password = trim($_POST['password'] ?? '');
        
        if (empty($regnumber) || empty($password)) {
            sendJsonResponse('error', 'Registration number and password are required');
        }
        
        // Check rate limiting
        $ip = $_SERVER['REMOTE_ADDR'];
        if (isRateLimited($connection, "login:$ip")) {
            // Error sent in isRateLimited
        }
        
        // Get user details
        $stmt = $connection->prepare("SELECT id, regnumber, names, email, campus, college, school, program, yearofstudy, gender, status, intake, disability, password FROM info WHERE regnumber = ?");
        $stmt->bind_param("s", $regnumber);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session variables as requested
                $_SESSION['student_id'] = $user['id'];
                $_SESSION['student_regnumber'] = $user['regnumber'];
                $_SESSION['student_name'] = $user['names'];
                $_SESSION['student_email'] = $user['email'];
                $_SESSION['student_campus'] = $user['campus'];
                $_SESSION['student_college'] = $user['college'];
                $_SESSION['student_school'] = $user['school'];
                $_SESSION['student_program'] = $user['program'];
                $_SESSION['student_year'] = $user['yearofstudy'];
                $_SESSION['student_gender'] = $user['gender'];
                $_SESSION['student_status'] = $user['status'];
                $_SESSION['student_intake'] = $user['intake'];
                $_SESSION['student_disability'] = $user['disability'];
                
                // Clear any password reset session data
                unset($_SESSION['reset_verified']);
                unset($_SESSION['reset_regnumber']);
                unset($_SESSION['reset_name']);
                
                // Log session data
                error_log('Login successful, session data: ' . print_r([
                    'student_id' => $_SESSION['student_id'],
                    'student_regnumber' => $_SESSION['student_regnumber'],
                    'student_name' => $_SESSION['student_name'],
                    'student_email' => $_SESSION['student_email'],
                    'student_campus' => $_SESSION['student_campus'],
                    'student_college' => $_SESSION['student_college'],
                    'student_school' => $_SESSION['student_school'],
                    'student_program' => $_SESSION['student_program'],
                    'student_year' => $_SESSION['student_year'],
                    'student_gender' => $_SESSION['student_gender'],
                    'student_status' => $_SESSION['student_status'],
                    'student_intake' => $_SESSION['student_intake'],
                    'student_disability' => $_SESSION['student_disability']
                ], true));
                
                sendJsonResponse('success', 'Login successful');
            } else {
                sendJsonResponse('error', 'Invalid registration number or password');
            }
        } else {
            sendJsonResponse('error', 'Invalid registration number or password');
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log('Error in login: ' . $e->getMessage());
        sendJsonResponse('error', 'An error occurred during login. Please try again.');
    }
}

// Get user details by registration number
if ($step === 'get_user_details') {
    error_log('Processing get_user_details for regnumber: ' . ($_POST['regnumber'] ?? 'not provided'));
    try {
        $regnumber = trim($_POST['regnumber'] ?? '');
        
        if (empty($regnumber)) {
            sendJsonResponse('error', 'Please enter a registration number');
        }
        
        // Check rate limiting
        $ip = $_SERVER['REMOTE_ADDR'];
        if (isRateLimited($connection, "get_user_details:$ip")) {
            // Error sent in isRateLimited
        }
        
        // Get user details
        $stmt = $connection->prepare("SELECT names, regnumber, gender, campus, college, school, program, yearofstudy, nid, phone FROM info WHERE regnumber = ?");
        $stmt->bind_param("s", $regnumber);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Get campuses for dropdown (if needed)
            $campuses = [];
            $campusResult = $connection->query("SELECT * FROM campuses");
            if ($campusResult) {
                while ($row = $campusResult->fetch_assoc()) {
                    $campuses[] = $row;
                }
            }
            
            // Mask sensitive data
            $user['nid_masked'] = !empty($user['nid']) ? '•••••' . substr($user['nid'], -4) : '';
            $user['phone_masked'] = !empty($user['phone']) ? '•••••' . substr($user['phone'], -2) : '';
            
            // Store regnumber in session
            $_SESSION['reset_regnumber'] = $regnumber;
            
            sendJsonResponse('success', 'User details found', [
                'user' => $user,
                'campuses' => $campuses
            ]);
        } else {
            error_log('No user found with registration number: ' . $regnumber);
            sendJsonResponse('error', 'No user found with this registration number');
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log('Error in get_user_details: ' . $e->getMessage());
        sendJsonResponse('error', 'An error occurred while processing your request. Please try again.');
    }
}

// Verify user identity
if ($step === 'verify_identity') {
    error_log('Processing verify_identity for regnumber: ' . ($_POST['regnumber'] ?? 'not provided'));
    try {
        $regnumber = trim($_POST['regnumber'] ?? '');
        $nid = trim($_POST['nid'] ?? '');
        
        if (empty($regnumber) || empty($nid)) {
            sendJsonResponse('error', 'Registration number and National ID are required');
        }
        
        // Check rate limiting
        $ip = $_SERVER['REMOTE_ADDR'];
        if (isRateLimited($connection, "verify_identity:$ip")) {
            // Error sent in isRateLimited
        }
        
        // Verify user details
        $stmt = $connection->prepare("SELECT names, regnumber, gender, campus, college, school, program, yearofstudy FROM info WHERE regnumber = ? AND nid = ?");
        $stmt->bind_param("ss", $regnumber, $nid);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Store verification status in session
            $_SESSION['reset_verified'] = true;
            $_SESSION['reset_regnumber'] = $regnumber;
            $_SESSION['reset_name'] = $user['names'];
            
            // Log session data
            error_log('Session data after setting: ' . print_r([
                'reset_verified' => $_SESSION['reset_verified'],
                'reset_regnumber' => $_SESSION['reset_regnumber'],
                'reset_name' => $_SESSION['reset_name']
            ], true));
            
            sendJsonResponse('success', 'Identity verified', [
                'name' => $user['names'],
                'regnumber' => $user['regnumber'],
                'campus' => $user['campus'] ?? null,
                'college' => $user['college'] ?? null,
                'school' => $user['school'] ?? null,
                'program' => $user['program'] ?? null,
                'yearofstudy' => $user['yearofstudy'] ?? null,
                'gender' => $user['gender'] ?? null
            ]);
        } else {
            sendJsonResponse('error', 'Invalid National ID for the provided registration number');
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log('Error in verify_identity: ' . $e->getMessage());
        sendJsonResponse('error', 'An error occurred while verifying your identity. Please try again.');
    }
}

// Reset password
if ($step === 'reset_password') {
    error_log('Processing reset_password request');
    error_log('Session data: ' . print_r($_SESSION, true));
    
    try {
        // Check if user is verified
        if (!isset($_SESSION['reset_verified']) || !$_SESSION['reset_verified'] || !isset($_SESSION['reset_regnumber'])) {
            error_log('Session variables missing in reset_password: ' . print_r($_SESSION, true));
            sendJsonResponse('error', 'Session expired. Please start the password reset process again.');
        }
        
        $new_password = trim($_POST['new_password'] ?? '');
        $confirm_password = trim($_POST['confirm_password'] ?? '');
        $regnumber = $_SESSION['reset_regnumber'];
        
        if (empty($new_password) || empty($confirm_password)) {
            sendJsonResponse('error', 'Please fill in all fields');
        }
        
        if ($new_password !== $confirm_password) {
            sendJsonResponse('error', 'Passwords do not match');
        }
        
        if (strlen($new_password) < 8) {
            sendJsonResponse('error', 'Password must be at least 8 characters long');
        }
        
        // Check rate limiting
        $ip = $_SERVER['REMOTE_ADDR'];
        if (isRateLimited($connection, "set_password:$ip")) {
            // Error sent in isRateLimited
        }
        
        // Hash the new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update the password in the database
        $stmt = $connection->prepare("UPDATE info SET password = ? WHERE regnumber = ?");
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $connection->error);
        }
        
        $stmt->bind_param("ss", $hashed_password, $regnumber);
        
        if ($stmt->execute()) {
            // Log success
            error_log('Password reset successful for regnumber: ' . $regnumber);
            
            // Clear session data
            unset($_SESSION['reset_verified']);
            unset($_SESSION['reset_regnumber']);
            unset($_SESSION['reset_name']);
            
            sendJsonResponse('success', 'Password has been reset successfully. You can now login with your new password.');
        } else {
            throw new Exception('Failed to update password: ' . $stmt->error);
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log('Error in reset_password: ' . $e->getMessage());
        sendJsonResponse('error', 'An error occurred while resetting your password. Please try again.');
    }
}

// If we get here, no valid step was processed
sendJsonResponse('error', 'Invalid request');
?>