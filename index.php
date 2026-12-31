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
        .home-wrap { width: min(1180px, 100%); margin: 0 auto; padding-inline: clamp(20px, 4vw, 48px); }
        .home a:focus-visible { outline: 3px solid rgba(130, 168, 255, .5); outline-offset: 3px; }

        /* Same gradient and rings as the login page's left panel. */
        .home-hero {
            position: relative;
            border-bottom: 1px solid var(--auth-line);
            background:
                radial-gradient(circle at 18% 22%, rgba(57, 120, 255, .24), transparent 35%),
                radial-gradient(circle at 82% 76%, rgba(74, 222, 128, .09), transparent 28%),
                linear-gradient(145deg, #151f50 0%, #0b1234 58%, #080d27 100%);
            isolation: isolate;
            overflow: hidden;
        }
        .home-hero::before, .home-hero::after { position: absolute; z-index: -1; border: 1px solid rgba(129, 168, 255, .11); border-radius: 50%; content: ""; }
        .home-hero::before { top: -150px; right: -120px; width: 520px; height: 520px; box-shadow: 0 0 0 80px rgba(108, 150, 255, .025), 0 0 0 160px rgba(108, 150, 255, .018); }
        .home-hero::after { bottom: -110px; left: -130px; width: 280px; height: 280px; }

        .home-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-block: 28px; }
        .home-button { display: inline-flex; min-height: 50px; align-items: center; justify-content: center; gap: 9px; padding: 0 22px; border: 1px solid rgba(130, 168, 255, .3); border-radius: 13px; color: #fff; background: rgba(8, 14, 42, .35); font-size: var(--text-ui); font-weight: 600; text-decoration: none; white-space: nowrap; transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease; }
        .home-button:hover { border-color: var(--auth-blue-light); transform: translateY(-1px); }
        .home-button.primary { border-color: transparent; background: linear-gradient(135deg, #3978ff, #255dd9); box-shadow: 0 14px 30px rgba(37, 93, 217, .25); }
        .home-button.primary:hover { box-shadow: 0 17px 35px rgba(37, 93, 217, .34); }
        .home-button i { font-size: 18px; }
        .home-header .home-button { min-height: 44px; padding-inline: 18px; }

        .home-intro { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(320px, .85fr); align-items: center; gap: clamp(36px, 6vw, 84px); padding-block: clamp(36px, 6vw, 76px) clamp(48px, 7vw, 92px); }
        .home-intro h1 { font-size: clamp(36px, 5vw, 60px); line-height: 1.08; letter-spacing: -.035em; }
        .home-lead { max-width: 56ch; margin: 22px 0 30px; color: #a7b2d1; font-size: var(--text-body); line-height: 1.8; }
        .home-actions { display: flex; flex-wrap: wrap; gap: 12px; }
        .home-intro .site-notice { max-width: 560px; margin-top: 30px; font-size: var(--text-label); }

        /* Example report, in the login card's style. */
        .home-example { padding: 28px; border: 1px solid var(--auth-line); border-radius: 24px; background: var(--auth-card); box-shadow: 0 30px 80px rgba(1, 5, 22, .42); }
        .home-example figcaption { color: #94a0c6; font-size: var(--text-label); }
        .home-example-title { margin-top: 6px; font-size: 22px; font-weight: 700; letter-spacing: -.02em; }
        .home-example-place { display: flex; align-items: center; gap: 7px; margin-top: 6px; color: #a7b2d1; font-size: var(--text-ui); }
        .home-example-place i { color: var(--auth-blue-light); font-size: 17px; }
        .home-progress { display: grid; margin-top: 24px; list-style: none; }
        .home-progress li { position: relative; display: flex; gap: 14px; padding-bottom: 22px; }
        .home-progress li:last-child { padding-bottom: 0; }
        .home-progress li:not(:last-child)::before { position: absolute; top: 34px; bottom: 0; left: 16px; width: 1px; background: rgba(130, 168, 255, .3); content: ""; }
        .home-progress i { display: grid; width: 34px; height: 34px; flex: 0 0 auto; place-items: center; border-radius: 10px; color: var(--auth-blue-light); background: rgba(57, 120, 255, .12); font-size: 17px; }
        .home-progress li:last-child i { color: #4ade80; background: rgba(74, 222, 128, .1); }
        .home-progress strong { display: block; font-size: var(--text-ui); }
        .home-progress span { display: block; margin-top: 2px; color: #94a0c6; font-size: var(--text-label); line-height: 1.55; }

        .home-body { background: radial-gradient(circle at 85% 8%, rgba(57, 120, 255, .11), transparent 28%), var(--auth-bg); }
        .home-section { padding-top: clamp(52px, 7vw, 84px); }
        .home-section h2 { font-size: 29px; line-height: 1.2; letter-spacing: -.03em; }
        .home-steps { display: grid; margin-top: 28px; grid-template-columns: repeat(3, minmax(0, 1fr)); border: 1px solid var(--auth-line); border-radius: 20px; background: var(--auth-card); list-style: none; }
        .home-steps li { display: flex; gap: 14px; padding: 26px 24px; }
        .home-steps li + li { border-left: 1px solid var(--auth-line); }
        .home-steps i { display: grid; width: 42px; height: 42px; flex: 0 0 auto; place-items: center; border-radius: 12px; color: var(--auth-blue-light); background: rgba(57, 120, 255, .12); font-size: 21px; }
        .home-steps h3 { font-size: var(--text-body); }
        .home-steps p { margin-top: 5px; color: #a7b2d1; font-size: var(--text-ui); line-height: 1.65; }

        .home-details { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: clamp(36px, 6vw, 84px); }
        .home-details p { max-width: 66ch; margin-top: 16px; color: #a7b2d1; font-size: var(--text-body); line-height: 1.75; }
        .home-details p strong { color: var(--auth-text); }
        .home-details a { color: var(--auth-blue-light); font-weight: 600; text-underline-offset: 3px; overflow-wrap: anywhere; }
        .home-footer { margin-top: clamp(52px, 7vw, 84px); padding-block: 24px 32px; border-top: 1px solid var(--auth-line); color: #94a0c6; font-size: var(--text-label); line-height: 1.7; }

        @media (max-width: 900px) {
            .home-intro, .home-details { grid-template-columns: minmax(0, 1fr); }
            .home-steps { grid-template-columns: 1fr; }
            .home-steps li + li { border-top: 1px solid var(--auth-line); border-left: 0; }
        }
        @media (max-width: 480px) {
            .home-header { padding-block: 20px; }
            .home-header .auth-brand { gap: 10px; font-size: 17px; }
            .home-intro .home-button { width: 100%; }
            .home-example { padding: 22px; border-radius: 19px; }
            .home-section h2 { font-size: 25px; }
        }
    </style>
</head>
<body class="auth-page">
    <div class="home">
        <div class="home-hero">
            <header class="home-wrap home-header">
                <a class="auth-brand" href="index.php" aria-label="AI City Guardian home">
                    <span class="auth-brand-icon"><i class="bx bxs-shield-alt-2"></i></span>
                    <span>AI City Guardian</span>
                </a>
                <nav aria-label="Account">
                    <a class="home-button" href="user/LogIn.php">Log in</a>
                </nav>
            </header>

            <section class="home-wrap home-intro">
                <div>
                    <h1>Report local issues and follow their progress.</h1>
                    <p class="home-lead">AI City Guardian is an independent project that lets people report problems such as damaged roads with a photo and location, then see updates in one place.</p>
                    <div class="home-actions">
                        <a class="home-button primary" href="user/Register.php">Create an account <i class="bx bx-right-arrow-alt"></i></a>
                        <a class="home-button" href="user/LogIn.php">Log in</a>
                    </div>
                    <p class="site-notice">
                        <i class="bx bx-info-circle"></i>
                        <span><strong>AI City Guardian is an independent project. It is not an official government website.</strong> Never use your bank, email or government password here.</span>
                    </p>
                </div>

                <figure class="home-example">
                    <figcaption>Example report</figcaption>
                    <p class="home-example-title">Pothole</p>
                    <p class="home-example-place"><i class="bx bx-map"></i> Left lane, near the bus stop</p>
                    <ol class="home-progress">
                        <li><i class="bx bx-error-circle"></i><div><strong>Action Needed</strong><span>The report is sent with a photo and location.</span></div></li>
                        <li><i class="bx bx-loader-circle"></i><div><strong>Underway</strong><span>The status changes and feedback is added.</span></div></li>
                        <li><i class="bx bx-check-circle"></i><div><strong>Settled</strong><span>The issue is marked as resolved.</span></div></li>
                    </ol>
                </figure>
            </section>
        </div>

        <div class="home-body">
            <main class="home-wrap">
                <section class="home-section">
                    <h2>How it works</h2>
                    <ol class="home-steps">
                        <li>
                            <i class="bx bx-camera"></i>
                            <div><h3>Send a report</h3><p>Add a photo, the location and a short description of the issue.</p></div>
                        </li>
                        <li>
                            <i class="bx bx-bot"></i>
                            <div><h3>AI helps sort it</h3><p>AI suggests the type of issue, its priority and the relevant category.</p></div>
                        </li>
                        <li>
                            <i class="bx bx-bell"></i>
                            <div><h3>Follow progress</h3><p>See status changes and feedback on your report in your account.</p></div>
                        </li>
                    </ol>
                </section>

                <div class="home-section home-details">
                    <section>
                        <h2>Your account and information</h2>
                        <p>You need an account so you can see your own reports. We ask for an email address and a password that you create for this website. Passwords are stored in hashed form, not as readable text.</p>
                        <p>Photos and locations you submit are processed by Google's Gemini AI to help identify the issue.</p>
                        <p><strong>Reports are public.</strong> This is an open demo with a public admin login, so anyone can view the photos, locations and descriptions you submit. Don't include faces, number plates, your home address or other private details.</p>
                    </section>
                    <section>
                        <h2>Contact</h2>
                        <p>Questions about this project? Email <a href="mailto:cityguardian7@gmail.com">cityguardian7@gmail.com</a>.</p>
                        <p>For emergencies, contact your local emergency services directly.</p>
                    </section>
                </div>
            </main>
            <footer class="home-wrap"><p class="home-footer">AI City Guardian is an independent project and not an official government website.</p></footer>
        </div>
    </div>
</body>
</html>
