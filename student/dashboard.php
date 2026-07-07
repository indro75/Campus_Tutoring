<?php
require_once '../includes/header.php';
requireStudent();

$conn = getDBConnection();

// Get statistics
$stats = [];

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM Sessions WHERE tutee_id = ? AND status = 'CONFIRMED'");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$stats['my_sessions'] = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM Tutor_Availability WHERE tutor_id = ? AND status = 'OPEN'");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$stats['my_availability'] = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM Users WHERE is_approved_tutor = 1");
$stats['total_tutors'] = $stmt->fetch_assoc()['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM Subjects");
$stats['total_subjects'] = $stmt->fetch_assoc()['count'];

$conn->close();
?>

<div class="page-header">
    <h1><i class="fas fa-home"></i> Student Dashboard</h1>
    <p>Welcome, <?php echo sanitize($_SESSION['full_name']); ?>!</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-value"><?php echo $stats['my_sessions']; ?></div>
        <div class="stat-label">My Sessions</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-value"><?php echo $stats['my_availability']; ?></div>
        <div class="stat-label">Availability Slots</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-chalkboard-teacher"></i></div>
        <div class="stat-value"><?php echo $stats['total_tutors']; ?></div>
        <div class="stat-label">Available Tutors</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-book"></i></div>
        <div class="stat-value"><?php echo $stats['total_subjects']; ?></div>
        <div class="stat-label">Subjects</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><i class="fas fa-th-large"></i> Quick Navigation</h2>
    </div>
    <div class="card-body">
        <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
            <a href="find_tutors.php" class="btn btn-primary" style="justify-content: center; padding: 1.5rem;">
                <i class="fas fa-search" style="font-size: 1.5rem;"></i>
                <span>Find Tutors</span>
            </a>
            
            <a href="my_availability.php" class="btn btn-secondary" style="justify-content: center; padding: 1.5rem;">
                <i class="fas fa-clock" style="font-size: 1.5rem;"></i>
                <span>My Availability</span>
            </a>
            
            <a href="my_sessions.php" class="btn btn-success" style="justify-content: center; padding: 1.5rem;">
                <i class="fas fa-calendar-alt" style="font-size: 1.5rem;"></i>
                <span>My Sessions</span>
            </a>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>