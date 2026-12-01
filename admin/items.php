
<?php
session_start();
require_once "../config/database.php";

// Admin access protection
if (!isset($_SESSION["user_id"])) {
    header("Location: ../student/login.php");
    exit();
}

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../student/dashboard.php");
    exit();
}

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];
$message = "";
$error = "";

// Read allowed item status values directly from MySQL
$statusValues = [];

$statusResult = $conn->query("SHOW COLUMNS FROM items LIKE 'item_status'");

if ($statusResult && $statusRow = $statusResult->fetch_assoc()) {
    if (preg_match_all("/'((?:\\\\'|[^'])*)'/", $statusRow["Type"], $matches)) {
        $statusValues = $matches[1];
    }
}

// Handle actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($csrfToken, $token)) {
        $error = "Security verification failed. Please refresh the page.";
    } else {

        $action = $_POST["action"] ?? "";

        // UPDATE ITEM
        if ($action === "update") {

            $itemId = filter_var($_POST["item_id"] ?? "", FILTER_VALIDATE_INT);
            $itemName = trim($_POST["item_name"] ?? "");
            $description = trim($_POST["description"] ?? "");
            $category = trim($_POST["category"] ?? "");
            $brand = trim($_POST["brand"] ?? "");
            $color = trim($_POST["color"] ?? "");
            $location = trim($_POST["location"] ?? "");
            $itemStatus = $_POST["item_status"] ?? "";

            if (!$itemId || $itemName === "" || $category === "" || $location === "") {
                $error = "Please complete all required fields.";
            } elseif (!in_array($itemStatus, $statusValues, true)) {
                $error = "Invalid item status selected.";
            } else {

                $stmt = $conn->prepare("
                    UPDATE items
                    SET item_name = ?,
                        description = ?,
                        category = ?,
                        brand = ?,
                        color = ?,
                        location = ?,
                        item_status = ?
                    WHERE item_id = ?
                ");

                if ($stmt) {
                    $stmt->bind_param(
                        "sssssssi",
                        $itemName,
                        $description,
                        $category,
                        $brand,
                        $color,
                        $location,
                        $itemStatus,
                        $itemId
                    );

                    if ($stmt->execute()) {
                        header("Location: items.php?updated=1");
                        exit();
                    } else {
                        $error = "Could not update item. Please try again.";
                    }

                    $stmt->close();
                } else {
                    $error = "Could not prepare the update.";
                }
            }
        }

        // DELETE ITEM
        elseif ($action === "delete") {

            $itemId = filter_var($_POST["item_id"] ?? "", FILTER_VALIDATE_INT);

            if (!$itemId) {
                $error = "Invalid item selected.";
            } else {

                $conn->begin_transaction();

                try {
                    $stmt = $conn->prepare(
                        "DELETE FROM claims WHERE item_id = ?"
                    );

                    if (!$stmt) {
                        throw new Exception("Could not prepare claim deletion.");
                    }

                    $stmt->bind_param("i", $itemId);
                    $stmt->execute();
                    $stmt->close();

                    $stmt = $conn->prepare(
                        "DELETE FROM items WHERE item_id = ?"
                    );

                    if (!$stmt) {
                        throw new Exception("Could not prepare item deletion.");
                    }

                    $stmt->bind_param("i", $itemId);
                    $stmt->execute();

                    if ($stmt->affected_rows === 0) {
                        throw new Exception("Item was not found.");
                    }

                    $stmt->close();

                    $conn->commit();

                    header("Location: items.php?deleted=1");
                    exit();

                } catch (Exception $ex) {
                    $conn->rollback();
                    $error = "Could not delete item: " . $ex->getMessage();
                }
            }
        }
    }
}

if (isset($_GET["updated"])) {
    $message = "Item details updated successfully.";
}

if (isset($_GET["deleted"])) {
    $message = "Item and its associated claims deleted successfully.";
}

// Search and filters
$search = trim($_GET["search"] ?? "");
$typeFilter = $_GET["type"] ?? "";

$allowedTypes = ["lost", "found"];

if (!in_array($typeFilter, $allowedTypes, true)) {
    $typeFilter = "";
}

$where = [];
$params = [];
$types = "";

