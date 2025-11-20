// Initialize exam
function initializeExam() {
    enterFullScreen();
    startCamera();
    startTimer(<?php echo $exam['time_limit']; ?>);
    startDetection();
}

// Start camera
async function startCamera() {
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: true });
        document.getElementById('camera-feed').srcObject = stream;
        startObjectDetection(); // Start object detection when the camera is started
    } catch (error) {
        console.error('Camera access denied:', error);
        alert('Camera access is required to continue the exam.');
    }
}

// Start timer
function startTimer(duration) {
    let timer = duration * 60;
    const interval = setInterval(() => {
        const minutes = Math.floor(timer / 60);
        const seconds = timer % 60;
        document.getElementById('time').textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
        if (--timer < 0) {
            clearInterval(interval);
            submitExam();
        }
    }, 1000);
}

// Show confirmation modal
function showConfirmationModal() {
    if (confirm("Are you sure you want to submit the exam?")) {
        submitExam();
    }
}

// Submit exam
function submitExam() {
    document.getElementById('examForm').submit();
}

// Start object detection
function startObjectDetection() {
    var modelIsLoaded = false;

    // Create a ObjectDetector method
    const objectDetector = ml5.objectDetector('cocossd', {}, modelLoaded);

    // When the model is loaded
    function modelLoaded() {
        console.log("Model Loaded!");
        modelIsLoaded = true;
        detectObjects();
    }

    // Detect objects in the video feed
    function detectObjects() {
        if (modelIsLoaded) {
            const video = document.getElementById('camera-feed');
            objectDetector.detect(video, (err, results) => {
                if (err) {
                    console.error(err);
                } else {
                    console.log(results);
                    drawResults(results);
                }
                requestAnimationFrame(detectObjects);
            });
        }
    }

    // Draw detection results on canvas
    function drawResults(results) {
        const canvas = document.getElementById('c1');
        const context = canvas.getContext('2d');
        const video = document.getElementById('camera-feed');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        context.clearRect(0, 0, canvas.width, canvas.height);

        results.forEach(result => {
            context.beginPath();
            context.rect(result.x, result.y, result.width, result.height);
            context.lineWidth = 2;
            context.strokeStyle = 'red';
            context.fillStyle = 'red';
            context.stroke();
            context.fillText(result.label, result.x + 4, result.y + 16);
        });
    }
}