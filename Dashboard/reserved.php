<?php
// report_reserved_beds.php

include("connection.php");
// session_start();

$userId = $_SESSION['id']; // session holds user id

// Get user info
$userSql = "SELECT role, campus FROM users WHERE id = ?";
$stmt = $connection->prepare($userSql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$userResult = $stmt->get_result()->fetch_assoc();

$userRole = $userResult['role'];
$userCampus = $userResult['campus'];

// Base SQL
$sql = "
    SELECT 
        c.id AS campus_id,
        c.name AS campus_name,
        h.id AS hostel_id,
        h.name AS hostel_name,
        SUM(r.number_of_beds) AS reserved_beds
    FROM campuses c
    INNER JOIN hostels h ON h.campus_id = c.id
    INNER JOIN rooms r ON r.hostel_id = h.id
    WHERE r.status = 'reserved'
";

// If user is warefare → filter by their campus
if ($userRole === 'warefare' || $userRole === 'wadden') {
    $sql .= " AND c.id = ?";
}

$sql .= " GROUP BY c.id, c.name, h.id, h.name ORDER BY c.name, h.name";

if ($userRole === 'warefare' || $userRole === 'wadden') {
    $stmt = $connection->prepare($sql);
    $stmt->bind_param("i", $userCampus);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $connection->query($sql);
}

// Organize by campus
$report = [];
while ($row = $result->fetch_assoc()) {
    $campusId = $row['campus_id'];
    if (!isset($report[$campusId])) {
        $report[$campusId] = [
            'campus_name' => $row['campus_name'],
            'hostels' => [],
            'campus_total' => 0
        ];
    }
    $report[$campusId]['hostels'][] = [
        'hostel_name' => $row['hostel_name'],
        'reserved_beds' => $row['reserved_beds']
    ];
    $report[$campusId]['campus_total'] += $row['reserved_beds'];
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Reserved Beds Report</title>
    <meta content="" name="description">
    <meta content="" name="keywords">

    <!-- Favicons -->
    <link href="assets/img/icon1.png" rel="icon">
    <link href="assets/img/icon1.png" rel="apple-touch-icon">

    <!-- Google Fonts -->
    <link href="https://fonts.gstatic.com" rel="preconnect">
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Nunito:300,300i,400,400i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i" rel="stylesheet">

    <!-- Vendor CSS Files -->
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
    <link href="assets/vendor/quill/quill.snow.css" rel="stylesheet">
    <link href="assets/vendor/quill/quill.bubble.css" rel="stylesheet">
    <link href="assets/vendor/remixicon/remixicon.css" rel="stylesheet">
    <link href="assets/vendor/simple-datatables/style.css" rel="stylesheet">

    <!-- Template Main CSS File -->
    <link href="assets/css/style.css" rel="stylesheet">

    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h2 { color:rgb(236, 241, 245); margin-top: 30px;padding: 10px;border-radius: 5px;
        font-size: 24px;background-color:rgb(22, 49, 100); }
        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
        th { background:rgb(21, 65, 109); color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .total-row { font-weight: bold; background: #e6f0ff; }
        h1 { font-size: 24px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <?php include('includes/header.php'); ?>
    <?php include('includes/menu.php'); ?>
    <!-- main -->
    <main id="main" class="main">

<h1>Reserved Beds Report (Per Campus & Hostel)</h1>

<?php foreach ($report as $campus): ?>
    <!-- captilize -->
    <h2><?php echo  ucwords($campus['campus_name']) . " Campus"; ?></h2>
    <table>
        <tr>
            <th>Hostel</th>
            <th>Reserved Beds</th>
        </tr>
        <?php foreach ($campus['hostels'] as $hostel): ?>
            <tr>
                <td><?php echo $hostel['hostel_name']; ?></td>
                <td><?php echo $hostel['reserved_beds']; ?></td>
            </tr>
        <?php endforeach; ?>
        <tr class="total-row">
            <td>Total for <?php echo $campus['campus_name']; ?></td>
            <td><?php echo $campus['campus_total']; ?></td>
        </tr>
    </table>
<?php endforeach; ?>

    </main>
    <?php include('includes/footer.php'); ?>
</body>
<script src="assets/vendor/apexcharts/apexcharts.min.js"></script>
                <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
                <script src="assets/vendor/chart.js/chart.umd.js"></script>
                <script src="assets/vendor/echarts/echarts.min.js"></script>
                <script src="assets/vendor/quill/quill.min.js"></script>
                <script src="assets/vendor/simple-datatables/simple-datatables.js"></script>
                <script src="assets/vendor/tinymce/tinymce.min.js"></script>
                <script src="assets/vendor/php-email-form/validate.js"></script>
                <script src="assets/js/main.js"></script>
</html>

<?php $connection->close(); ?>
