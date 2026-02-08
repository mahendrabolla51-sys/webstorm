<?php
include '../includes/session.php';
checkLogin();
checkRole('teacher');
include '../includes/db_connect.php';
include '../includes/header.php';

$teacher_id = $_SESSION['user_id'];

// Fetch all distinct classes this teacher has taught (from sessions)
// Or just fetch all students? The prompt says "know the student strength in the class".
// Since we don't have a strict Teacher-Class assignment table, we'll infer it from the students table 
// (assuming the teacher manages ALL students or we group by section).
// Let's just list ALL students grouped by Class Section for now.

$stmt = $pdo->prepare("SELECT class_section, COUNT(*) as strength FROM students GROUP BY class_section");
$stmt->execute();
$classes = $stmt->fetchAll();

// Fetch all students with their attendance stats
// efficient query is hard without subselects. Let's do simple PHP processing for small scale.
$studentsStmt = $pdo->prepare("SELECT * FROM students ORDER BY class_section, roll_number");
$studentsStmt->execute();
$all_students = $studentsStmt->fetchAll();

// Group students by class
$students_by_class = [];
foreach($all_students as $s) {
    $students_by_class[$s['class_section']][] = $s;
}
?>

<div class="container py-4">
    <h2 class="text-primary mb-4">My Class Students</h2>

    <div class="row mb-4">
        <?php foreach($classes as $cls): ?>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 border-start border-4 border-primary">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase small fw-bold">Class Section</h6>
                    <h4 class="mb-0 text-dark"><?php echo htmlspecialchars($cls['class_section']); ?></h4>
                    <div class="mt-2 text-primary fw-bold">
                        <span class="fs-3"><?php echo $cls['strength']; ?></span>
                        <span class="fs-6 text-muted fw-normal">Students</span>
                    </div>
                        <span class="fs-6 text-muted fw-normal">Students</span>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php foreach($students_by_class as $section => $students_list): ?>
    <div class="card shadow-md border-0 mb-5">
        <form method="POST" action="save_direct_attendance.php">
            <input type="hidden" name="class_section" value="<?php echo htmlspecialchars($section); ?>">
            
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0 fw-bold text-secondary">Class: <?php echo htmlspecialchars($section); ?></h5>
                <div class="d-flex align-items-center gap-2">
                    <input type="text" name="subject_name" class="form-control form-control-sm" placeholder="Subject (e.g. Math)" required style="width: 200px;">
                    <button type="submit" class="btn btn-success btn-sm shadow-sm">
                        <i class="bi bi-save"></i> Save Attendance
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Roll No</th>
                                <th>Name</th>
                                <th class="text-center">Attendance %</th>
                                <th class="text-center">Mark Present</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($students_list as $student): ?>
                                <?php
                                    // Calculate individual percentage
                                    $statsStmt = $pdo->prepare("SELECT status FROM attendance_records WHERE student_id = ?");
                                    $statsStmt->execute([$student['id']]);
                                    $records = $statsStmt->fetchAll();
                                    $total = count($records);
                                    $present = 0;
                                    foreach($records as $r) if($r['status'] == 'Present') $present++;
                                    $pct = ($total > 0) ? round(($present / $total) * 100, 1) : 0;
                                    
                                    $badgeClass = 'bg-danger';
                                    if($pct >= 75) $badgeClass = 'bg-success';
                                    elseif($pct >= 50) $badgeClass = 'bg-warning text-dark';
                                ?>
                            <tr>
                                <td class="ps-4 font-monospace"><?php echo htmlspecialchars($student['roll_number']); ?></td>
                                <td class="fw-bold"><?php echo htmlspecialchars($student['full_name']); ?></td>
                                <td class="text-center">
                                    <span class="badge <?php echo $badgeClass; ?> rounded-pill px-3">
                                        <?php echo $pct; ?>%
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="form-check d-flex justify-content-center">
                                        <!-- Hidden input to ensure logic knows about the student if unchecked?
                                             Actually, if unchecked, it won't be in $_POST['attendance'].
                                             We can handle that in the backend by fetching all students for this class. 
                                             Or we can send a hidden 'absent' value. -->
                                        <input class="form-check-input fs-5" type="checkbox" name="attendance[<?php echo $student['id']; ?>]" value="present" checked style="cursor: pointer;">
                                    </div>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="edit_student.php?id=<?php echo $student['id']; ?>" class="btn btn-sm btn-outline-primary shadow-sm me-1" title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <a href="delete_student.php?id=<?php echo $student['id']; ?>" class="btn btn-sm btn-outline-danger shadow-sm" title="Delete" onclick="return confirm('Are you sure?');">
                                        <i class="bi bi-trash-fill"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- Optional Footer Button -->
             <div class="card-footer bg-white border-top-0 py-3 text-end">
                <button type="submit" class="btn btn-success shadow-sm px-4">Save Attendance</button>
            </div>
        </form>
    </div>
    <?php endforeach; ?>
</div>

<?php include '../includes/footer.php'; ?>
