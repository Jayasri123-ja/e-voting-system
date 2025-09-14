<?php
include_once '../includes/hashchain.php';

$hashChain = new HashChain();
$isValid = $hashChain->verifyChain();

echo json_encode(['valid' => $isValid]);
?>