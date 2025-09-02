<?php
require_once 'db.php';
if(!isset($_SESSION['user_id'])){ http_response_code(401); echo json_encode(['error'=>'Not authenticated']); exit; }
$uid = $_SESSION['user_id']; $method = $_SERVER['REQUEST_METHOD']; $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

if($method === 'GET'){
    $stmt = $pdo->prepare("SELECT * FROM habits WHERE user_id=:uid ORDER BY created_at DESC");
    $stmt->execute([':uid'=>$uid]); echo json_encode($stmt->fetchAll()); exit;
}
if($method === 'POST'){
    $title = trim($input['title'] ?? '');
    $freq = $input['freq'] ?? 'daily'; $target = intval($input['target'] ?? 1); $time = $input['time'] ?? null;
    if(!$title){ http_response_code(400); echo json_encode(['error'=>'title required']); exit; }
    $stmt = $pdo->prepare("INSERT INTO habits (user_id,title,freq,target,time) VALUES (:uid,:t,:f,:tg,:tm)");
    $stmt->execute([':uid'=>$uid, ':t'=>$title, ':f'=>$freq, ':tg'=>$target, ':tm'=>$time]);
    echo json_encode(['ok'=>true, 'id'=>$pdo->lastInsertId()]); exit;
}
if($method === 'DELETE'){
    $id = intval($_GET['id'] ?? 0); if(!$id){ http_response_code(400); echo json_encode(['error'=>'id required']); exit; }
    $pdo->prepare("DELETE FROM habits WHERE id=:id AND user_id=:uid")->execute([':id'=>$id, ':uid'=>$uid]);
    echo json_encode(['ok'=>true]); exit;
}
http_response_code(405); echo json_encode(['error'=>'Method not allowed']);
