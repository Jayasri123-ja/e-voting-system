<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session to store registration data
session_start();

// Check if config and database files exist
$config_file = 'includes/config.php';
$database_file = 'includes/database.php';

if (!file_exists($config_file)) {
    die(json_encode(['success' => false, 'message' => 'Configuration file not found.']));
}

if (!file_exists($database_file)) {
    die(json_encode(['success' => false, 'message' => 'Database file not found.']));
}

include_once $config_file;
include_once $database_file;

// Initialize database connection
try {
    $database = new Database();
    $db = $database->getConnection();
} catch (Exception $e) {
    error_log("Database connection error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the raw POST data
    $raw_data = file_get_contents('php://input');
    $data = json_decode($raw_data, true);
    
    // Check if JSON decoding was successful
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo json_encode(['success' => false, 'message' => 'Invalid JSON data: ' . json_last_error_msg()]);
        exit;
    }
    
    $nationalId = $data['nationalId'] ?? '';
    $fullName = $data['fullName'] ?? '';
    $facialData = $data['facialData'] ?? '';
    
    // Validate inputs
    if (empty($nationalId) || empty($fullName) || empty($facialData)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }
    
    try {
        // Check if national ID or full name already exists
        $checkQuery = "SELECT national_id, full_name FROM voters WHERE national_id = :national_id OR full_name = :full_name";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':national_id', $nationalId);
        $checkStmt->bindParam(':full_name', $fullName);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            $duplicates = $checkStmt->fetchAll(PDO::FETCH_ASSOC);
            $nationalIdExists = false;
            $fullNameExists = false;
            
            foreach ($duplicates as $record) {
                if ($record['national_id'] === $nationalId) {
                    $nationalIdExists = true;
                }
                if ($record['full_name'] === $fullName) {
                    $fullNameExists = true;
                }
            }
            
            if ($nationalIdExists && $fullNameExists) {
                echo json_encode(['success' => false, 'message' => 'Both National ID and Full Name are already registered.']);
            } elseif ($nationalIdExists) {
                echo json_encode(['success' => false, 'message' => 'National ID already registered.']);
            } elseif ($fullNameExists) {
                echo json_encode(['success' => false, 'message' => 'Full Name already registered.']);
            }
            exit;
        }
        
        // Insert new voter
        $insertQuery = "INSERT INTO voters (national_id, full_name, facial_data, has_voted) 
                        VALUES (:national_id, :full_name, :facial_data, 0)";
        $insertStmt = $db->prepare($insertQuery);
        $insertStmt->bindParam(':national_id', $nationalId);
        $insertStmt->bindParam(':full_name', $fullName);
        $insertStmt->bindParam(':facial_data', $facialData);
        
        if ($insertStmt->execute()) {
            $voterId = $db->lastInsertId();
            
            // Store voter ID in session for immediate voting
            $_SESSION['voter_id'] = $voterId;
            $_SESSION['national_id'] = $nationalId;
            $_SESSION['full_name'] = $fullName;
            
            echo json_encode([
                'success' => true, 
                'message' => 'Registration successful! You can now vote.',
                'voterId' => $voterId,
                'redirect' => 'vote.php' // Redirect to voting page
            ]);
        } else {
            $errorInfo = $insertStmt->errorInfo();
            error_log("Registration failed: " . print_r($errorInfo, true));
            echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again. Error: ' . $errorInfo[2]]);
        }
    } catch (PDOException $e) {
        error_log("Registration error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()]);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FaceChain - Voter Registration</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs@1.7.4/dist/tf.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #e74c3c;
            --light: #ecf0f1;
            --dark: #2c3e50;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
        }
        
        .main-nav {
            background: var(--primary);
            padding: 15px;
            text-align: center;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
            background: var(--secondary);
        }
        
        .main-nav a.active {
            background: var(--secondary);
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        header h1 {
            color: var(--primary);
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        header h2 {
            color: #7f8c8d;
            font-weight: normal;
            font-size: 1.5rem;
        }
        
        .registration-form {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            border-color: var(--secondary);
            outline: none;
        }
        
        #video-container {
            margin: 20px 0;
            text-align: center;
        }
        
        #video {
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            background: #f8f9fa;
            border: 2px dashed #ddd;
        }
        
        .btn-primary, .btn-success {
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-block;
            text-align: center;
        }
        
        .btn-primary {
            background: var(--secondary);
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: #27ae60;
            color: white;
            width: 100%;
            margin-top: 10px;
        }
        
        .btn-success:hover {
            background: #219653;
            transform: translateY(-2px);
        }
        
        .btn-success:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
        }
        
        .message {
            margin-top: 20px;
            padding: 15px;
            border-radius: 8px;
        }
        
        .error {
            background: #ffecec;
            color: #e74c3c;
            border: 1px solid #f5c6cb;
        }
        
        .success {
            background: #e8f6ef;
            color: #27ae60;
            border: 1px solid #c3e6cb;
        }
        
        .info {
            background: #e8f4fc;
            color: #3498db;
            border: 1px solid #b8daff;
        }
        
        .debug-info {
            background: #f9f9f9;
            border: 1px solid #ddd;
            padding: 15px;
            margin-top: 20px;
            border-radius: 8px;
            font-family: monospace;
            font-size: 14px;
            display: none;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            header h1 {
                font-size: 2rem;
            }
            
            header h2 {
                font-size: 1.2rem;
            }
            
            .registration-form {
                padding: 20px;
            }
            
            #video {
                width: 100%;
                height: auto;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="main-nav">
        <a href="index.php">Home</a>
        <a href="register.php" class="active">Register</a>
    </nav>

    <div class="container">
        <header>
            <h1>FaceChain E-Voting System</h1>
            <h2>Voter Registration</h2>
        </header>
        
        <div class="registration-form">
            <form id="registrationForm">
                <div class="form-group">
                    <label for="nationalId">National ID:</label>
                    <input type="text" id="nationalId" name="nationalId" required 
                           placeholder="Enter your national ID">
                </div>
                
                <div class="form-group">
                    <label for="fullName">Full Name:</label>
                    <input type="text" id="fullName" name="fullName" required 
                           placeholder="Enter your full name">
                </div>
                
                <div class="form-group">
                    <label>Facial Registration:</label>
                    <div id="video-container">
                        <video id="video" width="400" height="300" autoplay muted></video>
                    </div>
                    <button type="button" id="captureBtn" class="btn-primary">Capture Facial Data</button>
                    <div id="faceDescriptor" style="display: none;"></div>
                </div>
                
                <button type="submit" id="registerBtn" class="btn-success" disabled>Register</button>
            </form>
        </div>
        
        <div id="message" class="message"></div>
        
        <!-- Debug information section -->
        <button id="toggleDebug" style="margin-top: 20px; padding: 5px 10px; background: #ddd; border: none; border-radius: 4px;">
            Show Debug Info
        </button>
        <div id="debugInfo" class="debug-info"></div>
    </div>

    <script>
        // Debug function to display information
        function debugLog(message) {
            console.log(message);
            const debugInfo = document.getElementById('debugInfo');
            debugInfo.innerHTML += '<div>' + new Date().toLocaleTimeString() + ': ' + message + '</div>';
        }
        
        // Toggle debug info visibility
        document.getElementById('toggleDebug').addEventListener('click', function() {
            const debugInfo = document.getElementById('debugInfo');
            debugInfo.style.display = debugInfo.style.display === 'none' ? 'block' : 'none';
            this.textContent = debugInfo.style.display === 'none' ? 'Show Debug Info' : 'Hide Debug Info';
        });

        // Load face-api.js models
        async function loadModels() {
            try {
                debugLog('Attempting to load models from local folder...');
                
                try {
                    // Use TinyFaceDetector
                    await faceapi.nets.tinyFaceDetector.loadFromUri('models');
                    await faceapi.nets.faceLandmark68Net.loadFromUri('models');
                    await faceapi.nets.faceRecognitionNet.loadFromUri('models');
                    debugLog('Models loaded successfully from local folder');
                    return;
                } catch (localError) {
                    debugLog('Local models failed: ' + localError.message);
                }
                
                // If local fails, try CDN
                debugLog('Trying CDN models...');
                const modelPath = 'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights';
                await faceapi.nets.tinyFaceDetector.loadFromUri(modelPath);
                await faceapi.nets.faceLandmark68Net.loadFromUri(modelPath);
                await faceapi.nets.faceRecognitionNet.loadFromUri(modelPath);
                
                debugLog('Models loaded successfully from CDN');
                
            } catch (e) {
                debugLog('Error loading models: ' + e.message);
                document.getElementById('message').innerHTML = 
                    '<div class="error">Error loading facial recognition models. Please refresh the page.</div>';
            }
        }

        // Initialize video stream
        async function initVideo() {
            const video = document.getElementById('video');
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { width: 400, height: 300 } 
                });
                video.srcObject = stream;
                debugLog('Camera access successful');
            } catch (err) {
                debugLog('Error accessing camera: ' + err.message);
                document.getElementById('message').innerHTML = 
                    '<div class="error">Cannot access camera. Please check permissions and ensure you are using HTTPS or localhost.</div>';
            }
        }

        // Capture facial data
        document.getElementById('captureBtn').addEventListener('click', async () => {
            const video = document.getElementById('video');
            const captureBtn = document.getElementById('captureBtn');
            const messageDiv = document.getElementById('message');
            
            captureBtn.disabled = true;
            captureBtn.textContent = 'Processing...';
            messageDiv.innerHTML = '<div class="info">Detecting face... Please wait.</div>';
            debugLog('Starting face detection');
            
            try {
                // Use optimized settings for TinyFaceDetector
                const detection = await faceapi.detectSingleFace(
                    video, 
                    new faceapi.TinyFaceDetectorOptions({
                        inputSize: 320,
                        scoreThreshold: 0.5
                    })
                );
                
                debugLog('Detection result: ' + (detection ? 'Face found with score ' + detection.score : 'No face detected'));
                
                if (detection && detection.score > 0.5) {
                    debugLog('Face detected with confidence: ' + detection.score);
                    
                    // If face is detected, get landmarks and descriptor
                    const detectionWithLandmarks = await faceapi.detectSingleFace(
                        video, 
                        new faceapi.TinyFaceDetectorOptions()
                    ).withFaceLandmarks().withFaceDescriptor();
                    
                    if (detectionWithLandmarks) {
                        // Convert descriptor to array for storage
                        const descriptorArray = Array.from(detectionWithLandmarks.descriptor);
                        document.getElementById('faceDescriptor').textContent = JSON.stringify(descriptorArray);
                        
                        messageDiv.innerHTML = '<div class="success">Face captured successfully! You may now register.</div>';
                        document.getElementById('registerBtn').disabled = false;
                        debugLog('Face descriptor captured successfully');
                    } else {
                        messageDiv.innerHTML = '<div class="error">Could not extract facial features. Please try again.</div>';
                        debugLog('Could not extract facial features');
                    }
                } else if (detection) {
                    debugLog('Face detected but low confidence: ' + detection.score);
                    messageDiv.innerHTML = '<div class="error">Low detection confidence. Please move closer to the camera and ensure good lighting.</div>';
                } else {
                    messageDiv.innerHTML = '<div class="error">No face detected. Please ensure your face is visible and well-lit.</div>';
                    debugLog('No face detected');
                }
            } catch (error) {
                debugLog('Error capturing face: ' + error.message);
                messageDiv.innerHTML = '<div class="error">Error: ' + error.message + '</div>';
            } finally {
                captureBtn.disabled = false;
                captureBtn.textContent = 'Capture Facial Data';
            }
        });

        // Handle form submission
        document.getElementById('registrationForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const nationalId = document.getElementById('nationalId').value;
            const fullName = document.getElementById('fullName').value;
            const faceDescriptor = document.getElementById('faceDescriptor').textContent;
            const registerBtn = document.getElementById('registerBtn');
            const messageDiv = document.getElementById('message');
            
            if (!faceDescriptor) {
                messageDiv.innerHTML = '<div class="error">Please capture your facial data first.</div>';
                return;
            }
            
            registerBtn.disabled = true;
            registerBtn.textContent = 'Registering...';
            messageDiv.innerHTML = '<div class="info">Registering voter... Please wait.</div>';
            debugLog('Starting registration process');
            
            try {
                debugLog('Sending registration data to server');
                const response = await fetch('register.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        nationalId: nationalId,
                        fullName: fullName,
                        facialData: faceDescriptor
                    })
                });
                
                debugLog('Server response received: ' + response.status);
                const result = await response.json();
                debugLog('Server response data: ' + JSON.stringify(result));
                
                if (result.success) {
                    messageDiv.innerHTML = `<div class="success">${result.message}</div>`;
                    debugLog('Registration successful');
                    
                    // Redirect to voting page after successful registration
                    if (result.redirect) {
                        debugLog('Redirecting to: ' + result.redirect);
                        setTimeout(() => {
                            window.location.href = result.redirect;
                        }, 2000);
                    }
                } else {
                    messageDiv.innerHTML = `<div class="error">${result.message}</div>`;
                    debugLog('Registration failed: ' + result.message);
                    registerBtn.disabled = false;
                    registerBtn.textContent = 'Register';
                }
            } catch (error) {
                debugLog('Registration error: ' + error.message);
                messageDiv.innerHTML = '<div class="error">Registration failed. Please try again.</div>';
                registerBtn.disabled = false;
                registerBtn.textContent = 'Register';
            }
        });

        // Initialize page
        window.addEventListener('load', async () => {
            debugLog('Page loaded, initializing...');
            try {
                await loadModels();
                await initVideo();
                debugLog('Initialization completed successfully');
            } catch (error) {
                debugLog('Initialization error: ' + error.message);
                document.getElementById('message').innerHTML = 
                    '<div class="error">Failed to initialize page. Please refresh.</div>';
            }
        });
    </script>
</body>
</html>