<?php
// Database configuration
$host = "localhost";
$username = "root";
$password = "Ritashi@9546";
$database = "cems_db";

// Connection createion
$conn = new mysqli($host, $username, $password, $database);

// Connection check 
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
} 

// echo "Database Connected Successfully!";
?>