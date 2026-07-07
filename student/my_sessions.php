<?php
require_once '../includes/header.php';
requireStudent();

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Handle cancel session
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_session'])) {
    $session_id = (int)$_POST['session_id'];
    
    $conn->begin_transaction();
    
    $stmt = $conn->prepare("UPDATE Sessions SET status = 'CANCELLED' WHERE session_id = ? AND tutee_id = ?");
    $stmt->bind_param("ii", $session_id, $user_id);
    $stmt->execute();
    
    $stmt = $conn->prepare("UPDATE Tutor_Availability ta 
                            JOIN Sessions s ON ta.slot_id = s.slot_id 
                            SET ta.status = 'OPEN' 
                            WHERE s.session_id = ? AND s.tutee_id = ?");
    $stmt->bind_param("ii", $session_id, $user_id);
    $stmt->execute();
    
    $conn->commit();
    
    setMessage('Session cancelled successfully!', 'success');
    header("Location: my_sessions.php");
    exit();
}

// Handle book session
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_session'])) {
    $slot_id = (int)$_POST['slot_id'];
    $meeting_location = sanitize($_POST['meeting_location']);
    
    // Check if slot is available
    $stmt = $conn->prepare("SELECT status FROM Tutor_Availability WHERE slot_id = ?");
    $stmt->bind_param("i", $slot_id);
    $stmt->execute();
    $slot = $stmt->get_result()->fetch_assoc();
    
    if ($slot && $slot['status'] === 'OPEN') {
        $conn->begin_transaction();
        
        $stmt = $conn->prepare("INSERT INTO Sessions (slot_id, tutee_id, meeting_location, status) VALUES (?, ?, ?, 'CONFIRMED')");
        $stmt->bind_param("iis", $slot_id, $user_id, $meeting_location);
        $stmt->execute();
        
        $stmt = $conn->prepare("UPDATE Tutor_Availability SET status = 'BOOKED' WHERE slot_id = ?");
        $stmt->bind_param("i", $slot_id);
        $stmt->execute();
        
        $conn->commit();
        
        setMessage('Session booked successfully!', 'success');
    } else {
        setMessage('This slot is no longer available.', 'error');
    }
    
    header("Location: my_sessions.php");
    exit();
}

// Get user's sessions
$stmt = $conn->prepare("SELECT s.*, 
                               u.full_name as tutor_name,
                               sub.subject_code,
                               sub.subject_name,
                               ta.day_of_week,
                               ta.start_time,
                               ta.end_time
                        FROM Sessions s
                        JOIN Tutor_Availability ta ON s.slot_id = ta.slot_id
                        JOIN Users u ON ta.tutor_id = u.user_id
                        JOIN Subjects sub ON ta.subject_id = sub.subject_id
                        WHERE s.tutee_id = ?
                        ORDER BY s.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$sessions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get available slots for booking
$stmt = $conn->query("SELECT ta.*, u.full_name as tutor_name, s.subject_code, s.subject_name
                      FROM Tutor_Availability ta
                      JOIN Users u ON ta.tutor_id = u.user_id
                      JOIN Subjects s ON ta.subject_id = s.subject_id
                      WHERE ta.status = 'OPEN' AND ta.tutor_id != $user_id
                      ORDER BY FIELD(ta.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')");
$available_slots = $stmt->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>

<div class="page-header">
    <h1><i class="fas fa-calendar-alt"></i> My Sessions</h1>
    <p>View and manage your tutoring sessions</p>
</div>

<div class="tabs">
    <button class="tab active" data-tab="my-bookings">
        <i class="fas fa-calendar-check"></i> My Bookings
    </button>
    <button class="tab" data-tab="book-new">
        <i class="fas fa-calendar-plus"></i> Book New Session
    </button>
</div>

<div id="my-bookings" class="tab-content active">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-list"></i> Your Sessions</h2>
            <span class="badge badge-primary"><?php echo count($sessions); ?> Total</span>
        </div>
        <div class="card-body">
            <?php if (empty($sessions)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h3>No Sessions Yet</h3>
                <p>Book your first tutoring session to get started!</p>
            </div>
            <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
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
                                <?php if ($session['status'] === 'CONFIRMED'): ?>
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
</div>

<div id="book-new" class="tab-content">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-search"></i> Available Time Slots</h2>
        </div>
        <div class="card-body">
            <?php if (empty($available_slots)): ?>
            <div class="empty-state">
                <i class="fas fa-clock"></i>
                <h3>No Available Slots</h3>
                <p>Check back later for new availability.</p>
            </div>
            <?php else: ?>
            <div class="time-slots">
                <?php foreach ($available_slots as $slot): ?>
                <div class="time-slot" onclick="showBookingModal(<?php echo $slot['slot_id']; ?>, '<?php echo sanitize($slot['tutor_name']); ?>', '<?php echo sanitize($slot['subject_code']); ?>', '<?php echo $slot['day_of_week']; ?>', '<?php echo $slot['start_time']; ?>')">
                    <div class="time-slot-day"><?php echo $slot['day_of_week']; ?></div>
                    <div class="time-slot-time">
                        <?php echo date('g:i A', strtotime($slot['start_time'])); ?> - 
                        <?php echo date('g:i A', strtotime($slot['end_time'])); ?>
                    </div>
                    <div style="margin-top: 0.5rem; font-size: 0.85rem;">
                        <strong><?php echo sanitize($slot['subject_code']); ?></strong><br>
                        <?php echo sanitize($slot['tutor_name']); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Booking Modal -->
<div id="bookingModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
    <div class="card" style="max-width: 500px; width: 90%; margin: 0; animation: slideUp 0.3s;">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-calendar-check"></i> Book Session</h2>
            <button onclick="closeBookingModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>
        <div class="card-body">
            <form method="POST" id="bookingForm">
                <input type="hidden" name="slot_id" id="modal_slot_id">
                <div id="modal_info" style="background: var(--lavender-light); padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;"></div>
                
                <div class="form-group">
                    <label class="form-label">Meeting Location</label>
                    <input type="text" name="meeting_location" class="form-control" required placeholder="e.g., Library Room 301 or Zoom Link">
                </div>
                
                <button type="submit" name="book_session" class="btn btn-success" style="width: 100%;">
                    <i class="fas fa-check"></i> Confirm Booking
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function showBookingModal(slotId, tutor, subject, day, time) {
    document.getElementById('modal_slot_id').value = slotId;
    document.getElementById('modal_info').innerHTML = `
        <strong>Tutor:</strong> ${tutor}<br>
        <strong>Subject:</strong> ${subject}<br>
        <strong>Schedule:</strong> ${day} at ${time}
    `;
    document.getElementById('bookingModal').style.display = 'flex';
}

function closeBookingModal() {
    document.getElementById('bookingModal').style.display = 'none';
}

// Close modal on outside click
document.getElementById('bookingModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeBookingModal();
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>