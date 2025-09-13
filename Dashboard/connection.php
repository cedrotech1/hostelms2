<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['loggedin'])){
    echo"<script>window.location.href='../login.php'</script>";

}

// define variables
$dbHost = "localhost";
$dbPort = "3306";
$dbName = "hostel";
// $dbUser = "ur_db_user";
// $dbPassword = "!2312@ur!#";
// root
$dbUser = "";
$dbPassword = "";   

$connection=mysqli_connect($dbHost,$dbUser, $dbPassword,$dbName,$dbPort);
if($connection){

}


$query = "SELECT * FROM system";
$result1 = mysqli_query($connection, $query);


if (mysqli_num_rows($result1) > 0) {
while ($row1 = mysqli_fetch_assoc($result1)) {
$status= $row1['status'];



}
}

?>

