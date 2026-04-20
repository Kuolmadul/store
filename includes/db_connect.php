<?php
/**
 * Database connection for Store_db B2B platform
 * Host: localhost, DB: Store_db, User: root, Pass: ''
 */

function get_db_connection() {
$host = 'localhost:8889';
    $dbname = 'Store_db';
    $username = 'root';
$password = 'root';

    $conn = new mysqli($host, $username, $password, $dbname);

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $conn->set_charset("utf8mb4");
    return $conn;
}

// Usage: $conn = get_db_connection(); 
// Always close: $conn->close();
?>

