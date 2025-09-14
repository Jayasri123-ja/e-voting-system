<?php
include_once 'includes/database.php';
include_once 'includes/config.php';

// Create database connection
$database = new Database();
$db = $database->getConnection();

echo "<h2>FaceChain Test Data Generator</h2>";
echo "<div style='font-family: Arial, sans-serif; padding: 20px;'>";

// Add sample voters
$voters = [
    ['national_id' => 'VOTER001', 'full_name' => 'Alice Johnson'],
    ['national_id' => 'VOTER002', 'full_name' => 'Bob Smith'],
    ['national_id' => 'VOTER003', 'full_name' => 'Carol Williams'],
    ['national_id' => 'VOTER004', 'full_name' => 'David Brown'],
    ['national_id' => 'VOTER005', 'full_name' => 'Eva Davis'],
    ['national_id' => 'VOTER006', 'full_name' => 'Frank Wilson'],
    ['national_id' => 'VOTER007', 'full_name' => 'Grace Miller'],
    ['national_id' => 'VOTER008', 'full_name' => 'Henry Taylor'],
    ['national_id' => 'VOTER009', 'full_name' => 'Ivy Anderson'],
    ['national_id' => 'VOTER010', 'full_name' => 'Jack Martin']
];

$votersAdded = 0;

foreach ($voters as $voter) {
    // Check if voter already exists
    $checkQuery = "SELECT id FROM voters WHERE national_id = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$voter['national_id']]);
    
    if ($checkStmt->rowCount() === 0) {
        // Generate random facial data (128-dimensional descriptor)
        $facialData = [];
        for ($i = 0; $i < 128; $i++) {
            $facialData[] = rand(0, 100) / 100;
        }
        
        $query = "INSERT INTO voters (national_id, full_name, facial_data) VALUES (?, ?, ?)";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$voter['national_id'], $voter['full_name'], json_encode($facialData)])) {
            echo "<p style='color: green;'>✓ Added voter: " . $voter['full_name'] . " (" . $voter['national_id'] . ")</p>";
            $votersAdded++;
        } else {
            echo "<p style='color: red;'>✗ Failed to add voter: " . $voter['full_name'] . "</p>";
        }
    } else {
        echo "<p style='color: orange;'>ⓘ Voter already exists: " . $voter['full_name'] . " (" . $voter['national_id'] . ")</p>";
    }
}

// Add sample votes for testing
echo "<h3>Adding Sample Votes...</h3>";

// Get all voters and candidates
$votersQuery = "SELECT id, national_id FROM voters";
$candidatesQuery = "SELECT id FROM candidates";

$votersResult = $db->query($votersQuery);
$candidatesResult = $db->query($candidatesQuery);

$allVoters = $votersResult->fetchAll(PDO::FETCH_ASSOC);
$allCandidates = $candidatesResult->fetchAll(PDO::FETCH_ASSOC);

$votesAdded = 0;

foreach ($allVoters as $voter) {
    // Check if voter has already voted
    $voteCheckQuery = "SELECT id FROM votes WHERE voter_id = ?";
    $voteCheckStmt = $db->prepare($voteCheckQuery);
    $voteCheckStmt->execute([$voter['id']]);
    
    if ($voteCheckStmt->rowCount() === 0) {
        // Randomly select a candidate
        $randomCandidate = $allCandidates[array_rand($allCandidates)];
        
        // Simulate voting process with hash chain
        include_once 'includes/hashchain.php';
        $hashChain = new HashChain();
        
        $previous_hash = $hashChain->getLastHash();
        $timestamp = date('Y-m-d H:i:s');
        $vote_hash = $hashChain->generateVoteHash($voter['id'], $randomCandidate['id'], $timestamp, $previous_hash);
        
        // Insert vote
        $voteQuery = "INSERT INTO votes (voter_id, candidate_id, timestamp, vote_hash, previous_hash) 
                     VALUES (?, ?, ?, ?, ?)";
        $voteStmt = $db->prepare($voteQuery);
        
        if ($voteStmt->execute([$voter['id'], $randomCandidate['id'], $timestamp, $vote_hash, $previous_hash])) {
            // Update voter status
            $updateQuery = "UPDATE voters SET has_voted = TRUE WHERE id = ?";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->execute([$voter['id']]);
            
            // Update hash chain
            $hashChain->updateLastHash($vote_hash);
            
            echo "<p style='color: green;'>✓ Added vote for: " . $voter['national_id'] . " → Candidate " . $randomCandidate['id'] . "</p>";
            $votesAdded++;
        }
    }
}

echo "<hr>";
echo "<h3>Summary:</h3>";
echo "<p>Voters added: " . $votersAdded . "</p>";
echo "<p>Votes added: " . $votesAdded . "</p>";
echo "<p>Total voters in system: " . count($allVoters) . "</p>";

echo "<br><br>";
echo "<a href='admin/login.php' style='background: #3498db; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>Go to Admin Dashboard</a>";
echo " &nbsp; ";
echo "<a href='vote.php' style='background: #27ae60; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>Go to Voting Page</a>";
echo " &nbsp; ";
echo "<a href='register.php' style='background: #f39c12; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>Go to Registration</a>";

echo "</div>";
?>