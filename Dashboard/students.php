<?php
// Database connection details
$dbHost = "localhost";
$dbPort = "3306";
$dbName = "hostel";
$dbUser = "";
$dbPassword = "";

// Log file
$logFile = 'C:\ftps\csv_import.log';

// Function to write to log
function writeLog($message) {
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents('C:\ftps\csv_import.log', "[$timestamp] $message\n", FILE_APPEND);
}

// CSV file path
$csvFile = 'C:\ftps\allreg.csv';

// Check if CSV file exists
if (!file_exists($csvFile)) {
    writeLog("Error: CSV file not found at $csvFile");
    echo "Error: CSV file not found at $csvFile\n";
    exit(1);
}

// Connect to database
$connection = mysqli_connect($dbHost, $dbUser, $dbPassword, $dbName, $dbPort);
if (!$connection) {
    writeLog("Database connection failed: " . mysqli_connect_error());
    echo "Database connection failed: " . mysqli_connect_error() . "\n";
    exit(1);
}
writeLog("Successfully connected to database");

// Prepare SQL insert statement (18 placeholders for all columns)
$sql = "INSERT INTO info (
    regnumber, campus, college, names, school, program, intake, 
    disability, yearofstudy, email, gender, nid, phone, token, 
    status, code, current_application, password
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

// Prepare the insert statement
$stmt = mysqli_prepare($connection, $sql);
if (!$stmt) {
    writeLog("Error preparing insert statement: " . mysqli_error($connection));
    echo "Error preparing insert statement: " . mysqli_error($connection) . "\n";
    mysqli_close($connection);
    exit(1);
}

// Bind parameters (18 strings, using NULL for empty fields)
mysqli_stmt_bind_param(
    $stmt,
    "ssssssssssssssssss",
    $regnumber, $campus, $college, $names, $school, $program, $intake,
    $disability, $yearofstudy, $email, $gender, $nid, $phone, $token,
    $status, $code, $current_application, $password
);

// Prepare statement to check existing regnumber
$checkSql = "SELECT regnumber FROM info WHERE regnumber = ?";
$checkStmt = mysqli_prepare($connection, $checkSql);
if (!$checkStmt) {
    writeLog("Error preparing check statement: " . mysqli_error($connection));
    echo "Error preparing check statement: " . mysqli_error($connection) . "\n";
    mysqli_stmt_close($stmt);
    mysqli_close($connection);
    exit(1);
}
mysqli_stmt_bind_param($checkStmt, "s", $regnumber);

// Read and process CSV file
$handle = fopen($csvFile, 'r');
if ($handle === false) {
    writeLog("Error: Unable to open CSV file");
    echo "Error: Unable to open CSV file\n";
    mysqli_stmt_close($checkStmt);
    mysqli_stmt_close($stmt);
    mysqli_close($connection);
    exit(1);
}

// Skip header row
fgetcsv($handle);

// Process each row
while (($row = fgetcsv($handle)) !== false) {
    // Map CSV columns to database fields
    $regnumber = isset($row[0]) ? trim($row[0]) : null; // STUDENT_NUMBER
    // Skip row if regnumber is empty, missing, or non-numeric
    if (empty($regnumber) || !is_numeric($regnumber)) {
        writeLog("Skipped row with invalid STUDENT_NUMBER: " . ($regnumber ?? 'missing'));
        continue;
    }

    // Check if regnumber already exists
    mysqli_stmt_execute($checkStmt);
    mysqli_stmt_store_result($checkStmt);
    if (mysqli_stmt_num_rows($checkStmt) > 0) {
        writeLog("Skipped record for STUDENT_NUMBER $regnumber: already exists in database");
        mysqli_stmt_free_result($checkStmt);
        continue;
    }
    mysqli_stmt_free_result($checkStmt);

    // Map remaining fields
    $campus = isset($row[9]) ? strtolower(trim($row[9])) : null; // CampusName (lowercase)
    $college = isset($row[7]) ? trim($row[7]) : null; // CollegeName
    $names = isset($row[1], $row[2]) ? trim($row[1] . ' ' . $row[2]) : null; // SURNAME + FIRST_NAMES
    $school = null;
    $program = null;
    $intake = null;
    $disability = null;
    $yearofstudy = isset($row[8]) ? trim($row[8]) : null; // P
    $email = null;
    $gender = isset($row[3]) ? trim($row[3]) : null; // G
    $nid = isset($row[4]) ? trim($row[4]) : null; // NationalID
    $phone = null;
    $token = null;
    $status = isset($row[10]) ? trim($row[10]) : null; // StatusName
    $code = null;
    $current_application = null;
    $password = null;

    // Execute the insert statement
    if (mysqli_stmt_execute($stmt)) {
        writeLog("Inserted record for STUDENT_NUMBER: $regnumber");
    } else {
        writeLog("Error inserting record for STUDENT_NUMBER $regnumber: " . mysqli_stmt_error($stmt));
        echo "Error inserting record for STUDENT_NUMBER $regnumber: " . mysqli_stmt_error($stmt) . "\n";
    }
}

fclose($handle);
writeLog("All records processed successfully");
echo "All records processed successfully\n";

// Clean up
mysqli_stmt_close($checkStmt);
mysqli_stmt_close($stmt);
mysqli_close($connection);
writeLog("Database connection closed");
echo "Processing complete. Check $logFile for details.\n";
?>