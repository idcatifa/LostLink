
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Only logged-in students can view item details
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "student"
) {
    header("Location: login.php");
    exit();
}

// Get item ID
$itemId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$item = null;

if (!$itemId || $itemId <= 0) {
    http_response_code(404);
} else {

    // Fetch item details, including map coordinates
    $sql = "SELECT
                items.item_id,
                items.user_id,
                items.item_name,
                items.description,
                items.category,
                items.brand,
                items.color,
                items.location,
                items.latitude,
                items.longitude,
                items.image_path,
                items.created_at,
                items.item_type,
                users.full_name
            FROM items
            INNER JOIN users
                ON items.user_id = users.user_id
            WHERE items.item_id = ?
                AND items.item_type IN ('lost', 'found')
                AND items.item_status = 'open'
            LIMIT 1";

    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("i", $itemId);
        $stmt->execute();

        $result = $stmt->get_result();
        $item = $result->fetch_assoc();

        $stmt->close();
    }

    if (!$item) {
        http_response_code(404);
    }
}

// Escape output safely
function escapeValue($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

// Determine listing page
$listingPage = "browse_lost.php";
$listingName = "Lost Items";

if ($item && $item["item_type"] === "found") {
    $listingPage = "browse_found.php";
    $listingName = "Found Items";
}

// Check whether coordinates exist
$hasCoordinates = (
    $item &&
    $item["latitude"] !== null &&
    $item["longitude"] !== null &&
    $item["latitude"] !== "" &&
    $item["longitude"] !== ""
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo $item ? escapeValue($item["item_name"]) : "Item Not Found"; ?>
        | LostLink
    </title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <?php if ($hasCoordinates): ?>
        <link
            rel="stylesheet"
            href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        >
    <?php endif; ?>

    <style>
        body {
            background: var(--cream);
            min-height: 100vh;
        }

        .details-navbar {
            background: white;
            padding: 18px 5%;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .details-navbar a {
            text-decoration: none;
        }

        .details-back {
            color: var(--primary);
            font-size: 14px;
            font-weight: 700;
        }

        .details-container {
            max-width: 1000px;
            margin: 45px auto;
            padding: 0 25px;
        }

        .details-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            overflow: hidden;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        .details-image {
            width: 100%;
            height: 100%;
            min-height: 420px;
            object-fit: cover;
            background: var(--primary-light);
        }

        .details-placeholder {
            min-height: 420px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--primary-light);
            font-size: 75px;
        }

        .details-content {
            padding: 35px;
        }

        .details-category {
            display: inline-block;
            background: var(--primary-light);
            color: var(--primary);
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .details-content h1 {
            color: var(--primary);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 29px;
            margin-bottom: 15px;
            overflow-wrap: anywhere;
        }

        .details-description {
            color: var(--gray);
            font-size: 14px;
            line-height: 1.8;
            margin-bottom: 25px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .details-info {
            border-top: 1px solid var(--border);
            padding-top: 18px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
            font-size: 13px;
        }

        .info-label {
            color: var(--gray);
            font-weight: 600;
        }

        .info-value {
            color: var(--dark);
            font-weight: 600;
            text-align: right;
            overflow-wrap: anywhere;
        }

        .reported-heading {
            color: var(--primary);
            font-size: 16px;
            margin-top: 25px;
            margin-bottom: 10px;
        }

        .reported-info {
            background: var(--primary-light);
            padding: 15px;
            border-radius: 9px;
            color: var(--dark);
            font-size: 13px;
            line-height: 1.8;
        }

        .back-button {
            display: inline-block;
            margin-top: 25px;
            background: var(--primary);
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
        }

        .back-button:hover {
            background: var(--primary-dark);
        }

        .map-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 25px;
            margin-top: 25px;
        }

        .map-card h3 {
            color: var(--primary);
            margin-bottom: 15px;
        }

        #itemMap {
            width: 100%;
            height: 350px;
            border-radius: 10px;
            z-index: 1;
        }

        .no-map {
            background: var(--primary-light);
            padding: 15px;
            border-radius: 9px;
            color: var(--gray);
            font-size: 13px;
            margin-top: 20px;
        }

        .not-found {
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 60px 25px;
            text-align: center;
        }

        .not-found h1 {
            color: var(--primary);
            margin-bottom: 12px;
        }

        .not-found p {
            color: var(--gray);
            font-size: 14px;
        }

        .details-footer {
            text-align: center;
            padding: 30px;
            color: var(--gray);
            font-size: 12px;
        }

        @media (max-width: 700px) {
            .details-card {
                grid-template-columns: 1fr;
            }

            .details-image,
            .details-placeholder {
                min-height: 250px;
                max-height: 300px;
            }

            .details-content {
                padding: 23px;
            }

            .details-content h1 {
                font-size: 24px;
            }

            .details-container {
                margin-top: 25px;
                padding: 0 15px;
            }
        }
    </style>
</head>

<body>

<header class="details-navbar">
    <a href="../index.php" class="logo">
        <span class="logo-icon">L</span>
        Lost<span class="logo-highlight">Link</span>
    </a>

    <a href="<?php echo escapeValue($listingPage); ?>" class="details-back">
        ← Browse Items
    </a>
</header>

<main class="details-container">

    <?php if ($item): ?>

        <article class="details-card">

            <div>
                <?php if (!empty($item["image_path"])): ?>
                    <img
                        src="../<?php echo escapeValue($item["image_path"]); ?>"
                        alt="<?php echo escapeValue($item["item_name"]); ?>"
                        class="details-image"
                    >
                <?php else: ?>
                    <div class="details-placeholder">
                        🔍
                    </div>
                <?php endif; ?>
            </div>

            <div class="details-content">

                <span class="details-category">
                    <?php echo escapeValue($item["category"]); ?>
                </span>

                <h1>
                    <?php echo escapeValue($item["item_name"]); ?>
                </h1>

                <p class="details-description">
                    <?php echo escapeValue($item["description"]); ?>
                </p>

                <div class="details-info">

                    <div class="info-row">
                        <span class="info-label">Brand</span>
                        <span class="info-value">
                            <?php echo escapeValue($item["brand"] ?: "Not specified"); ?>
                        </span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Colour</span>
                        <span class="info-value">
                            <?php echo escapeValue($item["color"] ?: "Not specified"); ?>
                        </span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">
                            <?php
                            echo $item["item_type"] === "found"
                                ? "Found at"
                                : "Last seen at";
                            ?>
                        </span>

                        <span class="info-value">
                            <?php echo escapeValue($item["location"]); ?>
                        </span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Date reported</span>
                        <span class="info-value">
                            <?php echo date("d M Y", strtotime($item["created_at"])); ?>
                        </span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Report type</span>
                        <span class="info-value">
                            <?php echo ucfirst(escapeValue($item["item_type"])); ?>
                        </span>
                    </div>

                </div>
<?php if ((int)$item["user_id"] !== (int)$_SESSION["user_id"]): ?>

    <?php if ($item["item_type"] === "lost"): ?>

        <a href="found_this_item.php?id=<?php echo (int)$item["item_id"]; ?>"
           class="back-button">
            I Found This Item
        </a>

    <?php elseif ($item["item_type"] === "found"): ?>

        <a href="claim_item.php?id=<?php echo (int)$item["item_id"]; ?>"
           class="back-button">
            Claim This Item
        </a>

    <?php endif; ?>

<?php endif; ?>
                <h3 class="reported-heading">Report Information</h3>

                <div class="reported-info">
                    <strong>Reported by:</strong>
                    <?php echo escapeValue($item["full_name"]); ?>

                    <br>

                    <strong>Report ID:</strong>
                    #<?php echo (int) $item["item_id"]; ?>
                </div>

                <a href="<?php echo escapeValue($listingPage); ?>" class="back-button">
                    ← Back to <?php echo escapeValue($listingName); ?>
                </a>

            </div>
        </article>

        <?php if ($hasCoordinates): ?>

            <section class="map-card">
                <h3>📍 Exact Item Location</h3>
                <div id="itemMap"></div>
            </section>

        <?php else: ?>

            <div class="no-map">
                📍 No exact map location was added to this report.
            </div>

        <?php endif; ?>

    <?php else: ?>

        <div class="not-found">
            <h1>Item Not Found</h1>

            <p>
                This item may have been removed or is no longer available.
            </p>

            <a href="browse_lost.php" class="back-button">
                Browse Lost Items
            </a>

            <a href="browse_found.php" class="back-button">
                Browse Found Items
            </a>
        </div>

    <?php endif; ?>

</main>

<footer class="details-footer">
    © <?php echo date("Y"); ?> LostLink | University Lost & Found
</footer>

<?php include_once __DIR__ . '/../includes/ai_chat_widget.php'; ?>

<?php if ($hasCoordinates): ?>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        const latitude = <?php echo json_encode((float)$item["latitude"]); ?>;
        const longitude = <?php echo json_encode((float)$item["longitude"]); ?>;

        const itemMap = L.map('itemMap').setView(
            [latitude, longitude],
            17
        );

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(itemMap);

        L.marker([latitude, longitude])
            .addTo(itemMap)
            .bindPopup('Reported item location')
            .openPopup();
    </script>

<?php endif; ?>

</body>
</html>

<?php
$conn->close();
?>
