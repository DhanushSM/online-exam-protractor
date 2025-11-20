<?php
session_start();
include('../config/database.php');

// Ensure the user is a student
if ($_SESSION['role'] !== 'student') {
    header('Location: ../index.php');
    exit();
}

// Ensure exam_id is provided
if (!isset($_POST['exam_id']) || empty($_POST['exam_id'])) {
    die("❌ Error: Exam ID is missing!");
}
$exam_id = (int) $_POST['exam_id'];
$student_id = (int) $_SESSION['user_id'];
$total_score = 0;

// Fetch correct answers for the exam
$stmt = $conn->prepare("SELECT id, question_type, correct_answer FROM questions WHERE exam_id = ?");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $question_id = $row['id'];
    $question_type = $row['question_type'];
    $correct_answer = json_decode($row['correct_answer'], true);

    // Handle invalid or empty JSON data
    if ($correct_answer === null || !is_array($correct_answer)) {
        $correct_answer = []; // Default to an empty array
    }

    // Check if the question was answered
    if (!isset($_POST["question_$question_id"])) {
        continue; // Skip unanswered questions
    }

    $student_answer = $_POST["question_$question_id"];

    // Evaluate the answer
    if ($question_type === 'single_choice') {
        if (isset($correct_answer[0]) && $student_answer === $correct_answer[0]) {
            $total_score += 1; // 1 mark for single-choice correct answer
        }
    } elseif ($question_type === 'multiple_choice') {
        if (is_array($student_answer)) {
            sort($student_answer);
            sort($correct_answer);
            if ($student_answer === $correct_answer) {
                $total_score += 2; // 2 marks for multiple-choice correct answer
            }
            $student_answer = json_encode($student_answer); // Convert array to JSON string
        }
    }

    // Save the student's answer in the user_answers table
    $status = ($question_type === 'long_answer' || $question_type === 'short_answer') ? 'pending' : 'evaluated';
    $score_value = ($status === 'evaluated') ? ($question_type === 'multiple_choice' ? 2 : 1) : 0;

    // Use variables for bind_param
    $stmt_insert = $conn->prepare("INSERT INTO user_answers (user_id, exam_id, question_id, user_answer, status, score) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt_insert->bind_param("iiissi", $student_id, $exam_id, $question_id, $student_answer, $status, $score_value);
    $stmt_insert->execute();
}

// Save the total score in the results table with status 'pending'
$status_results = 'pending'; // Set status to 'pending' until teacher verifies
$stmt_results = $conn->prepare("INSERT INTO results (user_id, exam_id, total_score, status) VALUES (?, ?, ?, ?)");
$stmt_results->bind_param("iiis", $student_id, $exam_id, $total_score, $status_results);
$stmt_results->execute();

// Redirect to the exam done page
header('Location: exam_done.php?exam_id=' . $exam_id);
exit();
?>