<?php
include '../includes/session.php';
checkLogin();
checkRole('teacher');
include '../includes/db_connect.php';

if (isset($_GET['id'])) {
    $session_id = $_GET['id'];
    $teacher_id = $_SESSION['user_id'];
    
    try {
        // Verify ownership
        $check = $pdo->prepare("SELECT id FROM attendance_sessions WHERE id = ? AND teacher_id = ?");
        $check->execute([$session_id, $teacher_id]);
        
        if ($check->rowCount() > 0) {
            // Delete associated records first (cascade manual)
            $delRecords = $pdo->prepare("DELETE FROM attendance_records WHERE session_id = ?");
            $delRecords->execute([$session_id]);
            
            // Delete session
            $delSession = $pdo->prepare("DELETE FROM attendance_sessions WHERE id = ?");
            $delSession->execute([$session_id]);
            
            header("Location: index.php?msg=deleted");
            exit();
        } else {
            die("Session not found or permission denied.");
        }
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
} else {
    header("Location: index.php");
    exit();
}
