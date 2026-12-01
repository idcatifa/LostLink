
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Only logged-in students can browse found items
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "student"
) {
    header("Location: login.php");
    exit();
}

// Get search and category filters
$search = trim($_GET["search"] ?? "");
$category = trim($_GET["category"] ?? "");

$allowedCategories = [
    "Electronics",
    "Books and Notes",
    "Bags and Accessories",
    "Clothing",
    "Documents and ID Cards",
    "Keys",
    "Other"
];

// Ignore invalid categories
if (!in_array($category, $allowedCategories, true)) {
    $category = "";
}

// Fetch open found items
$sql = "SELECT
            items.item_id,
            items.item_name,
            items.description,
            items.category,
            items.brand,
            items.color,
            items.location,
            items.image_path,
            items.created_at,
            users.full_name
        FROM items
        INNER JOIN users ON items.user_id = users.user_id
        WHERE items.item_type = 'found'
        AND items.item_status = 'open'
        AND (
            ? = ''
            OR items.item_name LIKE ?
            OR items.description LIKE ?
            OR items.brand LIKE ?
            OR items.location LIKE ?
        )
        AND (? = '' OR items.category = ?)
        ORDER BY items.created_at DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error. Please try again later.");
}

$searchPattern = "%" . $search . "%";

$stmt->bind_param(
    "sssssss",
    $search,
    $searchPattern,
    $searchPattern,
    $searchPattern,
    $searchPattern,
    $category,
    $category
);

$stmt->execute();

$result = $stmt->get_result();

$totalItems = $result->num_rows;

