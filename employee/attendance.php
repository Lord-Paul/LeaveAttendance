<?php
require_once '../includes/auth.php';
require_login('employee');

$currentUser = get_current_user_row($conn);
$employee = get_employee_by_user_id($conn, (int)$_SESSION['user_id']);
if (!$employee) {
    die('Employee record not found.');
}

$employeeId = (int)$employee['id'];
$pendingBadge = (int)$conn->query("SELECT COUNT(*) AS total FROM leave_requests WHERE employee_id = {$employeeId} AND status = 'pending'")->fetch_assoc()['total'];

$pageTitle = 'Face Attendance';
$activePage = 'attendance';

$success = $_SESSION['employee_success'] ?? '';
$error = $_SESSION['employee_error'] ?? '';
unset($_SESSION['employee_success'], $_SESSION['employee_error']);

include '../includes/employee_header.php';
?>

<div class="glass-card content-card text-center">
    <h4 class="mb-3">Face Attendance Scanner</h4>
    <p class="camera-hint">Make sure only one face is visible before capturing.</p>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div style="position: relative; display: inline-block; max-width: 100%;">
        <video id="video" autoplay playsinline muted class="webcam-frame"></video>
        <canvas id="overlay" style="position:absolute; top:0; left:0; pointer-events:none;"></canvas>
    </div>

    <canvas id="canvas" style="display:none;"></canvas>

    <div id="statusMsg" class="mt-3 text-info fw-semibold">📷 Initializing camera...</div>

    <button id="captureBtn" class="btn btn-primary mt-3" disabled>Capture Attendance</button>

    <form id="captureForm" method="POST" action="attendance_capture.php">
        <input type="hidden" name="face_image" id="face_image">
        <input type="hidden" name="latitude" id="latitude">
        <input type="hidden" name="longitude" id="longitude">
        <input type="hidden" name="face_count" id="face_count" value="1">
    </form>
</div>

<audio id="beepSound" src="../assets/beep.wav"></audio>
<audio id="successSound" src="../assets/success.mp3"></audio>
<audio id="errorSound" src="../assets/error.mp3"></audio>

<script src="https://cdn.jsdelivr.net/npm/face-api.js"></script>
<script>
const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const overlay = document.getElementById('overlay');
const btn = document.getElementById('captureBtn');
const form = document.getElementById('captureForm');
const input = document.getElementById('face_image');
const statusMsg = document.getElementById('statusMsg');

const latitudeInput = document.getElementById('latitude');
const longitudeInput = document.getElementById('longitude');
const faceCountInput = document.getElementById('face_count');

const beep = document.getElementById('beepSound');
const successSound = document.getElementById('successSound');
const errorSound = document.getElementById('errorSound');

let faceCount = 1; // fallback default
let faceDetected = true; // fallback so button still works
let aiLoaded = false;
let lastCaptureTime = 0;
let detectionInterval = null;
const COOLDOWN = 5000;

function speak(text) {
    try {
        const speech = new SpeechSynthesisUtterance(text);
        speech.rate = 1;
        speech.pitch = 1;
        speech.volume = 1;
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(speech);
    } catch (e) {}
}

function updateLocation() {
    if (!navigator.geolocation) return;

    navigator.geolocation.getCurrentPosition(
        pos => {
            latitudeInput.value = pos.coords.latitude;
            longitudeInput.value = pos.coords.longitude;
        },
        () => {
            latitudeInput.value = '';
            longitudeInput.value = '';
        },
        { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 }
    );
}

async function loadModels() {
    await faceapi.nets.tinyFaceDetector.loadFromUri('../assets/models');
    aiLoaded = true;
}

