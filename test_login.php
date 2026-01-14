<?php
include 'db.php';

// Test login functionality
echo "Testing login functionality...\n";

// Test admin login
$username = 'admin';
$password = 'admin123';

$sql = "SELECT id, name, username, password, role FROM employees WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $user = $result->fetch_assoc();
    if (password_verify($password, $user['password'])) {
        echo "Admin login successful: " . $user['name'] . " (" . $user['role'] . ")\n";
    } else {
        echo "Admin login failed: Invalid password\n";
    }
} else {
    echo "Admin login failed: User not found\n";
}

// Test employee login
$username = 'john';
$password = 'password';

$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $user = $result->fetch_assoc();
    if (password_verify($password, $user['password'])) {
        echo "Employee login successful: " . $user['name'] . " (" . $user['role'] . ")\n";
    } else {
        echo "Employee login failed: Invalid password\n";
    }
} else {
    echo "Employee login failed: User not found\n";
}

// Test assignment insertion
$employee_id = 1; // John Doe
$project = 'E-learning';
$assignment_date = '2023-12-01';
$time_in = '09:00:00';
$time_out = '17:00:00';

$sql = "INSERT INTO assignments (employee_id, project, assignment_date, time_in, time_out)
        VALUES ('$employee_id', '$project', '$assignment_date', '$time_in', '$time_out')";

if ($conn->query($sql) === TRUE) {
    echo "Assignment insertion successful\n";
} else {
    echo "Assignment insertion failed: " . $conn->error . "\n";
}

// Test assignment retrieval
$sql = "SELECT COUNT(*) as count FROM assignments";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
echo "Total assignments: " . $row['count'] . "\n";

$stmt->close();
$conn->close();

echo "Testing complete.\n";
?>
