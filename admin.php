<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

include 'db.php';

// Handle form submission
$success_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $employee_id = (int)$_POST['employee'];
    $project = $_POST['project'];
    $assignment_date = $_POST['date'];
    $time_in = $_POST['time_in'];
    $time_out = $_POST['time_out'];

    $stmt = $conn->prepare("INSERT INTO assignments (employee_id, project, assignment_date, time_in, time_out) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $employee_id, $project, $assignment_date, $time_in, $time_out);

    if ($stmt->execute()) {
        header("Location: view_assignments.php?success=1");
        exit();
    } else {
        $error_message = "Failed to create assignment: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch employees for dropdown
$sql = "SELECT id, name FROM employees";
$employees = $conn->query($sql);

// Get assignment statistics
$sql_stats = "SELECT COUNT(*) as total_assignments, COUNT(DISTINCT employee_id) as total_employees FROM assignments";
$stats = $conn->query($sql_stats)->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Employee Scheduling System</title>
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
        .stats-card {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            color: white;
            position: relative;
            overflow: hidden;
        }
        .stats-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            transform: rotate(45deg);
            transition: all 0.3s ease;
        }
        .stats-card:hover::before {
            animation: shimmer 1.5s ease-in-out;
        }
        @keyframes shimmer {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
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
        .stats-icon {
            animation: bounceIn 1s ease-out;
        }
        @keyframes bounceIn {
            0% {
                opacity: 0;
                transform: scale(0.3);
            }
            50% {
                opacity: 1;
                transform: scale(1.05);
            }
            70% {
                transform: scale(0.9);
            }
            100% {
                opacity: 1;
                transform: scale(1);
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
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="PGL logo.jpg" alt="PGL Logo" height="40" class="me-2">
                <i class="fas fa-calendar-check me-2"></i>Admin Dashboard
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
                    <!-- <li class="nav-item">
                        <a class="nav-link" href="view_assignments.php">
                            <i class="fas fa-list me-2"></i>View Assignments
                        </a>
                    </li> -->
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
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stats-card card-custom">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-3x mb-3"></i>
                        <h3><?php echo $stats['total_employees']; ?></h3>
                        <p class="mb-0">Active Employees</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card card-custom">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-alt fa-3x mb-3"></i>
                        <h3><?php echo $stats['total_assignments']; ?></h3>
                        <p class="mb-0">Total Assignments</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card card-custom">
                    <div class="card-body text-center">
                        <i class="fas fa-project-diagram fa-3x mb-3"></i>
                        <h3>4</h3>
                        <p class="mb-0">Active Projects</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card card-custom">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Create New Assignment</h5>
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
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-floating mb-3">
                                        <select class="form-select" name="employee" id="employee" required>
                                            <option value="">Choose an employee</option>
                                            <?php while($row = $employees->fetch_assoc()): ?>
                                                <option value="<?php echo $row['id']; ?>"><?php echo $row['name']; ?></option>
                                            <?php endwhile; ?>
                                        </select>
                                        <label for="employee"><i class="fas fa-user me-2"></i>Select Employee</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating mb-3">
                                        <select class="form-select" name="project" id="project" required>
                                            <option value="">Choose a project</option>
                                            <option value="E-learning">E-learning</option>
                                            <option value="QMER">QMER</option>
                                            <option value="DTS">DTS</option>
                                            <option value="EBPLS">EBPLS</option>
                                        </select>
                                        <label for="project"><i class="fas fa-project-diagram me-2"></i>Select Project</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-floating mb-3">
                                        <input type="date" class="form-control" name="date" id="date" required>
                                        <label for="date"><i class="fas fa-calendar me-2"></i>Assignment Date</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-floating mb-3">
                                        <input type="time" class="form-control" name="time_in" id="time_in" value="08:00" required readonly>
                                        <label for="time_in"><i class="fas fa-clock me-2"></i>Time In (8:00 AM)</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-floating mb-3">
                                        <input type="time" class="form-control" name="time_out" id="time_out" value="17:00" required readonly>
                                        <label for="time_out"><i class="fas fa-clock me-2"></i>Time Out (5:00 PM)</label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-custom btn-lg">
                                <i class="fas fa-save me-2"></i>Assign Employee
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-custom">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <a href="view_assignments.php" class="btn btn-outline-primary w-100 mb-2">
                            <i class="fas fa-list me-2"></i>View All Assignments
                        </a>
                        <a href="manage_employees.php" class="btn btn-outline-secondary w-100 mb-2">
                            <i class="fas fa-users-cog me-2"></i>Manage Employees
                        </a>
                        <a href="reports.php" class="btn btn-outline-info w-100">
                            <i class="fas fa-chart-bar me-2"></i>View Reports
                        </a>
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
