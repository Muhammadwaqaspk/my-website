<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();
$case_id = intval($_GET['id']);

// Get case details
$case = $db->query("
    SELECT c.*, u.full_name, u.email, u.phone, u.city, n.organization_name, n.email as ngo_email
    FROM cases c
    JOIN users u ON c.user_id = u.id
    LEFT JOIN ngos n ON c.ngo_id = n.id
    WHERE c.id = $case_id
")->fetch_assoc();

// Get all progress
$progress = $db->query("
    SELECT * FROM progress_tracking 
    WHERE user_id = {$case['user_id']} 
    ORDER BY progress_date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Case Details - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-4">
        <h2>Case #<?php echo $case['case_number']; ?></h2>
        
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">User Info</div>
                    <div class="card-body">
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($case['full_name']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($case['email']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($case['phone']); ?></p>
                        <p><strong>City:</strong> <?php echo htmlspecialchars($case['city']); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-info text-white">NGO Info</div>
                    <div class="card-body">
                        <p><strong>NGO:</strong> <?php echo htmlspecialchars($case['organization_name'] ?? 'Not Assigned'); ?></p>
                        <p><strong>Status:</strong> <?php echo ucfirst($case['status']); ?></p>
                        <p><strong>Created:</strong> <?php echo date('M d, Y', strtotime($case['created_at'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header bg-success text-white">Progress History</div>
            <div class="card-body">
                <?php if ($progress->num_rows === 0): ?>
                <p class="text-muted">No progress recorded yet.</p>
                <?php else: ?>
                <div class="timeline">
                    <?php while($p = $progress->fetch_assoc()): ?>
                    <div class="border-start border-3 border-primary ps-3 mb-3">
                        <h6><?php echo date('M d, Y', strtotime($p['progress_date'])); ?></h6>
                        <div class="progress mb-2" style="width: 200px;">
                            <div class="progress-bar" style="width: <?php echo $p['improvement_level'] * 10; ?>%">
                                Improvement: <?php echo $p['improvement_level']; ?>/10
                            </div>
                        </div>
                        <p><?php echo htmlspecialchars($p['progress_notes']); ?></p>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <a href="admin-cases.php" class="btn btn-secondary mt-3">Back to Cases</a>
    </div>
</body>
</html>