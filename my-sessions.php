<?php
require_once '../includes/config.php';
requireUser();

$db = getDB();
$user_id = $_SESSION['user_id'];

// Get user info
$user = $db->query("SELECT u.*, n.organization_name as ngo_name FROM users u LEFT JOIN ngos n ON u.assigned_ngo_id = n.id WHERE u.id = $user_id")->fetch_assoc();

// Get all sessions for this user
$all_sessions = $db->query("SELECT cs.*, n.organization_name as ngo_name FROM counseling_sessions cs LEFT JOIN ngos n ON cs.ngo_id = n.id WHERE cs.user_id = $user_id ORDER BY cs.session_date DESC, cs.session_time DESC");

$sessions_list = [];
while ($row = $all_sessions->fetch_assoc()) {
    $sessions_list[] = $row;
}

// Separate upcoming and past
$upcoming = [];
$past = [];
$today = date('Y-m-d');
$now_time = date('H:i:s');

foreach ($sessions_list as $session) {
    $session_datetime = $session['session_date'] . ' ' . $session['session_time'];
    $current_datetime = $today . ' ' . $now_time;
    
    if ($session['session_date'] > $today || ($session['session_date'] == $today && $session['session_time'] >= $now_time)) {
        if ($session['status'] != 'cancelled') {
            $upcoming[] = $session;
        } else {
            $past[] = $session;
        }
    } else {
        $past[] = $session;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Sessions - Heal2Rise Book</title>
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
        .top-bar { background: white; padding: 15px 25px; border-radius: 10px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .user-info { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .user-avatar { width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #4A90A4, #3A7A8C); display: flex; align-items: center; justify-content: center; font-weight: 700; margin-bottom: 10px; }
        .session-card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); border-left: 4px solid var(--primary); transition: transform 0.2s; }
        .session-card:hover { transform: translateY(-2px); }
        .session-card.upcoming { border-left-color: #ffc107; }
        .session-card.completed { border-left-color: #28a745; }
        .session-card.cancelled { border-left-color: #dc3545; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .status-scheduled { background: #fff3cd; color: #856404; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .status-active { background: #d4edda; color: #155724; }
        .empty-state { text-align: center; padding: 60px 20px; color: #6c757d; }
        .empty-state i { font-size: 48px; margin-bottom: 15px; color: #dee2e6; }
        .section-title { font-size: 1.1rem; font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .stats-row { display: flex; gap: 15px; margin-bottom: 25px; }
        .stat-pill { background: white; padding: 12px 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); display: flex; align-items: center; gap: 10px; }
        .stat-pill i { font-size: 1.2rem; }
        .stat-pill.upcoming i { color: #ffc107; }
        .stat-pill.completed i { color: #28a745; }
        .stat-pill.total i { color: var(--primary); }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <a href="../index.html" class="sidebar-brand"><i class="fas fa-hands-holding-heart"></i> Heal2Rise</a>
            <div class="user-info">
                <div class="user-avatar"><?php echo substr($user['full_name'], 0, 2); ?></div>
                <div><h6 class="mb-0"><?php echo htmlspecialchars($user['full_name']); ?></h6><small class="text-white-50">User</small></div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="user-dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="my-sessions.php" class="active"><i class="fas fa-calendar-alt"></i> My Sessions</a></li>
                <li><a href="user-skills.php"><i class="fas fa-graduation-cap"></i> Skill Development</a></li>
                <li><a href="../api/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <div>
                    <h4 class="mb-0">My Sessions</h4>
                    <small class="text-muted">View all your counseling sessions and appointments</small>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-2"></i><?php echo htmlspecialchars($user['full_name']); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="../api/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-row">
                <div class="stat-pill total">
                    <i class="fas fa-calendar-check"></i>
                    <div><strong><?php echo count($sessions_list); ?></strong> <span class="text-muted">Total</span></div>
                </div>
                <div class="stat-pill upcoming">
                    <i class="fas fa-clock"></i>
                    <div><strong><?php echo count($upcoming); ?></strong> <span class="text-muted">Upcoming</span></div>
                </div>
                <div class="stat-pill completed">
                    <i class="fas fa-check-circle"></i>
                    <div><strong><?php echo count($past); ?></strong> <span class="text-muted">Past</span></div>
                </div>
            </div>

            <!-- Upcoming Sessions -->
            <div class="section-title">
                <i class="fas fa-clock text-warning"></i> Upcoming Sessions
            </div>
            <?php if (count($upcoming) > 0): ?>
                <?php foreach ($upcoming as $session): ?>
                <div class="session-card upcoming">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="mb-2"><?php echo ucfirst(htmlspecialchars($session['session_type'] ?? 'Counseling Session')); ?></h5>
                            <p class="mb-1 text-muted">
                                <i class="fas fa-building me-2 text-primary"></i>
                                <?php echo htmlspecialchars($session['ngo_name'] ?? 'Not Assigned'); ?>
                            </p>
                            <p class="mb-1 text-muted">
                                <i class="fas fa-calendar me-2 text-primary"></i>
                                <?php echo date('l, M d, Y', strtotime($session['session_date'])); ?>
                            </p>
                            <p class="mb-0 text-muted">
                                <i class="fas fa-clock me-2 text-primary"></i>
                                <?php echo date('h:i A', strtotime($session['session_time'])); ?>
                            </p>
                        </div>
                        <span class="status-badge status-<?php echo $session['status']; ?>">
                            <?php echo ucfirst($session['status']); ?>
                        </span>
                    </div>
                    <?php if ($session['notes']): ?>
                    <div class="mt-3 p-2 bg-light rounded">
                        <small class="text-muted"><i class="fas fa-sticky-note me-1"></i> <?php echo htmlspecialchars($session['notes']); ?></small>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="session-card">
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        <h5>No Upcoming Sessions</h5>
                        <p>No upcoming sessions scheduled. Your NGO will schedule sessions soon.</p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Past Sessions -->
            <div class="section-title mt-5">
                <i class="fas fa-history text-success"></i> Past Sessions
            </div>
            <?php if (count($past) > 0): ?>
                <?php foreach ($past as $session): ?>
                <div class="session-card <?php echo $session['status']; ?>">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="mb-2"><?php echo ucfirst(htmlspecialchars($session['session_type'] ?? 'Counseling Session')); ?></h5>
                            <p class="mb-1 text-muted">
                                <i class="fas fa-building me-2 text-primary"></i>
                                <?php echo htmlspecialchars($session['ngo_name'] ?? 'Not Assigned'); ?>
                            </p>
                            <p class="mb-1 text-muted">
                                <i class="fas fa-calendar me-2 text-primary"></i>
                                <?php echo date('l, M d, Y', strtotime($session['session_date'])); ?>
                            </p>
                            <p class="mb-0 text-muted">
                                <i class="fas fa-clock me-2 text-primary"></i>
                                <?php echo date('h:i A', strtotime($session['session_time'])); ?>
                            </p>
                        </div>
                        <span class="status-badge status-<?php echo $session['status']; ?>">
                            <?php echo ucfirst($session['status']); ?>
                        </span>
                    </div>
                    <?php if ($session['feedback']): ?>
                    <div class="mt-3 p-2 bg-light rounded">
                        <small class="text-muted"><i class="fas fa-comment me-1"></i> Feedback: <?php echo htmlspecialchars($session['feedback']); ?></small>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="session-card">
                    <div class="empty-state">
                        <i class="fas fa-clipboard-list"></i>
                        <h5>No Past Sessions</h5>
                        <p>You haven't completed any sessions yet.</p>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
