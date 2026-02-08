<?php
include '../includes/session.php';
checkLogin();
checkRole('teacher');
include '../includes/db_connect.php';
include '../includes/header.php';

$teacher_id = $_SESSION['user_id'];

// Get recent sessions
// Get recent sessions with Date Filter
$search_date = $_GET['search_date'] ?? '';
$query = "SELECT * FROM attendance_sessions WHERE teacher_id = ?";
$params = [$teacher_id];

if (!empty($search_date)) {
    $query .= " AND DATE(created_at) = ?";
    $params[] = $search_date;
}

$query .= " ORDER BY created_at DESC LIMIT 20";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$sessions = $stmt->fetchAll();
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary mb-0">Teacher Dashboard</h2>
        <div>
            <a href="my_students.php" class="btn btn-success shadow-sm">
                <i class="bi bi-check-square"></i> Take Attendance
            </a>
        </div>
    </div>

    <div class="card shadow-md border-0">
        <div class="card-header bg-white py-3 border-bottom-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-bold text-secondary">Recent Classes</h5>
            <form method="GET" class="d-flex gap-2">
                <input type="date" name="search_date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($search_date); ?>">
                <button type="submit" class="btn btn-primary btn-sm shadow-sm">Search</button>
                <?php if(!empty($search_date)): ?>
                    <a href="index.php" class="btn btn-outline-secondary btn-sm shadow-sm">Clear</a>
                <?php endif; ?>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>Class</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($sessions as $session): ?>
                        <tr>
                            <td class="ps-4 text-dark fw-medium"><?php echo date('Y-m-d H:i', strtotime($session['created_at'])); ?></td>
                            <td class="text-secondary"><?php echo htmlspecialchars($session['class_section']); ?></td>
                            <td class="text-secondary"><?php echo htmlspecialchars($session['subject_id']); ?></td>
                            <td>
                                <?php 
                                $now = new DateTime();
                                $expires = new DateTime($session['expires_at']);
                                if ($now > $expires) {
                                    echo '<span class="badge bg-danger bg-opacity-10 text-danger px-2 py-1 rounded-pill fw-normal">Expired</span>';
                                } else {
                                    echo '<span class="badge bg-success bg-opacity-10 text-success px-2 py-1 rounded-pill fw-normal">Active</span>';
                                }
                                ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="view_session.php?id=<?php echo $session['id']; ?>" class="btn btn-sm btn-info text-white shadow-sm me-1" title="View Report">
                                    <i class="bi bi-eye-fill"></i> View
                                </a>
                                <a href="mark_attendance.php?id=<?php echo $session['id']; ?>" class="btn btn-sm btn-primary shadow-sm" title="Edit Attendance">
                                    Take Attendance
                                </a>
                                <a href="delete_session.php?id=<?php echo $session['id']; ?>" class="btn btn-sm btn-outline-danger shadow-sm ms-1" title="Delete Session" onclick="return confirm('Are you sure? This will delete all attendance records for this session.');">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($sessions)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">No sessions found. Create one to get started!</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
