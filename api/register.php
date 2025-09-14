<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

include_once '../includes/database.php';
include_once '../includes/config.php';

// Get the JSON input
$data = json_decode(file_get_contents("php://input"));

// Check if all required fields are provided
if (!empty($data->nationalId) && !empty($data->fullName) && !empty($data->facialData)) {
    $database = new Database();
    $db = $database->getConnection();
    
    // Check if voter already exists
    $query = "SELECT id FROM voters WHERE national_id = ?";
    $stmt = $db->prepare($query);
    $stmt->bindParam(1, $data->nationalId);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        http_response_code(400);
        echo json_encode(array("success" => false, "message" => "Voter with this National ID already exists."));
        exit();
    }
    
    // Insert new voter
    $query = "INSERT INTO voters SET national_id=?, full_name=?, facial_data=?";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(1, $data->nationalId);
    $stmt->bindParam(2, $data->fullName);
    $stmt->bindParam(3, $data->facialData);
    
    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode(array("success" => true, "message" => "Voter registered successfully."));
    } else {
        http_response_code(503);
        echo json_encode(array("success" => false, "message" => "Unable to register voter."));
    }
} else {
    http_response_code(400);
    echo json_encode(array("success" => false, "message" => "Incomplete data. Please provide all required fields."));
}
?>