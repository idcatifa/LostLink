
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../student/login.php");
    exit();
}

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../student/dashboard.php");
    exit();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";

// Handle claim decisions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";
    } else {
        $claimId = filter_input(INPUT_POST, "claim_id", FILTER_VALIDATE_INT);
        $decision = $_POST["decision"] ?? "";

        if (!$claimId || !in_array($decision, ["approved", "rejected"], true)) {
            $message = "Invalid claim or decision.";
            $messageType = "error";
        } else {
            $conn->begin_transaction();

            try {
                // Lock the claim and item while processing the decision.
                $check = $conn->prepare(
                    "SELECT c.item_id, c.claim_status, i.item_status
                     FROM claims c
                     INNER JOIN items i ON c.item_id = i.item_id
                     WHERE c.claim_id = ?
                     FOR UPDATE"
                );
                $check->bind_param("i", $claimId);
                $check->execute();
                $claim = $check->get_result()->fetch_assoc();
                $check->close();

                if (!$claim) {
                    throw new Exception("Claim not found.");
                }

                if ($claim["claim_status"] !== "pending") {
                    throw new Exception("This claim has already been reviewed.");
                }

                if ($decision === "approved") {
                    // Only approve a claim for an open item.
                    if ($claim["item_status"] !== "open") {
                        throw new Exception("This item is no longer open.");
                    }

                    $updateClaim = $conn->prepare(
                        "UPDATE claims SET claim_status = 'approved'
                         WHERE claim_id = ? AND claim_status = 'pending'"
                    );
                    $updateClaim->bind_param("i", $claimId);
                    $updateClaim->execute();

                    if ($updateClaim->affected_rows !== 1) {
                        throw new Exception("The claim could not be approved.");
                    }
                    $updateClaim->close();

                    // Reject other pending claims for the same item.
                    $rejectOthers = $conn->prepare(
                        "UPDATE claims SET claim_status = 'rejected'
                         WHERE item_id = ? AND claim_id <> ?
                         AND claim_status = 'pending'"
                    );
                    $rejectOthers->bind_param("ii", $claim["item_id"], $claimId);
                    $rejectOthers->execute();
                    $rejectOthers->close();

                } else {
                    $updateClaim = $conn->prepare(
                        "UPDATE claims SET claim_status = 'rejected'
                         WHERE claim_id = ? AND claim_status = 'pending'"
                    );
                    $updateClaim->bind_param("i", $claimId);
                    $updateClaim->execute();

                    if ($updateClaim->affected_rows !== 1) {
                        throw new Exception("The claim could not be rejected.");
                    }
                    $updateClaim->close();
                }

                $conn->commit();

                $message = $decision === "approved"
                    ? "Claim approved. Other pending claims for this item were rejected."
                    : "Claim rejected successfully.";

            } catch (Throwable $e) {
                $conn->rollback();
                $message = $e->getMessage();
                $messageType = "error";
            }
        }
    }
}

// Filter claims
$filter = $_GET["status"] ?? "all";

$sql = "SELECT
            c.claim_id,
            c.item_id,
            c.claimant_id,
            c.proof_answers,
            c.claim_status,
            c.created_at,
            i.item_name,
            i.item_type,
            i.item_status,
            i.location,
            u.full_name AS claimant_name,
            u.email AS claimant_email
        FROM claims c
        LEFT JOIN items i ON c.item_id = i.item_id
        LEFT JOIN users u ON c.claimant_id = u.user_id";

if (in_array($filter, ["pending", "approved", "rejected"], true)) {
    $sql .= " WHERE c.claim_status = ?";
}

$sql .= " ORDER BY c.created_at DESC";

$stmt = $conn->prepare($sql);

if (in_array($filter, ["pending", "approved", "rejected"], true)) {
    $stmt->bind_param("s", $filter);
}

$stmt->execute();
$claims = $stmt->get_result();

// Statistics
$totalClaims = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM claims"
)->fetch_assoc()["total"];

$pendingClaims = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM claims WHERE claim_status = 'pending'"
)->fetch_assoc()["total"];

$approvedClaims = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM claims WHERE claim_status = 'approved'"
)->fetch_assoc()["total"];

$rejectedClaims = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM claims WHERE claim_status = 'rejected'"
)->fetch_assoc()["total"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Claim Management | LostLink Admin</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
:root {
    --green:#174D38;
    --dark:#103A2B;
    --cream:#F7F5EF;
    --gold:#C6A45C;
    --text:#24352D;
    --muted:#829087;
    --border:#E8EAE5;
    --red:#B94C4C;
}

* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family:'DM Sans',sans-serif;
    background:var(--cream);
    color:var(--text);
}

.layout { display:flex; min-height:100vh; }

.sidebar {
    width:250px;
    background:var(--dark);
    color:white;
    padding:30px 20px;
    display:flex;
    flex-direction:column;
    flex-shrink:0;
}

