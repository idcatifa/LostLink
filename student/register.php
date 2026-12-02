
<?php
session_start();

require_once "../config/database.php";
require_once "../config/mailer.php";

$error = "";
$success = "";
$fullName = "";
$email = "";

if (isset($_SESSION["user_id"])) {
    header("Location: " . ($_SESSION["role"] === "admin"
        ? "../admin/dashboard.php"
        : "dashboard.php"));
    exit();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please refresh the page.";

    } else {

        $fullName = trim($_POST["full_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if (
            $fullName === "" ||
            $email === "" ||
            $password === "" ||
            $confirmPassword === ""
        ) {
            $error = "Please complete all fields.";

        } elseif (strlen($fullName) > 100) {
            $error = "Name must not exceed 100 characters.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";

        } elseif (strlen($email) > 150) {
            $error = "Email address is too long.";

        } elseif (strlen($password) < 8) {
            $error = "Password must contain at least 8 characters.";

        } elseif ($password !== $confirmPassword) {
            $error = "Passwords do not match.";

        } else {

            $checkStmt = $conn->prepare(
                "SELECT user_id FROM users WHERE email = ?"
            );

            if (!$checkStmt) {
                $error = "Database error. Please try again.";

            } else {

                $checkStmt->bind_param("s", $email);
                $checkStmt->execute();

                $result = $checkStmt->get_result();

                if ($result->num_rows > 0) {
                    $error = "An account with this email already exists.";

                } else {

                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $token = bin2hex(random_bytes(32));
                    $expires = date("Y-m-d H:i:s", time() + 86400);

                    $insertStmt = $conn->prepare(
                        "INSERT INTO users
                        (full_name, email, password, role, is_verified,
                         verification_token, verification_expires)
                        VALUES (?, ?, ?, 'student', 0, ?, ?)"
                    );

                    if (!$insertStmt) {
                        $error = "Could not create your account.";

                    } else {

                        $insertStmt->bind_param(
                            "sssss",
                            $fullName,
                            $email,
                            $hashedPassword,
                            $token,
                            $expires
                        );

                        if ($insertStmt->execute()) {

                            $newUserId = $insertStmt->insert_id;

                            try {

                                $mail = createMailer();

                                $verificationLink =
                                    "http://localhost/LostLink/student/verify.php?token="
                                    . urlencode($token);

                                $safeName = htmlspecialchars(
                                    $fullName,
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                                $mail->addAddress($email, $fullName);
                                $mail->Subject = "Verify your LostLink account";

                                $mail->Body = "
                                    <div style='font-family:Arial,sans-serif;
                                    max-width:600px;margin:auto;padding:30px;
                                    background:#f8f5ed;color:#26352c;
                                    border-radius:12px;'>

                                        <h1 style='color:#174D38;'>
                                            Welcome to LostLink!
                                        </h1>

                                        <p>Hello {$safeName},</p>

                                        <p>
                                            Thank you for joining LostLink.
                                            Please verify your email address
                                            to activate your account.
                                        </p>

                                        <p style='text-align:center;
                                        margin:30px 0;'>

                                            <a href='{$verificationLink}'
                                            style='background:#174D38;
                                            color:white;padding:14px 25px;
                                            text-decoration:none;
                                            border-radius:8px;
                                            font-weight:bold;'>
                                                Verify My Email
                                            </a>

                                        </p>

                                        <p>
                                            This verification link expires
                                            in 24 hours.
                                        </p>

                                        <p>
                                            If you did not create this account,
                                            you can ignore this email.
                                        </p>

                                        <hr>

                                        <p style='font-size:12px;color:#777;'>
                                            LostLink | University Lost & Found
                                        </p>

                                    </div>
                                ";

                                $mail->AltBody =
                                    "Welcome to LostLink! Verify your email: "
                                    . $verificationLink;

                                $mail->send();

                                $success =
                                    "Account created! Please check your email "
                                    . "to verify your LostLink account.";

                                $fullName = "";
                                $email = "";

                                $_SESSION["csrf_token"] =
                                    bin2hex(random_bytes(32));

                            } catch (Throwable $e) {

                                error_log(
                                    "LostLink email error: " . $e->getMessage()
                                );

                                // Remove the account if the email could not
                                // be sent, allowing the student to try again.
                                $deleteStmt = $conn->prepare(
                                    "DELETE FROM users WHERE user_id = ?"
                                );

                                if ($deleteStmt) {
                                    $deleteStmt->bind_param("i", $newUserId);
                                    $deleteStmt->execute();
                                    $deleteStmt->close();
                                }

                                $error =
                                    "Your account could not be completed "
                                    . "because the verification email failed. "
                                    . "Please try again.";
                            }

                        } else {
                            $error = "Registration failed. Please try again.";
                        }

                        $insertStmt->close();
                    }
                }

                $checkStmt->close();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | LostLink</title>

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
            border-bottom: 1px solid var(--border);
            padding: 20px 5%;
        }

        .auth-wrapper {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 45px 20px;
        }

        .auth-card {
            width: 100%;
            max-width: 460px;
            background: var(--white);
            padding: 42px;
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: 0 15px 45px rgba(23,77,56,.08);
        }

        .auth-icon {
            width: 60px;
            height: 60px;
            background: var(--primary-light);
            color: var(--primary);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 22px;
        }

        .auth-card h1 {
            color: var(--primary);
            font-size: 28px;
            margin-bottom: 8px;
        }

        .section-tag {
            display: inline-block;
            margin-bottom: 10px;
        }

        .auth-subtitle {
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 25px;
        }

        .auth-form .form-group {
            margin-bottom: 17px;
        }

        .auth-form label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 8px;
        }

        .auth-form input {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
        }

        .auth-submit {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            background: var(--primary);
            color: white;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 7px;
        }

        .auth-submit:hover {
            background: var(--primary-dark);
        }

        .auth-error, .auth-success {
            padding: 12px;
            border-radius: 7px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .auth-error {
            background: #FDECEC;
            color: #A83232;
        }

        .auth-success {
            background: #E6F3E9;
            color: #176B3A;
        }

        .auth-footer, .auth-back {
            text-align: center;
            margin-top: 24px;
            font-size: 13px;
            color: var(--gray);
        }

        .auth-footer a, .auth-back {
            color: var(--primary);
            font-weight: 700;
        }

        .auth-bottom {
            text-align: center;
            padding: 18px;
            font-size: 12px;
            color: var(--gray);
        }

        @media(max-width:480px) {
            .auth-card {
                padding: 28px 22px;
            }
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

<main class="auth-wrapper">

    <section class="auth-card">

        <div class="auth-icon">＋</div>

        <span class="section-tag">JOIN LOSTLINK</span>

        <h1>Create Your Account</h1>

        <p class="auth-subtitle">
            Join your university community and help reunite
            people with their lost belongings.
        </p>

        <?php if ($error !== ""): ?>
            <div class="auth-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ""): ?>
            <div class="auth-success">
                <?= htmlspecialchars($success) ?>
                <br><br>
                <strong>Check your Mailtrap inbox for the verification link.</strong>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form">

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name"
                    placeholder="Enter your full name" maxlength="100"
                    value="<?= htmlspecialchars($fullName) ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                    placeholder="Enter your email address" maxlength="150"
                    value="<?= htmlspecialchars($email) ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                    placeholder="Minimum 8 characters" minlength="8" required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password"
                    name="confirm_password"
                    placeholder="Enter your password again"
                    minlength="8" required>
            </div>

            <button type="submit" class="auth-submit">
                Create My Account
            </button>

        </form>

        <div class="auth-footer">
            Already have an account?
            <a href="login.php">Login here</a>
        </div>

        <a href="../index.php" class="auth-back">
            ← Back to Homepage
        </a>

    </section>

</main>

<footer class="auth-bottom">
    © <?= date("Y") ?> LostLink | University Lost & Found
</footer>

</body>
</html>
