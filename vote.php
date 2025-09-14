<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FaceChain - Cast Your Vote</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs@1.7.4/dist/tf.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
    <style>
        .main-nav {
            background: #2c3e50;
            padding: 15px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .main-nav a {
            color: white;
            text-decoration: none;
            margin: 0 15px;
            padding: 10px 20px;
            border-radius: 5px;
            transition: background 0.3s;
            font-weight: 500;
        }
        
        .main-nav a:hover {
            background: #3498db;
        }
        
        .main-nav a.active {
            background: #3498db;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="main-nav">
        <a href="index.php">Home</a>
        <a href="vote.php" class="active">Vote</a>
    </nav>

    <div class="container">
        <header>
            <h1>FaceChain E-Voting System</h1>
            <h2>Cast Your Vote</h2>
        </header>
        
        <div class="voting-interface">
            <div class="auth-section">
                <h3>Step 1: Verify Your Identity</h3>
                <div id="video-container">
                    <video id="video" width="400" height="300" autoplay muted></video>
                </div>
                <button id="verifyBtn" class="btn-primary">Verify My Identity</button>
                <div id="verificationResult"></div>
            </div>
            
            <div class="voting-section" id="votingSection" style="display: none;">
                <h3>Step 2: Cast Your Vote</h3>
                <form id="votingForm">
                    <div class="form-group">
                        <label for="nationalId">National ID:</label>
                        <input type="text" id="nationalId" name="nationalId" required readonly
                               style="background-color: #f8f9fa;">
                    </div>
                    
                    <div class="candidates-list">
                        <h4>Presidential Candidates</h4>
                        <div id="candidatesContainer"></div>
                    </div>
                    
                    <button type="submit" id="castVoteBtn" class="btn-success">Cast Vote</button>
                </form>
            </div>
        </div>
        
        <div id="message" class="message"></div>
    </div>

    <script>
        let currentVoterId = null;
        
        // Load models
        async function loadModels() {
            try {
                // Try loading from local models first
                await faceapi.nets.tinyFaceDetector.loadFromUri('models');
                await faceapi.nets.faceLandmark68Net.loadFromUri('models');
                await faceapi.nets.faceRecognitionNet.loadFromUri('models');
                console.log('Models loaded successfully from local folder');
            } catch (e) {
                console.log('Local models failed, trying CDN...');
                // Fallback to CDN
                const modelPath = 'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights';
                await faceapi.nets.tinyFaceDetector.loadFromUri(modelPath);
                await faceapi.nets.faceLandmark68Net.loadFromUri(modelPath);
                await faceapi.nets.faceRecognitionNet.loadFromUri(modelPath);
                console.log('Models loaded from CDN');
            }
        }

        // Initialize video
        async function initVideo() {
            const video = document.getElementById('video');
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { width: 400, height: 300 } 
                });
                video.srcObject = stream;
            } catch (err) {
                console.error('Error accessing camera:', err);
                document.getElementById('message').innerHTML = 
                    '<div class="error">Cannot access camera. Please check permissions and ensure you are using HTTPS or localhost.</div>';
            }
        }

        // Verify voter identity
        document.getElementById('verifyBtn').addEventListener('click', async () => {
            const video = document.getElementById('video');
            const verifyBtn = document.getElementById('verifyBtn');
            const verificationResult = document.getElementById('verificationResult');
            const messageDiv = document.getElementById('message');
            
            verifyBtn.disabled = true;
            verifyBtn.textContent = 'Verifying...';
            verificationResult.innerHTML = '<div class="info">Verifying your identity... Please wait.</div>';
            
            try {
                // Detect face and get descriptor
                const detections = await faceapi.detectSingleFace(
                    video, 
                    new faceapi.TinyFaceDetectorOptions({
                        inputSize: 320,
                        scoreThreshold: 0.5
                    })
                ).withFaceLandmarks().withFaceDescriptor();
                
                if (detections) {
                    console.log('Face detected with score:', detections.detection.score);
                    
                    // Convert descriptor to array for comparison
                    const descriptorArray = Array.from(detections.descriptor);
                    
                    // Send to server for verification
                    const response = await fetch('api/verify.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            facialData: JSON.stringify(descriptorArray)
                        })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        verificationResult.innerHTML = `<div class="success">${result.message}</div>`;
                        currentVoterId = result.voterId;
                        document.getElementById('nationalId').value = result.nationalId;
                        
                        // Show voting section
                        document.getElementById('votingSection').style.display = 'block';
                    } else {
                        verificationResult.innerHTML = `<div class="error">${result.message}</div>`;
                    }
                } else {
                    verificationResult.innerHTML = '<div class="error">No face detected. Please ensure your face is clearly visible and well-lit.</div>';
                }
            } catch (error) {
                console.error('Verification error:', error);
                verificationResult.innerHTML = '<div class="error">Verification failed. Please try again.</div>';
            } finally {
                verifyBtn.disabled = false;
                verifyBtn.textContent = 'Verify My Identity';
            }
        });

        // Load candidates
        async function loadCandidates() {
            try {
                const response = await fetch('api/get_candidates.php');
                if (!response.ok) {
                    throw new Error('Failed to fetch candidates');
                }
                
                const candidates = await response.json();
                const container = document.getElementById('candidatesContainer');
                container.innerHTML = '';
                
                if (candidates.length === 0) {
                    container.innerHTML = '<div class="error">No candidates available. Please contact administrator.</div>';
                    return;
                }
                
                candidates.forEach(candidate => {
                    const candidateDiv = document.createElement('div');
                    candidateDiv.className = 'candidate-item';
                    candidateDiv.innerHTML = `
                        <input type="radio" id="candidate${candidate.id}" name="candidate" value="${candidate.id}" required>
                        <label for="candidate${candidate.id}">${candidate.name} (${candidate.party})</label>
                    `;
                    container.appendChild(candidateDiv);
                });
            } catch (error) {
                console.error('Error loading candidates:', error);
                document.getElementById('candidatesContainer').innerHTML = 
                    '<div class="error">Failed to load candidates. Please refresh the page.</div>';
            }
        }

        // Handle vote submission
        document.getElementById('votingForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const nationalId = document.getElementById('nationalId').value;
            const candidateRadio = document.querySelector('input[name="candidate"]:checked');
            const castVoteBtn = document.getElementById('castVoteBtn');
            const messageDiv = document.getElementById('message');
            
            if (!currentVoterId) {
                messageDiv.innerHTML = '<div class="error">Please verify your identity first.</div>';
                return;
            }
            
            if (!candidateRadio) {
                messageDiv.innerHTML = '<div class="error">Please select a candidate.</div>';
                return;
            }
            
            const candidateId = candidateRadio.value;
            
            castVoteBtn.disabled = true;
            castVoteBtn.textContent = 'Casting Vote...';
            messageDiv.innerHTML = '<div class="info">Casting your vote... Please wait.</div>';
            
            try {
                const response = await fetch('api/vote.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        voterId: currentVoterId,
                        nationalId: nationalId,
                        candidateId: candidateId
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    messageDiv.innerHTML = `<div class="success">${result.message}</div>`;
                    // Reset form and hide voting section
                    document.getElementById('votingForm').reset();
                    document.getElementById('votingSection').style.display = 'none';
                    // Show link to results
                    messageDiv.innerHTML += '<p><a href="dashboard.php" style="color: #3498db;">View Election Results</a></p>';
                } else {
                    messageDiv.innerHTML = `<div class="error">${result.message}</div>`;
                }
            } catch (error) {
                console.error('Voting error:', error);
                messageDiv.innerHTML = '<div class="error">Voting failed. Please try again.</div>';
            } finally {
                castVoteBtn.disabled = false;
                castVoteBtn.textContent = 'Cast Vote';
            }
        });

        // Initialize page
        window.addEventListener('load', async () => {
            try {
                await loadModels();
                await initVideo();
                await loadCandidates();
            } catch (error) {
                console.error('Initialization error:', error);
                document.getElementById('message').innerHTML = 
                    '<div class="error">Failed to initialize page. Please refresh.</div>';
            }
        });
    </script>
</body>
</html>