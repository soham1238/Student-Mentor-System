<?php
session_start();
include "../db/config.php";

header('Content-Type: application/json');

if (!isset($_SESSION['user']) || !isset($_GET['user'])) {
    echo json_encode([]);
    exit();
}

$user_id = $_SESSION['user']['id'];
$chat_user_id = (int)$_GET['user'];

$messages = mysqli_query($conn, "
    SELECT m.sender_id, m.message, m.created_at, u.name AS sender_name
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE (m.sender_id = $user_id AND m.receiver_id = $chat_user_id) 
       OR (m.sender_id = $chat_user_id AND m.receiver_id = $user_id) 
    ORDER BY m.created_at ASC
");

$result = [];
while ($row = mysqli_fetch_assoc($messages)) {
    $result[] = [
        'sender_id'  => $row['sender_id'],
        'message'    => htmlspecialchars($row['message']),
        'created_at' => date('d M h:i A', strtotime($row['created_at'])),
        'sender_name' => htmlspecialchars($row['sender_name'])
    ];
}

echo json_encode($result);
?>