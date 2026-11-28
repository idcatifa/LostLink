
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Only logged-in students can report found items
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "student"
) {
    header("Location: login.php");
    exit();
}

$error = "";

$itemName = "";
$description = "";
$category = "";
$brand = "";
$color = "";
$location = "";

// Create CSRF token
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

        $itemName = trim($_POST["item_name"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $category = trim($_POST["category"] ?? "");
        $brand = trim($_POST["brand"] ?? "");
        $color = trim($_POST["color"] ?? "");
        $location = trim($_POST["location"] ?? "");

        $userId = (int) $_SESSION["user_id"];

        if (
            $itemName === "" ||
            $description === "" ||
            $category === "" ||
            $color === "" ||
            $location === ""
        ) {
            $error = "Please fill in all required fields.";

        } elseif (
            strlen($itemName) > 150 ||
            strlen($category) > 100 ||
            strlen($brand) > 100 ||
            strlen($color) > 50 ||
            strlen($location) > 150
        ) {
            $error = "One or more fields exceed the allowed length.";

        } else {

            $imagePath = null;
            $uploadedFile = null;

            // Handle optional image upload
            if (
                isset($_FILES["item_image"]) &&
                $_FILES["item_image"]["error"] !== UPLOAD_ERR_NO_FILE
            ) {
                $file = $_FILES["item_image"];

                if ($file["error"] !== UPLOAD_ERR_OK) {
                    $error = "Image upload failed. Please try again.";

                } elseif ($file["size"] > 5 * 1024 * 1024) {
                    $error = "Image size must be less than 5 MB.";

                } else {

                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mimeType = $finfo->file($file["tmp_name"]);

                    $allowedTypes = [
                        "image/jpeg" => "jpg",
                        "image/png" => "png",
                        "image/webp" => "webp"
                    ];

                    if (!isset($allowedTypes[$mimeType])) {
                        $error = "Only JPG, PNG and WEBP images are allowed.";

                    } else {

                        $uploadDirectory = __DIR__ . "/../uploads/";

                        if (
                            !is_dir($uploadDirectory) &&
                            !mkdir($uploadDirectory, 0755, true)
                        ) {
                            $error = "Could not create the upload folder.";

                        } else {

                            $fileName = bin2hex(random_bytes(16))
                                . "." . $allowedTypes[$mimeType];

                            $uploadedFile = $uploadDirectory . $fileName;

                            if (
                                move_uploaded_file(
                                    $file["tmp_name"],
                                    $uploadedFile
                                )
                            ) {
                                $imagePath = "uploads/" . $fileName;

                            } else {
                                $error = "Could not save the uploaded image.";
                                $uploadedFile = null;
                            }
                        }
                    }
                }
            }

            // Save report if validation succeeded
            if ($error === "") {

                $sql = "INSERT INTO items
                    (user_id, item_name, description, category,
                     brand, color, location, item_type, image_path)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'found', ?)";

                $stmt = $conn->prepare($sql);

                if ($stmt) {

                    $stmt->bind_param(
                        "isssssss",
                        $userId,
                        $itemName,
                        $description,
                        $category,
                        $brand,
                        $color,
                        $location,
                        $imagePath
                    );

                    if ($stmt->execute()) {

                        $stmt->close();

                        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                        header("Location: report_found.php?success=1");
                        exit();

                    } else {

                        if ($uploadedFile && file_exists($uploadedFile)) {
                            unlink($uploadedFile);
                        }

                        $error = "Could not submit your report. Please try again.";
                        $stmt->close();
                    }

                } else {

                    if ($uploadedFile && file_exists($uploadedFile)) {
                        unlink($uploadedFile);
                    }

                    $error = "Database error. Please try again later.";
                }
            }
        }
    }
}

$success = isset($_GET["success"]) && $_GET["success"] === "1";

