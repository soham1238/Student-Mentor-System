<?php
session_start();
include "../db/config.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'alumni') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];
$success = false;
$error = '';

// Fetch current user data
$result = mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'");
$user = mysqli_fetch_assoc($result);

// Handle form submit
if (isset($_POST['update_profile'])) {
    $name           = mysqli_real_escape_string($conn, trim($_POST['name']));
    $job_title      = mysqli_real_escape_string($conn, trim($_POST['job_title']));
    $graduation_year= mysqli_real_escape_string($conn, trim($_POST['graduation_year']));
    // domain will be derived from selected branch (no separate domain input)
    $branch_pre     = trim($_POST['branch'] ?? '');
    $branch         = mysqli_real_escape_string($conn, $branch_pre);
    $branch_other_pre = trim($_POST['branch_other'] ?? '');
    $branch_other   = mysqli_real_escape_string($conn, $branch_other_pre);
    $skills         = mysqli_real_escape_string($conn, trim($_POST['skills']));
    $short_bio      = mysqli_real_escape_string($conn, trim($_POST['short_bio']));

    if ($branch === '') {
        $error = 'Branch is required.';
    } else {

    // if user selected Other, use branch_other value
    $storeBranch = $branch;
    if ($branch === 'Other' && $branch_other_pre !== '') {
        $storeBranch = $branch_other;
    }

    // set domain to branch value (no separate domain input)
    $domain = $storeBranch;

    $query = "UPDATE users SET 
                name = '$name',
                job_title = '$job_title',
                graduation_year = '$graduation_year',
                domain = '$domain',
                branch = '$storeBranch',
                skills = '$skills',
                short_bio = '$short_bio'
              WHERE id = '$user_id'";
    if (mysqli_query($conn, $query)) {
        // Refresh user data
        $result = mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'");
        $user = mysqli_fetch_assoc($result);
        // update session user data so other pages see the branch immediately
        if (isset($_SESSION['user'])) {
            $_SESSION['user']['branch'] = $user['branch'];
            $_SESSION['user']['domain'] = $user['domain'];
            $_SESSION['user']['name'] = $user['name'];
        }
        // redirect to alumni dashboard once branch is provided
        header('Location: alumni.php');
        exit();
    } else {
        $error = "Failed to update profile. Please try again.";
    }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Alumni</title>
    <link rel="stylesheet" href="dashboard.css">
    <style>
        .edit-form {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            max-width: 700px;
            margin: 30px auto;
        }
        .edit-form input, .edit-form textarea {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 15px;
        }
        .edit-form select {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 15px;
        }
        .edit-form button {
            padding: 14px 30px;
            background: #1e3c72;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
        }
    </style>
</head>
<body>

<div class="dashboard">
    <div class="sidebar">
        <h2>Alumni Panel</h2>
        <a href="alumni.php">Dashboard</a>
        <a href="edit_profile.php">Edit Profile</a>
        <a href="alumni.php#blogs-section">My Blogs</a>
        <a href="alumni.php#messages-section">Messages</a>
        <a href="../">Home</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>

    <div class="main">
        <h2>Edit Profile</h2>

        <?php if ($success): ?>
            <p style="color:green; background:#d4edda; padding:10px; border-radius:8px;">Profile updated successfully!</p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p style="color:red; background:#f8d7da; padding:10px; border-radius:8px;"><?= $error ?></p>
        <?php endif; ?>

        <div class="edit-form">
            <form method="POST">
                <label>Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>

                <label>Current Role / Job Title</label>
                <input type="text" name="job_title" value="<?= htmlspecialchars($user['job_title'] ?? '') ?>" placeholder="Software Developer">

                <label>Graduation Year</label>
                <input type="text" name="graduation_year" value="<?= htmlspecialchars($user['graduation_year'] ?? '') ?>" placeholder="2027">

                <label>Branch</label>
                <?php
                    $common = ['Computer Science','Information Technology','Mechanical','Electronics','Civil','BCom','MBA','Other'];
                    $currentBranch = $user['branch'] ?? '';
                    $isInCommon = in_array($currentBranch, $common, true);
                ?>
                <select name="branch" id="branch-select" required>
                    <option value="">-- Select Branch --</option>
                    <?php foreach ($common as $c):
                        if ($c === 'Other') {
                            $sel = $isInCommon ? '' : 'selected';
                        } else {
                            $sel = ($currentBranch === $c) ? 'selected' : '';
                        }
                        echo "<option value=\"".htmlspecialchars($c)."\" $sel>".htmlspecialchars($c)."</option>";
                    endforeach; ?>
                </select>
                <input type="text" name="branch_other" id="branch-other" placeholder="Specify branch" style="display:none; margin-top:8px;" value="<?= htmlspecialchars(!$isInCommon ? $currentBranch : '') ?>" />

                <!-- Domain removed: it's derived from Branch -->

                <label>Skills (Comma separated)</label>
                <input type="text" name="skills" value="<?= htmlspecialchars($user['skills'] ?? '') ?>" placeholder="React JS, Python, Java, C++">

                <label>Short Bio</label>
                <textarea name="short_bio" rows="5" placeholder="Brief intro about your experience..."><?= htmlspecialchars($user['short_bio'] ?? '') ?></textarea>

                <button type="submit" name="update_profile">Save Changes</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
<script>
    (function(){
        const branch = document.getElementById('branch-select');
        const branchOther = document.getElementById('branch-other');
        if (!branch) return;
        function toggleOther(){
            if (branch.value === 'Other'){
                branchOther.style.display = 'block';
                branchOther.required = true;
            } else {
                branchOther.style.display = 'none';
                branchOther.required = false;
            }
        }
        branch.addEventListener('change', toggleOther);
        toggleOther();
    })();
</script>

<!-- Vercel Web Analytics -->
<script>
    window.va = window.va || function () { (window.vaq = window.vaq || []).push(arguments); };
</script>
<script defer src="/_vercel/insights/script.js"></script>