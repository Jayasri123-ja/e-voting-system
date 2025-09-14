<?php
require_once 'database.php';

class HashChain {
    private $conn;
    private $table_name = "votes";
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    // Generate hash for a vote
    public function generateVoteHash($voter_id, $candidate_id, $timestamp, $previous_hash) {
        $data = $voter_id . $candidate_id . $timestamp . $previous_hash;
        return hash('sha256', $data);
    }
    
    // Get the last hash from the chain
    public function getLastHash() {
        $query = "SELECT last_hash FROM system_metadata WHERE id = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['last_hash'];
    }
    
    // Update the last hash in the chain
    public function updateLastHash($new_hash) {
        $query = "UPDATE system_metadata SET last_hash = :last_hash WHERE id = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':last_hash', $new_hash);
        return $stmt->execute();
    }
    
    // Verify the integrity of the vote chain
    public function verifyChain() {
        $query = "SELECT * FROM votes ORDER BY id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $votes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $previous_hash = '0';
        
        foreach ($votes as $vote) {
            // Verify that the stored previous_hash matches our calculated previous hash
            if ($vote['previous_hash'] !== $previous_hash) {
                return false;
            }
            
            // Verify that the vote hash is correct
            $calculated_hash = $this->generateVoteHash(
                $vote['voter_id'], 
                $vote['candidate_id'], 
                $vote['timestamp'], 
                $vote['previous_hash']
            );
            
            if ($calculated_hash !== $vote['vote_hash']) {
                return false;
            }
            
            $previous_hash = $vote['vote_hash'];
        }
        
        return true;
    }
}
?>