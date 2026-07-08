<?php
session_start();
include "../db/config.php";

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user']['id'];

if (isset($_POST['message']) && isset($_POST['receiver_id'])) {
    $msg = trim($_POST['message']);
    $receiver = (int)$_POST['receiver_id'];

    if (empty($msg)) {
        echo json_encode(['success' => false, 'error' => 'Message empty']);
        exit();
    }

    $query = "INSERT INTO messages (sender_id, receiver_id, message, created_at) 
              VALUES ($user_id, $receiver, '" . mysqli_real_escape_string($conn, $msg) . "', NOW())";

    if (mysqli_query($conn, $query)) {
        echo json_encode([
            'success' => true,
            'message' => htmlspecialchars($msg),
            'time' => date('d M h:i A')
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => mysqli_error($conn)]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Missing data']);
}
?>