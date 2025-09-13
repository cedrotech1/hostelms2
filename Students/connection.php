<?php

// session_start();

if(!isset($_SESSION['student_id'])){
    echo"<script>window.location.href='../index.php'</script>";

}


// define variables
$dbHost = "localhost";
$dbPort = "3306";
$dbName = "hostel";
$dbUser = "ur_db_user";
$dbPassword = "!2312@ur!#";

$connection=mysqli_connect($dbHost,$dbUser, $dbPassword,$dbName,$dbPort);
if($connection){

}


$query = "SELECT * FROM system";
$result1 = mysqli_query($connection, $query);


if (mysqli_num_rows($result1) > 0) {
while ($row1 = mysqli_fetch_assoc($result1)) {
$status= $row1['status'];
$exp= $row1['exp_date'];
$exam_validity= $row1['exam_validity'];
$accademic_year= $row1['accademic_year'];
$semester= $row1['semester'];
$allow_message= $row1['allow_message'];


}
}

?>

