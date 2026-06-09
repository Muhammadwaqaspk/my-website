<?php
require_once '../includes/config.php';
requireAdmin(); // Only admin can access

$db = getDB();

// Get real stats
$total_users = $db->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_ngos = $db->query("SELECT COUNT(*) as count FROM ngos WHERE status = 'approved'")->fetch_assoc()['count'];
$pending_ngos = $db->query("SELECT COUNT(*) as count FROM ngos WHERE status = 'pending'")->fetch_assoc()['count'];
$total_cases = $db->query("SELECT COUNT(*) as count FROM cases")->fetch_assoc()['count'];
$pending_cases = $db->query("SELECT COUNT(*) as count FROM cases WHERE status = 'pending'")->fetch_assoc()['count'];

// Get pending NGO approvals
$ngo_result = $db->query("SELECT * FROM ngos WHERE status = 'pending' ORDER BY created_at DESC LIMIT 5");

// Get recent users
$user_result = $db->query("SELECT u.*, c.case_number, c.status as case_status FROM users u LEFT JOIN cases c ON u.id = c.user_id ORDER BY u.created_at DESC LIMIT 5");

// Get issue distribution for chart
$issue_data = $db->query("SELECT issue_type, COUNT(*) as count FROM users GROUP BY issue_type");
$issue_labels = [];
$issue_counts = [];
while ($row = $issue_data->fetch_assoc()) {
    $issue_labels[] = ucfirst(str_replace('_', ' ', $row['issue_type']));
    $issue_counts[] = $row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Heal2Rise Book</title>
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
        .stat-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; color: white; }
        .table-card { background: white; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); overflow: hidden; }
        .table-header { padding: 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; }
        .custom-table th { background: #f8f9fa; font-weight: 600; }
        .dashboard-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .top-bar { background: white; padding: 15px 25px; border-radius: 10px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .user-info { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .user-avatar { width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #dc3545, #c82333); display: flex; align-items: center; justify-content: center; font-weight: 700; margin-bottom: 10px; }
        .notification-btn { position: relative; width: 40px; height: 40px; border-radius: 50%; background: #f8f9fa; display: flex; align-items: center; justify-content: center; color: #666; text-decoration: none; }
        .notification-badge { position: absolute; top: -5px; right: -5px; background: #dc3545; color: white; border-radius: 50%; width: 20px; height: 20px; font-size: 0.7rem; display: flex; align-items: center; justify-content: center; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <a href="index.html" class="sidebar-brand"><i class="fas fa-hands-holding-heart"></i> Heal2Rise</a>
            <div class="user-info">
                <div class="user-avatar">AD</div>
                <div><h6 class="mb-0"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Administrator'); ?></h6><small class="text-white-50">Super Admin</small></div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="admin-dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="admin-cases.php"><i class="fas fa-folder-open"></i> Cases Progress <?php if($pending_cases > 0): ?><span class="badge bg-danger ms-2"><?php echo $pending_cases; ?></span><?php endif; ?></a></li>
                <li><a href="../api/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="top-bar">
                <div><h4 class="mb-0">Admin Dashboard</h4><small class="text-muted">Platform overview and management</small></div>
                <div class="d-flex align-items-center gap-3">
                    <a href="#" class="notification-btn"><i class="fas fa-bell"></i><span class="notification-badge"><?php echo $pending_ngos + $pending_cases; ?></span></a>
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown"><i class="fas fa-user-shield me-2"></i>Admin</button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="../api/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row g-4 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card d-flex align-items-center gap-3">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #4A90A4, #3A7A8C);"><i class="fas fa-users"></i></div>
                        <div><h3 class="mb-0"><?php echo $total_users; ?></h3><span class="text-muted">Total Users</span></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card d-flex align-items-center gap-3">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #28a745, #20c997);"><i class="fas fa-building"></i></div>
                        <div><h3 class="mb-0"><?php echo $total_ngos; ?></h3><span class="text-muted">Partner NGOs</span></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card d-flex align-items-center gap-3">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #ffc107, #ff9800);"><i class="fas fa-folder-open"></i></div>
                        <div><h3 class="mb-0"><?php echo $total_cases; ?></h3><span class="text-muted">Total Cases</span></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card d-flex align-items-center gap-3">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #dc3545, #c82333);"><i class="fas fa-clock"></i></div>
                        <div><h3 class="mb-0"><?php echo $pending_cases; ?></h3><span class="text-muted">Pending Cases</span></div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Pending NGO Approvals -->
                <div class="col-lg-6">
                    <div class="table-card">
                        <div class="table-header">
                            <h5 class="mb-0"><i class="fas fa-clock text-warning me-2"></i>Pending NGO Approvals</h5>
                            <a href="admin-ngos.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table custom-table mb-0">
                                <thead><tr><th>Organization</th><th>Location</th><th>Date</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php if ($ngo_result->num_rows === 0): ?>
                                    <tr><td colspan="4" class="text-center py-4 text-muted">No pending NGO approvals</td></tr>
                                    <?php else: while($ngo = $ngo_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($ngo['organization_name']); ?></strong><br><small class="text-muted"><?php echo htmlspecialchars($ngo['registration_number']); ?></small></td>
                                        <td><?php echo htmlspecialchars($ngo['city']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($ngo['created_at'])); ?></td>
                                        <td>
                                            <a href="api/approve-ngo.php?id=<?php echo $ngo['id']; ?>&action=approve" class="btn btn-sm btn-success me-1" onclick="return confirm('Approve this NGO?')"><i class="fas fa-check"></i></a>
                                            <a href="api/approve-ngo.php?id=<?php echo $ngo['id']; ?>&action=reject" class="btn btn-sm btn-danger" onclick="return confirm('Reject this NGO?')"><i class="fas fa-times"></i></a>
                                        </td>
                                    </tr>
                                    <?php endwhile; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Users -->
                <div class="col-lg-6">
                    <div class="table-card">
                        <div class="table-header">
                            <h5 class="mb-0"><i class="fas fa-user-plus text-primary me-2"></i>Recent Registrations</h5>
                            <a href="admin-users.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table custom-table mb-0">
                                <thead><tr><th>User</th><th>Issue</th><th>Status</th><th>Date</th></tr></thead>
                                <tbody>
                                    <?php if ($user_result->num_rows === 0): ?>
                                    <tr><td colspan="4" class="text-center py-4 text-muted">No users registered yet</td></tr>
                                    <?php else: while($user = $user_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                        <td><?php echo ucfirst(str_replace('_', ' ', $user['issue_type'])); ?></td>
                                        <td><span class="badge bg-<?php echo $user['case_status'] === 'pending' ? 'warning' : ($user['case_status'] === 'assigned' ? 'success' : 'info'); ?>"><?php echo ucfirst($user['case_status'] ?? 'Pending'); ?></span></td>
                                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    </tr>
                                    <?php endwhile; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
    </script>
</body>
</html>
