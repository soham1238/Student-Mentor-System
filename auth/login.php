<?php
session_start();
include "../db/config.php";

if (isset($_POST['login'])) {

    $email = $_POST['email'];
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE email='$email' LIMIT 1";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);

        if (password_verify($password, $user['password'])) {
            $_SESSION['user'] = $user;

            // change: redirect to correct dashboard based on role
            if ($user['role'] === 'student') {
                header("Location: ../dashboard/student.php");
            } elseif ($user['role'] === 'alumni') {
                header("Location: ../dashboard/alumni.php");
            } else {
                echo "<script>alert('Unknown role');</script>";
            }
            exit();
        }
    }

    echo "<script>alert('Invalid Email or Password');</script>";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <link rel="stylesheet" href="auth.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-card">
        <h2>Login</h2>

        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>

            <button type="submit" name="login">Login</button>
        </form>

        <p>
            Don't have an account?
            <a href="register.php">Register</a>
        </p>
    </div>
</div>

<!-- Vercel Web Analytics -->
<script>
    window.va = window.va || function () { (window.vaq = window.vaq || []).push(arguments); };
</script>
<script defer src="/_vercel/insights/script.js"></script>

</body>
</html>
