<?php
$servername = "localhost";
$username = "root"; // Default XAMPP username
$password = ""; // Default XAMPP password (empty)
$dbname = "scheduling_system";

// Create connection
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
$conn->query($sql);

// Select the database
$conn->select_db($dbname);

// Create employees table
$sql = "CREATE TABLE IF NOT EXISTS employees (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'employee') NOT NULL DEFAULT 'employee'
)";

$conn->query($sql);

// Create assignments table
$sql = "CREATE TABLE IF NOT EXISTS assignments (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id INT(6) UNSIGNED,
    project ENUM('E-learning', 'QMER', 'DTS', 'EBPLS') NOT NULL,
    assignment_date DATE NOT NULL,
    time_in TIME NOT NULL,
    time_out TIME NOT NULL,
    FOREIGN KEY (employee_id) REFERENCES employees(id)
)";

$conn->query($sql);

// Insert some sample employees if table is empty
$sql = "SELECT COUNT(*) as count FROM employees";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
if ($row['count'] == 0) {
    $sql = "INSERT INTO employees (name, username, password, role) VALUES
            ('John Doe', 'john', '" . password_hash('password', PASSWORD_DEFAULT) . "', 'employee'),
            ('Jane Smith', 'jane', '" . password_hash('password', PASSWORD_DEFAULT) . "', 'employee'),
            ('Bob Johnson', 'bob', '" . password_hash('password', PASSWORD_DEFAULT) . "', 'employee'),
            ('Admin User', 'admin', '" . password_hash('admin123', PASSWORD_DEFAULT) . "', 'admin')";
    $conn->query($sql);
}
?>
