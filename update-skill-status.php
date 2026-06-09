<?php
// Upcoming Sessions Query
$today = date('Y-m-d H:i:s');
$upcoming_query = "SELECT s.*, n.name as ngo_name 
                   FROM sessions s 
                   LEFT JOIN ngos n ON s.ngo_id = n.id 
                   WHERE s.user_id = ? 
                   AND s.session_date >= ? 
                   AND s.status != 'Cancelled' 
                   ORDER BY s.session_date ASC 
                   LIMIT 5";

$stmt = $conn->prepare($upcoming_query);
$stmt->bind_param("is", $user_id, $today);
$stmt->execute();
$upcoming_result = $stmt->get_result();
$upcoming_sessions = [];
while ($row = $upcoming_result->fetch_assoc()) {
    $upcoming_sessions[] = $row;
}
?>

<!-- Upcoming Sessions Section -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-calendar-alt text-primary me-2"></i> Upcoming Sessions</h5>
        <a href="my-sessions.php" class="btn btn-primary btn-sm">View All</a>
    </div>
    <div class="card-body">
        <?php if (count($upcoming_sessions) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>NGO</th>
                        <th>Type</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($upcoming_sessions as $session): ?>
                    <tr>
                        <td>
                            <?php echo date('M d, Y h:i A', strtotime($session['session_date'])); ?>
                        </td>
                        <td><?php echo htmlspecialchars($session['ngo_name'] ?? 'Not Assigned'); ?></td>
                        <td><?php echo htmlspecialchars($session['type'] ?? 'Counseling'); ?></td>
                        <td>
                            <span class="badge bg-<?php 
                                echo $session['status'] == 'Scheduled' ? 'warning' : 
                                     ($session['status'] == 'Completed' ? 'success' : 'info'); 
                            ?>">
                                <?php echo $session['status']; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-4 text-muted">
            <i class="fas fa-calendar-times fa-2x mb-2"></i>
            <p class="mb-0">No upcoming sessions scheduled</p>
        </div>
        <?php endif; ?>
    </div>
</div>