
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

function escapeFoundValue($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// Student information
$studentName = escapeFoundValue($_SESSION["full_name"] ?? "Student");

// Search and category filters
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
    die("Unable to load found items. Please try again later.");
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
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Browse Found Items | LostLink</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <style>

        /* =====================================
           GLOBAL DESIGN
        ===================================== */

        :root {
            --forest: #174d38;
            --forest-dark: #103b2a;
            --forest-light: #e9f1eb;
            --sage: #dce9dc;
            --cream: #f7f7f1;
            --gold: #d6ad59;
            --ink: #263a30;
            --muted: #87948c;
            --border: #e8ece7;
            --white: #ffffff;
            --shadow: 0 12px 35px rgba(23, 77, 56, 0.07);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--cream);
            color: var(--ink);
            font-family: 'DM Sans', sans-serif;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        button,
        input,
        select {
            font: inherit;
        }


        /* =====================================
           MAIN LAYOUT
        ===================================== */

        .app-layout {
            display: flex;
            min-height: 100vh;
        }


        /* =====================================
           SIDEBAR - MATCHES DASHBOARD
        ===================================== */

        .sidebar {
            width: 255px;
            flex-shrink: 0;
            background: var(--forest-dark);
            color: white;
            padding: 27px 19px;
            display: flex;
            flex-direction: column;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 5px 9px;
            margin-bottom: 42px;
        }

        .brand-icon {
            width: 39px;
            height: 39px;
            background: white;
            color: var(--forest);
            border-radius: 12px;
            display: grid;
            place-items: center;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 21px;
            font-weight: 800;
            flex-shrink: 0;
        }

        .brand-name {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 21px;
            font-weight: 800;
            color: white;
        }

        .brand-name span {
            color: var(--gold);
        }

        .nav-label {
            color: #91ad9b;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.7px;
            margin: 0 10px 13px;
        }

        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 13px 12px;
            border-radius: 9px;
            color: #d4e1d8;
            font-size: 13px;
            transition: 0.2s;
        }

        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: #286247;
            color: white;
        }

        .nav-icon {
            width: 22px;
            text-align: center;
            font-size: 17px;
            flex-shrink: 0;
        }

        .sidebar-divider {
            border: none;
            border-top: 1px solid rgba(255,255,255,0.12);
            margin: 25px 5px;
        }

        .sidebar-bottom {
    margin-top: 35px;
    padding-top: 15px;
}

        .sidebar-bottom a {
            display: block;
            color: #f0d59b;
            padding: 13px 12px;
            font-size: 13px;
        }


        /* =====================================
           MAIN CONTENT
        ===================================== */

        .main {
            flex: 1;
            min-width: 0;
            padding: 0 38px 30px;
        }


        /* =====================================
           TOPBAR
        ===================================== */

        .topbar {
            min-height: 82px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 30px;
        }

        .topbar-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 19px;
            font-weight: 700;
            color: var(--forest);
        }

        .topbar-subtitle {
            font-size: 11px;
            color: var(--muted);
            margin-top: 4px;
        }

        .topbar-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 10px;
            border-radius: 10px;
            transition: 0.2s;
        }

        .topbar-profile:hover {
            background: var(--forest-light);
        }

        .avatar {
            width: 39px;
            height: 39px;
            background: var(--sage);
            color: var(--forest);
            display: grid;
            place-items: center;
            border-radius: 50%;
            font-weight: 800;
            flex-shrink: 0;
        }

        .profile-info strong {
            display: block;
            font-size: 12px;
        }

        .profile-info small {
            display: block;
            color: var(--muted);
            font-size: 10px;
            margin-top: 3px;
        }


        /* =====================================
           PAGE CONTENT
        ===================================== */

        .page-container {
            width: 100%;
            padding: 0 0 30px;
        }


        /* =====================================
           HERO
        ===================================== */

        .hero {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 90% 15%, rgba(214,173,89,0.2), transparent 27%),
                linear-gradient(115deg, #103b2a, #28694a);
            color: white;
            border-radius: 18px;
            padding: 38px 42px;
            margin-bottom: 30px;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 650px;
        }

        .hero-label {
            color: #e8c77d;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .hero h1 {
            margin: 13px 0 10px;
            color: white;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: clamp(27px, 4vw, 38px);
            letter-spacing: -1px;
        }

        .hero p {
            max-width: 580px;
            color: #dce9df;
            font-size: 13px;
            line-height: 1.8;
            margin: 0;
        }

        .hero-decoration {
            position: absolute;
            right: 55px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 145px;
            line-height: 1;
            font-weight: 800;
            color: rgba(255,255,255,0.07);
            pointer-events: none;
        }


        /* =====================================
           SEARCH PANEL
        ===================================== */

        .search-panel {
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 22px;
            box-shadow: 0 5px 20px rgba(23,77,56,0.025);
            margin-bottom: 34px;
        }

        .search-panel-heading {
            margin-bottom: 16px;
        }

        .search-panel-heading h2 {
            margin: 0;
            color: var(--forest);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 15px;
        }

        .search-panel-heading p {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: 11px;
        }

        .search-form {
            display: grid;
            grid-template-columns: minmax(180px, 1fr) 230px auto auto;
            gap: 11px;
        }

        .field {
            min-width: 0;
            width: 100%;
            padding: 13px 14px;
            border: 1px solid var(--border);
            border-radius: 9px;
            outline: none;
            background: #fcfdfb;
            color: var(--ink);
            font-size: 12px;
            transition: 0.2s;
        }

        .field:focus {
            border-color: var(--forest);
            box-shadow: 0 0 0 3px rgba(23,77,56,0.08);
        }

        .search-button {
            padding: 0 22px;
            border: none;
            border-radius: 9px;
            background: var(--forest);
            color: white;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }

        .search-button:hover {
            background: var(--forest-dark);
            transform: translateY(-1px);
        }

        .clear-button {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 12px;
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
        }

        .clear-button:hover {
            color: var(--forest);
        }


        /* =====================================
           RESULTS HEADING
        ===================================== */

        .results-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 19px;
        }

        .results-heading h2 {
            margin: 0;
            color: var(--forest);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 19px;
        }

        .results-heading p {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 11px;
        }

        .results-count {
            background: var(--forest-light);
            color: var(--forest);
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }


        /* =====================================
           ITEM CARDS
        ===================================== */

        .items-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 22px;
        }

        .item-card {
            min-width: 0;
            overflow: hidden;
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            transition: transform 0.25s, box-shadow 0.25s, border-color 0.25s;
        }

        .item-card:hover {
            transform: translateY(-5px);
            border-color: #c9d9cb;
            box-shadow: var(--shadow);
        }

        .image-wrap {
            height: 215px;
            position: relative;
            overflow: hidden;
            background: #e9f1eb;
        }

        .item-image {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s;
        }

        .item-card:hover .item-image {
            transform: scale(1.045);
        }

        .image-placeholder {
            height: 100%;
            display: grid;
            place-items: center;
            color: var(--forest);
            font-size: 48px;
            background:
                radial-gradient(circle at 50% 40%, #ffffff, #e9f1eb);
        }

        .image-label {
            position: absolute;
            top: 13px;
            left: 13px;
            padding: 7px 11px;
            border-radius: 20px;
            background: rgba(255,255,255,0.94);
            color: var(--forest);
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .item-content {
            padding: 19px;
        }

        .item-category {
            display: inline-block;
            max-width: 100%;
            padding: 6px 10px;
            border-radius: 6px;
            background: var(--forest-light);
            color: var(--forest);
            font-size: 9px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .item-title {
            margin: 12px 0 8px;
            color: var(--ink);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 16px;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .item-description {
            min-height: 54px;
            margin: 0 0 16px;
            color: #78857c;
            font-size: 11px;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .item-details {
            border-top: 1px solid #edf0ec;
            padding-top: 13px;
            display: grid;
            gap: 9px;
        }

        .detail-row {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            color: #7c8980;
            font-size: 10px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .detail-icon {
            width: 15px;
            flex-shrink: 0;
            color: #b18a3e;
            text-align: center;
        }

        .detail-row strong {
            color: #45564a;
            font-weight: 700;
        }

        .card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            border-top: 1px solid #edf0ec;
            margin-top: 15px;
            padding-top: 14px;
        }

        .reported-date {
            color: var(--muted);
            font-size: 9px;
        }

        .view-link {
            color: var(--forest);
            font-size: 11px;
            font-weight: 800;
            transition: 0.2s;
        }

        .view-link:hover {
            color: #b18a3e;
        }


        /* =====================================
           EMPTY STATE
        ===================================== */

        .empty-state {
            grid-column: 1 / -1;
            padding: 65px 20px;
            border: 1px dashed #cbd8cc;
            border-radius: 15px;
            background: rgba(255,255,255,0.8);
            text-align: center;
        }

        .empty-icon {
            width: 65px;
            height: 65px;
            margin: 0 auto 18px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: var(--forest-light);
            color: var(--forest);
            font-size: 28px;
        }

        .empty-state h3 {
            margin: 0 0 8px;
            color: var(--forest);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 18px;
        }

        .empty-state p {
            margin: 0 auto;
            max-width: 400px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
        }

        .empty-action {
            display: inline-block;
            margin-top: 19px;
            padding: 11px 17px;
            border-radius: 8px;
            background: var(--forest);
            color: white;
            font-size: 11px;
            font-weight: 700;
        }


        /* =====================================
           FOOTER
        ===================================== */

        .footer {
            padding: 28px 15px 5px;
            color: #9aa69d;
            text-align: center;
            font-size: 10px;
        }


        /* =====================================
           RESPONSIVE TABLET
        ===================================== */

        @media (max-width: 1150px) {

            .main {
                padding-left: 25px;
                padding-right: 25px;
            }

            .items-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .search-form {
                grid-template-columns: 1fr 1fr;
            }

            .search-button,
            .clear-button {
                min-height: 43px;
            }

        }


        /* =====================================
           RESPONSIVE MOBILE
        ===================================== */

        @media (max-width: 850px) {

            .app-layout {
                display: block;
            }

            .sidebar {
                width: 100%;
                padding: 15px 18px;
            }

            .brand {
                margin-bottom: 17px;
            }

            .nav-label,
            .sidebar-divider,
            .sidebar-bottom {
                display: none;
            }

            .sidebar-nav {
                flex-direction: row;
                flex-wrap: wrap;
            }

            .sidebar-nav a {
                padding: 9px;
                font-size: 11px;
            }

            .main {
                padding: 0 20px 25px;
            }

        }


        @media (max-width: 650px) {

            .topbar {
                align-items: flex-start;
                flex-direction: column;
                padding: 20px 0;
            }

            .profile-info {
                display: none;
            }

            .hero {
                padding: 28px 23px;
                border-radius: 13px;
            }

            .hero-decoration {
                right: 10px;
                font-size: 95px;
            }

            .hero h1 {
                font-size: 27px;
            }

            .search-panel {
                padding: 17px;
            }

            .search-form {
                grid-template-columns: 1fr;
            }

            .search-button {
                min-height: 45px;
            }

            .clear-button {
                min-height: 30px;
            }

            .items-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .image-wrap {
                height: 225px;
            }

            .results-heading h2 {
                font-size: 16px;
            }

        }

    </style>

</head>

<body>

<div class="app-layout">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <a href="../index.php" class="brand">

            <div class="brand-icon">L</div>

            <div class="brand-name">
                Lost<span>Link</span>
            </div>

        </a>

        <p class="nav-label">WORKSPACE</p>

        <nav class="sidebar-nav">

            <a href="dashboard.php">
                <span class="nav-icon">▦</span>
                Dashboard
            </a>

            <a href="browse_lost.php">
                <span class="nav-icon">⌕</span>
                Browse Lost
            </a>

            <a href="browse_found.php" class="active">
                <span class="nav-icon">◈</span>
                Browse Found
            </a>

            <a href="report_lost.php">
                <span class="nav-icon">＋</span>
                Report Lost
            </a>

            <a href="report_found.php">
                <span class="nav-icon">＋</span>
                Report Found
            </a>

            <a href="dashboard.php#my-reports">
                <span class="nav-icon">▤</span>
                My Reports
            </a>

            <a href="manage_claims.php">
                <span class="nav-icon">✓</span>
                My Item Claims
            </a>

        </nav>

        <hr class="sidebar-divider">

        <p class="nav-label">ACCOUNT</p>

        <nav class="sidebar-nav">

            <a href="profile.php">
                <span class="nav-icon">◎</span>
                My Profile
            </a>

            <a href="../index.php">
                <span class="nav-icon">⌂</span>
                Visit Homepage
            </a>

        </nav>

        <div class="sidebar-bottom">

            <a href="logout.php">↪ Sign Out</a>

        </div>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="main">

        <!-- TOPBAR -->

        <header class="topbar">

            <div>

                <div class="topbar-title">
                    Browse Found
                </div>

                <div class="topbar-subtitle">
                    Explore items found by your campus community
                </div>

            </div>

            <a href="profile.php" class="topbar-profile">

                <div class="avatar">
                    <?php
                    echo escapeFoundValue(
                        strtoupper(substr($_SESSION["full_name"] ?? "S", 0, 1))
                    );
                    ?>
                </div>

                <div class="profile-info">

                    <strong><?php echo $studentName; ?></strong>

                    <small>Student account · View profile ↗</small>

                </div>

            </a>

        </header>


        <div class="page-container">

            <!-- HERO -->

            <section class="hero">

                <div class="hero-content">

                    <span class="hero-label">FOUND SOMETHING?</span>

                    <h1>Give lost things a way home.</h1>

                    <p>
                        Browse items found and reported by your university community.
                        Your missing belongings might already be waiting to be claimed.
                    </p>

                </div>

                <div class="hero-decoration">L</div>

            </section>


            <!-- SEARCH PANEL -->

            <section class="search-panel">

                <div class="search-panel-heading">

                    <h2>Find a found item</h2>

                    <p>
                        Search by item name, description, brand, location or category.
                    </p>

                </div>

                <form method="GET" action="browse_found.php" class="search-form">

                    <input
                        class="field"
                        type="search"
                        name="search"
                        placeholder="Search items, brands or locations..."
                        value="<?php echo escapeFoundValue($search); ?>"
                    >

                    <select class="field" name="category">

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
                        Search Items
                    </button>

                    <a href="browse_found.php" class="clear-button">
                        Clear filters
                    </a>

                </form>

            </section>


            <!-- RESULTS -->

            <section>

                <div class="results-heading">

                    <div>

                        <h2>Recently Found Items</h2>

                        <p>
                            Explore belongings recently reported by students.
                        </p>

                    </div>

                    <span class="results-count">
                        <?php echo $totalItems; ?> result(s)
                    </span>

                </div>


                <div class="items-grid">

                    <?php if ($totalItems > 0): ?>

                        <?php while ($item = $result->fetch_assoc()): ?>

                            <article class="item-card">

                                <div class="image-wrap">

                                    <?php if (!empty($item["image_path"])): ?>

                                        <img
                                            src="../<?php echo escapeFoundValue($item["image_path"]); ?>"
                                            alt="<?php echo escapeFoundValue($item["item_name"]); ?>"
                                            class="item-image"
                                            loading="lazy"
                                        >

                                    <?php else: ?>

                                        <div class="image-placeholder">◈</div>

                                    <?php endif; ?>

                                    <span class="image-label">Found item</span>

                                </div>


                                <div class="item-content">

                                    <span class="item-category">
                                        <?php echo escapeFoundValue($item["category"]); ?>
                                    </span>

                                    <h3 class="item-title">
                                        <?php echo escapeFoundValue($item["item_name"]); ?>
                                    </h3>

                                    <p class="item-description">

                                        <?php

                                        $description = $item["description"] ?? "";

                                        echo escapeFoundValue(
                                            strlen($description) > 125
                                                ? substr($description, 0, 125) . "..."
                                                : $description
                                        );

                                        ?>

                                    </p>


                                    <div class="item-details">

                                        <div class="detail-row">

                                            <span class="detail-icon">◇</span>

                                            <span>
                                                <strong>Brand:</strong>
                                                <?php echo escapeFoundValue($item["brand"] ?: "Not specified"); ?>
                                            </span>

                                        </div>


                                        <div class="detail-row">

                                            <span class="detail-icon">◉</span>

                                            <span>
                                                <strong>Colour:</strong>
                                                <?php echo escapeFoundValue($item["color"] ?: "Not specified"); ?>
                                            </span>

                                        </div>


                                        <div class="detail-row">

                                            <span class="detail-icon">⌖</span>

                                            <span>
                                                <strong>Found at:</strong>
                                                <?php echo escapeFoundValue($item["location"]); ?>
                                            </span>

                                        </div>


                                        <div class="detail-row">

                                            <span class="detail-icon">♙</span>

                                            <span>
                                                <strong>Reported by:</strong>
                                                <?php echo escapeFoundValue($item["full_name"]); ?>
                                            </span>

                                        </div>

                                    </div>


                                    <div class="card-footer">

                                        <span class="reported-date">
                                            Reported
                                            <?php echo date("d M Y", strtotime($item["created_at"])); ?>
                                        </span>

                                        <a
                                            href="item_details.php?id=<?php echo (int)$item["item_id"]; ?>"
                                            class="view-link"
                                        >
                                            View Details →
                                        </a>

                                    </div>

                                </div>

                            </article>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <div class="empty-state">

                            <div class="empty-icon">◈</div>

                            <h3>No matching found items</h3>

                            <p>
                                We couldn't find any open found item reports matching
                                your search. Try a different keyword or select
                                another category.
                            </p>

                            <a href="browse_found.php" class="empty-action">
                                Clear Search
                            </a>

                        </div>

                    <?php endif; ?>

                </div>

            </section>


            <!-- FOOTER -->

            <footer class="footer">

                © <?php echo date("Y"); ?> LostLink
                · University Lost & Found Platform

            </footer>

        </div>

    </main>

</div>

<?php include_once __DIR__ . '/../includes/ai_chat_widget.php'; ?>

</body>
</html>

<?php

$stmt->close();
$conn->close();

?>
