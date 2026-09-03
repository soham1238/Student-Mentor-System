<?php
// Database connection
include "db/config.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student – Mentor System</title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- Top Bar -->
<div class="top-bar">
    Connecting Students & Alumni for a Better Future
</div>

<!-- Header -->
<header>
    <div class="logo">
        <i class="fa-solid fa-user-graduate"></i>
        STUDENT – MENTOR SYSTEM
    </div>
    <nav>
        <a href="#">Home</a>
        <a href="#students">Students</a>
        <a href="#alumni">Alumni</a>
        <a href="./auth/login.php">Login</a>
        <a href="./auth/register.php" class="btn">Register</a>
    </nav>
</header>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-text">
        <h1>Build Your Career with the Right Mentor</h1>
        <p>
            A centralized platform that connects students with experienced alumni
            for career guidance, mentorship, and professional networking.
        </p>
        <a href="auth/register.php" class="hero-btn">Get Started</a>
    </div>
</section>

<!-- Features Section -->
<section class="features">
    <div class="feature-box">
        <img src="https://images.pexels.com/photos/3184465/pexels-photo-3184465.jpeg?auto=compress&cs=tinysrgb&dpr=2&h=150"
             alt="Connect Easily">
        <h3>Connect Easily</h3>
        <p>Find alumni mentors based on your branch and career interests.</p>
    </div>

    <div class="feature-box">
        <img src="https://images.pexels.com/photos/5717119/pexels-photo-5717119.jpeg?auto=compress&cs=tinysrgb&dpr=2&h=150"
             alt="Chat">
        <h3>One-to-One Chat</h3>
        <p>Communicate securely with mentors through private messaging.</p>
    </div>

    <div class="feature-box">
        <img src="https://images.pexels.com/photos/3184328/pexels-photo-3184328.jpeg?auto=compress&cs=tinysrgb&dpr=2&h=150"
             alt="Career Guidance">
        <h3>Career Guidance</h3>
        <p>Get real-world insights from alumni working in the industry.</p>
    </div>
</section>

<!-- Blogs Section -->
<section class="features" id="blogs-section">
    <h2 style="text-align:center; margin: 60px 0 40px; color:#1e2a78; font-size:32px;">Recent Alumni Blogs</h2>

    <div class="blogs-container" style="display: flex; overflow-x: auto; gap: 25px; padding: 0 20px; scroll-behavior: smooth; max-width: 1200px; margin: 0 auto;">
        <?php
        $result = mysqli_query($conn, "
            SELECT b.title, b.content, u.name AS alumni_name, b.created_at 
            FROM blogs b 
            JOIN users u ON b.alumni_id = u.id 
            ORDER BY b.created_at DESC 
            LIMIT 6
        ");

        $blog_count = mysqli_num_rows($result);
        $index = 0;

        if ($blog_count > 0):
            while ($row = mysqli_fetch_assoc($result)):
                $index++;
                $short_content = substr($row['content'], 0, 150) . '...';
        ?>
                <div class="blog-card" style="flex: 0 0 320px; background:#fff; padding:25px; border-radius:12px; box-shadow:0 6px 20px rgba(0,0,0,0.08); min-width:320px;">
                    <h3 style="color:#1e3c72; margin-bottom:12px;"><?= htmlspecialchars($row['title']) ?></h3>
                    <p style="color:#555; font-style:italic; margin-bottom:15px;">By <?= htmlspecialchars($row['alumni_name']) ?> • <?= date('d M Y', strtotime($row['created_at'])) ?></p>
                    <p style="color:#444; line-height:1.6;"><?= nl2br(htmlspecialchars($short_content)) ?></p>

                    <?php if ($index === $blog_count): ?>
                        <!-- Arrow only on last blog -->
                        <div style="text-align:right; margin-top:15px;">
                            <a href="#" class="scroll-right" style="font-size:32px; color:#1e3c72; text-decoration:none; font-weight:bold;">→</a>
                        </div>
                    <?php endif; ?>
                </div>
        <?php
            endwhile;
        else:
        ?>
            <p style="text-align:center; color:#777; font-size:18px; padding: 40px 0;">No blogs posted yet by alumni.</p>
        <?php endif; ?>
    </div>
</section>

<!-- Student Section -->
<section id="students" class="info-section" style="align-items: center; justify-content: space-between; gap: 60px;">
    <div class="info-image">
        <img src="https://static.vecteezy.com/system/resources/thumbnails/024/770/709/small/student-studying-at-library-photo.jpg" alt="Students studying">
    </div>
    <div class="info-text" style="padding-left: 40px;">
        <h2>For Students</h2>
        <ul>
            <li>Register and create your profile</li>
            <li>Get matched with alumni mentors</li>
            <li>Seek guidance on careers and studies</li>
            <li>Chat securely with alumni</li>
        </ul>
    </div>
</section>

<!-- Alumni Section -->
<section id="alumni" class="info-section reverse" style="align-items: center; justify-content: space-between; gap: 60px;">
    <div class="info-image">
        <img src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=800&q=80" alt="Alumni">
    </div>
    <div class="info-text" style="padding-left: 40px;">
        <h2>For Alumni</h2>
        <ul>
            <li>Share knowledge and experience</li>
            <li>Guide students from your branch</li>
            <li>Build strong academic connections</li>
            <li>Mentor future professionals</li>
        </ul>
    </div>
</section>

<!-- Footer -->
<footer>
    <p>© 2026 Student – Mentor System | All Rights Reserved</p>
</footer>

<!-- Smooth Horizontal Scroll for Blogs -->
<script>
    document.querySelector('.scroll-right').addEventListener('click', function(e) {
        e.preventDefault();
        const container = document.querySelector('.blogs-container');
        container.scrollBy({
            left: 340,  // width of one card + gap
            behavior: 'smooth'
        });
    });
</script>

<!-- Vercel Web Analytics -->
<script>
    window.va = window.va || function () { (window.vaq = window.vaq || []).push(arguments); };
</script>
<script defer src="/_vercel/insights/script.js"></script>

</body>
</html>