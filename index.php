<?php
session_start();

// Logged-in users go straight to their page; everyone else sees the public home page.
if (isset($_SESSION['id'])) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        header("Location: user/caseReview.php");
    } else {
        header("Location: user/uploadpage.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI City Guardian | Report and track local issues</title>
    <meta name="description" content="AI City Guardian is an independent project for reporting local issues with a photo and location. It is not an official government website.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/type.css?v=2">
    <link rel="stylesheet" href="css/style.css?v=2">
    <link rel="stylesheet" href="css/auth.css?v=2">
    <style>
        .home { width: min(1080px, 100%); margin: 0 auto; padding: 28px 24px 40px; }
        .home a { color: var(--auth-blue-light); }
        .home a:focus-visible { outline: 3px solid rgba(130, 168, 255, .5); outline-offset: 3px; }
        .home-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
        .home-header .auth-brand { color: var(--auth-text); }
        .home-actions { display: flex; flex-wrap: wrap; gap: 12px; }
        .home a.home-button { padding: 12px 20px; border: 1px solid rgba(130, 168, 255, .35); border-radius: 12px; color: #fff; font-size: var(--text-ui); font-weight: 600; text-decoration: none; }
        .home a.home-button.primary { border-color: transparent; background: linear-gradient(135deg, #3978ff, #255dd9); }
        .home a.home-button:hover { border-color: var(--auth-blue-light); }
        .home-intro { max-width: 760px; padding: 72px 0 32px; }
        .home-intro h1 { font-size: clamp(34px, 6vw, 58px); line-height: 1.1; letter-spacing: -.03em; }
        .home-intro > p { margin: 20px 0 28px; color: #a7b2d1; font-size: 17px; line-height: 1.75; }
        .home .site-notice { margin: 0; padding: 16px 18px; font-size: var(--text-label); }
        .home-section { padding-top: 48px; }
        .home-section h2 { margin-bottom: 18px; font-size: 25px; letter-spacing: -.02em; }
        .home-section > p { max-width: 720px; color: #a7b2d1; font-size: var(--text-body); line-height: 1.75; }
        .home-section > p + p { margin-top: 12px; }
        .home-steps { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; list-style: none; }
        .home-steps li { padding: 22px; border: 1px solid var(--auth-line); border-radius: 16px; background: var(--auth-card); }
        .home-steps i { color: var(--auth-blue-light); font-size: 26px; }
        .home-steps h3 { margin: 10px 0 6px; font-size: var(--text-body); }
        .home-steps p { color: #a7b2d1; font-size: var(--text-ui); line-height: 1.65; }
        .home-footer { margin-top: 56px; padding-top: 22px; border-top: 1px solid var(--auth-line); color: #a7b2d1; font-size: var(--text-ui); line-height: 1.7; }
        @media (max-width: 760px) {
            .home { padding: 20px 16px 32px; }
            .home-intro { padding-top: 44px; }
            .home-steps { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="auth-page">
    <div class="home">
        <header class="home-header">
            <a class="auth-brand" href="index.php" aria-label="AI City Guardian home">
                <span class="auth-brand-icon"><i class="bx bxs-shield-alt-2"></i></span>
                <span>AI City Guardian</span>
            </a>
            <nav class="home-actions" aria-label="Account">
                <a class="home-button" href="user/LogIn.php">Log in</a>
            </nav>
        </header>

        <main>
            <section class="home-intro">
                <h1>Report local issues and follow their progress.</h1>
                <p>AI City Guardian is an independent project that lets people report problems such as damaged roads with a photo and location, then see updates in one place.</p>
                <div class="home-actions">
                    <a class="home-button primary" href="user/Register.php">Create an account</a>
                    <a class="home-button" href="user/LogIn.php">Log in</a>
                </div>
            </section>

            <p class="site-notice">
                <i class="bx bx-info-circle"></i>
                <span><strong>AI City Guardian is an independent project. It is not an official government website.</strong> Never use your bank, email or government password here.</span>
            </p>

            <section class="home-section">
                <h2>How it works</h2>
                <ol class="home-steps">
                    <li>
                        <i class="bx bx-camera"></i>
                        <h3>Send a report</h3>
                        <p>Add a photo, the location and a short description of the issue.</p>
                    </li>
                    <li>
                        <i class="bx bx-bot"></i>
                        <h3>AI helps sort it</h3>
                        <p>AI suggests the type of issue, its priority and the relevant category.</p>
                    </li>
                    <li>
                        <i class="bx bx-bell"></i>
                        <h3>Follow progress</h3>
                        <p>See status changes and feedback on your report in your account.</p>
                    </li>
                </ol>
            </section>

            <section class="home-section">
                <h2>Your account and information</h2>
                <p>You need an account so you can see your own reports. We ask for an email address and a password that you create for this website. Passwords are stored in hashed form, not as readable text.</p>
                <p>Photos and locations you submit are processed by Google's Gemini AI to help identify the issue.</p>
                <p><strong>Reports are public.</strong> This is an open demo with a public admin login, so anyone can view the photos, locations and descriptions you submit. Don't include faces, number plates, your home address or other private details.</p>
            </section>

            <section class="home-section">
                <h2>Contact</h2>
                <p>Questions about this project? Email <a href="mailto:cityguardian7@gmail.com">cityguardian7@gmail.com</a>.</p>
                <p>For emergencies, contact your local emergency services directly.</p>
            </section>
        </main>

        <footer class="home-footer">AI City Guardian is an independent project and not an official government website.</footer>
    </div>
</body>
</html>
