<?php
include '../includes/session.php';
checkLogin();
checkRole('teacher');
include '../includes/db_connect.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        // Optional: Delete attendance records first if no cascade setup in DB
        $delRecords = $pdo->prepare("DELETE FROM attendance_records WHERE student_id = ?");
        $delRecords->execute([$id]);

        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        if ($stmt->execute([$id])) {
            header("Location: my_students.php?msg=deleted");
            exit();
        } else {
            echo "Error deleting record.";
        }
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
} else {
    header("Location: my_students.php");
    exit();
}
