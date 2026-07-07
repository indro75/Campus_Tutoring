<?php
require_once '../includes/header.php';
requireStudent();

$conn = getDBConnection();

// Get all approved tutors with their subjects
$stmt = $conn->query("SELECT DISTINCT u.user_id, u.full_name, u.email,
                             GROUP_CONCAT(DISTINCT s.subject_code) as subjects
                      FROM Users u
                      JOIN Tutor_Availability ta ON u.user_id = ta.tutor_id
                      JOIN Subjects s ON ta.subject_id = s.subject_id
                      WHERE u.is_approved_tutor = 1
                      GROUP BY u.user_id
                      ORDER BY u.full_name");
$tutors = $stmt->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>

<div class="page-header">
    <h1><i class="fas fa-search"></i> Find Tutors</h1>
    <p>Browse available tutors and book sessions</p>
</div>

<div class="grid">
    <?php if (empty($tutors)): ?>
    <div class="card" style="grid-column: 1 / -1;">
        <div class="empty-state">
            <i class="fas fa-user-slash"></i>
            <h3>No Tutors Available</h3>
            <p>Check back later or contact admin to approve more tutors.</p>
        </div>
    </div>
    <?php else: ?>
        <?php foreach ($tutors as $tutor): ?>
        <div class="card">
            <div class="card-header">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <div class="user-avatar" style="width: 60px; height: 60px; font-size: 1.5rem;">
                        <?php echo strtoupper(substr($tutor['full_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <h2 class="card-title" style="font-size: 1.3rem;"><?php echo sanitize($tutor['full_name']); ?></h2>
                        <p style="color: var(--gray); font-size: 0.9rem;"><?php echo sanitize($tutor['email']); ?></p>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-book"></i> Subjects</label>
                    <p style="background: var(--lavender-light); padding: 0.75rem; border-radius: 8px;">
                        <?php echo sanitize($tutor['subjects']); ?>
                    </p>
                </div>
                <a href="my_availability.php?book=<?php echo $tutor['user_id']; ?>" class="btn btn-primary" style="width: 100%; justify-content: center;">
                    <i class="fas fa-calendar-plus"></i> View Availability
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>