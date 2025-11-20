<?php
session_start();
if ($_SESSION['role'] !== 'student') {
    header('Location: ../index.php');
    exit();
}

// ✅ Ensure exam_id exists
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("❌ Error: Exam ID is missing!");
}
$exam_id = (int) $_GET['id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Exam Instructions</title>
    <link rel="stylesheet" href="../assets/css/styles.css">

</head>
<body onload="lockScreen();">

    <h1>Exam Instructions</h1>
    <p>Please read the instructions carefully before starting the exam.</p>

    <!-- Camera Feed (Hidden initially) -->
    <div id="camera-container" style="display: none;">
        <video id="camera-feed" autoplay></video>
    </div>

    <button id="startExam">Start Exam</button>

    <script>
        document.getElementById("startExam").addEventListener("click", function() {
            // Request full-screen mode
            if (document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen();
            } else if (document.documentElement.mozRequestFullScreen) { // Firefox
                document.documentElement.mozRequestFullScreen();
            } else if (document.documentElement.webkitRequestFullscreen) { // Chrome, Safari, and Opera
                document.documentElement.webkitRequestFullscreen();
            } else if (document.documentElement.msRequestFullscreen) { // IE/Edge
                document.documentElement.msRequestFullscreen();
            }

            // Redirect to exam interface after a short delay
            setTimeout(() => {
                window.location.href = "exam_cam.php?id=<?php echo $exam_id; ?>";
            }, 1000);  // Small delay to ensure full-screen activation
        });
    </script>

</body>
</html>