const video = document.getElementById('video');
const canvas = document.getElementById('captureCanvas');
const captureBtn = document.getElementById('captureBtn');
const submitBtn = document.getElementById('submitAttendanceBtn');
const statusBox = document.getElementById('scanStatus');
const hiddenImage = document.getElementById('captured_image');
const hiddenDetected = document.getElementById('face_detected');

let streamRef = null;

async function startCamera() {
    try {
        streamRef = await navigator.mediaDevices.getUserMedia({ video: { width: 640, height: 480 } });
        video.srcObject = streamRef;
        updateStatus('Camera ready. Position your face inside the frame.', 'info');
    } catch (error) {
        updateStatus('Unable to access camera. Please allow webcam permission.', 'danger');
    }
}

function updateStatus(message, type = 'secondary') {
    statusBox.className = `alert alert-${type}`;
    statusBox.textContent = message;
}

async function detectFaceSupport() {
    if ('FaceDetector' in window) {
        try {
            const detector = new FaceDetector({ fastMode: true, maxDetectedFaces: 1 });
            const faces = await detector.detect(video);
            return faces.length > 0;
        } catch (error) {
            return false;
        }
    }

    return true;
}

captureBtn?.addEventListener('click', async () => {
    if (!video.videoWidth) {
        updateStatus('Camera feed is not ready yet.', 'warning');
        return;
    }

    const faceDetected = await detectFaceSupport();
    if (!faceDetected) {
        updateStatus('No face detected. Please face the camera clearly before capturing.', 'warning');
        submitBtn.disabled = true;
        hiddenDetected.value = '0';
        return;
    }

    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

    hiddenImage.value = canvas.toDataURL('image/png');
    hiddenDetected.value = '1';
    submitBtn.disabled = false;
    updateStatus('Face capture successful. You can now submit attendance.', 'success');
});

window.addEventListener('beforeunload', () => {
    if (streamRef) {
        streamRef.getTracks().forEach(track => track.stop());
    }
});

startCamera();
