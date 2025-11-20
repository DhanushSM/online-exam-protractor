<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Interface</title>
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php if ($exam): ?>
        <div class="header">
            Exam: <?php echo htmlspecialchars($exam['exam_name']); ?>
        </div>

        <div class="main-container">
            <div class="exam-container">
                <div id="timer">Time Remaining: <span id="time"></span></div>
                <form id="examForm" action="submit_exam.php" method="POST">
                    <input type="hidden" name="exam_id" value="<?php echo $exam_id; ?>">
                    <?php if ($questions_result): ?>
                        <?php while ($row = $questions_result->fetch_assoc()): ?>
                            <div class="question">
                                <p><?php echo htmlspecialchars($row['question']); ?></p>
                                <?php
                                $options = json_decode($row['options'], true) ?? [];
                                if ($row['question_type'] === 'single_choice'): ?>
                                    <?php foreach ($options as $option): ?>
                                        <label>
                                            <input type="radio" name="question_<?php echo $row['id']; ?>" value="<?php echo htmlspecialchars($option); ?>">
                                            <?php echo htmlspecialchars($option); ?>
                                        </label>
                                    <?php endforeach; ?>
                                <?php elseif ($row['question_type'] === 'multiple_choice'): ?>
                                    <?php foreach ($options as $option): ?>
                                        <label>
                                            <input type="checkbox" name="question_<?php echo $row['id']; ?>[]" value="<?php echo htmlspecialchars($option); ?>">
                                            <?php echo htmlspecialchars($option); ?>
                                        </label>
                                    <?php endforeach; ?>
                                <?php elseif ($row['question_type'] === 'short_answer'): ?>
                                    <input type="text" name="question_<?php echo $row['id']; ?>">
                                <?php elseif ($row['question_type'] === 'long_answer'): ?>
                                    <textarea name="question_<?php echo $row['id']; ?>"></textarea>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>❌ Error: No questions found for this exam.</p>
                    <?php endif; ?>
                    <button type="button" onclick="showConfirmationModal()">Submit Exam</button>
                </form>
            </div>

            <div class="camera-container">
                <video id="camera-feed" autoplay></video>
                <div class="status-panel">
                    <h2>Detection Status</h2>
                    <div class="status-item">
                        <span class="status-indicator status-ok" id="faceIndicator"></span>
                        Face Detection: <span id="faceStatus">Normal</span>
                    </div>
                    <div class="status-item">
                        <span class="status-indicator status-ok" id="headIndicator"></span>
                        Head Position: <span id="headStatus">Centered</span>
                    </div>
                    <div class="status-item">
                        <span class="status-indicator status-ok" id="phoneIndicator"></span>
                        Phone Detection: <span id="phoneStatus">No phone detected</span>
                    </div>
                    <div class="alert" id="alertMessage"></div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="error-message">
            <p>❌ Error: Exam not found. Please check the exam ID and try again.</p>
        </div>
    <?php endif; ?>

    <!-- Confirmation Modal -->
    <div id="confirmationModal" class="modal">
        <div class="modal-content">
            <p>Are you sure you want to submit the exam?</p>
            <button onclick="submitExam()">Yes, Submit</button>
            <button onclick="hideConfirmationModal()">Cancel</button>
        </div>
    </div>

    <!-- External Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow-models/coco-ssd"></script>
    <script src="https://cdn.jsdelivr.net/npm/@mediapipe/face_detection/face_detection.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@mediapipe/pose/pose.js"></script>
    <script src="../assets/js/exam-monitoring.js"></script>
</body>
</html>