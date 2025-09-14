<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

include_once '../includes/database.php';

$database = new Database();
$db = $database->getConnection();

$query = "SELECT id, name, party FROM candidates ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();

$candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($candidates);
?>