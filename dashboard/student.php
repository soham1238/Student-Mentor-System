<?php
session_start();
include "../db/config.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];

// Fetch all alumni rows
$res = mysqli_query($conn, "SELECT * FROM users WHERE role = 'alumni' ORDER BY name ASC");
$alumni_rows = [];
while ($row = mysqli_fetch_assoc($res)) {
    $alumni_rows[] = $row;
}

// Collect distinct branches
$branches = [];
foreach ($alumni_rows as $a) {
    $b = '';
    if (isset($a['branch']) && trim($a['branch']) !== '') $b = trim($a['branch']);
    elseif (isset($a['domain']) && trim($a['domain']) !== '') $b = trim($a['domain']);
    if ($b !== '') $branches[$b] = true;
}
$branches = array_keys($branches);
sort($branches);

$chat_user_id = $_GET['chat'] ?? null;

$messages = [];
if ($chat_user_id) {
    $messages = mysqli_query($conn, "
        SELECT m.sender_id, m.message, m.created_at, u.name AS sender_name
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE (m.sender_id = '$user_id' AND m.receiver_id = '$chat_user_id')
           OR (m.sender_id = '$chat_user_id' AND m.receiver_id = '$user_id')
        ORDER BY m.created_at ASC"
    );
}

$chat_user = null;
if ($chat_user_id) {
    $u_res = mysqli_query($conn, "SELECT id, name, branch, domain FROM users WHERE id = '$chat_user_id' LIMIT 1");
    if ($u_res && mysqli_num_rows($u_res) > 0) $chat_user = mysqli_fetch_assoc($u_res);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>

<div class="dashboard">
    <div class="sidebar">
        <h2>Student</h2>
        <a href="student.php">Dashboard</a>
        <a href="../">Home</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <h2>Welcome Student!</h2>

        <h3 style="margin: 20px 0 10px; text-align: center; color: #1e3c72;">Alumni Mentors (Click to Chat)</h3>

        <!-- Search & Filter -->
        <div style="display:flex; gap:12px; justify-content:center; align-items:center; margin: 10px 0 25px;">
            <input id="search" type="text" placeholder="Search by branch..." style="padding:10px 12px; width:340px; border:1px solid #ccc; border-radius:8px;">
            <select id="branch-filter" style="padding:10px 12px; border:1px solid #ccc; border-radius:8px;">
                <option value="">All Branches</option>
                <?php foreach ($branches as $br): ?>
                    <option value="<?= htmlspecialchars($br) ?>"><?= htmlspecialchars($br) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="alumni-grid" class="alumni-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; padding: 0 20px;">
            <?php if (count($alumni_rows) > 0): ?>
                <?php foreach ($alumni_rows as $alumni): ?>
                    <?php
                        $branchText = '';
                        if (isset($alumni['branch']) && trim($alumni['branch']) !== '') $branchText = $alumni['branch'];
                        elseif (isset($alumni['domain']) && trim($alumni['domain']) !== '') $branchText = $alumni['domain'];
                    ?>
                    <div class="alumni-card" data-name="<?= htmlspecialchars(strtolower($alumni['name'])) ?>" data-branch="<?= htmlspecialchars(strtolower($branchText)) ?>"
                         style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); transition: transform 0.3s; cursor: pointer;"
                         onclick="window.location.href='?chat=<?= $alumni['id'] ?>'">
                            <h4 style="margin: 0 0 6px; color: #1e3c72;">
                                <?= htmlspecialchars($alumni['name']) ?>
                            </h4>
                            <?php if ($branchText): ?>
                                <div style="color:#555; margin-top:8px;">(<?= htmlspecialchars($branchText) ?>)</div>
                            <?php endif; ?>
                            <?php if (empty($branchText) && !empty($alumni['job_title'])): ?>
                                <div style="color:#555; margin-bottom:10px;"><strong>Role:</strong> <?= htmlspecialchars($alumni['job_title']) ?></div>
                            <?php endif; ?>
                        <span style="margin-top: 15px; color: #1e3c72; font-weight: 600; display: block; text-align: right;">Chat Now →</span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="grid-column: 1 / -1; text-align: center; color: #777; padding: 40px 0;">No alumni registered yet.</p>
            <?php endif; ?>
        </div>

        <!-- Chat area -->
        <div style="margin-top: 40px; padding: 0 20px;">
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

            <div id="chat-box" style="border: 1px solid #ccc; padding: 20px; max-height: 380px; overflow-y: auto; background: #f8f9fa; border-radius: 10px;">
                <?php if ($messages && mysqli_num_rows($messages) > 0): ?>
                    <?php while ($m = mysqli_fetch_assoc($messages)): ?>
                        <div style="max-width: 70%; padding: 10px; margin: 8px 0; border-radius: 8px; background: <?= $m['sender_id'] == $user_id ? '#dcf8c6' : '#f0f0f0' ?>; margin-left: <?= $m['sender_id'] == $user_id ? 'auto' : '0' ?>;">
                            <div style="font-weight:600; color:#225; margin-bottom:6px;"><?= htmlspecialchars($m['sender_id'] == $user_id ? 'You' : ($m['sender_name'] ?? '')) ?></div>
                            <?= htmlspecialchars($m['message']) ?>
                            <small style="display: block; color: #777; margin-top: 4px;"><?= date('d M h:i A', strtotime($m['created_at'])) ?></small>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color:#777; text-align:center; padding: 40px 0;">Select an alumni from the list to start chatting.</p>
                <?php endif; ?>
            </div>

            <?php if ($chat_user): ?>
            <form id="chat-form" style="margin-top: 20px; display: flex; gap: 10px;">
                <input type="hidden" name="receiver_id" value="<?= $chat_user_id ?>">
                <input type="text" id="chat-message" name="message" placeholder="Type your message..." required style="flex: 1; padding: 12px; border: 1px solid #ccc; border-radius: 6px;">
                <button type="submit" style="padding: 12px 24px; background: #1e3c72; color: white; border: none; border-radius: 6px; cursor: pointer;">Send</button>
            </form>
            <?php endif; ?>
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
                    alert('Message is empty!');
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
                        newMsg.innerHTML = '<div style="font-weight:600; color:#225; margin-bottom:6px;">You</div>' + data.message + '<small style="display: block; color: #777; margin-top: 4px;">' + data.time + '</small>';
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

        if (<?= json_encode($chat_user_id ?? null) ?>) {
            setInterval(refreshChat, 3000);
            refreshChat(); // load immediately first time
        }
    });
</script>

<!-- Client-side filter for alumni list -->
<script>
    (function(){
        const search = document.getElementById('search');
        const branchFilter = document.getElementById('branch-filter');
        const grid = document.getElementById('alumni-grid');
        if (!grid) return;

        function applyFilter() {
            const q = (search.value || '').trim().toLowerCase();
            const branch = (branchFilter.value || '').trim().toLowerCase();
            const cards = grid.querySelectorAll('.alumni-card');
            cards.forEach(card => {
                const name = (card.getAttribute('data-name') || '').toLowerCase();
                const b = (card.getAttribute('data-branch') || '').toLowerCase();

                const matchQuery = q === '' || b.indexOf(q) !== -1;
                const matchBranchSelection = branch === '' || b === branch;

                card.style.display = (matchQuery && matchBranchSelection) ? 'block' : 'none';
            });
        }

        search && search.addEventListener('input', applyFilter);
        branchFilter && branchFilter.addEventListener('change', applyFilter);
    })();
</script>

<!-- Vercel Web Analytics -->
<script>
    window.va = window.va || function () { (window.vaq = window.vaq || []).push(arguments); };
</script>
<script defer src="/_vercel/insights/script.js"></script>

</body>
</html>
