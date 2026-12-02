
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

$reportType = $reportType ?? "lost";

if (!in_array($reportType, ["lost", "found"], true)) {
    http_response_code(400);
    exit("Invalid report type.");
}

$isLost = $reportType === "lost";

$pageTitle = $isLost ? "Report a Lost Item" : "Report a Found Item";
$eyebrow = $isLost ? "REUNITING YOU WITH YOUR BELONGINGS" : "HELP SOMEONE FIND THEIR BELONGING";
$heroTitle = $isLost ? "Let's find what you've lost." : "You found something. Let's reunite it.";
$heroDescription = $isLost
    ? "Share the details of your missing item with your campus community."
    : "Your small act of reporting could make someone's day.";

$successMessage = $isLost
    ? "Your lost item report has been published successfully."
    : "Your found item report has been published successfully.";

$submitLabel = $isLost ? "Publish Lost Item Report" : "Publish Found Item Report";
$locationLabel = $isLost ? "Last seen location" : "Where did you find it?";
$locationHint = $isLost
    ? "Where do you remember having the item last?"
    : "Where exactly did you discover the item?";

$categories = [
    "Electronics",
    "Books and Notes",
    "Bags and Accessories",
    "Clothing",
    "Documents and ID Cards",
    "Keys",
    "Other"
];

$error = "";
$itemName = "";
$description = "";
$category = "";
$brand = "";
$color = "";
$location = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function reportEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $postedToken = $_POST["csrf_token"] ?? "";

    if (!is_string($postedToken) || !hash_equals($_SESSION["csrf_token"], $postedToken)) {
        $error = "Your session token is invalid. Please refresh the page.";
    } else {

        $itemName = trim($_POST["item_name"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $category = trim($_POST["category"] ?? "");
        $brand = trim($_POST["brand"] ?? "");
        $color = trim($_POST["color"] ?? "");
        $location = trim($_POST["location"] ?? "");
        $latitude = $_POST["latitude"] ?? "";
        $longitude = $_POST["longitude"] ?? "";
        $userId = (int)$_SESSION["user_id"];

        if (
            $latitude === "" || $longitude === "" ||
            !is_numeric($latitude) || !is_numeric($longitude) ||
            $latitude < -90 || $latitude > 90 ||
            $longitude < -180 || $longitude > 180
        ) {
            $error = "Please select your item's exact location on the map.";
        } else {
            $latitude = (string)$latitude;
            $longitude = (string)$longitude;
        }

        if ($error === "") {
            if (
                $itemName === "" || $description === "" ||
                $category === "" || $color === "" || $location === ""
            ) {
                $error = "Please complete all required fields.";
            } elseif (!in_array($category, $categories, true)) {
                $error = "Please select a valid item category.";
            } elseif (
                strlen($itemName) > 150 ||
                strlen($category) > 100 ||
                strlen($brand) > 100 ||
                strlen($color) > 50 ||
                strlen($location) > 150
            ) {
                $error = "One or more fields exceed the allowed length.";
            }
        }

        $imagePath = null;
        $uploadedFile = null;

        if ($error === "" && isset($_FILES["item_image"]) &&
            $_FILES["item_image"]["error"] !== UPLOAD_ERR_NO_FILE) {

            $file = $_FILES["item_image"];

            if ($file["error"] !== UPLOAD_ERR_OK) {
                $error = "Image upload failed. Please try again.";
            } elseif ($file["size"] > 5 * 1024 * 1024) {
                $error = "Image must be smaller than 5 MB.";
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file["tmp_name"]);

                $allowedTypes = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($allowedTypes[$mimeType]) ||
                    getimagesize($file["tmp_name"]) === false) {
                    $error = "Only valid JPG, PNG and WEBP images are allowed.";
                } else {
                    $uploadDirectory = __DIR__ . "/../uploads/";

                    if (!is_dir($uploadDirectory) &&
                        !mkdir($uploadDirectory, 0755, true)) {
                        $error = "Could not create the upload folder.";
                    } else {
                        $fileName = bin2hex(random_bytes(16)) . "." . $allowedTypes[$mimeType];
                        $uploadedFile = $uploadDirectory . $fileName;

                        if (move_uploaded_file($file["tmp_name"], $uploadedFile)) {
                            $imagePath = "uploads/" . $fileName;
                        } else {
                            $error = "Could not save your uploaded image.";
                            $uploadedFile = null;
                        }
                    }
                }
            }
        }

        if ($error === "") {
            $sql = "INSERT INTO items
                (user_id, item_name, description, category, brand, color,
                 location, item_type, image_path, latitude, longitude)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            if ($stmt) {
                $stmt->bind_param(
                    "i" . str_repeat("s", 10),
                    $userId, $itemName, $description, $category,
                    $brand, $color, $location, $reportType,
                    $imagePath, $latitude, $longitude
                );

                if ($stmt->execute()) {
                    $stmt->close();
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                    header(
                        "Location: " .
                        ($isLost ? "report_lost.php" : "report_found.php") .
                        "?success=1"
                    );
                    exit();
                }

                $stmt->close();
                $error = "Your report could not be saved. Please try again.";
            } else {
                $error = "A database error occurred. Please try again later.";
            }

            if ($error !== "" && $uploadedFile && file_exists($uploadedFile)) {
                unlink($uploadedFile);
            }
        }
    }
}

