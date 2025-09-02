<?php
require_once 'db.php';
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$username = trim($input['username'] ?? '');
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

if(!$username || !$email || !$password){ http_response_code(400); echo json_encode(['error'=>'Missing fields']); exit; }

$hash = password_hash($password, PASSWORD_DEFAULT);
try{
    $stmt = $pdo->prepare("INSERT INTO users (username,email,password) VALUES (:u,:e,:p)");
    $stmt->execute([':u'=>$username, ':e'=>$email, ':p'=>$hash]);
    echo json_encode(['ok'=>true, 'id'=>$pdo->lastInsertId()]);
}catch(PDOException $e){
    http_response_code(400);
    echo json_encode(['error'=>'User exists or DB error', 'detail'=>$e->getMessage()]);
}
