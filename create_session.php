<?php
include '../includes/session.php';
checkLogin();
checkRole('teacher');
include '../includes/db_connect.php';

// Include PHP QR Code library 
// Note: User needs to have phpqrcode library in includes/phpqrcode/qrlib.php
// For this example, we will assume it's there or use a google chart API as fallback/alternative for simplicity if library missing, 
// but user asked for phpqrcode. I will implement the logic expecting the library.
include '../includes/header.php';

$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $teacher_id = $_SESSION['user_id'];
    $subject_id = $_POST['subject_id']; // Simply ID for now
    $class_section = $_POST['class_section'];
    $class_section = $_POST['class_section'];
    // Validity not needed for manual attendance, set default high expiry or ignore
    
    // Generate Unique Token (legacy for DB schema compatibility)
    $token = bin2hex(random_bytes(16));
    $qr_data = json_encode([
        'session_token' => $token,
        'teacher_id' => $teacher_id,
        'subject_id' => $subject_id,
        'created_at' => time()
    ]);

    $expires_at = date('Y-m-d H:i:s', time() + (60 * 60 * 24)); // 24 hours default

    // Save to DB
    $stmt = $pdo->prepare("INSERT INTO attendance_sessions (teacher_id, subject_id, class_section, session_token, qr_code_data, expires_at) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$teacher_id, $subject_id, $class_section, $token, $qr_data, $expires_at])) {
        $session_id = $pdo->lastInsertId();
        // Redirect to marking page
        header("Location: mark_attendance.php?id=$session_id");
        exit();
    } else {
        $msg = "<div class='alert alert-danger'>Error creating session.</div>";
    }
}
?>

<h2>Take Attendance</h2>
<?php echo $msg; ?>

<div class="row">
    <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label>Subject ID (Enter a number for now)</label>
                            <input type="number" name="subject_id" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Class / Section</label>
                            <input type="text" name="class_section" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Class / Section</label>
                            <input type="text" name="class_section" class="form-control" required placeholder="e.g. 10-A" value="<?php echo isset($_GET['class']) ? htmlspecialchars($_GET['class']) : ''; ?>">
                        </div>
                        <button type="submit" class="btn btn-success">Start Marking</button>
                    </form>
                </div>
            </div>
        </div>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>