$success = isset($_GET["success"]) && $_GET["success"] === "1";
$studentName = $_SESSION["full_name"] ?? "Student";
$studentInitial = strtoupper(substr($studentName, 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?php echo reportEscape($pageTitle); ?> | LostLink</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

<style>

:root {
    --green: #174D38;
    --green-dark: #103B2A;
    --green-light: #EAF2EC;
    --cream: #F6F7F2;
    --white: #FFFFFF;
    --gold: #D6AD59;
    --ink: #263A30;
    --muted: #87948C;
    --border: #E5EAE4;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--cream);
    color: var(--ink);
    min-height: 100vh;
}

a {
    text-decoration: none;
    color: inherit;
}

button, input, textarea, select {
    font: inherit;
}

.sidebar {
    width: 255px;
    background: var(--green-dark);
    color: white;
    position: fixed;
    inset: 0 auto 0 0;
    padding: 28px 19px;
    display: flex;
    flex-direction: column;
    z-index: 50;
    box-sizing: border-box;
    overflow-y: auto;
    overflow-x: hidden;
    scrollbar-width: thin;
}

.brand {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 0 10px;
    margin-bottom: 42px;
}

.brand-mark {
    width: 39px;
    height: 39px;
    background: var(--gold);
    color: var(--green-dark);
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-weight: 800;
    font-size: 21px;
}

.brand-name {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 20px;
    font-weight: 800;
}

.brand-name span {
    color: var(--gold);
}

.nav-label {
    color: rgba(255,255,255,.42);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.6px;
    padding: 0 12px;
    margin: 0 0 12px;
}

.nav-menu {
    display: grid;
    gap: 7px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 12px 13px;
    color: rgba(255,255,255,.7);
    border-radius: 11px;
    font-size: 13px;
    font-weight: 600;
}

.nav-link:hover,
.nav-link.active {
    background: rgba(255,255,255,.13);
    color: white;
}

.nav-link.active {
    box-shadow: inset 3px 0 var(--gold);
}

.nav-icon {
    width: 21px;
    text-align: center;
    font-size: 17px;
}

.sidebar-bottom {
    margin-top: auto;
}

.sidebar-help {
    background: rgba(255,255,255,.07);
    border: 1px solid rgba(255,255,255,.1);
    border-radius: 14px;
    padding: 16px;
    margin-bottom: 20px;
}

.sidebar-help strong {
    display: block;
    font-size: 12px;
    margin-bottom: 7px;
}

.sidebar-help p {
    color: rgba(255,255,255,.57);
    font-size: 11px;
    line-height: 1.7;
}

.sidebar-help a {
    display: inline-block;
    color: var(--gold);
    font-size: 11px;
    font-weight: 700;
    margin-top: 10px;
}

.sidebar-user {
    display: flex;
    align-items: center;
    gap: 10px;
    border-top: 1px solid rgba(255,255,255,.12);
    padding: 18px 5px 0;
}

.user-avatar,
.top-profile {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: var(--gold);
    color: var(--green-dark);
    display: grid;
    place-items: center;
    font-weight: 800;
    font-size: 13px;
}

.user-info strong {
    display: block;
    font-size: 12px;
    max-width: 140px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-info span {
    color: rgba(255,255,255,.48);
    font-size: 10px;
}

.main {
    margin-left: 255px;
    min-height: 100vh;
}

.topbar {
    height: 76px;
    background: rgba(255,255,255,.9);
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 4%;
    position: sticky;
    top: 0;
    z-index: 30;
}

.breadcrumb {
    color: var(--muted);
    font-size: 12px;
}

.breadcrumb strong {
    color: var(--green);
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 17px;
}

.secure-label {
    color: var(--muted);
    font-size: 11px;
    display: flex;
    align-items: center;
    gap: 7px;
}

.secure-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #4D9B69;
}

.top-profile {
    background: var(--green-light);
    color: var(--green);
}

.content {
    max-width: 1450px;
    margin: auto;
    padding: 34px 4% 60px;
}

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 20px;
    margin-bottom: 27px;
}

.eyebrow {
    color: var(--green);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.8px;
    margin-bottom: 10px;
}

.page-heading h1 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: clamp(27px, 3vw, 38px);
    letter-spacing: -1.5px;
    color: var(--green-dark);
    margin-bottom: 9px;
}

.page-heading p {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7;
    max-width: 600px;
}

.back-link {
    color: var(--green);
    font-size: 12px;
    font-weight: 700;
    padding: 11px 15px;
    background: white;
    border: 1px solid var(--border);
    border-radius: 10px;
}

.hero-strip {
    background: var(--green);
    color: white;
    border-radius: 17px;
    padding: 22px 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 25px;
}

.hero-copy span {
    color: var(--gold);
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 1.6px;
}

.hero-copy h2 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 19px;
    margin: 6px 0;
}

.hero-copy p {
    color: rgba(255,255,255,.7);
    font-size: 11px;
    line-height: 1.6;
}

.hero-symbol {
    width: 57px;
    height: 57px;
    background: rgba(255,255,255,.1);
    border-radius: 17px;
    display: grid;
    place-items: center;
    color: var(--gold);
    font-size: 26px;
}