if ($search !== "") {
    $where[] = "(
        i.item_name LIKE ?
        OR i.category LIKE ?
        OR i.location LIKE ?
        OR i.brand LIKE ?
        OR u.full_name LIKE ?
        OR u.email LIKE ?
    )";

    $searchTerm = "%" . $search . "%";

    for ($i = 0; $i < 6; $i++) {
        $params[] = $searchTerm;
        $types .= "s";
    }
}

if ($typeFilter !== "") {
    $where[] = "i.item_type = ?";
    $params[] = $typeFilter;
    $types .= "s";
}

$sql = "
    SELECT
        i.item_id,
        i.item_name,
        i.description,
        i.category,
        i.brand,
        i.color,
        i.location,
        i.item_type,
        i.item_status,
        i.image_path,
        i.created_at,
        u.full_name,
        u.email
    FROM items i
    LEFT JOIN users u ON i.user_id = u.user_id
";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY i.created_at DESC";

$stmt = $conn->prepare($sql);

if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $items = $stmt->get_result();
} else {
    $items = false;
    $error = "Could not load items.";
}

// Statistics
function countItems($conn, $condition = "") {
    $sql = "SELECT COUNT(*) AS total FROM items";

    if ($condition !== "") {
        $sql .= " WHERE " . $condition;
    }

    $result = $conn->query($sql);

    if (!$result) {
        return 0;
    }

    return (int)$result->fetch_assoc()["total"];
}

$totalItems = countItems($conn);
$totalLost = countItems($conn, "item_type = 'lost'");
$totalFound = countItems($conn, "item_type = 'found'");
$totalOpen = countItems($conn, "item_status = 'open'");

// Load selected item for editing
$editItem = null;
$editId = filter_var($_GET["edit"] ?? "", FILTER_VALIDATE_INT);

if ($editId) {
    $editStmt = $conn->prepare("
        SELECT * FROM items WHERE item_id = ?
    ");

    if ($editStmt) {
        $editStmt->bind_param("i", $editId);
        $editStmt->execute();
        $editItem = $editStmt->get_result()->fetch_assoc();
        $editStmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Item Management | LostLink Admin</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
:root {
    --green: #103A2B;
    --green-light: #174D38;
    --gold: #C6A45C;
    --cream: #F7F5EF;
    --white: #FFFFFF;
    --text: #24352D;
    --muted: #829087;
    --border: #E8EAE5;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--cream);
    color: var(--text);
}

.layout {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 245px;
    min-height: 100vh;
    background: var(--green);
    color: white;
    padding: 30px 20px;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
}

.brand {
    font-family: 'Playfair Display', serif;
    font-size: 29px;
    font-weight: 700;
}

.brand span {
    color: var(--gold);
}

.brand-subtitle {
    color: #AFC2B5;
    font-size: 10px;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin: 5px 0 42px;
}

.nav-heading {
    font-size: 10px;
    letter-spacing: 1.7px;
    color: #91A99A;
    margin: 0 0 14px 12px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 14px;
    margin-bottom: 7px;
    border-radius: 9px;
    text-decoration: none;
    color: #D3DFD7;
    font-size: 13px;
    transition: 0.2s;
}

.nav-link:hover,
.nav-link.active {
    background: #286047;
    color: white;
}

.nav-icon {
    width: 20px;
    text-align: center;
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 20px;
    border-top: 1px solid #365746;
}

.main {
    flex: 1;
    min-width: 0;
    padding: 35px 40px;
}

.breadcrumb {
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 9px;
}

.page-title {
    font-family: 'Playfair Display', serif;
    font-size: 32px;
    color: var(--green);
}

.page-subtitle {
    color: var(--muted);
    font-size: 13px;
    margin-top: 8px;
    margin-bottom: 28px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 28px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 21px;
}

.stat-label {
    font-size: 10px;
    font-weight: 700;
    color: var(--muted);
    margin-bottom: 13px;
    letter-spacing: 0.5px;
}

.stat-number {
    font-size: 29px;
    font-weight: 800;
    color: var(--green);
}

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 24px;
    margin-bottom: 24px;
}

.panel-title {
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    color: var(--green);
    margin-bottom: 19px;
}

.alert {
    padding: 13px 16px;
    border-radius: 9px;
    font-size: 12px;
    margin-bottom: 20px;
}

.success {
    background: #EAF3EC;
    color: #286047;
}

.error {
    background: #FBECEC;
    color: #A34A4A;
}

.search-form {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

input, select, textarea {
    font-family: inherit;
    font-size: 12px;
    padding: 12px 13px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: white;
    color: var(--text);
    outline: none;
    width: 100%;
}

input:focus, select:focus, textarea:focus {
    border-color: var(--green-light);
}

.search-form input {
    flex: 1;
    min-width: 180px;
}

.search-form select {
    width: 150px;
}

.btn {
    display: inline-block;
    border: none;
    border-radius: 8px;
    padding: 11px 16px;
    font-family: inherit;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: 0.2s;
}

.btn-primary {
    background: var(--green);
    color: white;
}

.btn-primary:hover {
    background: var(--green-light);
}

.btn-edit {
    background: #F5F0E4;
    color: #8D713B;
}

.btn-delete {
    background: #FBECEC;
    color: #A34A4A;
}

.btn-secondary {
    background: #EDF0EC;
    color: #526158;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    white-space: nowrap;
}

th {
    background: #F8F8F5;
    color: var(--muted);
    text-align: left;
    font-size: 9px;
    letter-spacing: 0.7px;
    padding: 14px 12px;
}

td {
    padding: 14px 12px;
    border-bottom: 1px solid #EEF0EC;
    font-size: 11px;
    color: #526158;
}

td strong {
    color: var(--green);
}

.type, .status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 9px;
    font-weight: 700;
    text-transform: uppercase;
}

.lost {
    background: #FBECEC;
    color: #A34A4A;
}

.found {
    background: #EAF3EC;
    color: #286047;
}

.status {
    background: #F6F0E2;
    color: #9B762E;
}

.actions {
    display: flex;
    gap: 7px;
    align-items: center;
}

.actions form {
    margin: 0;
}

.edit-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
}

.form-group label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: var(--green);
    margin-bottom: 7px;
}

