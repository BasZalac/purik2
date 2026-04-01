<?php
require __DIR__ . '/require_admin.php';
require __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    http_response_code(405);
    echo json_encode(["error" => "Nem támogatott metódus"]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$uid = isset($data['uid']) ? (int)$data['uid'] : 0;
$newName = isset($data['name']) ? trim($data['name']) : null;
$newPass = isset($data['pass']) ? trim($data['pass']) : null;

if ($uid <= 0 || $newName === '') {
    http_response_code(400);
    echo json_encode(["error" => "Hiányzó vagy hibás adatok"]);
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

$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM user WHERE name = ? AND uid <> ?");
$stmt->bind_param("si", $newName, $uid);
$stmt->execute();
$cnt = $stmt->get_result()->fetch_assoc()['c'] ?? 0;
$stmt->close();
if ((int)$cnt > 0) {
    http_response_code(409);
    echo json_encode(["error" => "Ez a név már foglalt"]);
    exit;
}

if ($newPass) {
    $hashed = password_hash($newPass, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE user SET name = ?, pass = ? WHERE uid = ?");
    $stmt->bind_param("ssi", $newName, $hashed, $uid);
} else {
    $stmt = $conn->prepare("UPDATE user SET name = ? WHERE uid = ?");
    $stmt->bind_param("si", $newName, $uid);
}
$stmt->execute();
$stmt->close();

echo json_encode(["message" => "Felhasználó módosítva", "uid" => $uid, "name" => $newName]);
