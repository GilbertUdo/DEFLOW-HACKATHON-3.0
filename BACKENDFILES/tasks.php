<?php
require_once 'db.php';
if(!isset($_SESSION['user_id'])){ http_response_code(401); echo json_encode(['error'=>'Not authenticated']); exit; }
$uid = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

if($method === 'GET'){
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE user_id=:uid ORDER BY created_at DESC");
    $stmt->execute([':uid'=>$uid]);
    echo json_encode($stmt->fetchAll()); exit;
}
if($method === 'POST'){
    $title = trim($input['title'] ?? '');
    $col = $input['col'] ?? 'backlog';
    if(!$title){ http_response_code(400); echo json_encode(['error'=>'title required']); exit; }
    $stmt = $pdo->prepare("INSERT INTO tasks (user_id, title, col) VALUES (:uid, :title, :col)");
    $stmt->execute([':uid'=>$uid, ':title'=>$title, ':col'=>$col]);
    echo json_encode(['ok'=>true, 'id'=>$pdo->lastInsertId()]); exit;
}
if($method === 'PUT'){
    $id = intval($input['id'] ?? 0);
    if(!$id){ http_response_code(400); echo json_encode(['error'=>'id required']); exit; }
    $fields = []; $params = [':id'=>$id, ':uid'=>$uid];
    if(isset($input['col'])){ $fields[]="col=:col"; $params[':col']=$input['col']; }
    if(isset($input['title'])){ $fields[]="title=:title"; $params[':title']=$input['title']; }
    if($fields){ $sql = "UPDATE tasks SET ".implode(',', $fields)." WHERE id=:id AND user_id=:uid"; $pdo->prepare($sql)->execute($params); }
    echo json_encode(['ok'=>true]); exit;
}
if($method === 'DELETE'){
    // support DELETE ?id= or JSON body {id:...}
    $id = intval($_GET['id'] ?? ($input['id'] ?? 0));
    if(!$id){ http_response_code(400); echo json_encode(['error'=>'id required']); exit; }
    $pdo->prepare("DELETE FROM tasks WHERE id=:id AND user_id=:uid")->execute([':id'=>$id,':uid'=>$uid]);
    echo json_encode(['ok'=>true]); exit;
}
http_response_code(405); echo json_encode(['error'=>'Method not allowed']);
