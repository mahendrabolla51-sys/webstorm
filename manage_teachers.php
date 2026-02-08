<?php
include '../includes/session.php';
checkLogin();
checkRole('admin');
include '../includes/db_connect.php';
include '../includes/header.php';

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: manage_teachers.php");
    exit();
}

// Fetch Teachers
$stmt = $pdo->query("SELECT * FROM teachers ORDER BY created_at DESC");
$teachers = $stmt->fetchAll();
?>

<h2>Manage Teachers</h2>
<div class="row mt-3">
    <div class="col-md-12">
        <a href="../register/teacher.php" class="btn btn-primary mb-3">Add New Teacher</a>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($teachers as $teacher): ?>
                <tr>
                    <td><?php echo $teacher['id']; ?></td>
                    <td><?php echo htmlspecialchars($teacher['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                    <td><?php echo htmlspecialchars($teacher['department']); ?></td>
                    <td>
                        <a href="edit_teacher.php?id=<?php echo $teacher['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                        <a href="manage_teachers.php?delete=<?php echo $teacher['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
