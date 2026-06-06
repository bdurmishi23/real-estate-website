<?php
$conn = new mysqli("127.0.0.1", "root", "", "realestatedb", 3306);

//check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>