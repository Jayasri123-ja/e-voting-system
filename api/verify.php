<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

include_once '../includes/database.php';
include_once '../includes/config.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->facialData)) {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get all voters
    $query = "SELECT id, national_id, full_name, facial_data, has_voted FROM voters";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $voters = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $inputDescriptor = json_decode($data->facialData);
    $bestMatch = null;
    $bestDistance = 1.0; // Start with maximum possible distance
    
    foreach ($voters as $voter) {
        $storedDescriptor = json_decode($voter['facial_data']);
        
        // Calculate Euclidean distance between descriptors
        $distance = 0;
        for ($i = 0; $i < count($inputDescriptor); $i++) {
            $diff = $inputDescriptor[$i] - $storedDescriptor[$i];
            $distance += $diff * $diff;
        }
        $distance = sqrt($distance);
        
        // Check if this is the best match so far
        if ($distance < $bestDistance) {
            $bestDistance = $distance;
            $bestMatch = $voter;
        }
    }
    
    // Check if we found a match with sufficient confidence
    if ($bestMatch && $bestDistance < 0.6) { // Threshold for face recognition
        if ($bestMatch['has_voted']) {
            http_response_code(400);
            echo json_encode(array(
                "success" => false, 
                "message" => "This voter has already cast a vote."
            ));
        } else {
            http_response_code(200);
            echo json_encode(array(
                "success" => true, 
                "message" => "Identity verified successfully. Welcome " . $bestMatch['full_name'] . "!",
                "voterId" => $bestMatch['id'],
                "nationalId" => $bestMatch['national_id']
            ));
        }
    } else {
        http_response_code(404);
        echo json_encode(array(
            "success" => false, 
            "message" => "No matching voter found. Please register first."
        ));
    }
} else {
    http_response_code(400);
    echo json_encode(array("success" => false, "message" => "No facial data provided."));
}
?>