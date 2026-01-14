<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

include 'db.php';

// Handle form submission for adding employee
$success_message = '';
$error_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_employee'])) {
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    // Check for duplicate username
    $check_username = $conn->prepare("SELECT id FROM employees WHERE username = ?");
    $check_username->bind_param("s", $username);
    $check_username->execute();
    $check_username->store_result();

    // Check for duplicate name
    $check_name = $conn->prepare("SELECT id FROM employees WHERE name = ?");
    $check_name->bind_param("s", $name);
    $check_name->execute();
    $check_name->store_result();

    if ($check_username->num_rows > 0) {
        $error_message = "Username '$username' already exists. Please choose a different username.";
    } elseif ($check_name->num_rows > 0) {
        $error_message = "Employee name '$name' already exists. Please use a different name.";
    } else {
        $stmt = $conn->prepare("INSERT INTO employees (name, username, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $username, $password, $role);

        if ($stmt->execute()) {
            $success_message = "New employee has been successfully registered in the system.";
        } else {
            $error_message = "Unable to register employee. Please verify the information and try again.";
        }
        $stmt->close();
    }

    $check_username->close();
    $check_name->close();
}

// Handle delete employee
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    // Check if employee has any assignments
    $check_sql = "SELECT COUNT(*) as assignment_count FROM assignments WHERE employee_id = $id";
    $check_result = $conn->query($check_sql);
    $assignment_count = $check_result->fetch_assoc()['assignment_count'];

    if ($assignment_count > 0) {
        $error_message = "Cannot delete employee. This employee has $assignment_count active assignment(s). Please remove all assignments first.";
    } else {
        $sql = "DELETE FROM employees WHERE id = $id";
        if ($conn->query($sql) === TRUE) {
            $success_message = "Employee record has been successfully removed from the system.";
        } else {
            $error_message = "Unable to remove employee record. Please try again.";
        }
    }
}

// Fetch employees
$sql = "SELECT id, name, username, role FROM employees ORDER BY name";
$employees = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Employees - Employee Scheduling System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: url('BG Leyte.jpg') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            position: relative;
        }
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(102, 126, 234, 0.1);
            z-index: -1;
        }
        .navbar-custom {
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
            box-shadow: 0 4px 8px rgba(0,0,0,.2);
            backdrop-filter: blur(10px);
        }
        .card-custom {
            border: none;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
        }
        .card-custom:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        }
        .btn-custom {
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
            border: none;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(33, 150, 243, 0.3);
        }
        .btn-custom:hover {
            transform: translateY(-3px);
            background: linear-gradient(135deg, #1976D2 0%, #1565C0 100%);
            box-shadow: 0 8px 25px rgba(33, 150, 243, 0.4);
        }
        .form-floating > label {
            color: #6c757d;
            font-weight: 500;
        }
        .form-control, .form-select {
            border-radius: 12px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: #2196F3;
            box-shadow: 0 0 0 0.2rem rgba(33, 150, 243, 0.25);
            transform: scale(1.02);
        }
        .alert {
            border-radius: 12px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .container {
            animation: fadeInUp 0.8s ease-out;
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        .card-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
        }
        .table-custom {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="PGL logo.jpg" alt="PGL Logo" height="40" class="me-2">
                <i class="fas fa-users-cog me-2"></i>Manage Employees
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="navbar-text me-3">
                            <i class="fas fa-user me-1"></i>Welcome, <?php echo $_SESSION['name']; ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="view_assignments.php">
                            <i class="fas fa-list me-2"></i>View Assignments
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <a href="admin.php" class="btn btn-secondary mb-3">
            <i class="fas fa-arrow-left me-2"></i>Back to Home
        </a>
        <div class="row">
            <div class="col-md-4">
                <div class="card card-custom">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-user-plus me-2"></i>Add New Employee</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($success_message)): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        <?php if (isset($error_message)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                            <input type="hidden" name="add_employee" value="1">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" name="name" id="name" required>
                                <label for="name"><i class="fas fa-user me-2"></i>Full Name</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" name="username" id="username" required>
                                <label for="username"><i class="fas fa-at me-2"></i>Username</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input type="password" class="form-control" name="password" id="password" required>
                                <label for="password"><i class="fas fa-lock me-2"></i>Password</label>
                            </div>
                            <div class="form-floating mb-3">
                                <select class="form-select" name="role" id="role" required>
                                    <option value="employee">Employee</option>
                                    <option value="admin">Admin</option>
                                </select>
                                <label for="role"><i class="fas fa-user-tag me-2"></i>Role</label>
                            </div>
                            <button type="submit" class="btn btn-custom w-100">
                                <i class="fas fa-save me-2"></i>Add Employee
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card card-custom">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-users me-2"></i>All Employees</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($employees->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-custom">
                                    <thead class="table-dark">
                                        <tr>
                                            <th><i class="fas fa-user me-2"></i>Name</th>
                                            <th><i class="fas fa-at me-2"></i>Username</th>
                                            <th><i class="fas fa-user-tag me-2"></i>Role</th>
                                            <th><i class="fas fa-cogs me-2"></i>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($row = $employees->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $row['role'] == 'admin' ? 'primary' : 'secondary'; ?>">
                                                        <?php echo ucfirst($row['role']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this employee?')">
                                                        <i class="fas fa-trash me-1"></i>Delete
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-4x text-muted mb-4"></i>
                                <h4 class="text-muted">No employees found</h4>
                                <p class="text-muted">Add your first employee using the form on the left.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>

<?php $conn->close(); ?>
