<?php
require_once '../includes/header.php';
requireAdmin();

$conn = getDBConnection();

// Get statistics
$stats = [];

$stmt = $conn->query("SELECT COUNT(*) as count FROM Users WHERE role = 'STUDENT'");
$stats['students'] = $stmt->fetch_assoc()['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM Users WHERE is_approved_tutor = 1");
$stats['tutors'] = $stmt->fetch_assoc()['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM Subjects");
$stats['subjects'] = $stmt->fetch_assoc()['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM Sessions WHERE status = 'CONFIRMED'");
$stats['active_sessions'] = $stmt->fetch_assoc()['count'];

$conn->close();
?>

<div class="page-header">
    <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
    <p>Welcome back, <?php echo sanitize($_SESSION['full_name']); ?>!</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-value"><?php echo $stats['students']; ?></div>
        <div class="stat-label">Total Students</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-chalkboard-teacher"></i></div>
        <div class="stat-value"><?php echo $stats['tutors']; ?></div>
        <div class="stat-label">Approved Tutors</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-book"></i></div>
        <div class="stat-value"><?php echo $stats['subjects']; ?></div>
        <div class="stat-label">Subjects</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-value"><?php echo $stats['active_sessions']; ?></div>
        <div class="stat-label">Active Sessions</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><i class="fas fa-user-check"></i> Quick Actions</h2>
    </div>
    <div class="card-body">
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <a href="approve_tutors.php" class="btn btn-primary">
                <i class="fas fa-user-check"></i> Approve Tutors
            </a>
            <a href="manage_subjects.php" class="btn btn-secondary">
                <i class="fas fa-book"></i> Manage Subjects
            </a>
            <a href="sessions.php" class="btn btn-success">
                <i class="fas fa-calendar-alt"></i> View All Sessions
            </a>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>