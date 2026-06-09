<?php
require_once '../includes/config.php';
requireUser();

$db = getDB();
$user_id = $_SESSION['user_id'];

// Get user info
$user = $db->query("SELECT u.*, n.organization_name as ngo_name FROM users u LEFT JOIN ngos n ON u.assigned_ngo_id = n.id WHERE u.id = $user_id")->fetch_assoc();

// Handle new case submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_case'])) {
    $issue_type = clean($_POST['issue_type']);
    $issue_description = clean($_POST['issue_description']);
    $city = clean($_POST['city']);

    // Generate case number
    $case_number = 'CASE-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

    // Insert case
    $stmt = $db->prepare("INSERT INTO cases (user_id, case_number, issue_type, description, city, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
    $stmt->bind_param("issss", $user_id, $case_number, $issue_type, $issue_description, $city);
    $stmt->execute();
    $case_id = $stmt->insert_id;

    // Auto-assign NGO
    autoConnectNGO($case_id, $issue_type, $city);

    // Success message
    $success_msg = "Case submitted successfully! NGO has been auto-assigned.";
}

// Get stats
$total_sessions = $db->query("SELECT COUNT(*) as count FROM counseling_sessions WHERE user_id = $user_id")->fetch_assoc()['count'];
$completed_sessions = $db->query("SELECT COUNT(*) as count FROM counseling_sessions WHERE user_id = $user_id AND status = 'completed'")->fetch_assoc()['count'];
$upcoming_sessions = $db->query("SELECT COUNT(*) as count FROM counseling_sessions WHERE user_id = $user_id AND status = 'scheduled' AND session_date >= CURDATE()")->fetch_assoc()['count'];

// Get case info
$case = $db->query("SELECT * FROM cases WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 1")->fetch_assoc();

// Get upcoming sessions
$sessions = $db->query("SELECT cs.*, n.organization_name as ngo_name FROM counseling_sessions cs LEFT JOIN ngos n ON cs.ngo_id = n.id WHERE cs.user_id = $user_id AND cs.session_date >= CURDATE() ORDER BY cs.session_date, cs.session_time LIMIT 5");

