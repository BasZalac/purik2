<?php
require __DIR__ . '/require_admin.php';
require __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(["error" => "Nem támogatott metódus"]);
    exit;
}

$uid = isset($_GET['uid']) ? (int)$_GET['uid'] : 0;
if ($uid <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "Hiányzó vagy hibás felhasználóazonosító"]);
    exit;
}

$stmt = $conn->prepare("SELECT uid FROM user WHERE uid = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    http_response_code(404);
    echo json_encode(["error" => "A felhasználó nem található"]);
    exit;
}
$stmt->close();

$stmt = $conn->prepare("DELETE FROM user WHERE uid = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$stmt->close();

echo json_encode(["message" => "Felhasználó törölve", "uid" => $uid]);
