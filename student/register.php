
<?php

require_once "../config/database.php";

session_start();

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    if (empty($full_name) || empty($email) ||
        empty($password) || empty($confirm_password)) {

        $error = "All fields are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {

        $error = "Password must contain at least 8 characters.";

    } elseif ($password !== $confirm_password) {

        $error = "Passwords do not match.";

    } else {

        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $error = "This email is already registered.";

        } else {

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $role = "student";

            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, email, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $full_name,
                $email,
                $hashed_password,
                $role
            );

            if ($stmt->execute()) {

                $success = "Registration successful! You can now log in.";

            } else {

                $error = "Registration failed. Please try again.";

            }

            $stmt->close();
        }

        $check->close();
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
</head>

<body>

<div class="container">

    <h1>Create Your LostLink Account</h1>

    <?php if (!empty($error)): ?>
        <p style="color:red;">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <p style="color:green;">
            <?php echo htmlspecialchars($success); ?>
        </p>
        <a href="login.php">Go to Login</a>
    <?php else: ?>

    <form method="POST" action="">

        <div>
            <label>Full Name</label>
            <input type="text" name="full_name"
                   required maxlength="100">
        </div>

        <div>
            <label>Email Address</label>
            <input type="email" name="email"
                   required maxlength="150">
        </div>

        <div>
            <label>Password</label>
            <input type="password" name="password"
                   required minlength="8">
        </div>

        <div>
            <label>Confirm Password</label>
            <input type="password" name="confirm_password"
                   required minlength="8">
        </div>

        <button type="submit">Create Account</button>

    </form>

    <?php endif; ?>

    <p>Already registered? <a href="login.php">Login</a></p>

</div>

</body>
</html>
