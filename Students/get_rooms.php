<?php
// Prevent PHP errors from being displayed
error_reporting(0);
ini_set('display_errors', 0);

// Set proper JSON content type
header('Content-Type: application/json');

session_start();

// Include connection file with error handling
try {
    require_once("connection.php");
    
    if (!$connection) {
        throw new Exception("Database connection failed");
    }   
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection error: ' . $e->getMessage()]);
    exit();
}

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to view rooms']);
    exit();
}

try {
    // Get parameters
    $hostel_id = isset($_GET['hostel_id']) ? (int)$_GET['hostel_id'] : 0;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 1000;

    if ($hostel_id <= 0) {
        throw new Exception('Invalid hostel ID');
    }

    // Get hostel name
    $hostel_query = "SELECT name FROM hostels WHERE id = ?";
    $hostel_stmt = $connection->prepare($hostel_query);
    $hostel_stmt->bind_param("i", $hostel_id);
    $hostel_stmt->execute();
    $hostel_result = $hostel_stmt->get_result();
    $hostel = $hostel_result->fetch_assoc();

    if (!$hostel) {
        throw new Exception('Hostel not found');
    }

    // Calculate offset
    $offset = ($page - 1) * $per_page;

    // Get student's gender and year
    $student_gender = $_SESSION['student_gender'] ?? ''; // M or F
    $student_year = $_SESSION['student_year'] ?? ''; // e.g., '1', '2', '3', '4', '5'

    // Build the base WHERE clause
    $where_conditions = [
        "r.hostel_id = ?",
        "r.remain > 0",
        "r.status = 'published'"
    ];
    
    $params = [];
    $param_types = "i"; // for hostel_id
    $params[] = &$hostel_id;
    
    // Add gender filter if student has a gender
    if (in_array($student_gender, ['M', 'F'])) {
        $where_conditions[] = "(r.gender IS NULL OR r.gender = ? OR r.gender = '' OR FIND_IN_SET(?, r.gender) > 0)";
        $params[] = &$student_gender;
        $params[] = &$student_gender;
        $param_types .= "ss";
    }
    
    // Add year filter if student has a year
    if (!empty($student_year) && is_numeric($student_year)) {
        $where_conditions[] = "(r.year IS NULL OR r.year = '' OR FIND_IN_SET(?, r.year) > 0)";
        $params[] = &$student_year;
        $param_types .= "s";
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total number of matching rooms
    $total_query = "SELECT COUNT(*) as total FROM rooms r WHERE $where_clause";
    $total_stmt = $connection->prepare($total_query);
    
    // Bind parameters dynamically
    $bind_params = array_merge([$total_stmt, $param_types], $params);
    call_user_func_array('mysqli_stmt_bind_param', $bind_params);
    
    $total_stmt->execute();
    $total_result = $total_stmt->get_result();
    $total_rooms = $total_result->fetch_assoc()['total'];

    // Get rooms for current page with filtering
    $rooms_query = "SELECT r.*, 
                    (SELECT COUNT(*) FROM applications a WHERE a.room_id = r.id) as current_applications
                    FROM rooms r 
                    WHERE $where_clause
                    ORDER BY 
                        CASE 
                            WHEN r.gender = ? THEN 0 
                            WHEN r.gender IS NULL OR r.gender = '' THEN 1
                            ELSE 2 
                        END,
                        CASE 
                            WHEN FIND_IN_SET(?, r.year) > 0 THEN 0 
                            WHEN r.year IS NULL OR r.year = '' THEN 1
                            ELSE 2 
                        END,
                        r.room_code
                    LIMIT ? OFFSET ?";
    
    // Add sorting parameters
    $params[] = &$student_gender;
    $params[] = &$student_year;
    $params[] = &$per_page;
    $params[] = &$offset;
    $param_types .= "ssii";
    
    $rooms_stmt = $connection->prepare($rooms_query);
    
    // Bind parameters dynamically for the main query
    $bind_params = array_merge([$rooms_stmt, $param_types], $params);
    call_user_func_array('mysqli_stmt_bind_param', $bind_params);
    $rooms_stmt->execute();
    $rooms_result = $rooms_stmt->get_result();

    $rooms = [];
    while ($room = $rooms_result->fetch_assoc()) {
        $rooms[] = [
            'id' => $room['id'],
            'room_code' => $room['room_code'],
            'number_of_beds' => $room['number_of_beds'],
            'remain' => $room['remain'],
            'status' => $room['remain'] > 1 ? 'Available' : 'Limited',
            'current_applications' => $room['current_applications']
        ];
    }

    // Return JSON response with filtering info
    echo json_encode([
        'success' => true,
        'hostel_name' => $hostel['name'],
        'rooms' => $rooms,
        'total' => $total_rooms,
        'page' => $page,
        'per_page' => $per_page,
        'total_pages' => ceil($total_rooms / $per_page),
        'filters_applied' => [
            'gender' => !empty($student_gender) ? 'Filtered by your gender' : 'No gender filter applied',
            'year' => !empty($student_year) ? 'Filtered by your year of study' : 'No year filter applied'
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    // Close statements if they exist
    if (isset($hostel_stmt)) {
        $hostel_stmt->close();
    }
    if (isset($total_stmt)) {
        $total_stmt->close();
    }
    if (isset($rooms_stmt)) {
        $rooms_stmt->close();
    }
}
?>