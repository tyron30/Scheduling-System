<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

// Check for success message from assignment creation
$success_message = '';
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $success_message = "Employee assignment has been successfully created and added to the system.";
}

$sql = "SELECT a.id, e.name as employee_name, a.project, a.assignment_date, a.time_in, a.time_out
        FROM assignments a
        JOIN employees e ON a.employee_id = e.id
        ORDER BY a.assignment_date DESC, a.time_in ASC";
$result = $conn->query($sql);

// Get filter parameters
$filter_project = isset($_GET['project']) ? $_GET['project'] : '';
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';

// Apply filters if provided
$where_conditions = [];
if ($filter_project) {
    $where_conditions[] = "a.project = '" . $conn->real_escape_string($filter_project) . "'";
}
if ($filter_date) {
    $where_conditions[] = "a.assignment_date = '" . $conn->real_escape_string($filter_date) . "'";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$sql_filtered = "SELECT a.id, e.name as employee_name, a.project, a.assignment_date, a.time_in, a.time_out
                 FROM assignments a
                 JOIN employees e ON a.employee_id = e.id
                 $where_clause
                 ORDER BY a.assignment_date DESC, a.time_in ASC";
$result_filtered = $conn->query($sql_filtered);

// Get unique projects for filter dropdown
$sql_projects = "SELECT DISTINCT project FROM assignments ORDER BY project";
$projects_result = $conn->query($sql_projects);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Assignments - Employee Scheduling System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar-custom {
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .card-custom {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .table-custom {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .project-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 600;
        }
        .project-elearning { background-color: #2196F3; color: white; }
        .project-qmer { background-color: #2196F3; color: white; }
        .project-dts { background-color: #FF9800; color: white; }
        .project-ebpls { background-color: #9C27B0; color: white; }
        .btn-custom {
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
            border: none;
            border-radius: 8px;
            font-weight: 600;
            transition: transform 0.2s;
        }
        .btn-custom:hover {
            transform: translateY(-2px);
            background: linear-gradient(135deg, #1976D2 0%, #1565C0 100%);
        }
        .filter-card {
            background: linear-gradient(135deg, #f5f5f5 0%, #e8e8e8 100%);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-list me-2"></i>All Assignments
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="navbar-text me-3">
                            <i class="fas fa-user me-1"></i><?php echo $_SESSION['name']; ?>
                        </span>
                    </li>
                    <?php if ($_SESSION['role'] == 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="admin.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="employee.php">
                                <i class="fas fa-user-circle me-2"></i>My Dashboard
                            </a>
                        </li>
                    <?php endif; ?>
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
        <!-- Filters -->
        <div class="card filter-card card-custom mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filter Assignments</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="row g-3">
                    <div class="col-md-4">
                        <label for="project" class="form-label">Project</label>
                        <select class="form-select" name="project" id="project">
                            <option value="">All Projects</option>
                            <?php while($project = $projects_result->fetch_assoc()): ?>
                                <option value="<?php echo $project['project']; ?>" <?php echo ($filter_project == $project['project']) ? 'selected' : ''; ?>>
                                    <?php echo $project['project']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="date" class="form-label">Date</label>
                        <input type="date" class="form-control" name="date" id="date" value="<?php echo $filter_date; ?>">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-custom me-2">
                            <i class="fas fa-search me-1"></i>Filter
                        </button>
                        <a href="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-1"></i>Clear
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Assignments Table -->
        <div class="card card-custom">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Assignments Overview</h5>
                <span class="badge bg-primary"><?php echo $result_filtered->num_rows; ?> assignments</span>
            </div>
            <div class="card-body">
                <?php if ($result_filtered->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-custom">
                            <thead class="table-dark">
                                <tr>
                                    <th><i class="fas fa-user me-2"></i>Employee</th>
                                    <th><i class="fas fa-project-diagram me-2"></i>Project</th>
                                    <th><i class="fas fa-calendar me-2"></i>Date</th>
                                    <th><i class="fas fa-clock me-2"></i>Time In</th>
                                    <th><i class="fas fa-clock me-2"></i>Time Out</th>
                                    <th><i class="fas fa-info-circle me-2"></i>Status</th>
                                    <?php if ($_SESSION['role'] == 'admin'): ?>
                                        <th><i class="fas fa-cogs me-2"></i>Actions</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $result_filtered->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['employee_name']); ?></td>
                                        <td>
                                            <span class="project-badge project-<?php echo strtolower(str_replace('-', '', $row['project'])); ?>">
                                                <?php echo htmlspecialchars($row['project']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($row['assignment_date'])); ?></td>
                                        <td><?php echo date('H:i', strtotime($row['time_in'])); ?></td>
                                        <td><?php echo date('H:i', strtotime($row['time_out'])); ?></td>
                                        <td>
                                            <?php
                                            $today = date('Y-m-d');
                                            $assignment_date = $row['assignment_date'];
                                            if ($assignment_date < $today) {
                                                echo '<span class="badge bg-secondary">Completed</span>';
                                            } elseif ($assignment_date == $today) {
                                                echo '<span class="badge bg-success">Today</span>';
                                            } else {
                                                echo '<span class="badge bg-primary">Upcoming</span>';
                                            }
                                            ?>
                                        </td>
                                        <?php if ($_SESSION['role'] == 'admin'): ?>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="edit_assignment.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit Assignment">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" title="Delete Assignment" onclick="return confirm('Are you sure you want to delete this assignment?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-times fa-4x text-muted mb-4"></i>
                        <h4 class="text-muted">No assignments found</h4>
                        <p class="text-muted">
                            <?php if ($filter_project || $filter_date): ?>
                                No assignments match your filter criteria. Try adjusting your filters.
                            <?php else: ?>
                                There are no assignments in the system yet.
                            <?php endif; ?>
                        </p>
                        <?php if ($filter_project || $filter_date): ?>
                            <a href="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="btn btn-custom">
                                <i class="fas fa-times me-1"></i>Clear Filters
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="text-center mt-4">
            <a href="admin.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Home
            </a>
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
