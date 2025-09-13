<?php
include("connection.php");

// Query: 20 students per campus
$sql = "
    SELECT regnumber, nid, campus
    FROM info i
    WHERE (
        SELECT COUNT(*) 
        FROM info x 
        WHERE x.campus = i.campus 
        AND x.id <= i.id
    ) <= 20
    ORDER BY campus, id ASC
";

$result = $connection->query($sql);

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment;filename="Students_Per_Campus.csv"');

$output = fopen("php://output", "w");
fputcsv($output, ['Reg Number', 'NID', 'Campus']); // column headers

while ($row = $result->fetch_assoc()) {
    fputcsv($output, $row);
}
fclose($output);
exit;
?>
