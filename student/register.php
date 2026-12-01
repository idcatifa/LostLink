
<?php
session_start();

require_once "../config/database.php";

$error = "";
$success = "";

$fullName = "";
$email = "";

if (isset($_SESSION["user_id"])) {
    if ($_SESSION["role"] === "admin") {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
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
        $error = "Invalid request. Please refresh and try again.";

    } else {

        $fullName = trim($_POST["full_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if (
            empty($fullName) ||
            empty($email) ||
            empty($password) ||
            empty($confirmPassword)
        ) {
            $error = "Please complete all fields.";

        } elseif (strlen($fullName) > 100) {
            $error = "Your name must not exceed 100 characters.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";

        } elseif (strlen($email) > 150) {
            $error = "Your email address is too long.";

        } elseif (strlen($password) < 8) {
            $error = "Your password must contain at least 8 characters.";

        } elseif ($password !== $confirmPassword) {
            $error = "Your passwords do not match.";

        } else {

            // Check whether the email already exists
            $checkStmt = $conn->prepare(
                "SELECT user_id FROM users WHERE email = ?"
            );

            if ($checkStmt) {

                $checkStmt->bind_param("s", $email);
                $checkStmt->execute();

                $result = $checkStmt->get_result();

                if ($result->num_rows > 0) {

                    $error = "An account with this email already exists.";

                } else {

                    // Securely hash the password
                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Create a student account
                    $insertStmt = $conn->prepare(
                        "INSERT INTO users (full_name, email, password, role)
                         VALUES (?, ?, ?, 'student')"
                    );

                    if ($insertStmt) {

                        $insertStmt->bind_param(
                            "sss",
                            $fullName,
                            $email,
                            $hashedPassword
                        );

                        if ($insertStmt->execute()) {

                            $success = "Your account has been created successfully!";
                            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                            $fullName = "";
                            $email = "";

                        } else {
                            $error = "Registration failed. Please try again.";
                        }

                        $insertStmt->close();

                    } else {
                        $error = "Something went wrong. Please try again.";
                    }
                }

                $checkStmt->close();

            } else {
                $error = "Database error. Please try again later.";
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

        .auth-navbar .logo {
            width: fit-content;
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
            box-shadow: 0 15px 45px rgba(23, 77, 56, 0.08);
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
            font-family: 'Plus Jakarta Sans', sans-serif;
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
            outline: none;
            transition: 0.3s;
        }

        .auth-form input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(23, 77, 56, 0.08);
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
            font-family: inherit;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 7px;
        }

        .auth-submit:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .auth-error,
        .auth-success {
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

        .auth-success a {
            display: inline-block;
            margin-top: 8px;
            color: var(--primary);
            font-weight: 800;
        }

        .auth-footer {
            text-align: center;
            margin-top: 24px;
            font-size: 13px;
            color: var(--gray);
        }

        .auth-footer a {
            color: var(--primary);
            font-weight: 800;
        }

        .auth-back {
            display: block;
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: var(--gray);
        }

        .auth-back:hover {
            color: var(--primary);
        }

        .auth-bottom {
            text-align: center;
            padding: 18px;
            font-size: 12px;
            color: var(--gray);
        }

        @media (max-width: 480px) {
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

            <?php if (!empty($error)): ?>
                <div class="auth-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="auth-success">
                    <?php echo htmlspecialchars($success); ?>
                    <br>
                    <a href="login.php">Login to your account →</a>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
                >

                <div class="form-group">

                    <label for="full_name">Full Name</label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        placeholder="Enter your full name"
                        maxlength="100"
                        value="<?php echo htmlspecialchars($fullName); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email address"
                        maxlength="150"
                        value="<?php echo htmlspecialchars($email); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Create a password (minimum 8 characters)"
                        minlength="8"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="confirm_password">Confirm Password</label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Enter your password again"
                        minlength="8"
                        required
                    >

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
        © <?php echo date("Y"); ?> LostLink | University Lost & Found
    </footer>

</body>
</html>