.progress-card,
.form-section,
.side-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 15px;
}

.progress-card {
    padding: 19px 23px;
    margin-bottom: 23px;
}

.progress-top {
    display: flex;
    justify-content: space-between;
    margin-bottom: 13px;
}

.progress-top strong {
    color: var(--green-dark);
    font-size: 12px;
}

.progress-top span {
    color: var(--muted);
    font-size: 11px;
}

.progress-track {
    height: 6px;
    background: #EDF1EC;
    border-radius: 20px;
    overflow: hidden;
}

.progress-fill {
    width: 0%;
    height: 100%;
    background: var(--gold);
    transition: width .25s;
}

.form-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 290px;
    gap: 23px;
    align-items: start;
}

.form-main {
    display: grid;
    gap: 18px;
}

.form-section {
    padding: 25px;
}

.section-heading {
    display: flex;
    gap: 12px;
    padding-bottom: 19px;
    margin-bottom: 20px;
    border-bottom: 1px solid #EFF1ED;
}

.section-number {
    width: 34px;
    height: 34px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 10px;
    background: var(--green-light);
    color: var(--green);
    font-size: 12px;
    font-weight: 800;
}

.section-heading h3 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: var(--green-dark);
    font-size: 14px;
    margin: 2px 0 5px;
}

.section-heading p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.6;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.field {
    min-width: 0;
}

.field.full {
    grid-column: 1 / -1;
}

.field label {
    display: block;
    color: var(--ink);
    font-size: 11px;
    font-weight: 800;
    margin-bottom: 8px;
}

.required {
    color: #C45C4D;
}

.optional {
    color: #A0AAA2;
    font-weight: 500;
}

.field input,
.field select,
.field textarea {
    width: 100%;
    border: 1px solid #E2E8E1;
    border-radius: 9px;
    background: #FCFDFB;
    color: var(--ink);
    outline: none;
    padding: 12px 13px;
    font-size: 12px;
}

.field input,
.field select {
    height: 44px;
}

.field textarea {
    min-height: 130px;
    resize: vertical;
    line-height: 1.7;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
    background: white;
    border-color: var(--green);
    box-shadow: 0 0 0 3px rgba(23,77,56,.07);
}

.field small {
    display: block;
    margin-top: 7px;
    color: var(--muted);
    font-size: 10px;
    line-height: 1.6;
}

.upload-zone {
    border: 1.5px dashed #C9D6CB;
    background: #FAFCF9;
    border-radius: 13px;
    padding: 25px 15px;
    text-align: center;
    cursor: pointer;
    display: block;
}

.upload-zone:hover,
.upload-zone.dragover {
    border-color: var(--green);
    background: #F1F7F1;
}

.upload-icon {
    width: 43px;
    height: 43px;
    background: var(--green-light);
    color: var(--green);
    border-radius: 13px;
    display: grid;
    place-items: center;
    font-size: 20px;
    margin: 0 auto 11px;
}

.upload-zone strong {
    display: block;
    color: var(--green-dark);
    font-size: 12px;
    margin-bottom: 5px;
}

.upload-zone span {
    color: var(--muted);
    font-size: 10px;
}

#item_image {
    display: none;
}

.image-preview {
    display: none;
    margin-top: 13px;
    padding: 10px;
    border: 1px solid var(--border);
    border-radius: 11px;
    align-items: center;
    gap: 12px;
}

.image-preview img {
    width: 65px;
    height: 65px;
    object-fit: cover;
    border-radius: 8px;
}

.preview-details {
    flex: 1;
    min-width: 0;
}

.preview-details strong {
    display: block;
    font-size: 11px;
    overflow-wrap: anywhere;
}

.preview-details span {
    color: var(--muted);
    font-size: 10px;
}

.remove-image {
    border: 0;
    background: #FCEEEE;
    color: #A33C3C;
    padding: 8px 10px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 10px;
    font-weight: 700;
}

.form-sidebar {
    display: grid;
    gap: 16px;
    position: sticky;
    top: 96px;
}

.side-card {
    padding: 20px;
}

.side-card h3 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: var(--green-dark);
    font-size: 13px;
    margin-bottom: 13px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid #F0F2EE;
    font-size: 10px;
}

.summary-row span:first-child {
    color: var(--muted);
}

.summary-row span:last-child {
    color: var(--ink);
    font-weight: 700;
    text-align: right;
    max-width: 145px;
    overflow-wrap: anywhere;
}

.summary-status {
    display: inline-flex;
    gap: 6px;
    background: var(--green-light);
    color: var(--green);
    border-radius: 20px;
    padding: 6px 9px;
    font-size: 9px;
    font-weight: 800;
    margin-top: 13px;
}

.tips-list {
    display: grid;
    gap: 13px;
}

.tip {
    display: flex;
    gap: 10px;
    align-items: flex-start;
}

.tip-icon {
    width: 25px;
    height: 25px;
    flex-shrink: 0;
    border-radius: 8px;
    background: #F3F5EF;
    color: var(--green);
    display: grid;
    place-items: center;
    font-size: 12px;
}

.tip p {
    color: var(--muted);
    font-size: 10px;
    line-height: 1.65;
}