function escapeValue($value) {
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Report Found Item | LostLink</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            min-height: 100vh;
            background: var(--cream);
        }

        .report-navbar {
            background: white;
            border-bottom: 1px solid var(--border);
            padding: 20px 5%;
        }

        .report-wrapper {
            max-width: 750px;
            margin: 45px auto;
            padding: 0 20px;
        }

        .report-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 38px;
            box-shadow: 0 12px 35px rgba(23, 77, 56, 0.07);
        }

        .report-card h1 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--primary);
            font-size: 28px;
            margin-bottom: 8px;
        }

        .report-subtitle {
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 28px;
        }

        .report-form .form-group {
            margin-bottom: 19px;
        }

        .report-form label {
            display: block;
            color: var(--dark);
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .report-form input,
        .report-form textarea,
        .report-form select {
            width: 100%;
            padding: 13px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            background: white;
        }

        .report-form input:focus,
        .report-form textarea:focus,
        .report-form select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(23, 77, 56, 0.08);
        }

        .report-form textarea {
            min-height: 115px;
            resize: vertical;
        }

        .report-form small {
            display: block;
            color: var(--gray);
            font-size: 12px;
            margin-top: 6px;
        }

        .report-submit {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            background: var(--primary);
            color: white;
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
        }

        .report-submit:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .report-error,
        .report-success {
            padding: 13px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .report-error {
            background: #FDECEC;
            color: #A83232;
        }

        .report-success {
            background: #E6F3E9;
            color: #176B3A;
        }

        .report-back {
            display: inline-block;
            margin-top: 20px;
            color: var(--primary);
            font-size: 13px;
            font-weight: 700;
        }

        @media (max-width: 500px) {
            .report-card {
                padding: 25px 20px;
            }
        }
    </style>
</head>

<body>

<header class="report-navbar">

    <a href="../index.php" class="logo">
        <span class="logo-icon">L</span>
        Lost<span class="logo-highlight">Link</span>
    </a>

</header>

<main class="report-wrapper">

    <section class="report-card">

        <span class="section-tag">FOUND SOMETHING?</span>

        <h1>Report a Found Item</h1>

        <p class="report-subtitle">
            Found something that belongs to another student?
            Share its details so the rightful owner can find it.
        </p>

        <?php if ($success): ?>

            <div class="report-success">
                Your found item report was submitted successfully!
            </div>

            <a href="dashboard.php" class="report-submit"
               style="display:block;text-align:center;text-decoration:none;">
                Return to Dashboard
            </a>

        <?php else: ?>

            <?php if ($error !== ""): ?>
                <div class="report-error">
                    <?php echo escapeValue($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST"
                  action=""
                  enctype="multipart/form-data"
                  class="report-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo escapeValue($_SESSION["csrf_token"]); ?>"
                >

                <div class="form-group">
                    <label for="item_name">Item Name *</label>
                    <input
                        type="text"
                        id="item_name"
                        name="item_name"
                        maxlength="150"
                        placeholder="Example: Samsung mobile phone"
                        value="<?php echo escapeValue($itemName); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea
                        id="description"
                        name="description"
                        placeholder="Describe the item, its appearance and where you found it..."
                        required
                    ><?php echo escapeValue($description); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="category">Category *</label>
                    <select id="category" name="category" required>
                        <option value="">Select a category</option>

                        <?php
                        $categories = [
                            "Electronics",
                            "Books and Notes",
                            "Bags and Accessories",
                            "Clothing",
                            "Documents and ID Cards",
                            "Keys",
                            "Other"
                        ];

                        foreach ($categories as $option):
                        ?>
                            <option
                                value="<?php echo escapeValue($option); ?>"
                                <?php echo ($category === $option) ? "selected" : ""; ?>
                            >
                                <?php echo escapeValue($option); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="brand">Brand (Optional)</label>
                    <input
                        type="text"
                        id="brand"
                        name="brand"
                        maxlength="100"
                        placeholder="Example: Samsung, Apple, HP"
                        value="<?php echo escapeValue($brand); ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="color">Colour *</label>
                    <input
                        type="text"
                        id="color"
                        name="color"
                        maxlength="50"
                        placeholder="Example: Black"
                        value="<?php echo escapeValue($color); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="location">Found Location *</label>
                    <input
                        type="text"
                        id="location"
                        name="location"
                        maxlength="150"
                        placeholder="Example: University Library"
                        value="<?php echo escapeValue($location); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="item_image">Item Image (Optional)</label>
                    <input
                        type="file"
                        id="item_image"
                        name="item_image"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    >
                    <small>JPG, PNG or WEBP. Maximum file size: 5 MB.</small>
                </div>

                <button type="submit" class="report-submit">
                    Submit Found Item Report
                </button>

            </form>

        <?php endif; ?>

        <a href="dashboard.php" class="report-back">
            ← Back to Dashboard
        </a>

    </section>

</main>

</body>
</html>
