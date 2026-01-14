    <?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

include 'db.php';

// Get total assignments and employees
$sql_stats = "SELECT COUNT(*) as total_assignments, COUNT(DISTINCT employee_id) as total_employees FROM assignments";
$stats = $conn->query($sql_stats)->fetch_assoc();

// Get assignments by project
$sql_projects = "SELECT project, COUNT(*) as count FROM assignments GROUP BY project ORDER BY count DESC";
$projects = $conn->query($sql_projects);

// Get monthly trends (last 12 months)
$sql_monthly = "SELECT DATE_FORMAT(assignment_date, '%Y-%m') as month, COUNT(*) as count
                FROM assignments
                WHERE assignment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                GROUP BY DATE_FORMAT(assignment_date, '%Y-%m')
                ORDER BY month";
$monthly = $conn->query($sql_monthly);

// Get assignments by status
$today = date('Y-m-d');
$sql_status = "SELECT
                SUM(CASE WHEN assignment_date < '$today' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN assignment_date = '$today' THEN 1 ELSE 0 END) as today,
                SUM(CASE WHEN assignment_date > '$today' THEN 1 ELSE 0 END) as upcoming
               FROM assignments";
$status = $conn->query($sql_status)->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Employee Scheduling System</title>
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
        .chart-container {
            position: relative;
            height: 300px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="PGL logo.jpg" alt="PGL Logo" height="40" class="me-2">
                <i class="fas fa-chart-bar me-2"></i>Reports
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
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stats-card card-custom">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-3x mb-3"></i>
                        <h3><?php echo $stats['total_employees']; ?></h3>
                        <p class="mb-0">Total Employees</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card card-custom">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-alt fa-3x mb-3"></i>
                        <h3><?php echo $stats['total_assignments']; ?></h3>
                        <p class="mb-0">Total Assignments</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card card-custom">
                    <div class="card-body text-center">
                        <i class="fas fa-check-circle fa-3x mb-3"></i>
                        <h3><?php echo $status['completed']; ?></h3>
                        <p class="mb-0">Completed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card card-custom">
                    <div class="card-body text-center">
                        <i class="fas fa-clock fa-3x mb-3"></i>
                        <h3><?php echo $status['upcoming']; ?></h3>
                        <p class="mb-0">Upcoming</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card card-custom">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-project-diagram me-2"></i>Assignments by Project</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($projects->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Project</th>
                                            <th>Assignments</th>
                                            <th>Percentage</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($row = $projects->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['project']); ?></td>
                                                <td><?php echo $row['count']; ?></td>
                                                <td><?php echo round(($row['count'] / $stats['total_assignments']) * 100, 1); ?>%</td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No assignments found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card card-custom">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Monthly Trends</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($monthly->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Month</th>
                                            <th>Assignments</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($row = $monthly->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo date('M Y', strtotime($row['month'] . '-01')); ?></td>
                                                <td><?php echo $row['count']; ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No data available for the last 12 months.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

        <div class="text-center mt-4">
            <a href="admin.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Home
            </a>
        </div>
    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
