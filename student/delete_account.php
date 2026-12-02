
<?php
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "student"
) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . "/../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: profile.php");
    exit();
}

// CSRF protection
if (
    empty($_POST["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"] ?? "", $_POST["csrf_token"])
) {
    $_SESSION["profile_error"] = "Invalid request. Please try again.";
    header("Location: profile.php");
    exit();
}

// Confirmation checkbox
if (empty($_POST["confirm_delete"])) {
    $_SESSION["profile_error"] = "Please confirm account deactivation.";
    header("Location: profile.php");
    exit();
}

$password = $_POST["password"] ?? "";
$userId = (int) $_SESSION["user_id"];

if ($password === "") {
    $_SESSION["profile_error"] = "Please enter your password.";
    header("Location: profile.php");
    exit();
}

// Verify current password
$stmt = $conn->prepare(
    "SELECT password
     FROM users
     WHERE user_id = ? AND role = 'student'
     LIMIT 1"
);

$stmt->bind_param("i", $userId);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user["password"])) {
    $_SESSION["profile_error"] = "Incorrect password. Your account was not changed.";
    header("Location: profile.php");
    exit();
}

// Prepare anonymized account details
$deletedEmail = "deleted_" . $userId . "_" . bin2hex(random_bytes(6)) . "@deleted.lostlink";
$randomPassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "UPDATE users
     SET full_name = 'Deleted Account',
         email = ?,
         password = ?,
         phone = NULL,
         profile_image = NULL,
         is_verified = 0,
         verification_token = NULL,
         verification_expires = NULL
     WHERE user_id = ? AND role = 'student'"
);

$stmt->bind_param("ssi", $deletedEmail, $randomPassword, $userId);

if ($stmt->execute() && $stmt->affected_rows === 1) {
    $stmt->close();

    // Destroy login session
    $_SESSION = [];
    session_destroy();

    header("Location: login.php?account=deactivated");
    exit();
}

$stmt->close();

$_SESSION["profile_error"] = "Account deactivation failed. Please try again.";
header("Location: profile.php");
exit();
