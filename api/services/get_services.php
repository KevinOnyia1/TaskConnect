<?php
require_once '../../config/database.php';
 
header('Content-Type: application/json');
 
$conn = getDBConnection();
 
$result = $conn->query("SELECT id, name, icon FROM categories ORDER BY name ASC");
 
$categories = [];
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}
 
echo json_encode(['success' => true, 'categories' => $categories]);
 
$conn->close();
?>
 