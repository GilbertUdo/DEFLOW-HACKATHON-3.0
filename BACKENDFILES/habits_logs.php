<?php
session_start();
require_once 'db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$uid = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

// Get request data (from JSON or form)
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

if ($method === 'GET') {
    // Fetch logs for a given date (default: today)
    $date = $_GET['date'] ?? date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT habit_id, log_date, count
        FROM habit_logs
        WHERE user_id = :uid AND log_date = :d
    ");
    $stmt->execute([':uid' => $uid, ':d' => $date]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($method === 'POST') {
    // Insert or update (increment count)
    $hid = intval($input['habit_id'] ?? 0);
    $date = $input['date'] ?? date('Y-m-d');
    $inc = intval($input['inc'] ?? 1);

    if (!$hid) {
        http_response_code(400);
        echo json_encode(['error' => 'habit_id required']);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO habit_logs (user_id, habit_id, log_date, count)
        VALUES (:uid, :hid, :d, :c)
        ON DUPLICATE KEY UPDATE count = count + :c
    ");
    $stmt->execute([
        ':uid' => $uid,
        ':hid' => $hid,
        ':d'   => $date,
        ':c'   => $inc
    ]);

    echo json_encode(['ok' => true]);
    exit;
}

// If request is neither GET nor POST
http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
