<?php
require_once '../includes/config.php';
requireUser();

$db = getDB();
$user_id = $_SESSION['user_id'];

// Get user info
$user = $db->query("SELECT u.*, n.organization_name as ngo_name FROM users u LEFT JOIN ngos n ON u.assigned_ngo_id = n.id WHERE u.id = $user_id")->fetch_assoc();

// Check if skills tables exist, if not show empty state gracefully
$skills_list = [];
$has_skills_table = false;

// Check if skill_assignments table exists
$table_check = $db->query("SHOW TABLES LIKE 'skill_assignments'");
if ($table_check && $table_check->num_rows > 0) {
    $has_skills_table = true;
    $skills_result = $db->query("SELECT sa.*, s.skill_name, s.description, s.category, n.organization_name as ngo_name 
                                  FROM skill_assignments sa 
                                  LEFT JOIN skills s ON sa.skill_id = s.id 
                                  LEFT JOIN ngos n ON sa.ngo_id = n.id 
                                  WHERE sa.user_id = $user_id 
                                  ORDER BY sa.assigned_date DESC");

    if ($skills_result) {
        while ($row = $skills_result->fetch_assoc()) {
            $skills_list[] = $row;
        }
    }
}

// Calculate stats
$total = count($skills_list);
$completed = 0;
$in_progress = 0;
$pending = 0;

foreach ($skills_list as $skill) {
    $status = strtolower($skill['status'] ?? 'pending');
    if ($status == 'completed') $completed++;
    elseif ($status == 'in progress' || $status == 'in_progress') $in_progress++;
    else $pending++;
}

$progress_percent = $total > 0 ? round(($completed / $total) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skill Development - Heal2Rise Book</title>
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
        .stats-card { background: white; border-radius: 15px; padding: 25px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .stats-card i { font-size: 2rem; margin-bottom: 10px; }
        .stats-card h3 { font-size: 2rem; font-weight: bold; margin-bottom: 5px; }
        .stats-card p { color: #6c757d; margin: 0; }
        .skill-card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); border-left: 4px solid var(--primary); transition: transform 0.2s; }
        .skill-card:hover { transform: translateY(-2px); }
        .skill-card.completed { border-left-color: #28a745; }
        .skill-card.in-progress { border-left-color: #ffc107; }
        .skill-card.pending { border-left-color: #17a2b8; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-in-progress { background: #fff3cd; color: #856404; }
        .status-pending { background: #cce5ff; color: #004085; }
        .progress { height: 10px; border-radius: 5px; }
        .category-badge { background: #e9ecef; color: #495057; padding: 4px 12px; border-radius: 12px; font-size: 0.75rem; }
        .empty-state { text-align: center; padding: 60px 20px; color: #6c757d; }
        .empty-state i { font-size: 48px; margin-bottom: 15px; color: #dee2e6; }
        .section-title { font-size: 1.1rem; font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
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
                <li><a href="user-sessions.php"><i class="fas fa-calendar-alt"></i> My Sessions</a></li>
                <li><a href="user-skills.php" class="active"><i class="fas fa-graduation-cap"></i> Skill Development</a></li>
                <li><a href="../api/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <div>
                    <h4 class="mb-0">Skill Development</h4>
                    <small class="text-muted">Track your skill-building progress and assignments</small>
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

            <?php if ($has_skills_table && $total > 0): ?>
            <!-- Stats Row -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stats-card">
                        <i class="fas fa-tasks text-primary"></i>
                        <h3><?php echo $total; ?></h3>
                        <p>Total Skills</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <i class="fas fa-check-circle text-success"></i>
                        <h3><?php echo $completed; ?></h3>
                        <p>Completed</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <i class="fas fa-spinner text-warning"></i>
                        <h3><?php echo $in_progress; ?></h3>
                        <p>In Progress</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <i class="fas fa-hourglass-start text-info"></i>
                        <h3><?php echo $pending; ?></h3>
                        <p>Pending</p>
                    </div>
                </div>
            </div>

            <!-- Overall Progress -->
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="mb-0">Overall Progress</h5>
                        <span class="fw-bold text-primary"><?php echo $progress_percent; ?>%</span>
                    </div>
                    <div class="progress">
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $progress_percent; ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- Skill Assignments -->
            <div class="section-title">
                <i class="fas fa-list text-primary"></i> My Skill Assignments
            </div>

            <?php foreach ($skills_list as $skill): 
                $status_class = str_replace([' ', '_'], '-', strtolower($skill['status'] ?? 'pending'));
            ?>
            <div class="skill-card <?php echo $status_class; ?>">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="category-badge mb-2 d-inline-block">
                            <i class="fas fa-tag me-1"></i> <?php echo htmlspecialchars($skill['category'] ?? 'General'); ?>
                        </span>
                        <h5 class="mb-1"><?php echo htmlspecialchars($skill['skill_name'] ?? 'Skill Assignment'); ?></h5>
                        <p class="text-muted mb-2"><?php echo htmlspecialchars($skill['description'] ?? 'No description available.'); ?></p>
                    </div>
                    <span class="status-badge status-<?php echo $status_class; ?>">
                        <?php echo ucwords(str_replace('_', ' ', $skill['status'] ?? 'Pending')); ?>
                    </span>
                </div>

                <div class="row text-muted small">
                    <div class="col-md-4">
                        <i class="fas fa-building me-1"></i> 
                        <strong>NGO:</strong> <?php echo htmlspecialchars($skill['ngo_name'] ?? 'Not Assigned'); ?>
                    </div>
                    <div class="col-md-4">
                        <i class="fas fa-calendar me-1"></i> 
                        <strong>Assigned:</strong> <?php echo isset($skill['assigned_date']) ? date('M d, Y', strtotime($skill['assigned_date'])) : 'N/A'; ?>
                    </div>
                    <div class="col-md-4">
                        <i class="fas fa-flag-checkered me-1"></i> 
                        <strong>Deadline:</strong> <?php echo !empty($skill['deadline']) ? date('M d, Y', strtotime($skill['deadline'])) : 'No deadline'; ?>
                    </div>
                </div>

                <?php if (!empty($skill['notes'])): ?>
                <div class="mt-3 p-3 bg-light rounded">
                    <small class="text-muted">
                        <i class="fas fa-sticky-note me-1"></i> 
                        <strong>Notes:</strong> <?php echo htmlspecialchars($skill['notes']); ?>
                    </small>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

            <?php else: ?>
            <!-- Empty State -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="empty-state">
                        <i class="fas fa-graduation-cap"></i>
                        <h5>No Skill Assignments Yet</h5>
                        <p class="mb-3">Your NGO hasn't assigned any skill development tasks yet.</p>
                        <div class="alert alert-info d-inline-block text-start">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> Skill assignments will appear here once your NGO assigns them to you.
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>