<?php
require_once 'config.php';
header('Content-Type: application/json');

$q = $_GET['q'] ?? '';
if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

$stmt = $db->prepare("SELECT name FROM products WHERE name LIKE CONCAT('%', ?, '%') LIMIT 5");
$stmt->bind_param('s', $q);
$stmt->execute();
$result = $stmt->get_result();

$suggestions = [];
while ($row = $result->fetch_assoc()) {
    $suggestions[] = ['name' => $row['name']];
}
echo json_encode($suggestions);
?>