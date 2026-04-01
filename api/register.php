<?php
require __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Nem támogatott metódus"]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$name = trim($data['name'] ?? '');
$pass = trim($data['pass'] ?? '');

if ($name === '' || $pass === '') {
    http_response_code(400);
    echo json_encode(["error" => "Név és jelszó megadása kötelező"]);
    exit;
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM user WHERE name = ?");
$stmt->bind_param("s", $name);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();
$stmt->close();

if ($count > 0) {
    http_response_code(409);
    echo json_encode(["error" => "Ez a felhasználónév már foglalt"]);
    exit;
}

$hashed = password_hash($pass, PASSWORD_DEFAULT);
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$role = $name === 'admin' ? 'admin' : 'user';

$stmt = $conn->prepare("INSERT INTO user (name, pass, ip, role) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $name, $hashed, $ip, $role);
$stmt->execute();
$uid = $stmt->insert_id;
$stmt->close();

http_response_code(201);
echo json_encode([
    "message" => "Felhasználó létrehozva",
    "uid" => $uid,
    "name" => $name,
    "role" => $role
]);