.tip p strong {
    color: var(--ink);
    display: block;
    font-size: 10px;
    margin-bottom: 2px;
}

.privacy-card {
    background: #F0F4ED;
    border: 1px solid #E0E9DE;
    border-radius: 13px;
    padding: 17px;
}

.privacy-card strong {
    display: block;
    color: var(--green);
    font-size: 11px;
    margin-bottom: 7px;
}

.privacy-card p {
    color: #718076;
    font-size: 10px;
    line-height: 1.7;
}

.form-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding-top: 5px;
}

.cancel-link {
    color: var(--muted);
    font-size: 11px;
    font-weight: 700;
}

.submit-button {
    border: 0;
    border-radius: 10px;
    padding: 14px 22px;
    background: var(--green);
    color: white;
    font-size: 11px;
    font-weight: 800;
    cursor: pointer;
}

.submit-button:hover {
    background: var(--green-dark);
}

.alert {
    padding: 14px 16px;
    border-radius: 11px;
    font-size: 12px;
    line-height: 1.6;
    margin-bottom: 18px;
}

.alert-error {
    background: #FCEEEE;
    color: #9E3434;
    border: 1px solid #F4D6D6;
}

.success-panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 17px;
    padding: 50px 25px;
    text-align: center;
}

.success-icon {
    width: 65px;
    height: 65px;
    display: grid;
    place-items: center;
    margin: 0 auto 18px;
    border-radius: 50%;
    background: #EAF5EC;
    color: #267344;
    font-size: 28px;
}

.success-panel h2 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: var(--green-dark);
    font-size: 23px;
    margin-bottom: 9px;
}

.success-panel p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
    max-width: 440px;
    margin: 0 auto 23px;
}

.success-actions {
    display: flex;
    justify-content: center;
    gap: 10px;
    flex-wrap: wrap;
}

.success-actions a {
    padding: 12px 17px;
    border-radius: 9px;
    font-size: 11px;
    font-weight: 800;
}

.primary-link {
    background: var(--green);
    color: white;
}

.secondary-link {
    background: var(--green-light);
    color: var(--green);
}

.mobile-menu-button {
    display: none;
    border: 1px solid var(--border);
    background: white;
    color: var(--green);
    width: 37px;
    height: 37px;
    border-radius: 9px;
    font-size: 18px;
    cursor: pointer;
}

.sidebar-overlay {
    display: none;
}

@media (max-width: 1100px) {
    .form-layout {
        grid-template-columns: minmax(0, 1fr) 255px;
        gap: 15px;
    }

    .content {
        padding-left: 3%;
        padding-right: 3%;
    }
}

@media (max-width: 850px) {
    .sidebar {
        transform: translateX(-100%);
        transition: transform .25s;
    }

    .sidebar.open {
        transform: translateX(0);
    }

    .sidebar-overlay.show {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(10,25,17,.45);
        z-index: 40;
    }

    .main {
        margin-left: 0;
    }

    .mobile-menu-button {
        display: block;
    }

    .topbar {
        gap: 12px;
        padding: 0 20px;
    }

    .topbar-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .form-layout {
        grid-template-columns: 1fr;
    }

    .form-sidebar {
        position: static;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .privacy-card {
        grid-column: 1 / -1;
    }
}

@media (max-width: 560px) {
    .content {
        padding: 25px 15px 40px;
    }

    .page-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .page-heading h1 {
        font-size: 27px;
    }

    .hero-strip {
        padding: 18px;
    }

    .hero-copy h2 {
        font-size: 16px;
    }

    .hero-symbol {
        width: 45px;
        height: 45px;
        font-size: 20px;
    }

    .form-section {
        padding: 19px 16px;
    }

    .form-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }

    .field.full {
        grid-column: auto;
    }

    .form-sidebar {
        grid-template-columns: 1fr;
    }

    .privacy-card {
        grid-column: auto;
    }

    .form-actions {
        flex-direction: column-reverse;
        align-items: stretch;
    }

    .submit-button {
        width: 100%;
    }

    .cancel-link {
        text-align: center;
        padding: 10px;
    }

    .secure-label {
        display: none;
    }
}
</style>

</head>

<body>
<div class="app">

