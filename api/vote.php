<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

include_once '../includes/database.php';
include_once '../includes/config.php';
include_once '../includes/hashchain.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->voterId) && !empty($data->candidateId)) {
    $database = new Database();
    $db = $database->getConnection();
    $hashChain = new HashChain();
    
    // Check if voter has already voted
    $query = "SELECT has_voted FROM voters WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->bindParam(1, $data->voterId);
    $stmt->execute();
    
    $voter = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($voter && $voter['has_voted']) {
        http_response_code(400);
        echo json_encode(array("success" => false, "message" => "Voter has already cast a vote."));
        exit();
    }
    
    // Get the last hash from the chain
    $previous_hash = $hashChain->getLastHash();
    $timestamp = date('Y-m-d H:i:s');
    
    // Generate new hash for this vote
    $vote_hash = $hashChain->generateVoteHash($data->voterId, $data->candidateId, $timestamp, $previous_hash);
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // Record the vote
        $query = "INSERT INTO votes SET voter_id=?, candidate_id=?, vote_hash=?, previous_hash=?";
        $stmt = $db->prepare($query);
        $stmt->bindParam(1, $data->voterId);
        $stmt->bindParam(2, $data->candidateId);
        $stmt->bindParam(3, $vote_hash);
        $stmt->bindParam(4, $previous_hash);
        $stmt->execute();
        
        // Update voter status
        $query = "UPDATE voters SET has_voted = TRUE WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->bindParam(1, $data->voterId);
        $stmt->execute();
        
        // Update the last hash in the system
        $hashChain->updateLastHash($vote_hash);
        
        // Commit transaction
        $db->commit();
        
        http_response_code(200);
        echo json_encode(array(
            "success" => true, 
            "message" => "Vote cast successfully. Thank you for voting!",
            "voteHash" => $vote_hash
        ));
    } catch (Exception $e) {
        // Rollback transaction on error
        $db->rollBack();
        
        http_response_code(500);
        echo json_encode(array("success" => false, "message" => "Failed to cast vote. Please try again."));
    }
} else {
    http_response_code(400);
    echo json_encode(array("success" => false, "message" => "Incomplete data."));
}
?>