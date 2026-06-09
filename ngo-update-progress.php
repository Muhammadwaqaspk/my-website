<?php
require_once '../includes/config.php';
requireNGO();

$db = getDB();
$ngo_id = $_SESSION['ngo_id'];

// Get NGO assigned users with case_id
$users = $db->query("SELECT u.id, u.full_name, c.id as case_id, c.case_number, c.status as case_status 
                     FROM users u 
                     JOIN cases c ON u.id = c.user_id 
                     WHERE c.ngo_id = $ngo_id AND c.status != 'completed'");

// Handle progress submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_progress'])) {
    $user_id = intval($_POST['user_id']);
    $case_id = intval($_POST['case_id']);
    $progress_notes = clean($_POST['progress_notes']);
    $improvement_level = intval($_POST['improvement_level']);
    $session_date = $_POST['session_date'];
    
    // Insert progress with case_id and ngo_id
    $stmt = $db->prepare("INSERT INTO progress_tracking (user_id, case_id, ngo_id, progress_notes, improvement_level, progress_date) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiisis", $user_id, $case_id, $ngo_id, $progress_notes, $improvement_level, $session_date);
    
    if ($stmt->execute()) {
        // Update case status if improvement is high
        if ($improvement_level >= 8) {
            $db->query("UPDATE cases SET status = 'ready_for_review' WHERE id = $case_id");
        }
        $success = "Progress updated successfully!";
    } else {
        $error = "Error: " . $stmt->error;
    }
}

// Get previous progress for display
$progress_history = $db->query("SELECT pt.*, u.full_name 
                                FROM progress_tracking pt 
                                JOIN users u ON pt.user_id = u.id 
                                WHERE pt.ngo_id = $ngo_id 
                                ORDER BY pt.progress_date DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Progress - NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <h2><i class="fas fa-chart-line"></i> Update User Progress</h2>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Progress Update Form -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5>Add New Progress Entry</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">Select User</label>
                        <select class="form-select" name="user_id" id="userSelect" required onchange="updateCaseId()">
                            <option value="">Choose user...</option>
                            <?php 
                            $users->data_seek(0); // Reset pointer
                            while($user = $users->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $user['id']; ?>" data-case-id="<?php echo $user['case_id']; ?>">
                                <?php echo htmlspecialchars($user['full_name']); ?> 
                                (<?php echo $user['case_number']; ?>)
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <!-- Hidden case_id field -->
                    <input type="hidden" name="case_id" id="caseId" value="">
                    
                    <div class="mb-3">
                        <label class="form-label">Session Date</label>
                        <input type="date" class="form-control" name="session_date" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Improvement Level (1-10)</label>
                        <input type="range" class="form-range" name="improvement_level" min="1" max="10" value="5" oninput="this.nextElementSibling.value = this.value">
                        <output>5</output>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Progress Notes</label>
                        <textarea class="form-control" name="progress_notes" rows="4" placeholder="Describe user's progress..." required></textarea>
                    </div>
                    
                    <button type="submit" name="update_progress" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Progress
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Progress History -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5>Recent Progress History</h5>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>User</th>
                            <th>Level</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($p = $progress_history->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($p['progress_date'])); ?></td>
                            <td><?php echo htmlspecialchars($p['full_name']); ?></td>
                            <td>
                                <div class="progress" style="width: 100px;">
                                    <div class="progress-bar bg-success" style="width: <?php echo $p['improvement_level'] * 10; ?>%">
                                        <?php echo $p['improvement_level']; ?>/10
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($p['progress_notes']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <a href="ngo-dashboard.php" class="btn btn-secondary mt-3">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <script>
        function updateCaseId() {
            var select = document.getElementById('userSelect');
            var selectedOption = select.options[select.selectedIndex];
            var caseId = selectedOption.getAttribute('data-case-id');
            document.getElementById('caseId').value = caseId;
        }
    </script>
</body>
</html>