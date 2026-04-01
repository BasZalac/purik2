<?php
require __DIR__ . '/require_admin.php';
require __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["error" => "Nem támogatott metódus"]);
    exit;
}

$stmt = $conn->prepare("SELECT uid, name, role FROM user ORDER BY name ASC");
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = [
        'uid' => (int)$row['uid'],
        'name' => $row['name'],
        'role' => $row['role']
    ];
}

echo json_encode($users);
