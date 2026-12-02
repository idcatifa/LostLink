
<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/mailer.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = "Invalid request. Please refresh and try again.";
    } else {

        $email = trim($_POST['email'] ?? '');

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $stmt = $conn->prepare(
                "SELECT user_id, full_name, email FROM users WHERE email = ? LIMIT 1"
            );

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($user) {

                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);

                // Remove older unused reset requests for this user.
                $delete = $conn->prepare(
                    "DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL"
                );
                $delete->bind_param("i", $user['user_id']);
                $delete->execute();
                $delete->close();

                $expiresAt = date('Y-m-d H:i:s', time() + 1800);

                $insert = $conn->prepare(
                    "INSERT INTO password_resets (user_id, token_hash, expires_at)
                     VALUES (?, ?, ?)"
                );

                $insert->bind_param(
                    "iss",
                    $user['user_id'],
                    $tokenHash,
                    $expiresAt
                );

                if ($insert->execute()) {

                    $resetLink = "http://localhost/LostLink/reset_password.php?token="
                        . urlencode($token);

                    $body = "
                        <h2>LostLink Password Reset</h2>
                        <p>Hello " . htmlspecialchars($user['full_name']) . ",</p>
                        <p>We received a request to reset your LostLink password.</p>
                        <p>
                            <a href='" . htmlspecialchars($resetLink, ENT_QUOTES) . "'>
                                Reset My Password
                            </a>
                        </p>
                        <p>This link expires in 30 minutes and can only be used once.</p>
                        <p>If you did not request this, you can ignore this email.</p>
                    ";

                    $sent = sendLostLinkEmail(
                        $user['email'],
                        $user['full_name'],
                        "LostLink Password Reset",
                        $body
                    );

                    if (!$sent) {
                        $remove = $conn->prepare(
                            "DELETE FROM password_resets WHERE token_hash = ?"
                        );
                        $remove->bind_param("s", $tokenHash);
                        $remove->execute();
                        $remove->close();
                    }
                }

                $insert->close();
            }

            // Same message whether the account exists or not.
            $message = "If an account with that email exists, a password reset email has been requested. Check the LostLink test inbox.";
        } else {
            $message = "Please enter a valid email address.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | LostLink</title>
</head>
<body>

    <h2>Forgot Your Password?</h2>
    <p>Enter your registered email address to request a password reset.</p>

    <?php if ($message): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST">
        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
        >

        <label for="email">Email Address</label><br>

        <input
            type="email"
            id="email"
            name="email"
            placeholder="Enter your registered email"
            required
        >

        <br><br>
        <button type="submit">Send Reset Link</button>
    </form>

    <p><a href="student/login.php">Back to Student Login</a></p>
    <p><a href="admin/login.php">Admin Login</a></p>

</body>
</html>
