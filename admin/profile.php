
<?php
session_start();
require_once "../config/database.php";

// Only logged-in admins can access this page.
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$adminId = (int) $_SESSION["user_id"];
$message = "";
$messageType = "error";

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

// Get current admin details
$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, phone, password, created_at
     FROM users
     WHERE user_id = ? AND role = 'admin'"
);
$stmt->bind_param("i", $adminId);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$admin) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $message = "Invalid request. Please refresh the page.";
    } else {

        $action = $_POST["action"] ?? "";

        // UPDATE PROFILE
        if ($action === "update_profile") {
            $name = trim($_POST["full_name"] ?? "");
            $email = trim($_POST["email"] ?? "");
            $phone = trim($_POST["phone"] ?? "");

            if ($name === "" || $email === "") {
                $message = "Name and email are required.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $message = "Please enter a valid email address.";
            } else {
                $check = $conn->prepare(
                    "SELECT user_id FROM users
                     WHERE email = ? AND user_id != ?"
                );
                $check->bind_param("si", $email, $adminId);
                $check->execute();
                $duplicate = $check->get_result()->num_rows > 0;
                $check->close();

                if ($duplicate) {
                    $message = "This email address is already in use.";
                } else {
                    $update = $conn->prepare(
                        "UPDATE users
                         SET full_name = ?, email = ?, phone = ?
                         WHERE user_id = ? AND role = 'admin'"
                    );
                    $update->bind_param(
                        "sssi",
                        $name,
                        $email,
                        $phone,
                        $adminId
                    );

                    if ($update->execute()) {
                        $_SESSION["full_name"] = $name;
                        $_SESSION["email"] = $email;
                        $message = "Profile updated successfully.";
                        $messageType = "success";
                    } else {
                        $message = "Could not update your profile.";
                    }

                    $update->close();
                }
            }
        }

        // CHANGE PASSWORD
        elseif ($action === "change_password") {
            $currentPassword = $_POST["current_password"] ?? "";
            $newPassword = $_POST["new_password"] ?? "";
            $confirmPassword = $_POST["confirm_password"] ?? "";

            if (!password_verify($currentPassword, $admin["password"])) {
                $message = "Your current password is incorrect.";
            } elseif (strlen($newPassword) < 8) {
                $message = "New password must be at least 8 characters.";
            } elseif ($newPassword !== $confirmPassword) {
                $message = "New passwords do not match.";
            } else {
                $hashedPassword = password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );

                $update = $conn->prepare(
                    "UPDATE users SET password = ?
                     WHERE user_id = ? AND role = 'admin'"
                );
                $update->bind_param("si", $hashedPassword, $adminId);

                if ($update->execute()) {
                    $message = "Password changed successfully.";
                    $messageType = "success";
                } else {
                    $message = "Could not change your password.";
                }

                $update->close();
            }
        }

        // DELETE ACCOUNT
        elseif ($action === "delete_account") {
            $deletePassword = $_POST["delete_password"] ?? "";
            $confirmation = $_POST["delete_confirmation"] ?? "";

            if (!password_verify($deletePassword, $admin["password"])) {
                $message = "Incorrect password. Account was not deleted.";
            } elseif ($confirmation !== "DELETE") {
                $message = "Please type DELETE to confirm.";
            } else {
                // Never allow deletion of the last admin.
                $countResult = $conn->query(
                    "SELECT COUNT(*) AS total
                     FROM users
                     WHERE role = 'admin'"
                );
                $adminCount = (int) $countResult->fetch_assoc()["total"];

                if ($adminCount <= 1) {
                    $message = "You cannot delete the last administrator account.";
                } else {
                    $delete = $conn->prepare(
                        "DELETE FROM users
                         WHERE user_id = ? AND role = 'admin'"
                    );
                    $delete->bind_param("i", $adminId);

                    if ($delete->execute() && $delete->affected_rows === 1) {
                        $delete->close();

                        $_SESSION = [];
                        session_destroy();

                        header("Location: login.php?deleted=1");
                        exit();
                    } else {
                        $message = "Account could not be deleted.";
                        $delete->close();
                    }
                }
            }
        }
    }
}

