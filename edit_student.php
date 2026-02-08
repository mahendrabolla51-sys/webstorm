<?php
include '../includes/session.php';
checkLogin();
checkRole('teacher');
include '../includes/db_connect.php';
include '../includes/header.php';

if (!isset($_GET['id'])) {
    header("Location: my_students.php");
    exit();
}

$id = $_GET['id'];
$msg = "";

// Fetch Student
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    die("Student not found");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = htmlspecialchars($_POST['full_name']);
    $roll_number = htmlspecialchars($_POST['roll_number']);
    $class_section = htmlspecialchars($_POST['class_section']);
    $username = htmlspecialchars($_POST['username']);
    $new_password = $_POST['password'];

    try {
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare("UPDATE students SET full_name = ?, roll_number = ?, class_section = ?, username = ?, password = ? WHERE id = ?");
            $updateStmt->execute([$full_name, $roll_number, $class_section, $username, $hashed_password, $id]);
        } else {
            $updateStmt = $pdo->prepare("UPDATE students SET full_name = ?, roll_number = ?, class_section = ?, username = ? WHERE id = ?");
            $updateStmt->execute([$full_name, $roll_number, $class_section, $username, $id]);
        }
        
        $msg = "<div class='alert alert-success'>Student updated successfully!</div>";
        // Refresh data
        $stmt->execute([$id]);
        $student = $stmt->fetch();
        
    } catch (PDOException $e) {
        $msg = "<div class='alert alert-danger'>Error updating student: " . $e->getMessage() . "</div>";
    }
}
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-6">
        <div class="card shadow-lg border-0">
            <div class="card-header bg-white text-center py-4">
                <h3 class="mb-0 text-primary">Edit Student</h3>
            </div>
            <div class="card-body p-4">
                <?php echo $msg; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($student['full_name']); ?>" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Roll Number</label>
                            <input type="text" name="roll_number" class="form-control" value="<?php echo htmlspecialchars($student['roll_number']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Class Section</label>
                            <input type="text" name="class_section" class="form-control" value="<?php echo htmlspecialchars($student['class_section']); ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($student['username']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password <small class="text-muted">(Leave blank to keep current)</small></label>
                        <input type="password" name="password" class="form-control">
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg shadow-sm">Update Student</button>
                        <a href="my_students.php" class="btn btn-light btn-lg text-primary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
