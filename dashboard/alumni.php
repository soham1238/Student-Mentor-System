<?php
session_start();
include "../db/config.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'alumni') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];

// Check whether `branch` column exists before querying it (prevents fatal error)
$missing_branch_column = false;
$colCheck = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'branch'");
if ($colCheck && mysqli_num_rows($colCheck) > 0) {
    $uRes = mysqli_query($conn, "SELECT branch FROM users WHERE id = '$user_id'");
    $uRow = mysqli_fetch_assoc($uRes);
    if (empty(trim($uRow['branch'] ?? ''))) {
        header('Location: edit_profile.php');
        exit();
    }
} else {
    // Column missing in DB — avoid fatal error and show admin instruction later
    $missing_branch_column = true;
}

// Blog post
if (isset($_POST['post_blog'])) {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if (!empty($title) && !empty($content)) {
        mysqli_query($conn, "INSERT INTO blogs (alumni_id, title, content, created_at) 
                             VALUES ('$user_id', '$title', '$content', NOW())");
        $blog_msg = "Blog posted successfully!";
    } else {
        $blog_msg = "Title and content are required.";
    }
}

// My blogs
$my_blogs = mysqli_query($conn, "SELECT * FROM blogs WHERE alumni_id = '$user_id' ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alumni Dashboard</title>
    <link rel="stylesheet" href="dashboard.css">
    <style>
        /* Quick style fixes for chat area */
        #chat-box {
            height: 520px !important;           /* taller chat box */
            max-height: 650px;
            overflow-y: auto;
            border: 1px solid #ddd;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        #chat-message {
            flex: 1;
            padding: 14px 16px !important;      /* bigger input padding */
            font-size: 16px !important;         /* bigger text & placeholder */
            border: 1px solid #ccc;
            border-radius: 8px;
        }

        #chat-message::placeholder {
            font-size: 16px;
            color: #777;
        }

        #messages-section ul li a {
            padding: 12px 15px;
            display: block;
            transition: background 0.2s;
        }

        #messages-section ul li a:hover {
            background: #f0f8ff;
            border-radius: 6px;
        }
    </style>
</head>
<body>