<aside class="sidebar" id="sidebar">

    <a href="../index.php" class="brand">
        <span class="brand-mark">L</span>
        <span class="brand-name">Lost<span>Link</span></span>
    </a>

    <div class="nav-label">WORKSPACE</div>

    <nav class="nav-menu">
        <a href="dashboard.php" class="nav-link">
            <span class="nav-icon">⌂</span> Dashboard
        </a>

        <a href="browse_lost.php" class="nav-link">
            <span class="nav-icon">⌕</span> Browse Lost Items
        </a>

        <a href="browse_found.php" class="nav-link">
            <span class="nav-icon">⌖</span> Browse Found Items
        </a>
    </nav>

    <div class="nav-label" style="margin-top:30px;">REPORTS</div>

    <nav class="nav-menu">
        <a href="report_lost.php" class="nav-link <?php echo $isLost ? "active" : ""; ?>">
            <span class="nav-icon">!</span> Report Lost Item
        </a>

        <a href="report_found.php" class="nav-link <?php echo !$isLost ? "active" : ""; ?>">
            <span class="nav-icon">+</span> Report Found Item
        </a>

        <a href="my_reports.php" class="nav-link">
            <span class="nav-icon">▤</span> My Reports
        </a>
    </nav>

    <div class="nav-label" style="margin-top:30px;">ACCOUNT</div>

    <nav class="nav-menu">
        <a href="profile.php" class="nav-link">
            <span class="nav-icon">◉</span> My Profile
        </a>

        <a href="../index.php" class="nav-link">
            <span class="nav-icon">⌂</span> Visit Homepage
        </a>
    </nav>

    <div class="sidebar-bottom">

        <div class="sidebar-help">
            <strong>Every detail matters.</strong>
            <p>Accurate descriptions help the right person recognise an item.</p>
            <a href="browse_found.php">Explore the community &rarr;</a>
        </div>

        <a href="profile.php" class="sidebar-user">
            <span class="user-avatar">
                <?php echo reportEscape($studentInitial); ?>
            </span>

            <span class="user-info">
                <strong><?php echo reportEscape($studentName); ?></strong>
                <span>Student account</span>
            </span>
        </a>

    </div>