async function startCamera() {
    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: "user",
                width: { ideal: 640 },
                height: { ideal: 480 }
            },
            audio: false
        });

        video.srcObject = stream;

        await new Promise(resolve => {
            video.onloadedmetadata = () => resolve();
        });

        await video.play();

        overlay.width = video.videoWidth;
        overlay.height = video.videoHeight;

        btn.disabled = false;
        statusMsg.innerHTML = "✅ Camera ready";
        video.style.border = "3px solid #22c55e";

        updateLocation();

        try {
            statusMsg.innerHTML = "📦 Loading face model...";
            await loadModels();
            statusMsg.innerHTML = "✅ AI ready. Waiting for face...";
            startDetectionLoop();
        } catch (modelError) {
            console.error('Model load failed:', modelError);
            aiLoaded = false;
            faceDetected = true;
            faceCount = 1;
            faceCountInput.value = 1;
            statusMsg.innerHTML = "⚠️ AI detection unavailable. Basic capture mode is active.";
            video.style.border = "3px solid #22c55e";
        }

    } catch (error) {
        statusMsg.innerHTML = "❌ Unable to access camera.";
        errorSound.play();
        console.error(error);
    }
}

function startDetectionLoop() {
    if (detectionInterval) clearInterval(detectionInterval);

    detectionInterval = setInterval(async () => {
        if (!video.videoWidth || !video.videoHeight || !aiLoaded) return;

        try {
            const detections = await faceapi.detectAllFaces(
                video,
                new faceapi.TinyFaceDetectorOptions({
                    inputSize: 320,
                    scoreThreshold: 0.45
                })
            );

            const ctx = overlay.getContext('2d');
            ctx.clearRect(0, 0, overlay.width, overlay.height);

            faceCount = detections.length;
            faceCountInput.value = faceCount;

            if (faceCount === 1) {
                faceDetected = true;
                statusMsg.innerHTML = "✅ One face detected";
                video.style.border = "3px solid #22c55e";

                detections.forEach(det => {
                    const box = det.box;
                    ctx.strokeStyle = "#22c55e";
                    ctx.lineWidth = 3;
                    ctx.strokeRect(box.x, box.y, box.width, box.height);
                });

            } else if (faceCount > 1) {
                faceDetected = false;
                statusMsg.innerHTML = "⚠️ Multiple faces detected";
                video.style.border = "3px solid #f59e0b";

                detections.forEach(det => {
                    const box = det.box;
                    ctx.strokeStyle = "#f59e0b";
                    ctx.lineWidth = 3;
                    ctx.strokeRect(box.x, box.y, box.width, box.height);
                });

            } else {
                faceDetected = false;
                statusMsg.innerHTML = "❌ No face detected";
                video.style.border = "3px solid #ef4444";
            }

        } catch (error) {
            console.error('Detection error:', error);
            aiLoaded = false;
            faceDetected = true;
            faceCount = 1;
            faceCountInput.value = 1;
            statusMsg.innerHTML = "⚠️ Detection failed. Basic capture mode is active.";
            video.style.border = "3px solid #22c55e";
            clearInterval(detectionInterval);
        }
    }, 500);
}

btn.addEventListener('click', () => {
    const now = Date.now();

    if (now - lastCaptureTime < COOLDOWN) {
        statusMsg.innerHTML = "⏳ Please wait before scanning again...";
        errorSound.play();
        speak("Please wait before scanning again");
        return;
    }

    if (aiLoaded && !faceDetected) {
        if (faceCount > 1) {
            statusMsg.innerHTML = "⚠️ Only one face is allowed.";
            errorSound.play();
            speak("Multiple faces detected");
        } else {
            statusMsg.innerHTML = "❌ No face detected.";
            errorSound.play();
            speak("No face detected");
        }
        return;
    }

    if (!video.videoWidth || !video.videoHeight) {
        statusMsg.innerHTML = "❌ Camera is not ready.";
        errorSound.play();
        speak("Camera is not ready");
        return;
    }

    lastCaptureTime = now;

    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;

    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0);

    input.value = canvas.toDataURL('image/png');

    btn.disabled = true;
    btn.innerText = "Processing...";
    statusMsg.innerHTML = "📸 Capturing attendance...";

    beep.play();
    speak("Attendance captured");

    setTimeout(() => {
        form.submit();
    }, 700);
});

window.addEventListener('load', () => {
    startCamera();

    <?php if ($success): ?>
    successSound.play();
    <?php endif; ?>

    <?php if ($error): ?>
    errorSound.play();
    <?php endif; ?>
});
</script>

<?php include '../includes/footer.php'; ?>