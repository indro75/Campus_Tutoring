<?php
require_once '../includes/header.php';
requireAdmin();

$conn = getDBConnection();

// Handle approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve'])) {
    $user_id = (int)$_POST['user_id'];
    $stmt = $conn->prepare("UPDATE Users SET is_approved_tutor = 1 WHERE user_id = ? AND role = 'STUDENT'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    setMessage('Tutor approved successfully!', 'success');
    header("Location: approve_tutors.php");
    exit();
}

// Get pending tutors
$stmt = $conn->query("SELECT * FROM Users WHERE role = 'STUDENT' AND is_approved_tutor = 0 ORDER BY created_at DESC");
$pending_tutors = $stmt->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>

<div class="page-header">
    <h1><i class="fas fa-user-check"></i> Approve Tutors</h1>
    <p>Review and approve student tutor applications</p>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><i class="fas fa-clock"></i> Pending Applications</h2>
        <span class="badge badge-warning"><?php echo count($pending_tutors); ?> Pending</span>
    </div>
    
    <div class="card-body">
        <?php if (empty($pending_tutors)): ?>
        <div class="empty-state">
            <i class="fas fa-check-circle"></i>
            <h3>No Pending Applications</h3>
            <p>All tutor applications have been reviewed.</p>
        </div>
        <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Registered</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_tutors as $tutor): ?>
                    <tr>
                        <td><?php echo sanitize($tutor['full_name']); ?></td>
                        <td><?php echo sanitize($tutor['username']); ?></td>
                        <td><?php echo sanitize($tutor['email']); ?></td>
                        <td><?php echo date('M j, Y', strtotime($tutor['created_at'])); ?></td>
                        <td>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Approve this tutor?')">
                                <input type="hidden" name="user_id" value="<?php echo $tutor['user_id']; ?>">
                                <button type="submit" name="approve" class="btn btn-success btn-sm">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                            </form>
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