a<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'employee') {
    header("Location: login.php");
    exit();
}

include 'db.php';

$user_id = $_SESSION['user_id'];
$sql = "SELECT a.id, a.project, a.assignment_date, a.time_in, a.time_out
        FROM assignments a
        WHERE a.employee_id = $user_id
        ORDER BY a.assignment_date DESC, a.time_in ASC";
$result = $conn->query($sql);

// Get today's assignments
$today = date('Y-m-d');
$sql_today = "SELECT COUNT(*) as today_count FROM assignments WHERE employee_id = $user_id AND assignment_date = '$today'";
$today_result = $conn->query($sql_today);
$today_count = $today_result->fetch_assoc()['today_count'];

// Get upcoming assignments (next 7 days)
$sql_upcoming = "SELECT COUNT(*) as upcoming_count FROM assignments WHERE employee_id = $user_id AND assignment_date > '$today' AND assignment_date <= DATE_ADD('$today', INTERVAL 7 DAY)";
$upcoming_result = $conn->query($sql_upcoming);
$upcoming_count = $upcoming_result->fetch_assoc()['upcoming_count'];

// Get total assignments
$sql_total = "SELECT COUNT(*) as total_count FROM assignments WHERE employee_id = $user_id";
$total_result = $conn->query($sql_total);
$total_count = $total_result->fetch_assoc()['total_count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Assignments - <?php echo $_SESSION['name']; ?></title>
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
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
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
        .table-custom {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .table-custom thead {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }
        .table-custom tbody tr:hover {
            background-color: rgba(33, 150, 243, 0.1);
            transform: scale(1.01);
            transition: all 0.2s ease;
        }
        .project-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .project-e-learning { background: linear-gradient(135deg, #FF6B6B 0%, #EE5A24 100%); color: white; }
        .project-qmer { background: linear-gradient(135deg, #4ECDC4 0%, #44A08D 100%); color: white; }
        .project-dts { background: linear-gradient(135deg, #45B7D1 0%, #96CEB4 100%); color: white; }
        .project-ebpls { background: linear-gradient(135deg, #FECA57 0%, #FF9FF3 100%); color: black; }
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
        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .time-display {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2196F3;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-user-circle me-2"></i>My Dashboard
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
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-2"><i class="fas fa-calendar-check me-2"></i>My Assignments</h2>
                    <p class="mb-0 opacity-75">Track your project assignments and schedule</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="time-display">
                        <i class="fas fa-clock me-2"></i><?php echo date('l, F j, Y'); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stats-card card-custom">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-day fa-3x mb-3 stats-icon"></i>
                        <h3><?php echo $today_count; ?></h3>
                        <p class="mb-0">Today's Assignments</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card card-custom">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-week fa-3x mb-3 stats-icon"></i>
                        <h3><?php echo $upcoming_count; ?></h3>
                        <p class="mb-0">Upcoming (7 days)</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card card-custom">
                    <div class="card-body text-center">
                        <i class="fas fa-history fa-3x mb-3 stats-icon"></i>
                        <h3><?php echo $total_count; ?></h3>
                        <p class="mb-0">Total Assignments</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Assignments Table -->
        <div class="card card-custom">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>All My Assignments</h5>
            </div>
            <div class="card-body">
                <?php if ($result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-project-diagram me-2"></i>Project</th>
                                    <th><i class="fas fa-calendar me-2"></i>Date</th>
                                    <th><i class="fas fa-clock me-2"></i>Time In</th>
                                    <th><i class="fas fa-clock me-2"></i>Time Out</th>
                                    <th><i class="fas fa-info-circle me-2"></i>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $result->fetch_assoc()):
                                    $project_class = 'project-' . strtolower(str_replace(' ', '-', $row['project']));
                                    $assignment_date = $row['assignment_date'];
                                    $today = date('Y-m-d');

                                    if ($assignment_date < $today) {
                                        $status = '<span class="badge bg-secondary">Completed</span>';
                                    } elseif ($assignment_date == $today) {
                                        $status = '<span class="badge bg-success">Today</span>';
                                    } else {
                                        $status = '<span class="badge bg-primary">Upcoming</span>';
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <span class="project-badge <?php echo $project_class; ?>">
                                            <?php echo $row['project']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($row['assignment_date'])); ?></td>
                                    <td><?php echo date('g:i A', strtotime($row['time_in'])); ?></td>
                                    <td><?php echo date('g:i A', strtotime($row['time_out'])); ?></td>
                                    <td><?php echo $status; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No Assignments Found</h4>
                        <p class="text-muted">You don't have any assignments scheduled yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
