<?php
// Database connection details
$dbHost = "localhost";
$dbPort = "3306";
$dbName = "hostel";
$dbUser = "";        // your DB username
$dbPassword = "";    // your DB password

// Log file
$logFile = 'C:\ftps\payment_import.log';

// Function to write to log
function writeLog($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}

// CSV file path
$csvFile = 'C:\ftps\parsed_bok_records.csv';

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

// Prepare SQL statements
$sqlCheckPayment = "SELECT amount FROM payment WHERE regnumber = ?";
$stmtCheckPayment = mysqli_prepare($connection, $sqlCheckPayment);
mysqli_stmt_bind_param($stmtCheckPayment, "s", $regnumber);

$sqlInsertPayment = "INSERT INTO payment (regnumber, amount) VALUES (?, ?)";
$stmtInsertPayment = mysqli_prepare($connection, $sqlInsertPayment);
mysqli_stmt_bind_param($stmtInsertPayment, "sd", $regnumber, $amount);

$sqlUpdatePayment = "UPDATE payment SET amount = amount + ? WHERE regnumber = ?";
$stmtUpdatePayment = mysqli_prepare($connection, $sqlUpdatePayment);
mysqli_stmt_bind_param($stmtUpdatePayment, "ds", $amount, $regnumber);

$sqlUpdateApp = "UPDATE applications 
                 SET status = 'approved', Date_of_payment = NOW(), system_approval = 'yes'
                 WHERE regnumber = ?";
$stmtUpdateApp = mysqli_prepare($connection, $sqlUpdateApp);
mysqli_stmt_bind_param($stmtUpdateApp, "s", $regnumber);

// Open CSV file
$handle = fopen($csvFile, 'r');
if ($handle === false) {
    writeLog("Error: Unable to open CSV file");
    echo "Error: Unable to open CSV file\n";
    exit(1);
}

// Skip header row
fgetcsv($handle);

// Process each row
while (($row = fgetcsv($handle)) !== false) {
    $regnumber   = isset($row[0]) ? trim($row[0]) : null; // STUDENT_NUMBER
    $amount      = isset($row[1]) ? floatval($row[1]) : 0; // AMOUNT
    $description = isset($row[2]) ? trim($row[2]) : null; // DESCRIPTION

    // Skip invalid rows
    if (empty($regnumber) || !is_numeric($regnumber) || $description !== "ACCOMMODATION FEES") {
        writeLog("Skipped row for STUDENT_NUMBER $regnumber with description '$description'");
        continue;
    }

    // Check if student already has a payment record
    mysqli_stmt_execute($stmtCheckPayment);
    mysqli_stmt_store_result($stmtCheckPayment);
    mysqli_stmt_bind_result($stmtCheckPayment, $existingAmount);
    
    if (mysqli_stmt_fetch($stmtCheckPayment)) {
        // Update existing payment
        mysqli_stmt_execute($stmtUpdatePayment);
        $totalAmount = $existingAmount + $amount;
        writeLog("Updated payment for STUDENT_NUMBER $regnumber. New total: $totalAmount");
    } else {
        // Insert new payment
        mysqli_stmt_execute($stmtInsertPayment);
        $totalAmount = $amount;
        writeLog("Inserted payment for STUDENT_NUMBER $regnumber, Amount: $amount");
    }

    // If total payment >= 40000, update application to Paid
    if ($totalAmount >= 40000) {
        if (mysqli_stmt_execute($stmtUpdateApp)) {
            writeLog("Application marked as Paid for STUDENT_NUMBER $regnumber (Total paid: $totalAmount)");
        } else {
            writeLog("Error updating application for STUDENT_NUMBER $regnumber: " . mysqli_stmt_error($stmtUpdateApp));
        }
    }
}

fclose($handle);
writeLog("All records processed successfully");
echo "All records processed successfully\n";

// Clean up
mysqli_stmt_close($stmtCheckPayment);
mysqli_stmt_close($stmtInsertPayment);
mysqli_stmt_close($stmtUpdatePayment);
mysqli_stmt_close($stmtUpdateApp);
mysqli_close($connection);
writeLog("Database connection closed");
echo "Processing complete. Check $logFile for details.\n";
?>
