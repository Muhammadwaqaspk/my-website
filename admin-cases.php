<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();

// Handle case close
if (isset($_GET['close_case'])) {
    $case_id = intval($_GET['close_case']);
    $db->query("UPDATE cases SET status = 'completed', completed_at = NOW() WHERE id = $case_id");
    header("Location: admin-cases.php");
    exit();
}

// Get all cases with progress
$cases = $db->query("
    SELECT c.*, u.full_name as user_name, u.issue_type, n.organization_name as ngo_name,
           (SELECT improvement_level FROM progress_tracking WHERE user_id = c.user_id ORDER BY progress_date DESC LIMIT 1) as latest_progress,
           (SELECT COUNT(*) FROM progress_tracking WHERE user_id = c.user_id) as total_sessions
    FROM cases c 
    LEFT JOIN users u ON c.user_id = u.id 
    LEFT JOIN ngos n ON c.ngo_id = n.id 
    ORDER BY c.created_at DESC
");

// Get stats
$total_cases = $db->query("SELECT COUNT(*) as count FROM cases")->fetch_assoc()['count'];
$pending_cases = $db->query("SELECT COUNT(*) as count FROM cases WHERE status = 'pending'")->fetch_assoc()['count'];
$active_cases = $db->query("SELECT COUNT(*) as count FROM cases WHERE status = 'active'")->fetch_assoc()['count'];
$completed_cases = $db->query("SELECT COUNT(*) as count FROM cases WHERE status = 'completed'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cases - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root { --primary: #4A90A4; --secondary: #3A7A8C; }
        .sidebar { width: 260px; background: #1a1a2e; color: white; min-height: 100vh; position: fixed; }
        .sidebar-brand { padding: 20px; font-size: 1.3rem; font-weight: 700; color: white; text-decoration: none; display: block; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-menu { list-style: none; padding: 0; }
        .sidebar-menu li a { display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: var(--primary); color: white; }
        .sidebar-menu li a i { width: 25px; }
        .main-content { margin-left: 260px; padding: 20px; background: #f8f9fa; min-height: 100vh; }
        .stat-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); display: flex; align-items: center; gap: 15px; }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; color: white; }
        .table-card { background: white; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); overflow: hidden; }
        .table-header { padding: 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; }
        .top-bar { background: white; padding: 15px 25px; border-radius: 10px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-active { background: #d4edda; color: #155724; }
        .status-completed { background: #cce5ff; color: #004085; }
        .status-assigned { background: #e2e3e5; color: #383d41; }
        .status-ready_for_review { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <a href="admin-dashboard.php" class="sidebar-brand"><i class="fas fa-hands-holding-heart"></i> Heal2Rise</a>
            <div class="user-info" style="padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1);">
                <div style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #dc3545, #c82333); display: flex; align-items: center; justify-content: center; font-weight: 700; margin-bottom: 10px; color: white;">AD</div>
                <div><h6 class="mb-0 text-white"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Administrator'); ?></h6><small class="text-white-50">Super Admin</small></div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="admin-dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="admin-cases.php" class="active"><i class="fas fa-folder-open"></i> Cases</a></li>
                <li><a href="../api/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <div><h4 class="mb-0">Cases Management</h4><small class="text-muted">View and manage all cases</small></div>
            </div>

            <!-- Stats -->
            <div class="row g-4 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #4A90A4, #3A7A8C);"><i class="fas fa-folder-open"></i></div>
                        <div><h3 class="mb-0"><?php echo $total_cases; ?></h3><span class="text-muted">Total Cases</span></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #ffc107, #ff9800);"><i class="fas fa-clock"></i></div>
                        <div><h3 class="mb-0"><?php echo $pending_cases; ?></h3><span class="text-muted">Pending</span></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #28a745, #20c997);"><i class="fas fa-user-check"></i></div>
                        <div><h3 class="mb-0"><?php echo $active_cases; ?></h3><span class="text-muted">Active</span></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #17a2b8, #138496);"><i class="fas fa-check-circle"></i></div>
                        <div><h3 class="mb-0"><?php echo $completed_cases; ?></h3><span class="text-muted">Completed</span></div>
                    </div>
                </div>
            </div>

            <!-- Cases Table -->
            <div class="table-card">
                <div class="table-header">
                    <h5 class="mb-0"><i class="fas fa-folder-open text-primary me-2"></i>All Cases</h5>
                </div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Case #</th>
                                <th>User</th>
                                <th>Issue Type</th>
                                <th>Assigned NGO</th>
                                <th>Status</th>
                                <th>Sessions</th>
                                <th>Progress</th>
                                <th>Created</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($cases->num_rows === 0): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">No cases found</td></tr>
                            <?php else: while($case = $cases->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($case['case_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($case['user_name']); ?></td>
                                <td><?php echo ucfirst(str_replace('_', ' ', $case['issue_type'])); ?></td>
                                <td><?php echo $case['ngo_name'] ? htmlspecialchars($case['ngo_name']) : '<span class="text-muted">Not Assigned</span>'; ?></td>
                                <td><span class="status-badge status-<?php echo $case['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $case['status'])); ?></span></td>
                                <td><?php echo $case['total_sessions']; ?></td>
                                <td>
                                    <?php if ($case['latest_progress']): ?>
                                    <div class="progress" style="width: 80px;">
                                        <div class="progress-bar bg-success" style="width: <?php echo $case['latest_progress'] * 10; ?>%">
                                            <?php echo $case['latest_progress']; ?>
                                        </div>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-muted">No progress</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($case['created_at'])); ?></td>
                                <td>
                                    <?php if ($case['status'] === 'pending'): ?>
                                    <a href="../api/assign-case.php?id=<?php echo $case['id']; ?>" class="btn btn-sm btn-primary" onclick="return confirm('Auto-assign this case to an NGO?')">Assign</a>
                                    <?php elseif ($case['status'] === 'ready_for_review'): ?>
                                    <a href="?close_case=<?php echo $case['id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Close this case?')">Close</a>
                                    <?php else: ?>
                                    <a href="case-details.php?id=<?php echo $case['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>