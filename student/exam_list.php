<?php
include('../config/session.php');
include('../config/database.php');

$student_id = $_SESSION['user_id']; // Get logged-in student ID

// Fetch only exams the student has NOT attempted
$sql = "SELECT exams.*, courses.course_name
        FROM exams 
        LEFT JOIN results ON exams.id = results.exam_id AND results.student_id = ?
        JOIN courses ON exams.course_id = courses.id
        WHERE exams.date >= CURDATE() AND results.exam_id IS NULL"; // Exclude attempted exams

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam List</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* Custom styles for table responsiveness */
        @media (max-width: 768px) {
            table, thead, tbody, th, td, tr {
                display: block;
            }
            thead tr {
                position: absolute;
                top: -9999px;
                left: -9999px;
            }
            tr {
                border: 1px solid #ccc;
                margin-bottom: 1rem;
            }
            td {
                border: none;
                border-bottom: 1px solid #eee;
                position: relative;
                padding-left: 50%;
            }
            td:before {
                position: absolute;
                top: 6px;
                left: 6px;
                width: 45%;
                padding-right: 10px;
                white-space: nowrap;
                content: attr(data-label);
                font-weight: bold;
            }
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Header -->
    <?php include('partials/header.php'); ?>

    <!-- Sidebar -->
    <?php include('partials/sidebar.php'); ?>

    <!-- Main Content -->
    <div class="main-content p-6 md:ml-64">
        <h1 class="text-2xl font-bold mb-4">Upcoming Exams</h1>
        <div class="overflow-x-auto bg-white rounded-lg shadow-md">
            <table class="min-w-full">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="px-4 py-2">Course</th>
                        <th class="px-4 py-2">Exam Name</th>
                        <th class="px-4 py-2">Date</th>
                        <th class="px-4 py-2">Start Time</th>
                        <th class="px-4 py-2">End Time</th>
                        <th class="px-4 py-2">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()) { 
                        $current_time = date("H:i:s"); // Current time
                        $start_time = date("H:i:s", strtotime($row['start_time'])); // Exam start time
                        $end_time = date("H:i:s", strtotime($row['end_time'])); // Exam end time

                        // Check if the exam has ended
                        $is_exam_over = ($current_time > $end_time);
                    ?>
                    <tr class="border-b">
                        <td data-label="Course" class="px-4 py-2"><?php echo htmlspecialchars($row['course_name']); ?></td>
                        <td data-label="Exam Name" class="px-4 py-2"><?php echo htmlspecialchars($row['exam_name']); ?></td>
                        <td data-label="Date" class="px-4 py-2"><?php echo htmlspecialchars($row['date']); ?></td>
                        <td data-label="Start Time" class="px-4 py-2"><?php echo date("h:i A", strtotime($row['start_time'])); ?></td>
                        <td data-label="End Time" class="px-4 py-2"><?php echo date("h:i A", strtotime($row['end_time'])); ?></td>
                        <td data-label="Action" class="px-4 py-2">
                            <?php if ($is_exam_over) { ?>
                                <span class="text-red-600">Exam time over. Can't take exam.</span>
                            <?php } else { ?>
                                <a href="instructions.php?id=<?php echo htmlspecialchars($row['id']); ?>" class="text-blue-600 hover:underline">Start Exam</a>
                            <?php } ?>
                        </td>
                    </tr>
                    <?php } ?>
                    <?php if ($result->num_rows == 0) { ?>
                        <tr><td colspan="6" class="px-4 py-2 text-center">No available exams.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Footer -->
    <?php include('partials/footer.php'); ?>
</body>
</html>