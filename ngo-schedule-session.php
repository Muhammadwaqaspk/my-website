<?php
require_once '../includes/config.php';
requireNGO();

$db = getDB();
$ngo_id = $_SESSION['ngo_id'];

// Get assigned users with their CASE ID (not case_number)
$users = $db->query("SELECT u.id, u.full_name, u.email, c.issue_type, c.id as case_db_id, c.case_number 
                      FROM users u 
                      LEFT JOIN cases c ON u.id = c.user_id 
                      WHERE u.assigned_ngo_id = $ngo_id 
                      AND c.status IN ('pending', 'active', 'assigned')
                      ORDER BY u.full_name");

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = intval($_POST['user_id']);
    $case_id = intval($_POST['case_id']);  // NOW USING INTEGER case ID
    $session_type = clean($_POST['session_type']);
    $session_date = $_POST['session_date'];
    $session_time = $_POST['session_time'];
    $notes = clean($_POST['notes']);

    $stmt = $db->prepare("INSERT INTO counseling_sessions (user_id, ngo_id, case_id, session_type, session_date, session_time, status, notes) 
                          VALUES (?, ?, ?, ?, ?, ?, 'scheduled', ?)");
    $stmt->bind_param("iiissss", $user_id, $ngo_id, $case_id, $session_type, $session_date, $session_time, $notes);

    if ($stmt->execute()) {
        $success_msg = "Session scheduled successfully!";
    } else {
        $error_msg = "Error: " . $stmt->error;
    }
}

// Get scheduled sessions
$sessions = $db->query("SELECT cs.*, u.full_name as user_name 
                        FROM counseling_sessions cs 
                        LEFT JOIN users u ON cs.user_id = u.id 
                        WHERE cs.ngo_id = $ngo_id 
                        AND cs.session_date >= CURDATE() 
                        ORDER BY cs.session_date, cs.session_time");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Session - Heal2Rise NGO</title>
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
        .form-card { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .table-card { background: white; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); overflow: hidden; }
        .btn-schedule { background: linear-gradient(135deg, #4A90A4, #3A7A8C); color: white; border: none; padding: 12px 30px; border-radius: 10px; font-weight: 600; }
        .btn-schedule:hover { background: linear-gradient(135deg, #3A7A8C, #4A90A4); color: white; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .status-scheduled { background: #fff3cd; color: #856404; }
        .status-completed { background: #d4edda; color: #155724; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <a href="../index.html" class="sidebar-brand"><i class="fas fa-hands-holding-heart"></i> Heal2Rise</a>
            <div class="user-info">
                <div class="user-avatar"><?php echo substr($_SESSION['ngo_name'] ?? 'NG', 0, 2); ?></div>
                <div><h6 class="mb-0"><?php echo htmlspecialchars($_SESSION['ngo_name'] ?? 'NGO'); ?></h6><small class="text-white-50">NGO Partner</small></div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="ngo-dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="ngo-schedule-session.php" class="active"><i class="fas fa-calendar-alt"></i> Sessions</a></li>
                <li><a href="ngo-assign-skill.php"><i class="fas fa-graduation-cap"></i> Skills</a></li>
                <li><a href="../api/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <div>
                    <h4 class="mb-0">Schedule Session</h4>
                    <small class="text-muted">Schedule counseling sessions for your assigned users</small>
                </div>
                <a href="ngo-dashboard.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Back to Dashboard</a>
            </div>

            <?php if ($success_msg): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($error_msg): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="form-card">
                        <h5 class="mb-4"><i class="fas fa-calendar-plus text-primary me-2"></i>New Session</h5>
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Select User <span class="text-danger">*</span></label>
                                <select class="form-select" name="user_id" id="userSelect" required>
                                    <option value="">Choose user...</option>
                                    <?php while($u = $users->fetch_assoc()): ?>
                                    <option value="<?php echo $u['id']; ?>" data-case="<?php echo $u['case_db_id']; ?>">
                                        <?php echo htmlspecialchars($u['full_name']); ?> (<?php echo ucfirst($u['issue_type']); ?>)
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                                <input type="hidden" name="case_id" id="caseIdInput">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Session Type <span class="text-danger">*</span></label>
                                <select class="form-select" name="session_type" required>
                                    <option value="online">Online Counseling</option>
                                    <option value="in-person">In-Person</option>
                                    <option value="follow-up">Follow-up</option>
                                    <option value="group">Group Therapy</option>
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="session_date" required min="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Time <span class="text-danger">*</span></label>
                                    <input type="time" class="form-control" name="session_time" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Notes</label>
                                <textarea class="form-control" name="notes" rows="3" placeholder="Any special instructions..."></textarea>
                            </div>

                            <button type="submit" class="btn btn-schedule w-100">
                                <i class="fas fa-calendar-check me-2"></i>Schedule Session
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="table-card">
                        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-list text-primary me-2"></i>Upcoming Sessions</h5>
                        </div>
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead class="table-light">
                                    <tr><th>User</th><th>Date</th><th>Time</th><th>Type</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    <?php if ($sessions->num_rows === 0): ?>
                                    <tr><td colspan="5" class="text-center py-4 text-muted">No upcoming sessions scheduled</td></tr>
                                    <?php else: while($s = $sessions->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($s['user_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($s['session_date'])); ?></td>
                                        <td><?php echo date('h:i A', strtotime($s['session_time'])); ?></td>
                                        <td><span class="badge bg-info"><?php echo ucfirst($s['session_type']); ?></span></td>
                                        <td><span class="status-badge status-<?php echo $s['status']; ?>"><?php echo ucfirst($s['status']); ?></span></td>
                                    </tr>
                                    <?php endwhile; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    document.getElementById('userSelect').addEventListener('change', function() {
        var selected = this.options[this.selectedIndex];
        document.getElementById('caseIdInput').value = selected.getAttribute('data-case') || '';
    });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>