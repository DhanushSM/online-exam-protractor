<?php
session_start();

// Redirect if user is not a student
if ($_SESSION['role'] !== 'student') {
    header('Location: ../index.php');
    exit();
}

include '../config/database.php';

// Validate exam ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("❌ Error: Invalid Exam ID.");
}
$exam_id = (int) $_GET['id'];

// Fetch exam details
$stmt = $conn->prepare("SELECT * FROM exams WHERE id = ?");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$result = $stmt->get_result();
$exam = $result->fetch_assoc();

if (!$exam) {
    die("❌ Error: Exam not found.");
}

// Fetch questions for the exam
$stmt = $conn->prepare("SELECT * FROM questions WHERE exam_id = ?");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$questions_result = $stmt->get_result();

// Check if questions exist
$questions = [];
while ($question = $questions_result->fetch_assoc()) {
    $questions[] = $question;
}

if (empty($questions)) {
    die("❌ Error: No questions found for this exam.");
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Exam Interface</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        body {
            display: flex;
            flex-direction: row;
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
        }

        #exam-container {
            flex: 3;
            padding: 20px;
        }

        #camera-container {
            flex: 1;
            padding: 20px;
            background-color: #333;
            color: white;
            text-align: center;
        }

        #camera-feed {
            width: 100%;
            border-radius: 10px;
        }

        #loadingText {
            text-align: center;
            margin-top: 20px;
        }

        .loading-spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div id="exam-container">
        <h1>Exam: <?php echo htmlspecialchars($exam['name'] ?? 'Unnamed Exam'); ?></h1>
        <form id="examForm" action="submit.php" method="POST">
            <input type="hidden" name="exam_id" value="<?php echo $exam_id; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <?php foreach ($questions as $question): ?>
                <div class="question">
                    <p><?php echo htmlspecialchars($question['question_text'] ?? 'No question text available'); ?></p>
                    <?php if (($question['question_type'] ?? '') === 'single_choice'): ?>
                        <?php foreach (json_decode($question['options'] ?? '[]', true) as $option): ?>
                            <label>
                                <input type="radio" name="question_<?php echo $question['id']; ?>" value="<?php echo htmlspecialchars($option); ?>">
                                <?php echo htmlspecialchars($option); ?>
                            </label><br>
                        <?php endforeach; ?>
                    <?php elseif (($question['question_type'] ?? '') === 'multiple_choice'): ?>
                        <?php foreach (json_decode($question['options'] ?? '[]', true) as $option): ?>
                            <label>
                                <input type="checkbox" name="question_<?php echo $question['id']; ?>[]" value="<?php echo htmlspecialchars($option); ?>">
                                <?php echo htmlspecialchars($option); ?>
                            </label><br>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <textarea name="question_<?php echo $question['id']; ?>" rows="4" cols="50"></textarea>
                    <?php endif; ?>
                </div>
                <hr>
            <?php endforeach; ?>
            <button type="submit">Submit Exam</button>
        </form>
    </div>

    <div id="camera-container">
        <h2>Camera Feed</h2>
        <video id="camera-feed" autoplay></video>
        <div id="loadingText">Loading Model... <div class="loading-spinner"></div></div>
        <h3>Score: <span id="score">0</span></h3>
    </div>

    <script src="https://unpkg.com/ml5@0.12.2/dist/ml5.min.js"></script>
    <script>
       let modelIsLoaded = false;
let score = 0;
let detectionActive = true;
let fullScreenCloseCount = 0;
let noPersonTimer = null; // Timer for no person detection
const noPersonTimeout = 10000; // 10 seconds

// Initialize object detector
const objectDetector = ml5.objectDetector('cocossd', {}, () => {
    console.log("Model Loaded!");
    modelIsLoaded = true;
    document.getElementById("loadingText").style.display = "none";
    detectObjects(); // Start detection once the model is loaded
});

const video = document.getElementById("camera-feed");
const scoreElement = document.getElementById("score");

// Access camera
navigator.mediaDevices.getUserMedia({ video: true })
    .then(stream => {
        video.srcObject = stream;
        video.onloadedmetadata = () => {
            video.play();
        };
    })
    .catch(err => {
        console.error("Error accessing camera: ", err);
        alert("Camera access is required. Please allow camera permissions.");
    });

// Object detection function
function detectObjects() {
    if (!modelIsLoaded || !detectionActive) return;

    objectDetector.detect(video, (err, results) => {
        if (err) {
            console.error("Detection error: ", err);
            return;
        }

        let personDetected = false;
        let gadgetsDetected = [];

        results.forEach(element => {
            if (element.label === "person") {
                personDetected = true;
            } else if (["cell phone", "headphones", "earbuds", "laptop", "keyboard", "mouse"].includes(element.label)) {
                gadgetsDetected.push(element.label);
            }
        });

        if (!personDetected) {
            // Start the timer if no person is detected
            if (!noPersonTimer) {
                noPersonTimer = setTimeout(() => {
                    alert("No person detected for 10 seconds. Submitting exam...");
                    document.getElementById("examForm").submit();
                }, noPersonTimeout);
            }
        } else {
            // Reset the timer if a person is detected
            if (noPersonTimer) {
                clearTimeout(noPersonTimer);
                noPersonTimer = null;
            }
        }

        if (personDetected && gadgetsDetected.length > 0) {
            score += gadgetsDetected.length * 5;
            scoreElement.innerText = score;

            if (score >= 70) {
                detectionActive = false;
                alert("Multiple malpractice detected. Exam will be submitted.");
                document.getElementById("examForm").submit();
            }
        }
    });

    // Continuously detect objects
    requestAnimationFrame(detectObjects);
}

// Full-screen handling
function enterFullScreen() {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen().catch(err => {
            console.error("Error attempting to enable full-screen mode: ", err);
        });
    }
}

function handleFullScreenChange() {
    if (!document.fullscreenElement) {
        fullScreenCloseCount++;
        if (fullScreenCloseCount >= 3) {
            alert("Full screen closed multiple times. Exam will be submitted.");
            document.getElementById("examForm").submit();
        } else {
            enterFullScreen();
        }
    }
}

document.addEventListener('fullscreenchange', handleFullScreenChange);
document.addEventListener('webkitfullscreenchange', handleFullScreenChange);
document.addEventListener('mozfullscreenchange', handleFullScreenChange);
document.addEventListener('MSFullscreenChange', handleFullScreenChange);

// Enter full-screen mode on page load
enterFullScreen();
    </script>
</body>
</html>