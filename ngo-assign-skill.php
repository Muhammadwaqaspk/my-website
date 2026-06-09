<?php
require_once '../includes/config.php';
requireNGO();

$db = getDB();
$ngo_id = $_SESSION['ngo_id'];

// Create skills table if not exists
$db->query("CREATE TABLE IF NOT EXISTS skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    skill_name VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Create skill_assignments table if not exists
$db->query("CREATE TABLE IF NOT EXISTS skill_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    ngo_id INT,
    skill_id INT,
    assigned_date DATE DEFAULT CURRENT_DATE,
    deadline DATE,
    status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
    notes TEXT,
    completion_date DATE
)");

// FORCE INSERT SKILLS if table is empty
$count_result = $db->query("SELECT COUNT(*) as total FROM skills");
$count = $count_result->fetch_assoc()['total'];

if ($count == 0) {
    $db->query("INSERT INTO skills (skill_name, description, category) VALUES
        ('Stress Management', 'Learn breathing exercises and meditation techniques', 'Mental Health'),
        ('Communication Skills', 'Improve interpersonal communication abilities', 'Social Skills'),
        ('Time Management', 'Plan daily routines effectively', 'Life Skills'),
        ('Anger Management', 'Control anger with proven techniques', 'Mental Health'),
        ('Problem Solving', 'Develop critical thinking abilities', 'Cognitive Skills')");
}

// Get users
$users = $db->query("SELECT u.id, u.full_name, u.email, c.issue_type 
                      FROM users u 
                      LEFT JOIN cases c ON u.id = c.user_id 
                      WHERE u.assigned_ngo_id = $ngo_id 
                      ORDER BY u.full_name");

if (!$users || $users->num_rows === 0) {
    $users = $db->query("SELECT u.id, u.full_name, u.email, c.issue_type 
                          FROM users u 
                          LEFT JOIN cases c ON u.id = c.user_id 
                          ORDER BY u.full_name LIMIT 20");
}

// Get all skills
$skills = $db->query("SELECT * FROM skills ORDER BY skill_name");

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = intval($_POST['user_id']);
    $skill_id = intval($_POST['skill_id']);
    $deadline = $_POST['deadline'];
    $notes = clean($_POST['notes']);

    $stmt = $db->prepare("INSERT INTO skill_assignments (user_id, ngo_id, skill_id, deadline, status, notes) 
                          VALUES (?, ?, ?, ?, 'pending', ?)");
    $stmt->bind_param("iiiss", $user_id, $ngo_id, $skill_id, $deadline, $notes);

    if ($stmt->execute()) {
        $success_msg = "Skill assigned successfully!";
    } else {
        $error_msg = "Error: " . $stmt->error;
    }
}

// Get assigned skills
$assigned = $db->query("SELECT sa.*, u.full_name as user_name, s.skill_name, s.category 
                       FROM skill_assignments sa 
                       LEFT JOIN users u ON sa.user_id = u.id 
                       LEFT JOIN skills s ON sa.skill_id = s.id 
                       WHERE sa.ngo_id = $ngo_id 
                       ORDER BY sa.assigned_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Skills - Heal2Rise NGO</title>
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
        .btn-assign { background: linear-gradient(135deg, #28a745, #20c997); color: white; border: none; padding: 12px 30px; border-radius: 10px; font-weight: 600; }
        .btn-assign:hover { background: linear-gradient(135deg, #20c997, #28a745); color: white; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .status-pending { background: #cce5ff; color: #004085; }
        .status-in-progress { background: #fff3cd; color: #856404; }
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
                <li><a href="ngo-schedule-session.php"><i class="fas fa-calendar-alt"></i> Sessions</a></li>
                <li><a href="ngo-assign-skill.php" class="active"><i class="fas fa-graduation-cap"></i> Skills</a></li>
                <li><a href="../api/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <div>
                    <h4 class="mb-0">Assign Skills</h4>
                    <small class="text-muted">Assign skill development tasks to your users</small>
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
                        <h5 class="mb-4"><i class="fas fa-plus-circle text-success me-2"></i>Assign New Skill</h5>
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Select User <span class="text-danger">*</span></label>
                                <select class="form-select" name="user_id" required>
                                    <option value="">Choose user...</option>
                                    <?php if ($users && $users->num_rows > 0): ?>
                                        <?php while($u = $users->fetch_assoc()): ?>
                                        <option value="<?php echo $u['id']; ?>">
                                            <?php echo htmlspecialchars($u['full_name']); ?> (<?php echo ucfirst($u['issue_type'] ?? 'N/A'); ?>)
                                        </option>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <option value="" disabled>No users found</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Select Skill <span class="text-danger">*</span></label>
                                <select class="form-select" name="skill_id" required>
                                    <option value="">Choose skill...</option>
                                    <?php if ($skills && $skills->num_rows > 0): ?>
                                        <?php while($s = $skills->fetch_assoc()): ?>
                                        <option value="<?php echo $s['id']; ?>">
                                            <?php echo htmlspecialchars($s['skill_name']); ?> (<?php echo ucfirst($s['category']); ?>)
                                        </option>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <option value="" disabled>No skills found</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Deadline <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="deadline" required min="<?php echo date('Y-m-d'); ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Instructions / Notes</label>
                                <textarea class="form-control" name="notes" rows="3" placeholder="Specific instructions for the user..."></textarea>
                            </div>

                            <button type="submit" class="btn btn-assign w-100" <?php echo (!$users || $users->num_rows === 0 || !$skills || $skills->num_rows === 0) ? 'disabled' : ''; ?>>
                                <i class="fas fa-graduation-cap me-2"></i>Assign Skill
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="table-card">
                        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-list text-success me-2"></i>Assigned Skills</h5>
                        </div>
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead class="table-light">
                                    <tr><th>User</th><th>Skill</th><th>Category</th><th>Deadline</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    <?php if ($assigned && $assigned->num_rows > 0): ?>
                                        <?php while($a = $assigned->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($a['user_name']); ?></td>
                                            <td><?php echo htmlspecialchars($a['skill_name']); ?></td>
                                            <td><span class="badge bg-secondary"><?php echo ucfirst($a['category']); ?></span></td>
                                            <td><?php echo date('M d, Y', strtotime($a['deadline'])); ?></td>
                                            <td><span class="status-badge status-<?php echo str_replace('_', '-', $a['status']); ?>"><?php echo ucwords(str_replace('_', ' ', $a['status'])); ?></span></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="text-center py-4 text-muted">No skills assigned yet</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>