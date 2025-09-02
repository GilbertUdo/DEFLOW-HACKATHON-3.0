<?php
require_once 'db.php';
if(!isset($_SESSION['user_id'])){ http_response_code(401); echo json_encode(['error'=>'Not authenticated']); exit; }
$method = $_SERVER['REQUEST_METHOD'];
$uid = $_SESSION['user_id'];

if($method === 'GET'){
    $stmt = $pdo->prepare("SELECT * FROM focus_logs WHERE user_id = :uid ORDER BY log_date DESC");
    $stmt->execute([':uid'=>$uid]);
    echo json_encode($stmt->fetchAll());
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$date = $input['date'] ?? date('Y-m-d');
$inc = intval($input['inc'] ?? 1);

$pdo->beginTransaction();
try {
    // update or insert
    $stmt = $pdo->prepare("SELECT id FROM focus_logs WHERE user_id = :uid AND log_date = :d FOR UPDATE");
    $stmt->execute([':uid'=>$uid, ':d'=>$date]);
    $row = $stmt->fetch();
    if($row){
        $pdo->prepare("UPDATE focus_logs SET sessions = sessions + :inc WHERE id = :id")->execute([':inc'=>$inc, ':id'=>$row['id']]);
    } else {
        $pdo->prepare("INSERT INTO focus_logs (user_id, log_date, sessions) VALUES (:uid, :d, :s)")->execute([':uid'=>$uid, ':d'=>$date, ':s'=>$inc]);
    }
    $pdo->commit();
    echo json_encode(['ok'=>true]);
} catch (Exception $e){
    $pdo->rollBack();
    http_response_code(500); echo json_encode(['error'=>'Failed', 'detail'=>$e->getMessage()]);
}
?>
