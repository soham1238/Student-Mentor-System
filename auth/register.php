<?php
include "../db/config.php";

$errors = [];
$success = false;
 $warnings = [];

if (isset($_POST['register'])) {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? '';
    $branch   = trim($_POST['branch'] ?? '');
    $branch_other = trim($_POST['branch_other'] ?? '');

    // Basic validation
    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $errors[] = "All fields are required.";
    }
    // If alumni role selected, branch is required
    if ($role === 'alumni' && $branch === '') {
        $errors[] = "Branch is required for alumni registration.";
    }
    // If 'Other' selected, require the other field
    if ($role === 'alumni' && $branch === 'Other' && $branch_other === '') {
        $errors[] = "Please specify the branch when selecting Other.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    // Check if email already exists
    $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
    if (mysqli_num_rows($check) > 0) {
        $errors[] = "This email is already registered.";
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        // Check if `branch` column exists in users table
        $colCheck = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'branch'");
        $hasBranchColumn = ($colCheck && mysqli_num_rows($colCheck) > 0);

        if ($role === 'alumni' && !$hasBranchColumn) {
            $warnings[] = "Database missing 'branch' column. Run: ALTER TABLE users ADD COLUMN branch VARCHAR(100) DEFAULT NULL; (or contact admin)";
        }

        if ($hasBranchColumn) {
            // if branch is Other, use the provided other value
            $storeBranch = ($branch === 'Other' && $branch_other !== '') ? $branch_other : $branch;
            $query = "INSERT INTO users (name, email, password, role, branch) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("sssss", $name, $email, $hashed, $role, $storeBranch);
        } else {
            // fallback to older schema
            $query = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ssss", $name, $email, $hashed, $role);
        }

        if ($stmt->execute()) {
            $success = true;
        } else {
            $errors[] = "Database error: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Student Mentor System</title>
    <link rel="stylesheet" href="auth.css">
    <style>
        .error { color: red; margin: 10px 0; font-size: 14px; }
        .success { color: green; margin: 10px 0; font-weight: bold; }
    </style>
</head>
<body>

<div class="auth-container">
    <div class="auth-card">
        <h2>Register</h2>

        <?php if ($success): ?>
            <div class="success">Registration successful! <a href="login.php">Login here</a></div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="error">
                <?php foreach ($errors as $err): ?>
                    <?= htmlspecialchars($err) ?><br>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="name" placeholder="Full Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password (min 6 chars)" required>

            <select name="role" required>
                <option value="">Select Role</option>
                <option value="student">Student</option>
                <option value="alumni">Alumni</option>
            </select>
            <input type="text" name="branch_other" id="branch-other" placeholder="Specify branch" style="display:none; margin-top:8px; padding:10px; border:1px solid #ccc; border-radius:6px; width:100%;" />

            <select name="branch" id="branch-select" style="display:none; margin-top:10px;">
                <option value="">-- Select Branch (Alumni) --</option>
                <?php
                    $common = ['Computer Science','Information Technology','Mechanical','Electronics','Civil','BCom','MBA','Other'];
                    foreach ($common as $c) {
                        echo "<option value='".htmlspecialchars($c)."'>".htmlspecialchars($c)."</option>";
                    }
                ?>
            </select>
            <div id="branch-error" style="color:#c00; font-size:13px; margin-top:6px; display:none;"></div>

            <button type="submit" id="register-btn" name="register" disabled>Register</button>
        </form>

        <?php if (!empty($warnings)): ?>
            <div style="background:#fff3cd; color:#856404; padding:10px; border-radius:6px; margin-top:10px;">
                <?php foreach ($warnings as $w): ?>
                    <?= htmlspecialchars($w) ?><br>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <p class="switch">
            Already have an account? 
            <a href="login.php">Login here</a>
        </p>
    </div>
</div>

</body>
</html>

<script>
    // show branch select only when role is alumni
    (function(){
        const roleSelect = document.querySelector('select[name="role"]');
        const branch = document.getElementById('branch-select');
        const branchOther = document.getElementById('branch-other');
        if (!roleSelect || !branch) return;
        function toggle() {
            if (roleSelect.value === 'alumni') {
                branch.style.display = 'block';
                branch.required = true;
            } else {
                branch.style.display = 'none';
                branch.required = false;
                if (branchOther) {
                    branchOther.style.display = 'none';
                    branchOther.required = false;
                }
            }
            updateSubmit();
        }
        function toggleOther(){
            if (branch.value === 'Other'){
                branchOther.style.display = 'block';
                branchOther.required = true;
            } else if (branchOther) {
                branchOther.style.display = 'none';
                branchOther.required = false;
            }
            updateSubmit();
        }

        function updateSubmit(){
            const btn = document.getElementById('register-btn');
            if (!btn) return;
            const branchError = document.getElementById('branch-error');
            let ok = true;
            // require role selection first
            if (!roleSelect.value || roleSelect.value === '') {
                ok = false;
            } else if (roleSelect.value === 'alumni'){
                if (!branch.value || branch.value === '') ok = false;
                if (branch.value === 'Other' && (!branchOther.value || branchOther.value.trim() === '')) ok = false;
            }
            btn.disabled = !ok;
            // show inline message when not ok
            if (branchError) {
                if (roleSelect.value === 'alumni' && (!branch.value || branch.value === '')) {
                    branchError.style.display = 'block';
                    branchError.innerText = 'Branch is required for alumni registration.';
                } else if (roleSelect.value === 'alumni' && branch.value === 'Other' && (!branchOther.value || branchOther.value.trim() === '')) {
                    branchError.style.display = 'block';
                    branchError.innerText = 'Please specify the branch when selecting Other.';
                } else {
                    branchError.style.display = 'none';
                    branchError.innerText = '';
                }
            }
        }

        roleSelect.addEventListener('change', function(){ toggle(); toggleOther(); });
        branch.addEventListener('change', toggleOther);
        if (branchOther) branchOther.addEventListener('input', updateSubmit);
        toggle();
        toggleOther();
    })();
</script>

<!-- Vercel Web Analytics -->
<script>
    window.va = window.va || function () { (window.vaq = window.vaq || []).push(arguments); };
</script>
<script defer src="/_vercel/insights/script.js"></script>