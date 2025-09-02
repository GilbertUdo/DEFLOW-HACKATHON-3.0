<?php
require_once 'db.php';
if(!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['error'=>'Not signed in']); exit; }
$stmt = $pdo->prepare("SELECT id,username,email FROM users WHERE id=:id");
$stmt->execute([':id'=>$_SESSION['user_id']]); $u = $stmt->fetch();
echo json_encode($u ?: []);
