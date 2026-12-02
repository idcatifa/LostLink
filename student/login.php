
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

$error = "";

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

        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        if (empty($email) || empty($password)) {

            $error = "Please enter your email and password.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = "Please enter a valid email address.";

        } else {

            $stmt = $conn->prepare(
                "SELECT user_id, full_name, email, password,
                        role, is_verified
                 FROM users
                 WHERE email = ? AND role = 'student'
                 LIMIT 1"
            );

            if ($stmt) {

                $stmt->bind_param("s", $email);
                $stmt->execute();

                $result = $stmt->get_result();

                if ($result->num_rows === 1) {

                    $user = $result->fetch_assoc();

                    if (password_verify($password, $user["password"])) {

                        if ((int)$user["is_verified"] !== 1) {

                            $error = "Your email address is not verified yet. Please check your inbox for the LostLink verification email.";

                        } else {

                            session_regenerate_id(true);

                            $_SESSION["user_id"] = $user["user_id"];
                            $_SESSION["full_name"] = $user["full_name"];
                            $_SESSION["email"] = $user["email"];
                            $_SESSION["role"] = $user["role"];

                            header("Location: dashboard.php");
                            exit();
                        }

                    } else {

                        $error = "Incorrect email or password.";

                    }

                } else {

                    $error = "Incorrect email or password.";

                }

                $stmt->close();

            } else {

                $error = "Something went wrong. Please try again.";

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

    <title>Login | LostLink</title>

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
            max-width: 440px;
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

        .auth-subtitle {
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 28px;
        }

        .auth-form .form-group {
            margin-bottom: 20px;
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

        .forgot-password {
            text-align: right;
            margin-top: -10px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .forgot-password a {
            color: var(--primary);
            font-weight: 700;
            text-decoration: none;
        }

        .forgot-password a:hover {
            text-decoration: underline;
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
            margin-top: 5px;
        }

        .auth-submit:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .auth-error {
            background: #FDECEC;
            color: #A83232;
            padding: 12px;
            border-radius: 7px;
            font-size: 13px;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .auth-footer {
            text-align: center;
            margin-top: 25px;
            font-size: 13px;
            color: var(--gray);
        }

        .auth-footer a {
            color: var(--primary);
            font-weight: 800;
        }

        .admin-login {
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: #777;
        }

        .admin-login a {
            color: #174D38;
            font-weight: 600;
            text-decoration: none;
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

            <div class="auth-icon">↗</div>

            <span class="section-tag">WELCOME BACK</span>

            <h1>Sign in to LostLink</h1>

            <p class="auth-subtitle">
                Login to reconnect people with their lost belongings.
            </p>

            <?php if (!empty($error)): ?>

                <div class="auth-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="" class="auth-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
                >

                <div class="form-group">

                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email address"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                    >

                </div>

                <div class="forgot-password">

                    <a href="forgot_password.php">
                        Forgot Password?
                    </a>

                </div>

                <button type="submit" class="auth-submit">
                    Login to Your Account
                </button>

            </form>

            <div class="auth-footer">

                Don't have an account?

                <a href="register.php">
                    Create an account
                </a>

            </div>

            <div class="admin-login">

                Administrator?

                <a href="../admin/login.php">
                    Sign in here
                </a>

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