// Get progress tracking
$progress = $db->query("SELECT * FROM progress_tracking WHERE user_id = $user_id ORDER BY progress_date DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Heal2Rise Book</title>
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
        .user-avatar { width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #4A90A4, #3A7A8C); display: flex; align-items: center; justify-content: center; font-weight: 700; margin-bottom: 10px; }
        .progress-circle { position: relative; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; }
        .status-active { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .btn-submit-case { background: linear-gradient(135deg, #4A90A4, #3A7A8C); color: white; border: none; padding: 12px 24px; border-radius: 10px; font-weight: 600; }
        .btn-submit-case:hover { background: linear-gradient(135deg, #3A7A8C, #4A90A4); color: white; }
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
                <li><a href="user-dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="my-sessions.php"><i class="fas fa-calendar-alt"></i> My Sessions</a></li>
                <li><a href="../api/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <div><h4 class="mb-0">Dashboard</h4><small class="text-muted">Welcome back! Here's your healing journey overview.</small></div>
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-submit-case" data-bs-toggle="modal" data-bs-target="#newCaseModal">
                        <i class="fas fa-plus-circle me-2"></i>Submit New Case
                    </button>
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown"><i class="fas fa-user-circle me-2"></i><?php echo htmlspecialchars($user['full_name']); ?></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="../api/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <?php if (isset($success_msg)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="row g-4 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #4A90A4, #3A7A8C);"><i class="fas fa-calendar-check"></i></div>
                        <div><h3 class="mb-0"><?php echo $total_sessions; ?></h3><span class="text-muted">Total Sessions</span></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #28a745, #20c997);"><i class="fas fa-check-circle"></i></div>
                        <div><h3 class="mb-0"><?php echo $completed_sessions; ?></h3><span class="text-muted">Completed</span></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #ffc107, #ff9800);"><i class="fas fa-clock"></i></div>
                        <div><h3 class="mb-0"><?php echo $upcoming_sessions; ?></h3><span class="text-muted">Upcoming</span></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #dc3545, #c82333);"><i class="fas fa-building"></i></div>
                        <div><h3 class="mb-0"><?php echo $user['ngo_name'] ? 'Active' : 'Pending'; ?></h3><span class="text-muted">NGO Status</span></div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Current Status -->
                <div class="col-lg-4">
                    <div class="dashboard-card text-center">
                        <h5 class="mb-4"><i class="fas fa-info-circle text-primary me-2"></i>Current Status</h5>
                        <?php if ($case): ?>
                        <div class="mb-3">
                            <span class="badge bg-<?php echo $case['status'] === 'completed' ? 'success' : ($case['status'] === 'active' ? 'primary' : 'warning'); ?> fs-6 px-3 py-2">
                                <?php echo ucfirst($case['status']); ?>
                            </span>
                        </div>
                        <p class="text-muted">Case #: <?php echo htmlspecialchars($case['case_number']); ?></p>
                        <?php else: ?>
                        <p class="text-muted">No active case found</p>
                        <?php endif; ?>
                        <hr>
                        <div class="d-flex justify-content-between"><span>Assigned NGO</span><span class="fw-bold text-primary"><?php echo $user['ngo_name'] ?? 'Pending Assignment'; ?></span></div>
                        <div class="d-flex justify-content-between mt-2"><span>Issue Type</span><span class="fw-bold"><?php echo ucfirst(str_replace('_', ' ', $user['issue_type'])); ?></span></div>
                    </div>
                </div>

                <!-- Upcoming Sessions -->
                <div class="col-lg-8">
                    <div class="table-card">
                        <div class="table-header">
                            <h5 class="mb-0"><i class="fas fa-calendar-alt text-primary me-2"></i>Upcoming Sessions</h5>
                            <a href="user-sessions.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead class="table-light"><tr><th>Date & Time</th><th>NGO</th><th>Type</th><th>Status</th></tr></thead>
                                <tbody>
                                    <?php if ($sessions->num_rows === 0): ?>
                                    <tr><td colspan="4" class="text-center py-4 text-muted">No upcoming sessions scheduled</td></tr>
                                    <?php else: while($session = $sessions->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?php echo date('M d, Y', strtotime($session['session_date'])); ?></strong><br><small class="text-muted"><?php echo date('h:i A', strtotime($session['session_time'])); ?></small></td>
                                        <td><?php echo htmlspecialchars($session['ngo_name'] ?? 'TBD'); ?></td>
                                        <td><span class="badge bg-info"><?php echo ucfirst($session['session_type']); ?></span></td>
                                        <td><span class="status-badge <?php echo $session['status'] === 'scheduled' ? 'status-active' : 'status-pending'; ?>"><?php echo ucfirst($session['status']); ?></span></td>
                                    </tr>
                                    <?php endwhile; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Progress Timeline -->
            <div class="row g-4 mt-2">
                <div class="col-12">
                    <div class="dashboard-card">
                        <h5 class="mb-4"><i class="fas fa-history text-primary me-2"></i>Recent Progress</h5>
                        <?php if ($progress->num_rows === 0): ?>
                        <p class="text-muted text-center py-4">No progress records yet. Your NGO will update this soon.</p>
                        <?php else: while($p = $progress->fetch_assoc()): ?>
                        <div class="d-flex mb-3 pb-3 border-bottom">
                            <div class="flex-shrink-0 bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;"><i class="fas fa-chart-line"></i></div>
                            <div class="ms-3">
                                <h6 class="mb-1">Progress Assessment - <?php echo date('M d, Y', strtotime($p['progress_date'])); ?></h6>
                                <p class="text-muted small mb-1"><?php echo htmlspecialchars($p['progress_notes']); ?></p>
                                <small class="text-muted">Improvement Level: <?php echo $p['improvement_level']; ?>/10</small>
                            </div>
                        </div>
                        <?php endwhile; endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- New Case Submission Modal -->
    <div class="modal fade" id="newCaseModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle text-primary me-2"></i>Submit New Case</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Issue Category <span class="text-danger">*</span></label>
                            <select class="form-select" name="issue_type" required>
                                <option value="">Select issue type...</option>
                                <option value="depression">Depression</option>
                                <option value="hopelessness">Hopelessness</option>
                                <option value="family_issues">Family Issues</option>
                                <option value="marital_issues">Marital Issues</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Describe Your Situation <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="issue_description" rows="4" placeholder="Please describe what you're going through..." required></textarea>
                            <small class="text-muted">Your information is 100% confidential</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">City <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="city" placeholder="Enter your city" required>
                            <small class="text-muted">This helps us connect you with nearby NGOs</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="submit_case" class="btn btn-submit-case">
                            <i class="fas fa-paper-plane me-2"></i>Submit Case & Auto-Assign NGO
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