.brand {
    font-family:'Playfair Display',serif;
    font-size:27px;
    font-weight:700;
    margin-bottom:8px;
}

.brand span { color:var(--gold); }

.sidebar-subtitle {
    font-size:11px;
    color:#B8C9BE;
    letter-spacing:2px;
    text-transform:uppercase;
    margin-bottom:45px;
}

.nav-label {
    font-size:10px;
    letter-spacing:1.8px;
    color:#91A99A;
    margin:0 0 14px 12px;
}

.nav-link {
    display:block;
    text-decoration:none;
    color:#D3DFD7;
    padding:13px 14px;
    border-radius:9px;
    margin-bottom:7px;
    font-size:13px;
}

.nav-link:hover,.nav-link.active {
    background:#286047;
    color:white;
}

.sidebar-bottom {
    margin-top:auto;
    padding-top:25px;
    border-top:1px solid #365746;
}

.main {
    flex:1;
    min-width:0;
    padding:35px 42px;
}

.topbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    margin-bottom:35px;
}

.breadcrumb {
    color:var(--muted);
    font-size:12px;
    margin-bottom:8px;
}

h1 {
    font-family:'Playfair Display',serif;
    font-size:32px;
    color:var(--dark);
}

.intro {
    color:var(--muted);
    font-size:13px;
    margin-top:8px;
}

.admin-label {
    background:#E9EFEA;
    color:var(--green);
    border-radius:30px;
    padding:10px 16px;
    font-size:12px;
    font-weight:700;
}

.stats {
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:16px;
    margin-bottom:28px;
}

.stat-card,.panel {
    background:white;
    border:1px solid var(--border);
    border-radius:14px;
    box-shadow:0 5px 20px rgba(30,55,40,.035);
}

.stat-card { padding:22px; }

.stat-title {
    color:var(--muted);
    font-size:11px;
    margin-bottom:12px;
}

.stat-number {
    color:var(--dark);
    font-size:28px;
    font-weight:700;
}

.panel { padding:25px; }

.panel-heading {
    display:flex;
    justify-content:space-between;
    align-items:center;
    flex-wrap:wrap;
    gap:15px;
    margin-bottom:22px;
}

.panel-heading h2 {
    font-family:'Playfair Display',serif;
    color:var(--dark);
    font-size:21px;
}

.panel-heading p {
    font-size:12px;
    color:var(--muted);
    margin-top:5px;
}

.filter-form select {
    padding:11px 14px;
    border:1px solid var(--border);
    border-radius:8px;
    background:white;
    font-family:inherit;
    font-size:12px;
}

.table-wrap { width:100%; overflow-x:auto; }

table {
    width:100%;
    border-collapse:collapse;
    min-width:900px;
}

th {
    background:#F7F8F5;
    color:#78867D;
    font-size:10px;
    text-transform:uppercase;
    letter-spacing:1px;
    text-align:left;
    padding:15px 12px;
}

td {
    padding:16px 12px;
    border-bottom:1px solid #EEF0EC;
    font-size:12px;
    vertical-align:top;
}

tr:last-child td { border-bottom:none; }

.item-name {
    font-weight:700;
    color:var(--dark);
}

.subtext {
    color:var(--muted);
    font-size:10px;
    margin-top:5px;
}

.claimant-name { font-weight:600; }

.status {
    display:inline-block;
    padding:6px 10px;
    border-radius:30px;
    font-size:10px;
    font-weight:700;
    text-transform:uppercase;
}

