<?php
require_once '../includes/config.php';
requireNGO(); // Only NGOs can access

$db = getDB();
$ngo_id = $_SESSION['user_id'];

// Get NGO info
$ngo = $db->query("SELECT * FROM ngos WHERE id = $ngo_id")->fetch_assoc();

// Get stats
$total_users = $db->query("SELECT COUNT(*) as count FROM users WHERE assigned_ngo_id = $ngo_id")->fetch_assoc()['count'];
$active_cases = $db->query("SELECT COUNT(*) as count FROM cases WHERE ngo_id = $ngo_id AND status = 'active'")->fetch_assoc()['count'];
$completed_cases = $db->query("SELECT COUNT(*) as count FROM cases WHERE ngo_id = $ngo_id AND status = 'completed'")->fetch_assoc()['count'];

// Get assigned users
$users = $db->query("SELECT u.*, c.case_number, c.status as case_status, c.id as case_id FROM users u LEFT JOIN cases c ON u.id = c.user_id WHERE u.assigned_ngo_id = $ngo_id ORDER BY u.created_at DESC LIMIT 5");

// Get today's sessions
$today = date('Y-m-d');
$sessions = $db->query("SELECT cs.*, u.full_name as user_name FROM counseling_sessions cs JOIN users u ON cs.user_id = u.id WHERE cs.ngo_id = $ngo_id AND cs.session_date = '$today' ORDER BY cs.session_time LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NGO Dashboard - <?php echo htmlspecialchars($ngo['organization_name']); ?></title>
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
        .dashboard-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .top-bar { background: white; padding: 15px 25px; border-radius: 10px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .user-info { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .user-avatar { width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #f093fb, #f5576c); display: flex; align-items: center; justify-content: center; font-weight: 700; margin-bottom: 10px; }
        .notification-btn { position: relative; width: 40px; height: 40px; border-radius: 50%; background: #f8f9fa; display: flex; align-items: center; justify-content: center; color: #666; text-decoration: none; }
        .notification-badge { position: absolute; top: -5px; right: -5px; background: #dc3545; color: white; border-radius: 50%; width: 20px; height: 20px; font-size: 0.7rem; display: flex; align-items: center; justify-content: center; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; }
        .status-active { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <a href="../index.php" class="sidebar-brand"><i class="fas fa-hands-holding-heart"></i> Heal2Rise</a>
            <div class="user-info">
                <div class="user-avatar"><?php echo substr($ngo['organization_name'], 0, 2); ?></div>
                <div><h6 class="mb-0"><?php echo htmlspecialchars($ngo['organization_name']); ?></h6><small class="text-white-50">NGO Partner</small></div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="ngo-dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="ngo-schedule-session.php"><i class="fas fa-calendar-alt"></i> Sessions</a></li>
                <li><a href="ngo-assign-skill.php"><i class="fas fa-graduation-cap"></i> Skills</a></li>
                <li><a href="../api/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                <li><a href="ngo-update-progress.php"><i class="fas fa-chart-line"></i> Update Progress</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <div><h4 class="mb-0">NGO Dashboard</h4><small class="text-muted">Manage your users and track their progress</small></div>
                <div class="d-flex align-items-center gap-3">
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown"><i class="fas fa-building me-2"></i><?php echo htmlspecialchars($ngo['organization_name']); ?></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="../api/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="row g-4 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #4A90A4, #3A7A8C);"><i class="fas fa-users"></i></div>
                        <div><h3 class="mb-0"><?php echo $total_users; ?></h3><span class="text-muted">Total Users</span></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #28a745, #20c997);"><i class="fas fa-user-check"></i></div>
                        <div><h3 class="mb-0"><?php echo $active_cases; ?></h3><span class="text-muted">Active Cases</span></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #ffc107, #ff9800);"><i class="fas fa-check-circle"></i></div>
                        <div><h3 class="mb-0"><?php echo $completed_cases; ?></h3><span class="text-muted">Completed</span></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #dc3545, #c82333);"><i class="fas fa-calendar-day"></i></div>
                        <div><h3 class="mb-0"><?php echo $sessions->num_rows; ?></h3><span class="text-muted">Today's Sessions</span></div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Assigned Users -->
                <div class="col-lg-8">
                    <div class="table-card">
                        <div class="table-header">
                            <h5 class="mb-0"><i class="fas fa-users text-primary me-2"></i>Assigned Users</h5>
                            <a href="ngo-users.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead class="table-light"><tr><th>User</th><th>Issue</th><th>Status</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php if ($users->num_rows === 0): ?>
                                    <tr><td colspan="4" class="text-center py-4 text-muted">No users assigned yet</td></tr>
                                    <?php else: while($user = $users->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($user['full_name']); ?></strong><br><small class="text-muted"><?php echo htmlspecialchars($user['city']); ?></small></td>
                                        <td><?php echo ucfirst(str_replace('_', ' ', $user['issue_type'])); ?></td>
                                        <td><span class="status-badge <?php echo $user['case_status'] === 'active' ? 'status-active' : 'status-pending'; ?>"><?php echo ucfirst($user['case_status'] ?? 'Pending'); ?></span></td>
                                        <td><a href="ngo-schedule-session.php?user_id=<?php echo $user['id']; ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-calendar me-1"></i> Schedule
</a></td>
                                    </tr>
                                    <?php endwhile; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Today's Sessions -->
                <div class="col-lg-4">
                    <div class="dashboard-card">
                        <h5 class="mb-4"><i class="fas fa-calendar-day text-primary me-2"></i>Today's Sessions</h5>
                        <?php if ($sessions->num_rows === 0): ?>
                        <p class="text-muted text-center py-4">No sessions scheduled for today</p>
                        <?php else: while($session = $sessions->fetch_assoc()): ?>
                        <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                            <div class="flex-shrink-0 bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;"><i class="fas fa-video"></i></div>
                            <div class="ms-3">
                                <h6 class="mb-0"><?php echo htmlspecialchars($session['user_name']); ?></h6>
                                <small class="text-muted"><?php echo date('h:i A', strtotime($session['session_time'])); ?> - <?php echo ucfirst($session['session_type']); ?></small>
                            </div>
                        </div>
                        <?php endwhile; endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>