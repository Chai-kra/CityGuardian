<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Fixed: db.php is one level up in CityGuardian root; vendor/autoload.php
// actually lives inside Library/, not at the CityGuardian root.
require __DIR__ . '/../db.php';
require __DIR__ . '/../Library/vendor/autoload.php';

// Email settings come from Library/.env (loaded by db.php).
$mailSettings = ['MAIL_HOST', 'MAIL_PORT', 'MAIL_USERNAME', 'MAIL_PASSWORD', 'MAIL_FROM', 'APP_URL'];
$missingSettings = array_filter($mailSettings, fn($key) => empty($_ENV[$key]));

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && $missingSettings) {

    error_log('Password reset email settings missing from Library/.env: ' . implode(', ', $missingSettings));
    $message = "Password reset is unavailable right now. Please try again later.";

} elseif ($_SERVER["REQUEST_METHOD"] == "POST" && preg_match('/@example\.com\s*$/i', (string) ($_POST['email'] ?? ''))) {

    // Demo accounts use example.com, which has no inbox to send to.
    $message = "Demo accounts can't reset their password.";

} elseif ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = $_POST['email'];

    $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $token = bin2hex(random_bytes(50));
        $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

        $stmt = $conn->prepare("UPDATE users SET reset_token=?, reset_expires=? WHERE email=?");
        $stmt->bind_param("sss", $token, $expires, $email);
        $stmt->execute();

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $_ENV['MAIL_HOST'];
            $mail->SMTPAuth = true;
            $mail->Username = $_ENV['MAIL_USERNAME'];
            $mail->Password = $_ENV['MAIL_PASSWORD'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int) $_ENV['MAIL_PORT'];

            $mail->setFrom($_ENV['MAIL_FROM'], 'AI City Guardian');
            $mail->addAddress($email);

            // APP_URL is the site's base address, set separately in each
            // server's Library/.env (local XAMPP and the live site differ).
            $siteUrl = rtrim($_ENV['APP_URL'], '/');
            $resetLink = "$siteUrl/user/reset_password.php?token=$token";

            $safeLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');
            $safeSiteUrl = htmlspecialchars($siteUrl, ENT_QUOTES, 'UTF-8');

            $mail->CharSet = 'UTF-8';
            $mail->isHTML(true);
            $mail->Subject = 'Reset your AI City Guardian password';
            $mail->Body = "<p>Hello,</p>
<p>We received a request to reset the password for the AI City Guardian account registered to this email address.</p>
<p>To choose a new password, open this link:</p>
<p><a href=\"$safeLink\">$safeLink</a></p>
<p>The link expires in 1 hour and can only be used once.</p>
<p>If you didn't ask for this, you can ignore this email. Your password won't change.</p>
<p>AI City Guardian<br>City issue reporting portal<br><a href=\"$safeSiteUrl\">$safeSiteUrl</a></p>";
            $mail->AltBody = "Hello,

We received a request to reset the password for the AI City Guardian account registered to this email address.

To choose a new password, open this link:

$resetLink

The link expires in 1 hour and can only be used once.

If you didn't ask for this, you can ignore this email. Your password won't change.

AI City Guardian
City issue reporting portal
$siteUrl";

            $mail->send();
            $message = "Reset email sent!";
        } catch (Exception $e) {
            $message = "Mailer Error: " . $mail->ErrorInfo;
        }

    } else {
        $message = "Email not found";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | AI City Guardian</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/type.css?v=2">
    <link rel="stylesheet" href="../css/style.css?v=2">
    <link rel="stylesheet" href="../css/auth.css?v=2">
    <style>
        .reset-message { font-size: var(--text-ui); overflow-wrap: anywhere; }
        .reset-message span { min-width: 0; }
        .reset-message.is-success {
            border-color: rgba(74, 222, 128, .32);
            color: #bbf7d0;
            background: rgba(74, 222, 128, .09);
        }
        .reset-message.is-success i { color: #4ade80; }
    </style>
</head>
<body class="auth-page">
    <div class="auth-layout">
        <section class="auth-showcase" aria-labelledby="showcase-title">
            <a class="auth-brand" href="../index.php" aria-label="AI City Guardian home">
                <span class="auth-brand-icon"><i class="bx bxs-shield-alt-2"></i></span>
                <span>AI City Guardian</span>
            </a>

            <div class="showcase-copy">
                <span class="auth-badge"><i class="bx bx-pulse"></i> Smarter city reporting</span>
                <h1 id="showcase-title">Help make every neighbourhood safer and better.</h1>
                <p>Report local issues, follow their progress and receive clear updates from the responsible department.</p>
            </div>

            <p class="showcase-footer"><i class="bx bx-lock-alt"></i> Your account is protected with secure authentication.</p>
        </section>

        <main class="auth-main">
            <div class="auth-card">
                <a class="auth-mobile-brand" href="../index.php">
                    <i class="bx bxs-shield-alt-2"></i> AI City Guardian
                </a>

                <div class="auth-heading">
                    <span class="auth-eyebrow">Account recovery</span>
                    <h2>Forgot your password?</h2>
                    <p>Enter your registered email and we'll send you a reset link.</p>
                </div>

                <?php if ($message !== ""): ?>
                    <?php $emailSent = $message === "Reset email sent!"; ?>
                    <div class="auth-alert reset-message<?php echo $emailSent ? " is-success" : ""; ?>" role="<?php echo $emailSent ? "status" : "alert"; ?>">
                        <i class="bx <?php echo $emailSent ? "bx-check-circle" : "bx-error-circle"; ?>"></i>
                        <span><?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?></span>
                    </div>
                <?php endif; ?>

                <form class="auth-form" method="POST" id="forgotForm">
                    <div class="auth-field">
                        <label for="email">Email address</label>
                        <div class="auth-input">
                            <i class="bx bx-envelope"></i>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="name@example.com"
                                autocomplete="email"
                                inputmode="email"
                                required
                                autofocus
                            >
                        </div>
                    </div>

                    <button class="auth-submit" type="submit">
                        <span>Send reset link</span>
                        <i class="bx bx-right-arrow-alt"></i>
                    </button>
                </form>

                <p class="auth-register">Remembered your password? <a href="LogIn.php">Log in</a></p>
            </div>
        </main>
    </div>
</body>
</html>