.status.pending { background:#F6F0E2; color:#9B762E; }
.status.approved { background:#EAF3EC; color:#286047; }
.status.rejected { background:#FBECEC; color:#A34A4A; }

.proof {
    max-width:230px;
    white-space:pre-wrap;
    overflow-wrap:anywhere;
    color:#59675F;
    font-size:11px;
    line-height:1.6;
}

.decision-form {
    display:flex;
    gap:7px;
    flex-wrap:wrap;
}

.approve-btn,.reject-btn {
    border:0;
    padding:9px 11px;
    border-radius:7px;
    font-size:10px;
    font-weight:700;
    cursor:pointer;
}

.approve-btn { background:#EAF3EC; color:#286047; }
.reject-btn { background:#FBECEC; color:#A34A4A; }

.approve-btn:hover { background:#D8EBDD; }
.reject-btn:hover { background:#F4DADA; }

.message {
    padding:13px 16px;
    border-radius:9px;
    font-size:12px;
    margin-bottom:20px;
}

.message.success { background:#EAF3EC; color:#245D3D; }
.message.error { background:#FBECEC; color:var(--red); }

.empty {
    text-align:center;
    padding:45px 15px;
    color:var(--muted);
}

.footer-note {
    color:var(--muted);
    font-size:11px;
    margin-top:18px;
}

@media(max-width:1000px) {
    .stats { grid-template-columns:repeat(2,1fr); }
    .sidebar { width:205px; }
    .main { padding:28px 22px; }
}

@media(max-width:650px) {
    .layout { flex-direction:column; }
    .sidebar { width:100%; padding:20px; }
    .sidebar-subtitle { margin-bottom:20px; }
    .sidebar-bottom { margin-top:15px; }
    .main { padding:25px 15px; }
    .stats { grid-template-columns:1fr 1fr; }
    .panel { padding:17px; }
    h1 { font-size:27px; }
}
</style>
</head>

<body>
<div class="layout">

<aside class="sidebar">
    <div class="brand">Lost<span>Link</span></div>
    <div class="sidebar-subtitle">Administration</div>

    <div class="nav-label">MAIN MENU</div>

    <a href="dashboard.php" class="nav-link">▦ &nbsp; Dashboard</a>
    <a href="users.php" class="nav-link">♙ &nbsp; User Management</a>
    <a href="items.php" class="nav-link">⌕ &nbsp; Item Management</a>
    <a href="claims.php" class="nav-link active">▤ &nbsp; Claim Management</a>

    <div class="sidebar-bottom">
        <a href="../index.php" class="nav-link">← &nbsp; Back to Website</a>
        <a href="logout.php" class="nav-link">↪ &nbsp; Logout</a>
    </div>
</aside>

<main class="main">

    <div class="topbar">
        <div>
            <div class="breadcrumb">Admin / Claim Management</div>
            <h1>Claim Management</h1>
            <p class="intro">Review proof submissions and manage item claims.</p>
        </div>
        <div class="admin-label">ADMINISTRATOR</div>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <section class="stats">
        <div class="stat-card">
            <div class="stat-title">TOTAL CLAIMS</div>
            <div class="stat-number"><?= $totalClaims ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-title">PENDING REVIEW</div>
            <div class="stat-number"><?= $pendingClaims ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-title">APPROVED</div>
            <div class="stat-number"><?= $approvedClaims ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-title">REJECTED</div>
            <div class="stat-number"><?= $rejectedClaims ?></div>
        </div>
    </section>

    <section class="panel">

        <div class="panel-heading">
            <div>
                <h2>Submitted Claims</h2>
                <p>Review each student's proof before making a decision.</p>
            </div>

            <form method="GET" class="filter-form">
                <select name="status" onchange="this.form.submit()">
                    <option value="all" <?= $filter === "all" ? "selected" : "" ?>>All Claims</option>
                    <option value="pending" <?= $filter === "pending" ? "selected" : "" ?>>Pending</option>
                    <option value="approved" <?= $filter === "approved" ? "selected" : "" ?>>Approved</option>
                    <option value="rejected" <?= $filter === "rejected" ? "selected" : "" ?>>Rejected</option>
                </select>
            </form>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Claimant</th>
                        <th>Proof Answers</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Decision</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($claims->num_rows > 0): ?>

                    <?php while ($claim = $claims->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="item-name">
                                <?= htmlspecialchars($claim["item_name"] ?? "Deleted item") ?>
                            </div>
                            <div class="subtext">
                                Item #<?= (int)$claim["item_id"] ?>
                                · <?= htmlspecialchars($claim["item_type"] ?? "Unknown") ?>
                            </div>
                            <div class="subtext">
                                <?= htmlspecialchars($claim["location"] ?? "") ?>
                            </div>
                        </td>

                        <td>
                            <div class="claimant-name">
                                <?= htmlspecialchars($claim["claimant_name"] ?? "Unknown") ?>
                            </div>
                            <div class="subtext">
                                <?= htmlspecialchars($claim["claimant_email"] ?? "") ?>
                            </div>
                        </td>

                        <td>
                            <div class="proof">
                                <?= htmlspecialchars($claim["proof_answers"] ?? "No proof answers submitted.") ?>
                            </div>
                        </td>

                        <td>
                            <?= date("d M Y", strtotime($claim["created_at"])) ?>
                        </td>

                        <td>
                            <span class="status <?= htmlspecialchars($claim["claim_status"]) ?>">
                                <?= htmlspecialchars($claim["claim_status"]) ?>
                            </span>
                        </td>

                        <td>
                            <?php if ($claim["claim_status"] === "pending"): ?>
                                <form method="POST" class="decision-form"
                                      onsubmit="return confirm('Are you sure you want to submit this decision?');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                                    <input type="hidden" name="claim_id"
                                           value="<?= (int)$claim["claim_id"] ?>">

                                    <button type="submit" name="decision"
                                            value="approved" class="approve-btn">
                                        Approve
                                    </button>

                                    <button type="submit" name="decision"
                                            value="rejected" class="reject-btn">
                                        Reject
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="subtext">Already reviewed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="6" class="empty">
                            No claims found.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <p class="footer-note">
            Approving a claim automatically rejects other pending claims for the same item.
            Review proof answers carefully before approving.
        </p>

    </section>

</main>
</div>
</body>
</html>

<?php
$stmt->close();
?>