function escapeFoundValue($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Browse Found Items | LostLink</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            background: var(--cream);
            min-height: 100vh;
        }

        .browse-navbar {
            background: white;
            padding: 18px 5%;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .browse-navbar a {
            text-decoration: none;
        }

        .browse-back {
            color: var(--primary);
            font-size: 14px;
            font-weight: 700;
        }

        .browse-container {
            max-width: 1200px;
            margin: 45px auto;
            padding: 0 25px;
        }

        .browse-heading {
            margin-bottom: 30px;
        }

        .browse-heading h1 {
            color: var(--primary);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 32px;
            margin: 12px 0;
        }

        .browse-heading p {
            color: var(--gray);
            font-size: 14px;
        }

        .search-box {
            background: white;
            padding: 22px;
            border: 1px solid var(--border);
            border-radius: 12px;
            display: flex;
            gap: 12px;
            margin-bottom: 30px;
        }

        .search-box input,
        .search-box select {
            flex: 1;
            min-width: 0;
            padding: 13px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            outline: none;
        }

        .search-box input:focus,
        .search-box select:focus {
            border-color: var(--primary);
        }

        .search-button {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0 24px;
            font-weight: 700;
            cursor: pointer;
        }

        .search-button:hover {
            background: var(--primary-dark);
        }

        .clear-button {
            display: flex;
            align-items: center;
            color: var(--gray);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .results-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .results-heading h2 {
            color: var(--dark);
            font-size: 19px;
        }

        .results-count {
            color: var(--gray);
            font-size: 13px;
        }

        .items-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }

        .found-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
            transition: 0.25s;
        }

        .found-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(23, 77, 56, 0.09);
        }

        .item-image {
            width: 100%;
            height: 210px;
            object-fit: cover;
            background: var(--primary-light);
            display: block;
        }

        .image-placeholder {
            height: 210px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: var(--primary-light);
            color: var(--primary);
            font-size: 45px;
        }

        .found-card-content {
            padding: 20px;
        }

        .item-category {
            display: inline-block;
            background: var(--primary-light);
            color: var(--primary);
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .found-card h3 {
            color: var(--dark);
            font-size: 17px;
            margin-bottom: 9px;
        }

        .item-description {
            color: var(--gray);
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 15px;
            overflow-wrap: anywhere;
        }

        .item-info {
            border-top: 1px solid var(--border);
            padding-top: 13px;
            color: var(--gray);
            font-size: 12px;
            line-height: 1.9;
        }

        .item-info strong {
            color: var(--dark);
        }

        .view-details-link {
            display: inline-block;
            margin-top: 16px;
            color: var(--primary);
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: 0.2s;
        }

        .view-details-link:hover {
            color: var(--gold);
        }

        .empty-state {
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 55px 20px;
            text-align: center;
            grid-column: 1 / -1;
        }

        .empty-state h3 {
            color: var(--primary);
            margin-bottom: 10px;
        }

        .empty-state p {
            color: var(--gray);
            font-size: 14px;
        }

        .browse-footer {
            text-align: center;
            padding: 30px;
            color: var(--gray);
            font-size: 12px;
        }

        @media (max-width: 850px) {
            .items-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .items-grid {
                grid-template-columns: 1fr;
            }

            .search-box {
                flex-direction: column;
            }

            .search-button {
                padding: 13px;
            }

            .browse-heading h1 {
                font-size: 26px;
            }

            .browse-container {
                margin-top: 30px;
                padding: 0 16px;
            }
        }
    </style>
</head>

<body>

<header class="browse-navbar">

    <a href="../index.php" class="logo">
        <span class="logo-icon">L</span>
        Lost<span class="logo-highlight">Link</span>
    </a>

    <a href="dashboard.php" class="browse-back">
        ← Back to Dashboard
    </a>

</header>

<main>

    <section class="browse-container">

        <div class="browse-heading">

            <span class="section-tag">FOUND ITEMS</span>

            <h1>Browse Found Items</h1>

            <p>
                Someone may have found what you lost.
                Explore reported items and find yours.
            </p>

        </div>

        <!-- Search and category filters -->

        <form method="GET" action="browse_found.php" class="search-box">

            <input
                type="text"
                name="search"
                placeholder="Search item name, brand or location..."
                value="<?php echo escapeFoundValue($search); ?>"
            >

            <select name="category">

                <option value="">All Categories</option>

                <?php foreach ($allowedCategories as $option): ?>

                    <option
                        value="<?php echo escapeFoundValue($option); ?>"
                        <?php echo ($category === $option) ? "selected" : ""; ?>
                    >
                        <?php echo escapeFoundValue($option); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="search-button">
                Search
            </button>

            <a href="browse_found.php" class="clear-button">
                Clear
            </a>

        </form>

        <div class="results-heading">

            <h2>Recently Found Items</h2>

            <span class="results-count">
                <?php echo $totalItems; ?> item(s) found
            </span>

        </div>

        <div class="items-grid">

            <?php if ($totalItems > 0): ?>

                <?php while ($item = $result->fetch_assoc()): ?>

                    <article class="found-card">

                        <?php if (!empty($item["image_path"])): ?>

                            <img
                                src="../<?php echo escapeFoundValue($item["image_path"]); ?>"
                                alt="<?php echo escapeFoundValue($item["item_name"]); ?>"
                                class="item-image"
                            >

                        <?php else: ?>

                            <div class="image-placeholder">
                                📦
                            </div>

                        <?php endif; ?>

                        <div class="found-card-content">

                            <span class="item-category">
                                <?php echo escapeFoundValue($item["category"]); ?>
                            </span>

                            <h3>
                                <?php echo escapeFoundValue($item["item_name"]); ?>
                            </h3>

                            <p class="item-description">
                                <?php echo escapeFoundValue($item["description"]); ?>
                            </p>

                            <div class="item-info">

                                <div>
                                    <strong>Brand:</strong>
                                    <?php echo escapeFoundValue($item["brand"] ?: "Not specified"); ?>
                                </div>

                                <div>
                                    <strong>Colour:</strong>
                                    <?php echo escapeFoundValue($item["color"]); ?>
                                </div>

                                <div>
                                    <strong>Found at:</strong>
                                    <?php echo escapeFoundValue($item["location"]); ?>
                                </div>

                                <div>
                                    <strong>Reported by:</strong>
                                    <?php echo escapeFoundValue($item["full_name"]); ?>
                                </div>

                                <div>
                                    <strong>Date:</strong>
                                    <?php echo date("d M Y", strtotime($item["created_at"])); ?>
                                </div>

                            </div>

                            <a
                                href="item_details.php?id=<?php echo (int) $item["item_id"]; ?>"
                                class="view-details-link"
                            >
                                View Details →
                            </a>

                        </div>

                    </article>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty-state">

                    <h3>No Found Items Available</h3>

                    <p>
                        There are no matching open found item reports.
                        Try another search or category.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </section>

</main>

<footer class="browse-footer">
    &copy; <?php echo date("Y"); ?> LostLink | University Lost & Found
</footer>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
