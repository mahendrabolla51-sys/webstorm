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
$msg = "";

// Fetch Session Details
$stmt = $pdo->prepare("SELECT * FROM attendance_sessions WHERE id = ? AND teacher_id = ?");
$stmt->execute([$session_id, $teacher_id]);
$session = $stmt->fetch();

if (!$session) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Session not found or access denied.</div></div>";
    include '../includes/footer.php';
    exit();
}

// Handle Attendance Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['attendance'])) {
    $attendance_data = $_POST['attendance']; // Array of student_id => status

    try {
        $pdo->beginTransaction();
        
        // Clear existing records for this session to handle updates (simple approach)
        // Or better: UPSERT. Let's stick to INSERT IGNORE or DELETE then INSERT for simplicity in raw PHP
        // Actually, let's just loop and check.
        
        // Prudent approach: 
        // 1. Get list of all marked students in POST
        // 2. For each, check if record exists. If yes, update status. If no, insert.
        // 3. What about those unchecked? If they were present, should they be removed?
        //    Let's assume the form passes ALL students, with status 1 (Present) or 0 (Absent).
        
        foreach ($attendance_data as $student_id => $status_val) {
            $status = ($status_val == 'present') ? 'Present' : 'Absent';
            
            // Check if record exists
            $check = $pdo->prepare("SELECT id FROM attendance_records WHERE session_id = ? AND student_id = ?");
            $check->execute([$session_id, $student_id]);
            
            if ($check->rowCount() > 0) {
                // Update
                $update = $pdo->prepare("UPDATE attendance_records SET status = ?, timestamp = NOW() WHERE session_id = ? AND student_id = ?");
                $update->execute([$status, $session_id, $student_id]);
            } else {
                $insert = $pdo->prepare("INSERT INTO attendance_records (session_id, student_id, status) VALUES (?, ?, ?)");
                $insert->execute([$session_id, $student_id, $status]);
            }
        }
        
        $pdo->commit();
        // Redirect to View Session page after saving
        header("Location: view_session.php?id=$session_id");
        exit();
        // $msg = "<div class='alert alert-success position-fixed top-0 start-50 translate-middle-x mt-3 shadow' style='z-index: 1050;'>Attendance Saved Successfully!</div>";
    } catch (Exception $e) {
        $pdo->rollBack();
        $msg = "<div class='alert alert-danger'>Error saving attendance: " . $e->getMessage() . "</div>";
    }
}

// Fetch Students in this Class
$class_section = $session['class_section'];
$studentsStmt = $pdo->prepare("SELECT * FROM students WHERE class_section = ? ORDER BY roll_number ASC");
$studentsStmt->execute([$class_section]);
$students = $studentsStmt->fetchAll();

// Fetch Existing Attendance Records
$recordsStmt = $pdo->prepare("SELECT student_id, status FROM attendance_records WHERE session_id = ?");
$recordsStmt->execute([$session_id]);
$attendance_records = $recordsStmt->fetchAll(PDO::FETCH_KEY_PAIR); // [student_id => status]

?>

<div class="container py-4">
    <?php echo $msg; ?>
    
    <div class="d-flex justify-content-between align-items-center mb-4 text-center text-md-start flex-column flex-md-row gap-3">
        <div>
            <h2 class="mb-1 text-primary">Mark Attendance</h2>
            <p class="text-muted mb-0"><?php echo htmlspecialchars($session['class_section']); ?> &bull; <?php echo htmlspecialchars($session['subject_id']); ?> &bull; <?php echo date('d M Y', strtotime($session['created_at'])); ?></p>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-outline-secondary shadow-sm">Dashboard</a>
            <button type="submit" form="attendanceForm" class="btn btn-primary shadow-sm px-4">Save Attendance</button>
        </div>
    </div>

    <div class="card shadow-md border-0">
        <div class="card-header bg-white py-3 border-bottom-0">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold text-secondary">Student List</h5>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="selectAll">
                    <label class="form-check-label text-muted small user-select-none" for="selectAll">Mark All Present</label>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <form method="POST" id="attendanceForm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4" style="width: 100px;">Roll No</th>
                                <th>Name</th>
                                <th class="text-center" style="width: 150px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($students) > 0): ?>
                                <?php foreach($students as $student): ?>
                                    <?php 
                                        $status = $attendance_records[$student['id']] ?? 'Absent'; // Default to Absent if no record
                                        $isPresent = ($status === 'Present');
                                    ?>
                                    <tr>
                                        <td class="ps-4 font-monospace text-dark"><?php echo htmlspecialchars($student['roll_number']); ?></td>
                                        <td class="fw-bold text-dark"><?php echo htmlspecialchars($student['full_name']); ?></td>
                                        <td class="text-center">
                                            <!-- Hidden input to send 'absent' if checkbox is unchecked -->
                                            <input type="hidden" name="attendance[<?php echo $student['id']; ?>]" value="absent">
                                            <div class="form-check d-flex justify-content-center">
                                                <input class="form-check-input fs-5" type="checkbox" 
                                                       name="attendance[<?php echo $student['id']; ?>]" 
                                                       value="present" 
                                                       <?php echo $isPresent ? 'checked' : ''; ?>
                                                       style="cursor: pointer;">
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center py-5 text-muted">
                                        No students found in class "<?php echo htmlspecialchars($class_section); ?>".
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
        <div class="card-footer bg-white border-top-0 py-3 text-end">
            <button type="submit" form="attendanceForm" class="btn btn-primary shadow-sm px-4">Save Attendance</button>
        </div>
    </div>
</div>

<script>
    // Remove alert after 3 seconds
    setTimeout(function() {
        const alert = document.querySelector('.alert');
        if(alert) alert.remove();
    }, 3000);

    // Select All functionality
    document.getElementById('selectAll').addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('input[type="checkbox"][name^="attendance"]');
        checkboxes.forEach(cb => cb.checked = this.checked);
    });
</script>

<?php include '../includes/footer.php'; ?>
