<?php
require_once '../includes/header.php';
requireAdmin();

$conn = getDBConnection();

// Handle cancel session
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_session'])) {
    $session_id = (int)$_POST['session_id'];
    
    $conn->begin_transaction();
    
    $stmt = $conn->prepare("UPDATE Sessions SET status = 'CANCELLED' WHERE session_id = ?");
    $stmt->bind_param("i", $session_id);
    $stmt->execute();
    
    $stmt = $conn->prepare("UPDATE Tutor_Availability ta 
                            INNER JOIN Sessions s ON ta.slot_id = s.slot_id 
                            SET ta.status = 'OPEN' 
                            WHERE s.session_id = ?");
    $stmt->bind_param("i", $session_id);
    $stmt->execute();
    
    $conn->commit();
    
    setMessage('Session cancelled successfully!', 'success');
    header("Location: sessions.php");
    exit();
}

// 🔥 FIXED QUERY - Get all sessions
$query = "SELECT 
    s.session_id,
    s.status,
    s.meeting_location,
    s.created_at,
    ta.day_of_week,
    ta.start_time,
    ta.end_time,
    u1.full_name as tutee_name,
    u2.full_name as tutor_name,
    sub.subject_code,
    sub.subject_name
FROM Sessions s
INNER JOIN Tutor_Availability ta ON s.slot_id = ta.slot_id
INNER JOIN Users u1 ON s.tutee_id = u1.user_id
INNER JOIN Users u2 ON ta.tutor_id = u2.user_id
INNER JOIN Subjects sub ON ta.subject_id = sub.subject_id
ORDER BY s.created_at DESC";

$result = $conn->query($query);

// Debug: Check for SQL errors
if (!$result) {
    die("Query Error: " . $conn->error);
}

$sessions = $result->fetch_all(MYSQLI_ASSOC);

// Debug output (remove this after testing)
// echo "<pre>"; print_r($sessions); echo "</pre>"; exit;

$conn->close();
?>

<div class="page-header">
    <h1><i class="fas fa-calendar-alt"></i> All Sessions</h1>
    <p>View and manage all tutoring sessions</p>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><i class="fas fa-list-alt"></i> Session List</h2>
        <span class="badge badge-primary"><?php echo count($sessions); ?> Sessions</span>
    </div>
    
    <div class="card-body">
        <?php if (empty($sessions)): ?>
        <div class="empty-state">
            <i class="fas fa-calendar-times"></i>
            <h3>No Sessions Found</h3>
            <p>Sessions will appear here when students book tutoring.</p>
            
            <!-- Debug Info -->
            <div style="margin-top: 2rem; padding: 1rem; background: #FFF3CD; border-radius: 8px; font-size: 0.9rem;">
                <strong>🔍 Debug Info:</strong><br>
                <ul style="text-align: left; margin-top: 0.5rem;">
                    <li>Check if students have added availability</li>
                    <li>Check if students have booked sessions</li>
                    <li>Verify database tables have data</li>
                </ul>
            </div>
        </div>
        <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Tutor</th>
                        <th>Subject</th>
                        <th>Schedule</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $session): ?>
                    <tr>
                        <td><?php echo sanitize($session['tutee_name']); ?></td>
                        <td><?php echo sanitize($session['tutor_name']); ?></td>
                        <td>
                            <strong><?php echo sanitize($session['subject_code']); ?></strong><br>
                            <small><?php echo sanitize($session['subject_name']); ?></small>
                        </td>
                        <td>
                            <?php echo $session['day_of_week']; ?><br>
                            <small><?php echo date('g:i A', strtotime($session['start_time'])); ?> - 
                                   <?php echo date('g:i A', strtotime($session['end_time'])); ?></small>
                        </td>
                        <td><?php echo sanitize($session['meeting_location']); ?></td>
                        <td>
                            <?php
                            $status_class = 'badge-info';
                            if ($session['status'] === 'CONFIRMED') $status_class = 'badge-success';
                            elseif ($session['status'] === 'CANCELLED') $status_class = 'badge-danger';
                            elseif ($session['status'] === 'COMPLETED') $status_class = 'badge-warning';
                            ?>
                            <span class="badge <?php echo $status_class; ?>">
                                <?php echo $session['status']; ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($session['status'] !== 'CANCELLED' && $session['status'] !== 'COMPLETED'): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Cancel this session?')">
                                <input type="hidden" name="session_id" value="<?php echo $session['session_id']; ?>">
                                <button type="submit" name="cancel_session" class="btn btn-danger btn-sm">
                                    <i class="fas fa-times"></i> Cancel
                                </button>
                            </form>
                            <?php else: ?>
                            <span style="color: #7F8C8D;">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>