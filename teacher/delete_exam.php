<?php
session_start();
if ($_SESSION['role'] !== 'teacher') {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit();
}

include('../config/database.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['exam_id'])) {
    $exam_id = intval($_POST['exam_id']);

    // ✅ Delete related questions first
    $stmt1 = $conn->prepare("DELETE FROM questions WHERE exam_id = ?");
    $stmt1->bind_param("i", $exam_id);
    $stmt1->execute();

    // ✅ Delete related results
    $stmt2 = $conn->prepare("DELETE FROM results WHERE exam_id = ?");
    $stmt2->bind_param("i", $exam_id);
    $stmt2->execute();

    // ✅ Now delete the exam itself
    $stmt3 = $conn->prepare("DELETE FROM exams WHERE id = ?");
    $stmt3->bind_param("i", $exam_id);
    
    if ($stmt3->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "message" => "Database error"]);
    }
    exit();
}
?>
