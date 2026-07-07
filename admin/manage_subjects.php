<?php
require_once '../includes/header.php';
requireAdmin();

$conn = getDBConnection();

// Handle add subject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_subject'])) {
    $subject_code = strtoupper(sanitize($_POST['subject_code']));
    $subject_name = sanitize($_POST['subject_name']);
    
    $stmt = $conn->prepare("INSERT INTO Subjects (subject_code, subject_name) VALUES (?, ?)");
    $stmt->bind_param("ss", $subject_code, $subject_name);
    
    try {
        $stmt->execute();
        setMessage('Subject added successfully!', 'success');
    } catch (Exception $e) {
        setMessage('Subject code already exists!', 'error');
    }
    
    header("Location: manage_subjects.php");
    exit();
}

// Handle delete subject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_subject'])) {
    $subject_id = (int)$_POST['subject_id'];
    $stmt = $conn->prepare("DELETE FROM Subjects WHERE subject_id = ?");
    $stmt->bind_param("i", $subject_id);
    $stmt->execute();
    setMessage('Subject deleted successfully!', 'success');
    header("Location: manage_subjects.php");
    exit();
}

// Get all subjects
$stmt = $conn->query("SELECT * FROM Subjects ORDER BY subject_code");
$subjects = $stmt->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>

<div class="page-header">
    <h1><i class="fas fa-book"></i> Manage Subjects</h1>
    <p>Add and manage course subjects</p>
</div>

<!-- 🔥 THIS IS THE GRID CONTAINER - CHANGE IS HERE 🔥 -->
<div class="grid" style="grid-template-columns: 40% 60%;">

    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-plus-circle"></i> Add New Subject</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Subject Code</label>
                    <input type="text" name="subject_code" class="form-control" required placeholder="E.G., CSE3202" style="text-transform: uppercase;">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Subject Name</label>
                    <input type="text" name="subject_name" class="form-control" required placeholder="e.g., Software Development II">
                </div>
                
                <button type="submit" name="add_subject" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Subject
                </button>
            </form>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-list"></i> All Subjects</h2>
            <span class="badge badge-primary"><?php echo count($subjects); ?> Total</span>
        </div>
        <div class="card-body">
            <?php if (empty($subjects)): ?>
            <div class="empty-state">
                <i class="fas fa-book"></i>
                <h3>No Subjects Found</h3>
                <p>Add your first subject using the form.</p>
            </div>
            <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subjects as $subject): ?>
                        <tr>
                            <td><strong><?php echo sanitize($subject['subject_code']); ?></strong></td>
                            <td><?php echo sanitize($subject['subject_name']); ?></td>
                            <td>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this subject?')">
                                    <input type="hidden" name="subject_id" value="<?php echo $subject['subject_id']; ?>">
                                    <button type="submit" name="delete_subject" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i> Delete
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
</div>
<!-- 🔥 END OF GRID CONTAINER 🔥 -->

<?php require_once '../includes/footer.php'; ?>