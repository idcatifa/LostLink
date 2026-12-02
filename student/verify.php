
<?php
require_once "../config/database.php";

$message = "";
$status = "error";

if (!isset($_GET["token"]) ||
    !preg_match('/^[a-f0-9]{64}$/', $_GET["token"])) {

    $message = "Invalid verification link.";

} else {

    $token = $_GET["token"];

    $stmt = $conn->prepare(
        "SELECT user_id, is_verified
         FROM users
         WHERE verification_token = ?
         AND verification_expires > NOW()
         LIMIT 1"
    );

    if ($stmt) {
        $stmt->bind_param("s", $token);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if ((int)$user["is_verified"] === 1) {
                $message = "Your email is already verified.";
                $status = "success";

            } else {

                $update = $conn->prepare(
                    "UPDATE users
                     SET is_verified = 1,
                         verification_token = NULL,
                         verification_expires = NULL
                     WHERE user_id = ?"
                );

                $update->bind_param("i", $user["user_id"]);

                if ($update->execute()) {
                    $message = "Your email has been verified successfully! You can now log in.";
                    $status = "success";
                } else {
                    $message = "Verification failed. Please try again.";
                }

                $update->close();
            }

        } else {
            $message = "This verification link is invalid or has expired.";
        }

        $stmt->close();

    } else {
        $message = "A database error occurred. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification | LostLink</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            min-height: 100vh;
            background: var(--cream);
            display: flex;
            flex-direction: column;
        }

        .auth-navbar {
            background: var(--white);
            padding: 20px 5%;
            border-bottom: 1px solid var(--border);
        }

        .verify-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 20px;
        }

        .verify-card {
            width: 100%;
            max-width: 480px;
            padding: 45px 35px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 18px;
            text-align: center;
            box-shadow: 0 15px 45px rgba(23,77,56,.08);
        }

        .verify-icon {
            width: 75px;
            height: 75px;
            margin: 0 auto 25px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 35px;
            background: #E6F3E9;
            color: #176B3A;
        }

        .verify-card h1 {
            color: var(--primary);
            font-size: 27px;
            margin-bottom: 15px;
        }

        .verify-card p {
            color: var(--gray);
            line-height: 1.7;
            font-size: 14px;
        }

        .verify-button {
            display: inline-block;
            margin-top: 25px;
            padding: 14px 28px;
            border-radius: 8px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            font-weight: 700;
        }

        .verify-button:hover {
            background: var(--primary-dark);
        }

        .verify-bottom {
            text-align: center;
            padding: 18px;
            color: var(--gray);
            font-size: 12px;
        }
    </style>
</head>

<body>

<header class="auth-navbar">
    <a href="../index.php" class="logo">
        <span class="logo-icon">L</span>
        Lost<span class="logo-highlight">Link</span>
    </a>
</header>

<main class="verify-wrapper">

    <section class="verify-card">

        <div class="verify-icon">
            <?= $status === "success" ? "✓" : "!" ?>
        </div>

        <span class="section-tag">EMAIL VERIFICATION</span>

        <h1>
            <?= $status === "success"
                ? "Email Verified!"
                : "Verification Unsuccessful" ?>
        </h1>

        <p><?= htmlspecialchars($message) ?></p>

        <a href="login.php" class="verify-button">
            Go to Login →
        </a>

    </section>

</main>

<footer class="verify-bottom">
    © <?= date("Y") ?> LostLink | University Lost & Found
</footer>

</body>
</html>
