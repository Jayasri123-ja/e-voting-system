<?php
include_once '../includes/database.php';

$database = new Database();
$db = $database->getConnection();

// Get election results
$query = "SELECT c.name, c.party, COUNT(v.id) as votes 
          FROM candidates c 
          LEFT JOIN votes v ON c.id = v.candidate_id 
          GROUP BY c.id 
          ORDER BY votes DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get voter statistics
$voterQuery = "SELECT COUNT(*) as total, SUM(has_voted) as voted FROM voters";
$voterStmt = $db->prepare($voterQuery);
$voterStmt->execute();
$voterStats = $voterStmt->fetch(PDO::FETCH_ASSOC);

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="election_results_' . date('Y-m-d_H-i-s') . '.csv"');

// Create CSV output
$output = fopen('php://output', 'w');

// Write header
fputcsv($output, ['FaceChain Election Results', 'Generated: ' . date('Y-m-d H:i:s')]);
fputcsv($output, []); // Empty row
fputcsv($output, ['Voter Statistics', '']);
fputcsv($output, ['Total Registered Voters', $voterStats['total']]);
fputcsv($output, ['Votes Cast', $voterStats['voted']]);
fputcsv($output, ['Voter Turnout', $voterStats['total'] > 0 ? round(($voterStats['voted'] / $voterStats['total']) * 100, 2) . '%' : '0%']);
fputcsv($output, []); // Empty row

// Write results header
fputcsv($output, ['Election Results', '']);
fputcsv($output, ['Candidate', 'Party', 'Votes', 'Percentage']);

// Write results
foreach ($results as $row) {
    $percentage = $voterStats['voted'] > 0 ? round(($row['votes'] / $voterStats['voted']) * 100, 2) : 0;
    fputcsv($output, [
        $row['name'],
        $row['party'],
        $row['votes'],
        $percentage . '%'
    ]);
}

fclose($output);
?>