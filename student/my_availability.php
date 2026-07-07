<?php
require_once '../includes/header.php';
requireStudent();

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Handle add availability
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_availability'])) {
    $subject_id = (int)$_POST['subject_id'];
    $day_of_week = $_POST['day_of_week'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    
    $stmt = $conn->prepare("INSERT INTO Tutor_Availability (tutor_id, subject_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $user_id, $subject_id, $day_of_week, $start_time, $end_time);
    $stmt->execute();
    
    setMessage('Availability added successfully!', 'success');
    header("Location: my_availability.php");
    exit();
}

// Handle delete availability
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_availability'])) {
    $slot_id = (int)$_POST['slot_id'];
    $stmt = $conn->prepare("DELETE FROM Tutor_Availability WHERE slot_id = ? AND tutor_id = ?");
    $stmt->bind_param("ii", $slot_id, $user_id);
    $stmt->execute();
    setMessage('Availability removed successfully!', 'success');
    header("Location: my_availability.php");
    exit();
}

// Get user's availability
$stmt = $conn->prepare("SELECT ta.*, s.subject_code, s.subject_name
                        FROM Tutor_Availability ta
                        JOIN Subjects s ON ta.subject_id = s.subject_id
                        WHERE ta.tutor_id = ?
                        ORDER BY FIELD(ta.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), ta.start_time");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$availability = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get subjects
$subjects = $conn->query("SELECT * FROM Subjects ORDER BY subject_code")->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>

<div class="page-header">
    <h1><i class="fas fa-clock"></i> My Availability</h1>
    <p>Set your tutoring availability schedule</p>
</div>

<div class="tabs">
    <button class="tab active" data-tab="add-availability">
        <i class="fas fa-plus"></i> Add Availability
    </button>
    <button class="tab" data-tab="my-schedule">
        <i class="fas fa-calendar-week"></i> My Schedule
    </button>
</div>

<div id="add-availability" class="tab-content active">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-calendar-plus"></i> Add New Time Slot</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Subject</label>
                        <select name="subject_id" class="form-control" required>
                            <option value="">Select Subject</option>
                            <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo $subject['subject_id']; ?>">
                                <?php echo sanitize($subject['subject_code']); ?> - <?php echo sanitize($subject['subject_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Day of Week</label>
                        <select name="day_of_week" class="form-control" required>
                            <option value="">Select Day</option>
                            <option value="Monday">Monday</option>
                            <option value="Tuesday">Tuesday</option>
                            <option value="Wednesday">Wednesday</option>
                            <option value="Thursday">Thursday</option>
                            <option value="Friday">Friday</option>
                            <option value="Saturday">Saturday</option>
                            <option value="Sunday">Sunday</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Start Time</label>
                        <input type="time" name="start_time" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">End Time</label>
                        <input type="time" name="end_time" class="form-control" required>
                    </div>
                </div>
                
                <button type="submit" name="add_availability" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add to Schedule
                </button>
            </form>
        </div>
    </div>
</div>

<div id="my-schedule" class="tab-content">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-list"></i> Your Availability</h2>
            <span class="badge badge-primary"><?php echo count($availability); ?> Slots</span>
        </div>
        <div class="card-body">
            <?php if (empty($availability)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h3>No Availability Set</h3>
                <p>Add your available time slots to start tutoring.</p>
            </div>
            <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Day</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($availability as $slot): ?>
                        <tr>
                            <td>
                                <strong><?php echo sanitize($slot['subject_code']); ?></strong><br>
                                <small><?php echo sanitize($slot['subject_name']); ?></small>
                            </td>
                            <td><?php echo $slot['day_of_week']; ?></td>
                            <td>
                                <?php echo date('g:i A', strtotime($slot['start_time'])); ?> - 
                                <?php echo date('g:i A', strtotime($slot['end_time'])); ?>
                            </td>
                            <td>
                                <span class="badge <?php echo $slot['status'] === 'OPEN' ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo $slot['status']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($slot['status'] === 'OPEN'): ?>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Remove this time slot?')">
                                    <input type="hidden" name="slot_id" value="<?php echo $slot['slot_id']; ?>">
                                    <button type="submit" name="delete_availability" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i> Remove
                                    </button>
                                </form>
                                <?php else: ?>
                                <span style="color: #7F8C8D;">Booked</span>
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

<?php require_once '../includes/footer.php'; ?>