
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

$userId = (int) $_SESSION["user_id"];

function redirectWithMessage($type, $message) {
    $_SESSION["profile_" . $type] = $message;
    header("Location: profile.php");
    exit();
}

// Only accept POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: profile.php");
    exit();
}

// CSRF protection
if (
    !isset($_POST["csrf_token"]) ||
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    redirectWithMessage(
        "error",
        "Invalid request. Please refresh the page and try again."
    );
}

// Validate form data
$fullName = trim($_POST["full_name"] ?? "");
$phone = trim($_POST["phone"] ?? "");

if ($fullName === "" || strlen($fullName) > 100) {
    redirectWithMessage("error", "Please enter a valid full name.");
}

if (strlen($phone) > 20) {
    redirectWithMessage(
        "error",
        "Phone number must not exceed 20 characters."
    );
}

// Retrieve existing profile picture
$check = $conn->prepare(
    "SELECT profile_image
     FROM users
     WHERE user_id = ? AND role = 'student'"
);

if (!$check) {
    redirectWithMessage("error", "Could not verify your account.");
}

$check->bind_param("i", $userId);
$check->execute();

$currentUser = $check->get_result()->fetch_assoc();
$check->close();

if (!$currentUser) {
    redirectWithMessage("error", "Student account not found.");
}

$oldImage = $currentUser["profile_image"];
$newImage = $oldImage;
$newImagePath = null;

// Process profile picture upload
if (
    isset($_FILES["profile_image"]) &&
    $_FILES["profile_image"]["error"] !== UPLOAD_ERR_NO_FILE
) {
    $file = $_FILES["profile_image"];

    if ($file["error"] !== UPLOAD_ERR_OK) {
        redirectWithMessage(
            "error",
            "Image upload failed. Please try again."
        );
    }

    if ($file["size"] > 2 * 1024 * 1024) {
        redirectWithMessage(
            "error",
            "Image must be smaller than 2 MB."
        );
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file["tmp_name"]);

    $allowed = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (
        !isset($allowed[$mime]) ||
        getimagesize($file["tmp_name"]) === false
    ) {
        redirectWithMessage(
            "error",
            "Only valid JPG, PNG and WEBP images are allowed."
        );
    }

    $uploadDir = __DIR__ . "/../uploads/profiles/";

    if (
        !is_dir($uploadDir) &&
        !mkdir($uploadDir, 0755, true)
    ) {
        redirectWithMessage(
            "error",
            "Could not create upload folder."
        );
    }

    // Generate a random filename
    $newImage = bin2hex(random_bytes(16)) . "." . $allowed[$mime];
    $newImagePath = $uploadDir . $newImage;

    if (!move_uploaded_file($file["tmp_name"], $newImagePath)) {
        redirectWithMessage(
            "error",
            "Could not save your profile picture."
        );
    }
}

// Update the database
$stmt = $conn->prepare(
    "UPDATE users
     SET full_name = ?, phone = ?, profile_image = ?
     WHERE user_id = ? AND role = 'student'"
);

if (!$stmt) {
    if ($newImagePath && file_exists($newImagePath)) {
        unlink($newImagePath);
    }

    redirectWithMessage(
        "error",
        "Could not prepare profile update."
    );
}

$stmt->bind_param(
    "sssi",
    $fullName,
    $phone,
    $newImage,
    $userId
);

if (!$stmt->execute()) {
    if ($newImagePath && file_exists($newImagePath)) {
        unlink($newImagePath);
    }

    $stmt->close();

    redirectWithMessage(
        "error",
        "Could not update your profile."
    );
}

$stmt->close();

// Update session information
$_SESSION["full_name"] = $fullName;

// Delete old image only after successful database update
if ($newImage !== $oldImage && !empty($oldImage)) {

    $oldPath = __DIR__ . "/../uploads/profiles/" . basename($oldImage);

    if (is_file($oldPath)) {
        unlink($oldPath);
    }
}

$conn->close();

redirectWithMessage(
    "success",
    "Your profile has been updated successfully!"
);
?>