<div class="dashboard">
    <div class="sidebar">
        <h2>Alumni Panel</h2>
        <a href="alumni.php">Dashboard</a>
        <a href="edit_profile.php">Edit Profile</a>
        <a href="#blogs-section">My Blogs</a>
        <a href="#messages-section">Messages</a>
        <a href="../">Home</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <h2>Welcome, Alumni!</h2>

        <!-- Blogs Section -->
        <div id="blogs-section" style="margin-top: 40px; background: white; padding: 20px; border-radius: 10px;">
            <h3>My Blogs</h3>

            <?php if (isset($blog_msg)): ?>
                <p style="color: green; margin-bottom: 15px;"><?= $blog_msg ?></p>
            <?php endif; ?>

            <form method="POST" style="margin-bottom: 30px;">
                <input type="text" name="title" placeholder="Blog Title" required style="width: 100%; padding: 10px; margin-bottom: 10px;">
                <textarea name="content" rows="6" placeholder="Write here..." required style="width: 100%; padding: 10px;"></textarea>
                <button type="submit" name="post_blog" style="padding: 10px 20px; background: #1e3c72; color: white;">Post</button>
            </form>

            <?php if (mysqli_num_rows($my_blogs) > 0): ?>
                <?php while ($blog = mysqli_fetch_assoc($my_blogs)): ?>
                    <div style="background: #f8f9fa; padding: 15px; margin-bottom: 15px; border-radius: 8px;">
                        <h4><?= htmlspecialchars($blog['title']) ?></h4>
                        <p><?= nl2br(htmlspecialchars($blog['content'])) ?></p>
                        <small style="color: #777;">Posted on: <?= date('d M Y h:i A', strtotime($blog['created_at'])) ?></small>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color: #777;">No blogs yet.</p>
            <?php endif; ?>
        </div>

        <!-- Messages Section -->
        <div id="messages-section" style="margin-top: 50px; background: white; padding: 20px; border-radius: 10px;">
            <h3>Messages</h3>

            <?php
            $chat_user_id = $_GET['user'] ?? null;

            if ($chat_user_id) {
                mysqli_query($conn, "UPDATE messages SET is_read=1 WHERE sender_id='$chat_user_id' AND receiver_id='$user_id'");
            }

            $chat_users = mysqli_query($conn, "
                SELECT DISTINCT u.id, u.name 
                FROM messages m 
                JOIN users u ON m.sender_id = u.id OR m.receiver_id = u.id 
                WHERE (m.sender_id = '$user_id' OR m.receiver_id = '$user_id') 
                  AND u.role = 'student'
            ");

            $messages = [];
            if ($chat_user_id) {
                $messages = mysqli_query($conn, "
                    SELECT sender_id, message, created_at 
                    FROM messages 
                    WHERE (sender_id = '$user_id' AND receiver_id = '$chat_user_id') 
                       OR (sender_id = '$chat_user_id' AND receiver_id = '$user_id') 
                    ORDER BY created_at ASC"
                );
            }
            ?>

            <div style="display: flex; gap: 20px;">
                <div style="width: 250px; border-right: 1px solid #ddd; padding-right: 15px;">
                    <h4>Select Student</h4>
                    <ul style="list-style: none; padding: 0;">
                        <?php while ($u = mysqli_fetch_assoc($chat_users)): ?>
                            <li>
                                <a href="?user=<?= $u['id'] ?>#messages-section" style="text-decoration: none; color: #1e3c72; display: block; padding: 8px;">
                                    <?= htmlspecialchars($u['name']) ?>
                                </a>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>

                <div style="flex: 1;">
                    <?php
                    $chat_user = null;
                    if ($chat_user_id) {
                        $u_res = mysqli_query($conn, "SELECT id, name, branch, domain FROM users WHERE id = '$chat_user_id' LIMIT 1");
                        if ($u_res && mysqli_num_rows($u_res) > 0) $chat_user = mysqli_fetch_assoc($u_res);
                    }
                    ?>

                    <?php if ($chat_user):
                        $parts = preg_split('/\s+/', trim($chat_user['name']));
                        $initials = '';
                        if (count($parts) > 0) $initials .= strtoupper(substr($parts[0],0,1));
                        if (count($parts) > 1) $initials .= strtoupper(substr($parts[1],0,1));
                        $branchText = trim($chat_user['branch'] ?: $chat_user['domain'] ?? '');
                    ?>
                    <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                        <div style="width:56px; height:56px; border-radius:50%; background:#e9eef8; display:flex; align-items:center; justify-content:center; font-weight:700; color:#123; font-size:18px;"><?= htmlspecialchars($initials) ?></div>
                        <div>
                            <div style="font-size:18px; font-weight:700; color:#0b3358;"><?= htmlspecialchars($chat_user['name']) ?></div>
                            <div style="font-size:13px; color:#6b7785;"><?= htmlspecialchars($branchText) ?></div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div id="chat-box" style="height: 520px; overflow-y: auto; border: 1px solid #ddd; padding: 15px; background: #f8f9fa; border-radius: 8px; margin-bottom: 15px;">
                        <?php if ($messages && mysqli_num_rows($messages) > 0): ?>
                            <?php while ($m = mysqli_fetch_assoc($messages)): ?>
                                <div style="max-width: 70%; padding: 10px; margin: 8px 0; border-radius: 8px; background: <?= $m['sender_id'] == $user_id ? '#dcf8c6' : '#f0f0f0' ?>; margin-left: <?= $m['sender_id'] == $user_id ? 'auto' : '0' ?>;">
                                    <div style="font-weight:600; color:#225; margin-bottom:6px;"><?= htmlspecialchars($m['sender_id'] == $user_id ? 'You' : ($m['sender_name'] ?? '')) ?></div>
                                    <?= htmlspecialchars($m['message']) ?>
                                    <small style="display: block; color: #777; margin-top: 4px;"><?= date('d M h:i A', strtotime($m['created_at'])) ?></small>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: #777; padding: 40px 0;">Select a student to chat.</p>
                        <?php endif; ?>
                    </div>

                    <?php if ($chat_user): ?>
                        <form id="chat-form" style="margin-top: 20px; display: flex; gap: 10px;">
                            <input type="hidden" name="receiver_id" value="<?= $chat_user_id ?>">
                            <input type="text" id="chat-message" name="message" placeholder="Type your message..." required style="flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 16px;">
                            <button type="submit" style="padding: 10px 20px; background: #1e3c72; color: white; border: none; border-radius: 6px; cursor: pointer;">Send</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- AJAX Chat Script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const chatForm = document.getElementById('chat-form');
        const chatBox = document.getElementById('chat-box');
        const messageInput = document.getElementById('chat-message');

        if (chatForm) {
            chatForm.addEventListener('submit', function(e) {
                e.preventDefault();

                if (!messageInput.value.trim()) {
                    alert('Message cannot be empty!');
                    return;
                }

                const formData = new FormData(chatForm);

                fetch('send_message.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const newMsg = document.createElement('div');
                        newMsg.style = 'max-width: 70%; padding: 10px; margin: 8px 0; border-radius: 8px; background: #dcf8c6; margin-left: auto;';
                        newMsg.innerHTML = data.message + '<small style="display: block; color: #777; margin-top: 4px;">' + data.time + '</small>';
                        chatBox.appendChild(newMsg);
                        chatBox.scrollTop = chatBox.scrollHeight;
                        messageInput.value = '';
                    } else {
                        alert('Error: ' + (data.error || 'Something went wrong'));
                    }
                })
                .catch(err => {
                    console.error('Send failed:', err);
                    alert('Send failed – check console');
                });
            });
        }

        // Auto refresh every 3 seconds
        function refreshChat() {
            const chatUserId = <?= json_encode($chat_user_id ?? null) ?>;
                if (chatUserId && chatBox) {
                fetch('get_messages.php?user=' + chatUserId)
                    .then(response => response.json())
                    .then(data => {
                        chatBox.innerHTML = '';
                        data.forEach(msg => {
                            const div = document.createElement('div');
                            div.style = 'max-width: 70%; padding: 10px; margin: 8px 0; border-radius: 8px; background: ' + 
                                        (msg.sender_id == <?= $user_id ?> ? '#dcf8c6' : '#f0f0f0') + 
                                        '; margin-left: ' + (msg.sender_id == <?= $user_id ?> ? 'auto' : '0');
                            const sender = (msg.sender_id == <?= $user_id ?>) ? 'You' : (msg.sender_name || '');
                            div.innerHTML = '<div style="font-weight:600; color:#225; margin-bottom:6px;">' + sender + '</div>' +
                                            msg.message + '<small style="display: block; color: #777; margin-top: 4px;">' + msg.created_at + '</small>';
                            chatBox.appendChild(div);
                        });
                        chatBox.scrollTop = chatBox.scrollHeight;
                    })
                    .catch(err => console.error('Refresh failed:', err));
                }
            }
        }

        if (<?= json_encode($chat_user_id ?? null) ?>) {
            setInterval(refreshChat, 3000);
            refreshChat(); // load immediately first time
        }
    });
</script>

<!-- Vercel Web Analytics -->
<script>
    window.va = window.va || function () { (window.vaq = window.vaq || []).push(arguments); };
</script>
<script defer src="/_vercel/insights/script.js"></script>

</body>
</html>