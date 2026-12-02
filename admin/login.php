
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

$error = "";

// Redirect users who are already logged in
if (isset($_SESSION["user_id"])) {
    if (($_SESSION["role"] ?? "") === "admin") {
        header("Location: dashboard.php");
    } else {
        header("Location: ../student/dashboard.php");
    }
    exit();
}

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Handle admin login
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

        } else {

            // Only accounts with the admin role can log in here
            $stmt = $conn->prepare(
                "SELECT user_id, full_name, email, password, role
                 FROM users
                 WHERE email = ? AND role = 'admin'"
            );

            if ($stmt) {

                $stmt->bind_param("s", $email);
                $stmt->execute();

                $result = $stmt->get_result();

                if ($result->num_rows === 1) {

                    $admin = $result->fetch_assoc();

                    if (password_verify($password, $admin["password"])) {

                        session_regenerate_id(true);

                        $_SESSION["user_id"] = $admin["user_id"];
                        $_SESSION["full_name"] = $admin["full_name"];
                        $_SESSION["email"] = $admin["email"];
                        $_SESSION["role"] = "admin";

                        header("Location: dashboard.php");
                        exit();

                    }
                }

                $error = "Incorrect admin email or password.";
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

    <title>Admin Login | LostLink</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            min-height: 100vh;
            margin: 0;
            background: var(--cream);
            display: flex;
            flex-direction: column;
            font-family: Arial, sans-serif;
        }

        .admin-auth-nav {
            background: var(--white);
            padding: 20px 6%;
            border-bottom: 1px solid var(--border);
        }

        .admin-auth-nav a {
            text-decoration: none;
            color: var(--primary);
            font-weight: 700;
            font-size: 22px;
        }

        .admin-auth-wrapper {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 35px 20px;
        }

        .admin-auth-card {
            background: white;
            width: 100%;
            max-width: 430px;
            padding: 38px;
            border-radius: 18px;
            box-shadow: 0 10px 35px rgba(0,0,0,0.07);
        }

        .admin-icon {
            width: 58px;
            height: 58px;
            border-radius: 15px;
            background: #e8f1eb;
            color: #174d38;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            margin-bottom: 20px;
        }

        .admin-auth-card h1 {
            margin: 0 0 9px;
            color: #174d38;
            font-size: 27px;
        }

        .admin-description {
            color: #777;
            margin-bottom: 27px;
            line-height: 1.6;
        }

        .admin-form-group {
            margin-bottom: 19px;
        }

        .admin-form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .admin-form-group input {
            width: 100%;
            box-sizing: border-box;
            padding: 13px 14px;
            border: 1px solid #ddd;
            border-radius: 9px;
            font-size: 15px;
        }

        .admin-form-group input:focus {
            outline: none;
            border-color: #174d38;
        }

        .admin-submit {
            width: 100%;
            padding: 14px;
            background: #174d38;
            color: white;
            border: none;
            border-radius: 9px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }

        .admin-submit:hover {
            background: #103a29;
        }

        .admin-error {
            background: #fff0f0;
            color: #b42318;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .admin-back {
            text-align: center;
            margin-top: 23px;
        }

        .admin-back a {
            color: #174d38;
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 480px) {
            .admin-auth-card {
                padding: 26px 21px;
            }
        }
    </style>
</head>

<body>

<header class="admin-auth-nav">
    <a href="../index.php">LostLink</a>
</header>

<main class="admin-auth-wrapper">

    <section class="admin-auth-card">

        <div class="admin-icon">♙</div>

        <h1>Administrator Login</h1>

        <p class="admin-description">
            Sign in using your authorized LostLink administrator account.
        </p>

        <?php if ($error !== ""): ?>
            <div class="admin-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
            >

            <div class="admin-form-group">
                <label for="email">Admin Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter admin email"
                    maxlength="150"
                    required
                >
            </div>

            <div class="admin-form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter admin password"
                    required
                >
            </div>

            <button type="submit" class="admin-submit">
                Sign In as Administrator
            </button>

        </form>

        <div class="admin-back">
            <a href="../index.php">← Back to homepage</a>
        </div>

    </section>

</main>

</body>
</html>
