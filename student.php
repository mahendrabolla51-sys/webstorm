<?php
session_start();
include '../includes/db_connect.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = htmlspecialchars($_POST['full_name']);
    $roll_number = htmlspecialchars($_POST['roll_number']);
    $email = htmlspecialchars($_POST['email']);
    $class_section = htmlspecialchars($_POST['class_section']);
    $username = htmlspecialchars($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        // Check if username, email or roll number exists
        $stmt = $pdo->prepare("SELECT id FROM students WHERE username = ? OR email = ? OR roll_number = ?");
        $stmt->execute([$username, $email, $roll_number]);
        
        if ($stmt->rowCount() > 0) {
            $error = "Username, Email or Roll Number already exists!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO students (full_name, roll_number, email, class_section, username, password) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$full_name, $roll_number, $email, $class_section, $username, $hashed_password])) {
                $success = "Registration successful! You can now login.";
                header("refresh:2;url=../login/index.php");
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
include '../includes/header.php';
?>

<div class="row justify-content-center my-5">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-lg border-0">
            <div class="card-header text-center border-0 pt-4 pb-0">
                <h3 class="mb-0 text-success">Student Registration</h3>
                <p class="text-muted small">Create your account</p>
            </div>
            <div class="card-body p-4">
                <?php if($error): ?>
                    <div class="alert alert-danger text-center rounded-3"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if($success): ?>
                    <div class="alert alert-success text-center rounded-3"><?php echo $success; ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small fw-bold">Full Name</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small fw-bold">Roll Number</label>
                            <input type="text" name="roll_number" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Email</label>
                        <input type="email" name="email" class="form-control bg-light" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Class / Section</label>
                        <input type="text" name="class_section" class="form-control bg-light" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Username</label>
                        <input type="text" name="username" class="form-control bg-light" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small fw-bold">Password</label>
                            <input type="password" name="password" class="form-control bg-light" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small fw-bold">Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control bg-light" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success btn-lg w-100 shadow-sm mt-2">Register</button>
                </form>
                <div class="mt-4 text-center">
                    <a href="../login/index.php" class="text-decoration-none small">Already have an account? Login</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
