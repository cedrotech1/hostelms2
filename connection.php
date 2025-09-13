<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/database_errors.log');

// Check if we're on localhost or live server
$isLocalhost = ($_SERVER['HTTP_HOST'] == 'localhost' || $_SERVER['SERVER_ADDR'] == '127.0.0.1');

// Database configuration - Different settings for local and live server
if ($isLocalhost) {
    // Local development settings (XAMPP)
    $dbHost = 'localhost';
    $dbPort = '3306';
    $dbName = 'hostel';
    $dbUser = 'root';     // Default XAMPP username
    $dbPassword = '';     // Default XAMPP password is empty
} else {
    // Live server settings - Update these with your actual server details
    $dbHost = 'localhost';  // Usually 'localhost' on most servers
    $dbPort = '3306';       // Default MySQL port
    $dbName = 'your_db_name';     // Your actual database name on the server
    $dbUser = 'your_db_user';     // Your database username on the server
    $dbPassword = 'your_db_pass'; // Your database password on the server
}

// Create connection with error handling
try {
    $connection = new mysqli($dbHost, $dbUser, $dbPassword, $dbName, $dbPort);
        
    // Check connection
    if ($connection->connect_error) {
        $errorMessage = "Connection failed: " . $connection->connect_error;
        error_log($errorMessage);
        throw new Exception("Database connection failed. Please try again later.");
    }
    
    // Set charset to ensure proper encoding
    $connection->set_charset("utf8mb4");
    
} catch (Exception $e) {
    // Log the actual error but show a generic message to users
    error_log("Database connection error: " . $e->getMessage());
    
    // If this is an AJAX request, return JSON
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => 'Database connection error. Please try again later.'
        ]);
        exit();
    } else {
        // For non-AJAX requests, show an error page
        die('Database connection error. Please try again later.');
    }
}

// Set charset to ensure proper encoding
$connection->set_charset("utf8mb4");

// Function to test database connection
function testDatabaseConnection() {
    global $connection;
    if ($connection->connect_error) {
        return "Connection failed: " . $connection->connect_error;
    }
    return "Connection successful";
}

// Uncomment the line below to test the connection
// echo testDatabaseConnection();
?>