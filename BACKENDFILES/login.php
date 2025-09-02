<?php
require_once 'db.php';
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';

if(!$username || !$password){ http_response_code(400); echo json_encode(['error'=>'Missing fields']); exit; }

$stmt = $pdo->prepare("SELECT id,username,password FROM users WHERE username=:u OR email=:u LIMIT 1");
$stmt->execute([':u'=>$username]); $user = $stmt->fetch();

if($user && password_verify($password, $user['password'])) {
    $_SESSION['user_id'] = $user['id'];
    echo json_encode(['ok'=>true, 'username'=>$user['username']]);
} else {
    http_response_code(401); echo json_encode(['error'=>'Invalid credentials']);
}
