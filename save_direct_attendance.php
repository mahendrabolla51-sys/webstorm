<?php
include '../includes/session.php';
checkLogin();
checkRole('teacher');
include '../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['class_section'])) {
    
    $teacher_id = $_SESSION['user_id'];
    $class_section = $_POST['class_section'];
    $subject_name = $_POST['subject_name'] ?? 'General';
    // $attendance_data = $_POST['attendance'] ?? []; // Array of student_id => 'present'

    try {
        $pdo->beginTransaction();
        
        // 1. Create Session
        // Legacy fields handling: token, etc.
        $token = bin2hex(random_bytes(16));
        $qr_data = json_encode(['created_at' => time()]); // Dummy data
        $expires_at = date('Y-m-d H:i:s', time() + 86400); 

        $stmt = $pdo->prepare("INSERT INTO attendance_sessions (teacher_id, subject_id, class_section, session_token, qr_code_data, expires_at) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$teacher_id, $subject_name, $class_section, $token, $qr_data, $expires_at]);
        $session_id = $pdo->lastInsertId();

        // 2. Fetch all students for this class to handle 'absent' ones
        $stuStmt = $pdo->prepare("SELECT id FROM students WHERE class_section = ?");
        $stuStmt->execute([$class_section]);
        $all_students = $stuStmt->fetchAll(PDO::FETCH_COLUMN);

        // 3. Mark Attendance
        $insert = $pdo->prepare("INSERT INTO attendance_records (session_id, student_id, status) VALUES (?, ?, ?)");
        
        foreach ($all_students as $student_id) {
            // Check if student ID is in the POST attendance array
            $is_present = isset($_POST['attendance']) && isset($_POST['attendance'][$student_id]);
            $status = $is_present ? 'Present' : 'Absent';
            
            $insert->execute([$session_id, $student_id, $status]);
        }
        
        $pdo->commit();
        
        // Redirect to View Session
        header("Location: view_session.php?id=$session_id");
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error saving attendance: " . $e->getMessage());
    }
} else {
    header("Location: my_students.php");
    exit();
}