</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<main class="main">

    <header class="topbar">

        <div class="topbar-left">
            <button
                class="mobile-menu-button"
                id="menuButton"
                type="button"
                aria-label="Open navigation"
            >&#9776;</button>

            <div class="breadcrumb">
                Workspace &nbsp;/&nbsp; Reports &nbsp;/&nbsp;
                <strong><?php echo reportEscape($pageTitle); ?></strong>
            </div>
        </div>

        <div class="topbar-right">

            <div class="secure-label">
                <span class="secure-dot"></span>
                Secure student workspace
            </div>

            <a href="profile.php" class="top-profile">
                <?php echo reportEscape($studentInitial); ?>
            </a>

        </div>

    </header>

    <div class="content">

        <div class="page-heading">

            <div>
                <div class="eyebrow">
                    <?php echo reportEscape($eyebrow); ?>
                </div>

                <h1><?php echo reportEscape($pageTitle); ?></h1>

                <p><?php echo reportEscape($heroDescription); ?></p>
            </div>

            <a href="dashboard.php" class="back-link">
                &larr; Back to dashboard
            </a>

        </div>

        <section class="hero-strip">

            <div class="hero-copy">

                <span>LOSTLINK COMMUNITY</span>

                <h2><?php echo reportEscape($heroTitle); ?></h2>

                <p>
                    <?php echo $isLost
                        ? "The more accurately you describe your item, the easier it is for someone to recognise it."
                        : "A clear report helps the rightful owner identify their belonging."; ?>
                </p>

            </div>

            <div class="hero-symbol">
                <?php echo $isLost ? "&#8981;" : "&#10022;"; ?>
            </div>

        </section>

        <?php if ($success): ?>

            <section class="success-panel">

                <div class="success-icon">&#10003;</div>

                <h2>Report submitted successfully!</h2>

                <p>
                    <?php echo reportEscape($successMessage); ?>
                    Thank you for helping your campus community.
                </p>

                <div class="success-actions">

                    <a href="dashboard.php" class="primary-link">
                        Go to Dashboard
                    </a>

                    <a href="my_reports.php" class="secondary-link">
                        View My Reports
                    </a>

                    <a
                        href="<?php echo $isLost ? "report_lost.php" : "report_found.php"; ?>"
                        class="secondary-link"
                    >
                        Submit Another
                    </a>

                </div>

            </section>

        <?php else: ?>

            <?php if ($error !== ""): ?>

                <div class="alert alert-error">
                    <strong>Something needs your attention.</strong><br>
                    <?php echo reportEscape($error); ?>
                </div>

            <?php endif; ?>

            <section class="progress-card">

                <div class="progress-top">
                    <strong>Report completion</strong>
                    <span id="progressText">0% completed</span>
                </div>

                <div class="progress-track">
                    <div class="progress-fill" id="progressFill"></div>
                </div>

            </section>

            <form
                method="POST"
                action=""
                enctype="multipart/form-data"
                id="reportForm"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo reportEscape($_SESSION["csrf_token"]); ?>"
                >

                <div class="form-layout">

                    <div class="form-main">

                        <!-- SECTION 01: ITEM IDENTIFICATION -->

                        <section class="form-section">

                            <div class="section-heading">

                                <div class="section-number">01</div>

                                <div>
                                    <h3>Item identification</h3>
                                    <p>Start with the basic information that helps identify the item.</p>
                                </div>

                            </div>

                            <div class="form-grid">

                                <div class="field full">

                                    <label for="item_name">
                                        Item name <span class="required">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="item_name"
                                        name="item_name"
                                        maxlength="150"
                                        placeholder="e.g. Samsung Galaxy A54, black backpack"
                                        value="<?php echo reportEscape($itemName); ?>"
                                        required
                                    >

                                    <small>
                                        Use a clear name rather than a general word such as "phone" or "bag".
                                    </small>

                                </div>

                                <div class="field">

                                    <label for="category">
                                        Category <span class="required">*</span>
                                    </label>

                                    <select id="category" name="category" required>

                                        <option value="">Choose a category</option>

                                        <?php foreach ($categories as $option): ?>

                                            <option
                                                value="<?php echo reportEscape($option); ?>"
                                                <?php echo $category === $option ? "selected" : ""; ?>
                                            >
                                                <?php echo reportEscape($option); ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                                <div class="field">

                                    <label for="brand">
                                        Brand <span class="optional">(Optional)</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="brand"
                                        name="brand"
                                        maxlength="100"
                                        placeholder="e.g. Apple, Samsung, HP"
                                        value="<?php echo reportEscape($brand); ?>"
                                    >

                                </div>

                                <div class="field">

                                    <label for="color">
                                        Colour <span class="required">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="color"
                                        name="color"
                                        maxlength="50"
                                        placeholder="e.g. Navy blue, black, silver"
                                        value="<?php echo reportEscape($color); ?>"
                                        required
                                    >

                                </div>

                                <div class="field">

                                    <label for="location">
                                        <?php echo reportEscape($locationLabel); ?>
                                        <span class="required">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="location"
                                        name="location"
                                        maxlength="150"
                                        placeholder="e.g. Central library, Room 204"
                                        value="<?php echo reportEscape($location); ?>"
                                        required
                                    >

                                    <small>
                                        <?php echo reportEscape($locationHint); ?>
                                    </small>

                                </div>

                            </div>

                        </section>

                        <!-- SECTION 02: MAP LOCATION -->

                        <section class="form-section">

                            <div class="section-heading">

                                <div class="section-number">02</div>

                                <div>
                                    <h3>Choose location on map</h3>
                                    <p>
                                        Click the map to mark the exact place where the item was lost or found.
                                    </p>
                                </div>

                            </div>

                            <div
                                id="lostlink-map"
                                style="height:330px;width:100%;border-radius:12px;z-index:1;"
                            ></div>

                            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:13px;">

                                <button
                                    type="button"
                                    id="locateLostLink"
                                    class="submit-button"
                                    style="padding:10px 15px;"
                                >
                                    &#8982; Use my current location
                                </button>

                                <button
                                    type="button"
                                    id="clearMapLocation"
                                    style="padding:10px 15px;border:1px solid #E2E8E1;border-radius:9px;background:white;color:#174D38;cursor:pointer;font-size:11px;font-weight:700;"
                                >
                                    Clear pin
                                </button>

                            </div>

                            <p
                                id="mapCoordinates"
                                style="font-size:11px;color:#87948C;margin-top:10px;"
                            >
                                No map location selected yet. Click the map to place a pin.
                            </p>

                            <small style="display:block;margin-top:8px;color:#C45C4D;font-size:10px;">
                                Please select a pin on the map before submitting your report.
                            </small>

                            <input type="hidden" name="latitude" id="latitude">
                            <input type="hidden" name="longitude" id="longitude">

                        </section>

                        <!-- SECTION 03: DESCRIPTION -->

                        <section class="form-section">

                            <div class="section-heading">

                                <div class="section-number">03</div>

                                <div>
                                    <h3>Detailed description</h3>
                                    <p>Give the community enough information to recognise the item.</p>
                                </div>

                            </div>

                            <div class="form-grid">

                                <div class="field full">

                                    <label for="description">
                                        Item description <span class="required">*</span>
                                    </label>

                                    <textarea
                                        id="description"
                                        name="description"
                                        placeholder="<?php echo $isLost
                                            ? "Describe its appearance, size, condition, distinctive marks and accessories."
                                            : "Describe its appearance, condition, distinctive marks and where you discovered it. Avoid revealing every unique identifying detail publicly."; ?>"
                                        required
                                    ><?php echo reportEscape($description); ?></textarea>

                                    <small>
                                        <?php echo $isLost
                                            ? "Tip: Include the approximate date or time you last saw it."
                                            : "Tip: Keep one unique identifying detail private if possible."; ?>
                                    </small>

                                </div>

                            </div>

                        </section>

                        <!-- SECTION 04: IMAGE -->

                        <section class="form-section">

                            <div class="section-heading">

                                <div class="section-number">04</div>

                                <div>
                                    <h3>Item photograph</h3>
                                    <p>A clear photograph can make identification much easier.</p>
                                </div>

                            </div>

                            <div class="field">

                                <label>
                                    Upload an item image
                                    <span class="optional">(Optional)</span>
                                </label>

                                <label
                                    for="item_image"
                                    class="upload-zone"
                                    id="uploadZone"
                                >

                                    <div class="upload-icon">&#8679;</div>

                                    <strong>
                                        Click to browse or choose an image
                                    </strong>

                                    <span>
                                        JPG, PNG or WEBP &middot; Maximum 5 MB
                                    </span>

                                </label>

                                <input
                                    type="file"
                                    id="item_image"
                                    name="item_image"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                >

                                <div class="image-preview" id="imagePreview">

                                    <img
                                        src=""
                                        alt="Selected item preview"
                                        id="previewImage"
                                    >

                                    <div class="preview-details">
                                        <strong id="previewName"></strong>
                                        <span id="previewSize"></span>
                                    </div>

                                    <button
                                        type="button"
                                        class="remove-image"
                                        id="removeImage"
                                    >
                                        Remove
                                    </button>

                                </div>

                                <small>
                                    <?php echo $isLost
                                        ? "Upload a photograph that helps others recognise your missing item."
                                        : "Avoid showing personal documents, ID numbers or sensitive information."; ?>
                                </small>

                            </div>

                        </section>

                        <div class="form-actions">

                            <a href="dashboard.php" class="cancel-link">
                                Cancel and return to dashboard
                            </a>

                            <button type="submit" class="submit-button">
                                <?php echo reportEscape($submitLabel); ?>
                                &nbsp; &rarr;
                            </button>

                        </div>

                    </div>

                    <!-- RIGHT SIDEBAR -->

                    <aside class="form-sidebar">

                        <section class="side-card">

                            <h3>Report overview</h3>

                            <div class="summary-row">
                                <span>Report type</span>
                                <span><?php echo $isLost ? "Lost item" : "Found item"; ?></span>
                            </div>

                            <div class="summary-row">
                                <span>Item name</span>
                                <span id="summaryName">Not added yet</span>
                            </div>

                            <div class="summary-row">
                                <span>Category</span>
                                <span id="summaryCategory">Not selected</span>
                            </div>

                            <div class="summary-row">
                                <span>Colour</span>
                                <span id="summaryColor">Not added</span>
                            </div>

                            <div class="summary-row">
                                <span>Location</span>
                                <span id="summaryLocation">Not added</span>
                            </div>

                            <div class="summary-status">
                                &#9679; Ready to complete
                            </div>

                        </section>

                        <section class="side-card">

                            <h3>Make your report better</h3>

                            <div class="tips-list">

                                <div class="tip">
                                    <span class="tip-icon">&#10022;</span>
                                    <p>
                                        <strong>Be specific</strong>
                                        Mention the model, size, colour or other recognisable details.
                                    </p>
                                </div>

                                <div class="tip">
                                    <span class="tip-icon">&#8982;</span>
                                    <p>
                                        <strong>Give a precise location</strong>
                                        A building, floor, room or nearby landmark is useful.
                                    </p>
                                </div>

                                <div class="tip">
                                    <span class="tip-icon">&#9639;</span>
                                    <p>
                                        <strong>Add a clear photograph</strong>
                                        Choose a well-lit image that shows the item clearly.
                                    </p>
                                </div>

                                <div class="tip">
                                    <span class="tip-icon">&#10003;</span>
                                    <p>
                                        <strong>Check your details</strong>
                                        Make sure your description and location are accurate.
                                    </p>
                                </div>

                            </div>

                        </section>

                        <div class="privacy-card">
                            <strong>&#9671; A quick privacy reminder</strong>
                            <p>
                                Do not publish passwords, private contact details,
                                ID numbers or other sensitive personal information.
                            </p>
                        </div>

                    </aside>

                </div>
            </form>

        <?php endif; ?>

    </div>