// Refresh displayed details after an update
$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, phone, password, created_at
     FROM users
     WHERE user_id = ? AND role = 'admin'"
);
$stmt->bind_param("i", $adminId);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile | LostLink</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7f5;
            color: #26352d;
        }

        .topbar {
            background: #174D38;
            color: white;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .topbar a {
            color: white;
            text-decoration: none;
        }

        .topbar h2 {
            font-size: 21px;
        }

        .container {
            max-width: 850px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .back {
            display: inline-block;
            color: #174D38;
            text-decoration: none;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }

        .page-heading p {
            color: #718078;
        }

        .card {
            background: white;
            padding: 28px;
            border-radius: 14px;
            margin-bottom: 22px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.04);
        }

        .card h2 {
            font-size: 19px;
            margin-bottom: 8px;
            color: #174D38;
        }

        .card-description {
            color: #78857e;
            font-size: 13px;
            margin-bottom: 22px;
        }

        .form-group {
            margin-bottom: 17px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-size: 14px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #dce5df;
            border-radius: 8px;
            font-size: 14px;
        }

        input:focus {
            outline: none;
            border-color: #174D38;
        }

        button {
            background: #174D38;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        button:hover {
            background: #103b2a;
        }

        .danger-card {
            border: 1px solid #f0d4d4;
        }

        .danger-card h2 {
            color: #b42318;
        }

        .danger-card button {
            background: #b42318;
        }

        .danger-card button:hover {
            background: #8f1c14;
        }

        .message {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .success {
            background: #e6f5eb;
            color: #176b38;
        }

        .error {
            background: #fdecec;
            color: #a32121;
        }

        .account-info {
            color: #718078;
            font-size: 13px;
            margin-top: 15px;
        }

        .warning {
            background: #fff4e5;
            color: #8a4b08;
            padding: 13px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 18px;
        }

        @media (max-width: 600px) {
            .container {
                margin-top: 25px;
            }

            .card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<header class="topbar">
    <h2>LostLink Admin</h2>
    <a href="dashboard.php">Dashboard</a>
</header>

<main class="container">

    <a href="dashboard.php" class="back">← Back to Dashboard</a>

    <div class="page-heading">
        <h1>Admin Profile</h1>
        <p>Manage your administrator account and security settings.</p>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?= e($messageType) ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h2>Personal Information</h2>
        <p class="card-description">Update your administrator details.</p>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="update_profile">

            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name"
                       value="<?= e($admin["full_name"]) ?>"
                       maxlength="100" required>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email"
                       value="<?= e($admin["email"]) ?>"
                       maxlength="150" required>
            </div>

            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="phone"
                       value="<?= e($admin["phone"]) ?>"
                       maxlength="20">
            </div>

            <button type="submit">Save Changes</button>
        </form>

        <p class="account-info">
            Administrator since:
            <?= e(date("d M Y", strtotime($admin["created_at"]))) ?>
        </p>
    </section>

    <section class="card">
        <h2>Change Password</h2>
        <p class="card-description">
            Use your current password to set a new one.
        </p>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="change_password">

            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" required>
            </div>

            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password"
                       minlength="8" required>
            </div>

            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password"
                       minlength="8" required>
            </div>

            <button type="submit">Change Password</button>
        </form>
    </section>

    <section class="card danger-card">
        <h2>Delete Administrator Account</h2>
        <p class="card-description">
            Permanently remove this administrator account.
        </p>

        <div class="warning">
            <strong>Warning:</strong> Deleting your account also deletes
            items, proof questions, and claims connected to your user
            account. This action cannot be undone.
            The last administrator account cannot be deleted.
        </div>

        <form method="POST"
              onsubmit="return confirm('Are you absolutely sure you want to permanently delete this account?');">

            <input type="hidden" name="csrf_token"
                   value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="delete_account">

            <div class="form-group">
                <label>Confirm Your Password</label>
                <input type="password" name="delete_password" required>
            </div>

            <div class="form-group">
                <label>Type DELETE to confirm</label>
                <input type="text" name="delete_confirmation"
                       placeholder="Type DELETE" required>
            </div>

            <button type="submit">Delete My Account</button>
        </form>
    </section>

</main>

</body>
</html>
