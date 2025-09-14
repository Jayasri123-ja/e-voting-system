<!DOCTYPE html>
<html>
<head>
    <title>Model Loading Test</title>
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs"></script>
    <script src="https://cdn.jsdelivr.net/npm/face-api.js"></script>
</head>
<body>
    <h1>Testing Model Loading</h1>
    <div id="status">Initializing...</div>
    <div id="details"></div>
    <video id="video" width="400" height="300" autoplay muted style="display: none;"></video>

    <script>
        async function testModels() {
            const status = document.getElementById('status');
            const details = document.getElementById('details');
            
            try {
                // First test if we can access a model file directly
                status.innerHTML = 'Testing model file access...';
                
                const testResponse = await fetch('models/tiny_face_detector_model-weights_manifest.json');
                if (testResponse.ok) {
                    details.innerHTML += '✓ Model files are accessible<br>';
                } else {
                    details.innerHTML += '✗ Cannot access model files: ' + testResponse.status + '<br>';
                    throw new Error('Model files not accessible');
                }

                // Now try loading the models
                status.innerHTML = 'Loading Tiny Face Detector...';
                await faceapi.nets.tinyFaceDetector.loadFromUri('models');
                details.innerHTML += '✓ Tiny Face Detector loaded successfully<br>';
                
                status.innerHTML = 'Loading Face Landmark Model...';
                await faceapi.nets.faceLandmark68Net.loadFromUri('models');
                details.innerHTML += '✓ Face Landmark model loaded successfully<br>';
                
                status.innerHTML = 'Loading Face Recognition Model...';
                await faceapi.nets.faceRecognitionNet.loadFromUri('models');
                details.innerHTML += '✓ Face Recognition model loaded successfully<br>';
                
                status.innerHTML = '<span style="color: green;">✓ All models loaded successfully!</span>';
                details.innerHTML += '<br><strong>All models are working correctly!</strong>';
                
                // Test face detection
                status.innerHTML += '<br><br>Testing camera and face detection...';
                await testFaceDetection();
                
            } catch (e) {
                status.innerHTML = '<span style="color: red;">✗ Error loading models</span>';
                details.innerHTML += 'Error: ' + e.message + '<br>';
                console.error('Full error:', e);
                
                // Offer fallback to CDN
                details.innerHTML += '<br><button onclick="useCDNModels()">Use CDN Models Instead</button>';
            }
        }

        async function testFaceDetection() {
            try {
                const video = document.getElementById('video');
                const stream = await navigator.mediaDevices.getUserMedia({ video: {} });
                video.srcObject = stream;
                
                // Wait a moment for video to start
                await new Promise(resolve => setTimeout(resolve, 1000));
                
                const detection = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions());
                if (detection) {
                    document.getElementById('details').innerHTML += '✓ Face detection working!<br>';
                } else {
                    document.getElementById('details').innerHTML += '✓ Models loaded but no face detected (this is normal)<br>';
                }
            } catch (e) {
                console.error('Face detection test failed:', e);
                document.getElementById('details').innerHTML += 'Note: ' + e.message + '<br>';
            }
        }

        function useCDNModels() {
            localStorage.setItem('useCDNModels', 'true');
            alert('CDN models enabled. Please refresh the page.');
            location.reload();
        }

        // Start the test
        testModels();
    </script>
</body>
</html>