</main>
</div>

<!-- LEAFLET MAP LIBRARY -->

<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
/>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

// MOBILE MENU

const menuButton = document.getElementById("menuButton");
const sidebar = document.getElementById("sidebar");
const overlay = document.getElementById("sidebarOverlay");

if (menuButton && sidebar && overlay) {

    menuButton.addEventListener("click", function () {
        sidebar.classList.toggle("open");
        overlay.classList.toggle("show");
    });

    overlay.addEventListener("click", function () {
        sidebar.classList.remove("open");
        overlay.classList.remove("show");
    });

}


// FORM ELEMENTS

const itemNameInput = document.getElementById("item_name");
const categoryInput = document.getElementById("category");
const colorInput = document.getElementById("color");
const locationInput = document.getElementById("location");
const descriptionInput = document.getElementById("description");


// LIVE REPORT SUMMARY

function updateSummary() {

    const name = document.getElementById("summaryName");
    const category = document.getElementById("summaryCategory");
    const color = document.getElementById("summaryColor");
    const location = document.getElementById("summaryLocation");

    if (!name) return;

    name.textContent = itemNameInput.value.trim() || "Not added yet";
    category.textContent = categoryInput.value || "Not selected";
    color.textContent = colorInput.value.trim() || "Not added";
    location.textContent = locationInput.value.trim() || "Not added";

}

[itemNameInput, categoryInput, colorInput, locationInput].forEach(function (field) {

    if (field) {
        field.addEventListener("input", updateSummary);
        field.addEventListener("change", updateSummary);
    }

});


// PROGRESS TRACKER

function updateProgress() {

    const requiredFields = [
        itemNameInput,
        descriptionInput,
        categoryInput,
        colorInput,
        locationInput
    ];

    const completed = requiredFields.filter(function (field) {
        return field && field.value.trim() !== "";
    }).length;

    const percentage = Math.round(
        (completed / requiredFields.length) * 100
    );

    const fill = document.getElementById("progressFill");
    const text = document.getElementById("progressText");

    if (fill) fill.style.width = percentage + "%";
    if (text) text.textContent = percentage + "% completed";

}

document.querySelectorAll("#reportForm input, #reportForm textarea, #reportForm select")
    .forEach(function (field) {

        field.addEventListener("input", updateProgress);
        field.addEventListener("change", updateProgress);

    });

updateSummary();
updateProgress();


// IMAGE PREVIEW

