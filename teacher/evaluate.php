<?php
session_start();
include('../config/database.php');
include('partials/header.php');

// Ensure database connection is established
if (!$conn) {
    die("❌ Error: Database connection failed.");
}

// Fetch only short and long answer questions for evaluation
$sql_answers = "
    SELECT DISTINCT ua.id AS answer_id, u.name AS student_name, q.question, ua.user_answer, ua.score, ua.feedback, ua.status, q.question_type 
    FROM user_answers ua
    JOIN questions q ON ua.question_id = q.id
    JOIN users u ON ua.user_id = u.id  
    WHERE u.role = 'student' 
      AND ua.status = 'pending' 
      AND q.question_type IN ('short_answer', 'long_answer')
";

$result_answers = $conn->query($sql_answers);

if (!$result_answers) {
    die("❌ SQL Error: " . $conn->error);
}

// Handle evaluation action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['answer_id'])) {
    $answer_id = $_POST['answer_id'];
    $evaluation = $_POST['evaluation'];
    
    // Assign scores based on selection
    $score = ($evaluation === 'correct') ? 10 : 0;
    $feedback = ($evaluation === 'correct') ? 'Good Answer' : 'Incorrect Answer';

    $sql_update = "UPDATE user_answers SET score = ?, feedback = ?, status = 'evaluated' WHERE id = ?";
    $stmt = $conn->prepare($sql_update);
    $stmt->bind_param("isi", $score, $feedback, $answer_id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "✅ Answer evaluated successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "❌ Error: " . $stmt->error;
        $_SESSION['message_type'] = "error";
    }

    // Redirect back to the same page to reflect the changes
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluate Answers</title>
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap">
    <style>
        /* General Styles */
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #f4f4f9, #e0e0f5);
            margin: 0;
            padding: 20px;
            color: #333;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        h1 {
            color: #1a73e8;
            text-align: center;
            margin-bottom: 20px;
            font-size: 2rem;
            animation: fadeIn 1s ease-in-out;
        }

        /* Container Styles */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            animation: fadeIn 1s ease-in-out;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: linear-gradient(135deg, #1a73e8, #1557b0);
            color: #fff;
        }

        tr {
            transition: background-color 0.3s ease;
        }

        tr:hover {
            background-color: #f1f1f1;
        }

        /* Form Styles */
        form {
            display: flex;
            gap: 8px;
        }

        button {
            background: linear-gradient(135deg, #1a73e8, #1557b0);
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: transform 0.3s ease, background 0.3s ease;
        }

        button[name="evaluation"][value="correct"] {
            background: linear-gradient(135deg, #4CAF50, #45a049);
        }

        button[name="evaluation"][value="wrong"] {
            background: linear-gradient(135deg, #ff4444, #cc0000);
        }

        button:hover, button:focus {
            transform: scale(1.05);
            outline: none;
        }

        /* Message Styles */
        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
            text-align: center;
            font-weight: 500;
        }

        .message.success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }

        .message.error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Dark Mode Styles */
        .dark-mode {
            background-color: #1a202c;
            color: #e2e8f0;
        }

        .dark-mode .container {
            background-color: #2d3748;
            color: #e2e8f0;
        }

        .dark-mode table {
            background-color: #2d3748;
            color: #e2e8f0;
        }

        .dark-mode th {
            background: linear-gradient(135deg, #1e40af, #1e3a8a);
        }

        .dark-mode tr:hover {
            background-color: #4a5568;
        }

        .dark-mode button {
            background: linear-gradient(135deg, #1e40af, #1e3a8a);
        }

        .dark-mode button[name="evaluation"][value="correct"] {
            background: linear-gradient(135deg, #4CAF50, #45a049);
        }

        .dark-mode button[name="evaluation"][value="wrong"] {
            background: linear-gradient(135deg, #ff4444, #cc0000);
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            table {
                width: 100%;
                overflow-x: auto;
                display: block;
            }

            th, td {
                padding: 8px;
                font-size: 14px;
            }

            form {
                flex-direction: column;
                gap: 6px;
            }

            button {
                width: 100%;
                padding: 10px;
                font-size: 14px;
            }

            h1 {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            th, td {
                display: block;
                width: 100%;
                text-align: right;
            }

            td::before {
                content: attr(data-label);
                float: left;
                font-weight: bold;
                text-transform: uppercase;
            }

            td {
                text-align: left;
                padding-left: 50%;
                position: relative;
            }

            td::before {
                position: absolute;
                left: 10px;
                width: 45%;
                padding-right: 10px;
                white-space: nowrap;
            }

            form {
                flex-direction: row;
                justify-content: space-between;
            }

            button {
                width: 48%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Evaluate Answers</h1>

        <!-- Display Success/Error Messages -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="message <?php echo $_SESSION['message_type']; ?>">
                <?php echo htmlspecialchars($_SESSION['message']); ?>
            </div>
            <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Question</th>
                    <th>User Answer</th>
                    <th>Score</th>
                    <th>Feedback</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($result_answers->num_rows > 0) {
                    while ($row = $result_answers->fetch_assoc()) {
                ?>
                <tr>
                    <td data-label="Question"><?php echo htmlspecialchars($row['question']); ?></td>
                    <td data-label="User Answer"><?php echo htmlspecialchars($row['user_answer']); ?></td>
                    <td data-label="Score"><?php echo isset($row['score']) ? $row['score'] : 'Not Graded'; ?></td>
                    <td data-label="Feedback"><?php echo htmlspecialchars($row['feedback'] ?? ''); ?></td>
                    <td data-label="Action">
                        <form method="post" action="">
                            <input type="hidden" name="answer_id" value="<?php echo $row['answer_id']; ?>">
                            <button type="submit" name="evaluation" value="correct">✅ Correct</button>
                            <button type="submit" name="evaluation" value="wrong">❌ Wrong</button>
                        </form>
                    </td>
                </tr>
                <?php
                    }
                } else {
                    echo "<tr><td colspan='5'>No pending answers for evaluation.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</body>
</html>