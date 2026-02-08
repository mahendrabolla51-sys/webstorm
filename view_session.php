<?php
include '../includes/session.php';
checkLogin();
checkRole('teacher');
include '../includes/db_connect.php';
include '../includes/header.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$session_id = $_GET['id'];
$teacher_id = $_SESSION['user_id'];

// Fetch Session
$stmt = $pdo->prepare("SELECT * FROM attendance_sessions WHERE id = ? AND teacher_id = ?");
$stmt->execute([$session_id, $teacher_id]);
$session = $stmt->fetch();

if (!$session) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Session not found.</div></div>";
    include '../includes/footer.php';
    exit();
}

// Fetch ONLY Present Students
$query = "
    SELECT s.full_name, s.roll_number 
    FROM attendance_records ar
    JOIN students s ON ar.student_id = s.id
    WHERE ar.session_id = ? AND ar.status = 'Present'
    ORDER BY s.roll_number ASC
";
$pStmt = $pdo->prepare($query);
$pStmt->execute([$session_id]);
$present_students = $pStmt->fetchAll();

$total_present = count($present_students);
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1 text-primary">Attendance Report</h2>
            <p class="text-muted mb-0">
                <?php echo htmlspecialchars($session['class_section']); ?> &bull; 
                <?php echo date('d M Y, h:i A', strtotime($session['created_at'])); ?>
            </p>
        </div>
        <div>
            <a href="index.php" class="btn btn-outline-secondary shadow-sm">Dashboard</a>
            <a href="mark_attendance.php?id=<?php echo $session_id; ?>" class="btn btn-warning ms-2 shadow-sm">Edit Attendance</a>
            <button onclick="window.print()" class="btn btn-info ms-2 text-white shadow-sm">Print List</button>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-lg border-0">
                <div class="card-body text-center py-4 bg-light rounded-top">
                    <h6 class="text-uppercase small fw-bold text-muted letter-spacing-1">Total Present</h6>
                    <h1 class="display-1 fw-bold text-success mb-0"><?php echo $total_present; ?></h1>
                    <p class="text-muted mb-0">Students</p>
                </div>
                
                <div class="card-header bg-white py-3 border-top border-bottom">
                    <h5 class="mb-0 text-center text-primary fw-bold"><i class="bi bi-check-circle-fill me-2"></i>Present Student List</h5>
                </div>
                
                <ul class="list-group list-group-flush">
                    <?php if($total_present > 0): ?>
                        <?php foreach($present_students as $student): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                <span class="fw-bold text-dark"><?php echo htmlspecialchars($student['full_name']); ?></span>
                                <span class="badge bg-light text-dark border font-monospace"><?php echo htmlspecialchars($student['roll_number']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="list-group-item text-center py-5 text-muted">No students marked present for this session.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