.form-group.full {
    grid-column: 1 / -1;
}

textarea {
    resize: vertical;
    min-height: 100px;
}

.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 20px;
}

.empty {
    text-align: center;
    padding: 35px 10px;
    color: var(--muted);
    font-size: 12px;
}

.footer {
    text-align: center;
    color: #A0AAA3;
    font-size: 10px;
    margin-top: 28px;
}

@media(max-width: 1050px) {
    .main { padding: 28px 22px; }
    .stats { grid-template-columns: repeat(2, 1fr); }
}

@media(max-width: 700px) {
    .layout { flex-direction: column; }
    .sidebar { width: 100%; min-height: auto; padding: 20px; }
    .brand-subtitle { margin-bottom: 20px; }
    .sidebar-bottom { margin-top: 15px; }
    .main { padding: 22px 15px; }
    .page-title { font-size: 27px; }
    .edit-grid { grid-template-columns: 1fr; }
    .form-group.full { grid-column: auto; }
}

@media(max-width: 400px) {
    .stats { grid-template-columns: 1fr 1fr; gap: 9px; }
    .stat-card { padding: 15px; }
    .stat-number { font-size: 24px; }
}
</style>
</head>

<body>

<div class="layout">

<aside class="sidebar">

    <div class="brand">Lost<span>Link</span></div>
    <div class="brand-subtitle">Administration Panel</div>

    <div class="nav-heading">MAIN MENU</div>

    <a href="dashboard.php" class="nav-link">
        <span class="nav-icon">▦</span> Dashboard
    </a>

    <a href="users.php" class="nav-link">
        <span class="nav-icon">♙</span> User Management
    </a>

    <a href="items.php" class="nav-link active">
        <span class="nav-icon">⌕</span> Item Management
    </a>

    <a href="claims.php" class="nav-link">
        <span class="nav-icon">▤</span> Claim Management
    </a>

    <a href="notifications.php" class="nav-link">
        <span class="nav-icon">♧</span> Activity & Notifications
    </a>

    <div class="sidebar-bottom">
        <a href="../index.php" class="nav-link">
            <span class="nav-icon">↗</span> View Website
        </a>

        <a href="logout.php" class="nav-link">
            <span class="nav-icon">↪</span> Logout
        </a>
    </div>

</aside>

