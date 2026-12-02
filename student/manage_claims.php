
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    header("Location: login.php");
    exit();
}

$userId = (int)$_SESSION["user_id"];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";

// Handle finder decisions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $claimId = filter_input(INPUT_POST, "claim_id", FILTER_VALIDATE_INT);
    $decision = $_POST["decision"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $message = "Invalid request. Refresh the page.";
        $messageType = "error";
    } elseif (!$claimId || !in_array($decision, ["approved", "rejected"], true)) {
        $message = "Invalid claim decision.";
        $messageType = "error";
    } else {
        $conn->begin_transaction();

        try {
            // Make sure this student reported the found item.
            $check = $conn->prepare(
                "SELECT c.item_id, c.claim_status, i.item_status
                 FROM claims c
                 INNER JOIN items i ON c.item_id = i.item_id
                 WHERE c.claim_id = ?
                   AND i.user_id = ?
                   AND i.item_type = 'found'
                 FOR UPDATE"
            );

            $check->bind_param("ii", $claimId, $userId);
            $check->execute();
            $claim = $check->get_result()->fetch_assoc();
            $check->close();

            if (!$claim) {
                throw new Exception("Claim not found or you are not the item reporter.");
            }

            if ($claim["claim_status"] !== "pending") {
                throw new Exception("This claim has already been reviewed.");
            }

            if ($claim["item_status"] !== "open") {
                throw new Exception("This item is no longer open.");
            }

            $update = $conn->prepare(
                "UPDATE claims SET claim_status = ?
                 WHERE claim_id = ? AND claim_status = 'pending'"
            );
            $update->bind_param("si", $decision, $claimId);
            $update->execute();

            if ($update->affected_rows !== 1) {
                throw new Exception("Could not update this claim.");
            }
            $update->close();

            if ($decision === "approved") {
                // Mark the item as claimed.
                $itemUpdate = $conn->prepare(
                    "UPDATE items SET item_status = 'claimed'
                     WHERE item_id = ? AND item_status = 'open'"
                );
                $itemUpdate->bind_param("i", $claim["item_id"]);
                $itemUpdate->execute();

                if ($itemUpdate->affected_rows !== 1) {
                    throw new Exception("Could not update item status.");
                }
                $itemUpdate->close();

                // Reject all other pending claims for this item.
                $rejectOthers = $conn->prepare(
                    "UPDATE claims SET claim_status = 'rejected'
                     WHERE item_id = ?
                       AND claim_id <> ?
                       AND claim_status = 'pending'"
                );
                $rejectOthers->bind_param("ii", $claim["item_id"], $claimId);
                $rejectOthers->execute();
                $rejectOthers->close();
            }

            $conn->commit();

            $message = $decision === "approved"
                ? "Claim approved! The item is now marked as claimed."
                : "Claim rejected successfully.";

        } catch (Throwable $e) {
            $conn->rollback();
            $message = $e->getMessage();
            $messageType = "error";
        }
    }
}

// Get claims for found items reported by this student.
$stmt = $conn->prepare(
    "SELECT
        c.claim_id,
        c.item_id,
        c.proof_answers,
        c.claim_status,
        c.created_at,
        i.item_name,
        i.location,
        u.full_name AS claimant_name,
        u.email AS claimant_email
     FROM claims c
     INNER JOIN items i ON c.item_id = i.item_id
     INNER JOIN users u ON c.claimant_id = u.user_id
     WHERE i.user_id = ?
       AND i.item_type = 'found'
     ORDER BY c.created_at DESC"
);

$stmt->bind_param("i", $userId);
$stmt->execute();
$claims = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Review Claims | LostLink</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px 15px;
    font-family: Arial, sans-serif;
    background: #F7F5EF;
    color: #24352D;
}

.container {
    max-width: 1000px;
    margin: auto;
}

h1 {
    color: #174D38;
}

.subtitle {
    color: #718078;
    margin-bottom: 25px;
}

.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #174D38;
    text-decoration: none;
    font-weight: bold;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 18px;
    border: 1px solid #E5E9E3;
}

.card h3 {
    color: #174D38;
    margin-top: 0;
}

.info {
    font-size: 14px;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

.proof {
    background: #F7F8F5;
    padding: 14px;
    border-radius: 8px;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    line-height: 1.6;
    font-size: 14px;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.pending {
    background: #F6F0E2;
    color: #96712A;
}

.approved {
    background: #EAF3EC;
    color: #286047;
}

.rejected {
    background: #FBECEC;
    color: #A34A4A;
}

button {
    border: none;
    padding: 10px 16px;
    border-radius: 7px;
    cursor: pointer;
    font-weight: bold;
    margin: 12px 6px 0 0;
}

.approve {
    background: #174D38;
    color: white;
}

.reject {
    background: #FBECEC;
    color: #A34A4A;
}

.message {
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 18px;
}

.success {
    background: #EAF3EC;
    color: #245D3D;
}

.error {
    background: #FBECEC;
    color: #A34A4A;
}

.empty {
    background: white;
    padding: 30px;
    border-radius: 12px;
    text-align: center;
    color: #718078;
}

@media(max-width: 600px) {
    body {
        padding: 20px 12px;
    }

    .card {
        padding: 16px;
    }
}
</style>
</head>

<body>
<div class="container">

<a class="back" href="dashboard.php">← Back to Dashboard</a>

<h1>Review Item Claims</h1>
<p class="subtitle">
    Review the proof submitted by students claiming items you reported as found.
</p>

<?php if ($message !== ""): ?>
    <div class="message <?= htmlspecialchars($messageType) ?>">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<?php if ($claims->num_rows > 0): ?>

    <?php while ($claim = $claims->fetch_assoc()): ?>

        <div class="card">
            <h3><?= htmlspecialchars($claim["item_name"]) ?></h3>

            <div class="info">
                <strong>Claimant:</strong>
                <?= htmlspecialchars($claim["claimant_name"]) ?><br>

                <strong>Email:</strong>
                <?= htmlspecialchars($claim["claimant_email"]) ?><br>

                <strong>Location:</strong>
                <?= htmlspecialchars($claim["location"] ?? "Not specified") ?><br>

                <strong>Submitted:</strong>
                <?= date("d M Y", strtotime($claim["created_at"])) ?><br>

                <strong>Status:</strong>
                <span class="status <?= htmlspecialchars($claim["claim_status"]) ?>">
                    <?= htmlspecialchars($claim["claim_status"]) ?>
                </span>
            </div>

            <h4>Proof submitted</h4>

            <div class="proof"><?= htmlspecialchars($claim["proof_answers"]) ?></div>

            <?php if ($claim["claim_status"] === "pending"): ?>
                <form method="POST"
                      onsubmit="return confirm('Are you sure about this decision?');">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                    <input type="hidden" name="claim_id"
                           value="<?= (int)$claim["claim_id"] ?>">

                    <button class="approve" type="submit"
                            name="decision" value="approved">
                        Approve Claim
                    </button>

                    <button class="reject" type="submit"
                            name="decision" value="rejected">
                        Reject Claim
                    </button>
                </form>
            <?php endif; ?>
        </div>

    <?php endwhile; ?>

<?php else: ?>

    <div class="empty">
        No students have submitted claims for your found items yet.
    </div>

<?php endif; ?>

</div>
</body>
</html>

<?php
$stmt->close();
?>