const imageInput = document.getElementById("item_image");
const preview = document.getElementById("imagePreview");
const previewImage = document.getElementById("previewImage");
const previewName = document.getElementById("previewName");
const previewSize = document.getElementById("previewSize");
const removeImage = document.getElementById("removeImage");
const uploadZone = document.getElementById("uploadZone");

let previewUrl = null;

function showImagePreview(file) {

    if (!file) return;

    const allowedTypes = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    if (!allowedTypes.includes(file.type)) {

        alert("Please choose a JPG, PNG or WEBP image.");
        imageInput.value = "";
        return;

    }

    if (file.size > 5 * 1024 * 1024) {

        alert("Image size must be smaller than 5 MB.");
        imageInput.value = "";
        return;

    }

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
    }

    previewUrl = URL.createObjectURL(file);

    previewImage.src = previewUrl;
    previewName.textContent = file.name;

    previewSize.textContent =
        (file.size / (1024 * 1024)).toFixed(2) + " MB";

    preview.style.display = "flex";

}

if (imageInput) {

    imageInput.addEventListener("change", function () {
        showImagePreview(this.files[0]);
    });

}


if (removeImage) {

    removeImage.addEventListener("click", function () {

        imageInput.value = "";
        preview.style.display = "none";
        previewImage.src = "";

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

    });

}


// DRAG AND DROP IMAGE

if (uploadZone && imageInput) {

    ["dragenter", "dragover"].forEach(function (eventName) {

        uploadZone.addEventListener(eventName, function (event) {

            event.preventDefault();
            uploadZone.classList.add("dragover");

        });

    });


    ["dragleave", "drop"].forEach(function (eventName) {

        uploadZone.addEventListener(eventName, function (event) {

            event.preventDefault();
            uploadZone.classList.remove("dragover");

        });

    });


    uploadZone.addEventListener("drop", function (event) {

        const file = event.dataTransfer.files[0];

        if (!file) return;

        const transfer = new DataTransfer();

        transfer.items.add(file);
        imageInput.files = transfer.files;

        showImagePreview(file);

    });

}


// LEAFLET MAP PICKER

const mapElement = document.getElementById("lostlink-map");

if (mapElement && typeof L !== "undefined") {

    // Default map position: Sylhet

    const map = L.map("lostlink-map").setView(
        [24.8949, 91.8687],
        15
    );

    L.tileLayer(
        "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
        {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap contributors"
        }
    ).addTo(map);


    let marker = null;

    const latitudeInput = document.getElementById("latitude");
    const longitudeInput = document.getElementById("longitude");
    const coordinatesText = document.getElementById("mapCoordinates");


    function selectLocation(latitude, longitude) {

        latitudeInput.value = latitude;
        longitudeInput.value = longitude;

        if (marker) {

            marker.setLatLng([latitude, longitude]);

        } else {

            marker = L.marker([latitude, longitude]).addTo(map);

        }

        coordinatesText.textContent =
            "Selected location: " +
            latitude.toFixed(6) +
            ", " +
            longitude.toFixed(6);

    }


    // CLICK MAP TO SELECT LOCATION

    map.on("click", function (event) {

        selectLocation(
            event.latlng.lat,
            event.latlng.lng
        );

    });


    // USE CURRENT LOCATION

    const locateButton = document.getElementById("locateLostLink");

    if (locateButton) {

        locateButton.addEventListener("click", function () {

            if (!navigator.geolocation) {

                alert("Your browser does not support location services.");
                return;

            }

            locateButton.textContent = "Finding your location...";

            navigator.geolocation.getCurrentPosition(

                function (position) {

                    const latitude = position.coords.latitude;
                    const longitude = position.coords.longitude;

                    map.setView([latitude, longitude], 18);

                    selectLocation(latitude, longitude);

                    locateButton.innerHTML =
                        "&#8982; Use my current location";

                },

                function () {

                    alert(
                        "Could not access your location. " +
                        "Please allow location permission or select a pin manually."
                    );

                    locateButton.innerHTML =
                        "&#8982; Use my current location";

                },

                {
                    enableHighAccuracy: true,
                    timeout: 10000
                }

            );

        });

    }


    // CLEAR SELECTED PIN

    const clearButton = document.getElementById("clearMapLocation");

    if (clearButton) {

        clearButton.addEventListener("click", function () {

            if (marker) {

                map.removeLayer(marker);
                marker = null;

            }

            latitudeInput.value = "";
            longitudeInput.value = "";

            coordinatesText.textContent =
                "No map location selected yet. Click the map to place a pin.";

        });

    }


    // FIX MAP SIZING AFTER PAGE LOAD

    window.addEventListener("load", function () {

        map.invalidateSize();

    });

}


// PREVENT SUBMISSION WITHOUT MAP PIN

const reportForm = document.getElementById("reportForm");

if (reportForm) {

    reportForm.addEventListener("submit", function (event) {

        const latitude = document.getElementById("latitude").value;
        const longitude = document.getElementById("longitude").value;

        if (latitude === "" || longitude === "") {

            event.preventDefault();

            alert("Please select a pin on the map before submitting your report.");

            document.getElementById("lostlink-map").scrollIntoView({
                behavior: "smooth",
                block: "center"
            });

        }

    });

}

</script>

<?php include_once __DIR__ . '/../includes/ai_chat_widget.php'; ?>

</body>
</html>