<main class="main">

    <div class="breadcrumb">Administration / Item Management</div>

    <h1 class="page-title">Item Management</h1>

    <p class="page-subtitle">
        Review, edit and manage all lost and found reports.
    </p>

    <?php if ($message): ?>
        <div class="alert success"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- STATISTICS -->
    <section class="stats">

        <div class="stat-card">
            <div class="stat-label">TOTAL ITEMS</div>
            <div class="stat-number"><?= $totalItems ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-label">LOST ITEMS</div>
            <div class="stat-number"><?= $totalLost ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-label">FOUND ITEMS</div>
            <div class="stat-number"><?= $totalFound ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-label">OPEN ITEMS</div>
            <div class="stat-number"><?= $totalOpen ?></div>
        </div>

    </section>

    <!-- EDIT ITEM -->
    <?php if ($editItem): ?>

        <section class="panel" id="edit-form">

            <h2 class="panel-title">
                Edit Item #<?= (int)$editItem["item_id"] ?>
            </h2>

            <form method="POST" action="items.php">

                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="item_id" value="<?= (int)$editItem["item_id"] ?>">

                <div class="edit-grid">

                    <div class="form-group">
                        <label>Item Name *</label>
                        <input type="text" name="item_name"
                               value="<?= e($editItem["item_name"]) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Category *</label>
                        <input type="text" name="category"
                               value="<?= e($editItem["category"]) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Brand</label>
                        <input type="text" name="brand"
                               value="<?= e($editItem["brand"]) ?>">
                    </div>

                    <div class="form-group">
                        <label>Color</label>
                        <input type="text" name="color"
                               value="<?= e($editItem["color"]) ?>">
                    </div>

                    <div class="form-group">
                        <label>Location *</label>
                        <input type="text" name="location"
                               value="<?= e($editItem["location"]) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Item Status *</label>

                        <select name="item_status" required>
                            <?php foreach ($statusValues as $status): ?>
                                <option value="<?= e($status) ?>"
                                    <?= ($editItem["item_status"] === $status) ? "selected" : "" ?>>
                                    <?= e(ucfirst($status)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group full">
                        <label>Description</label>
                        <textarea name="description"><?= e($editItem["description"]) ?></textarea>
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        Save Changes
                    </button>

                    <a href="items.php" class="btn btn-secondary">
                        Cancel
                    </a>
                </div>

            </form>

        </section>

    <?php elseif ($editId): ?>

        <div class="alert error">The selected item could not be found.</div>

    <?php endif; ?>

    <!-- ITEM LIST -->
    <section class="panel">

        <h2 class="panel-title">All Reported Items</h2>

        <form method="GET" class="search-form">

            <input type="text"
                   name="search"
                   placeholder="Search item, category, location or student..."
                   value="<?= e($search) ?>">

            <select name="type">
                <option value="">All Types</option>
                <option value="lost" <?= $typeFilter === "lost" ? "selected" : "" ?>>
                    Lost
                </option>
                <option value="found" <?= $typeFilter === "found" ? "selected" : "" ?>>
                    Found
                </option>
            </select>

            <button type="submit" class="btn btn-primary">Search</button>

            <a href="items.php" class="btn btn-secondary">Reset</a>

        </form>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Location</th>
                        <th>Reported By</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($items && $items->num_rows > 0): ?>

                    <?php while ($item = $items->fetch_assoc()): ?>

                        <tr>

                            <td>#<?= (int)$item["item_id"] ?></td>

                            <td>
                                <strong><?= e($item["item_name"]) ?></strong>
                            </td>

                            <td><?= e($item["category"]) ?></td>

                            <td>
                                <span class="type <?= e($item["item_type"]) ?>">
                                    <?= e($item["item_type"]) ?>
                                </span>
                            </td>

                            <td><?= e($item["location"]) ?></td>

                            <td><?= e($item["full_name"] ?? "Unknown") ?></td>

                            <td>
                                <span class="status">
                                    <?= e($item["item_status"]) ?>
                                </span>
                            </td>

                            <td>
                                <?= e(date("d M Y", strtotime($item["created_at"]))) ?>
                            </td>

                            <td>
                                <div class="actions">

                                    <a class="btn btn-edit"
                                       href="items.php?edit=<?= (int)$item["item_id"] ?>#edit-form">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this item and its associated claims?');">

                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="item_id" value="<?= (int)$item["item_id"] ?>">

                                        <button type="submit" class="btn btn-delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9">
                            <div class="empty">No items found.</div>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <footer class="footer">
        LostLink Administration Panel · Campus Lost & Found Management
    </footer>

</main>
</div>

</body>
</html>
