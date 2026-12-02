
<?php
session_start();
require_once __DIR__ . "/../config/database.php";

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "student"
) {
    header("Location: login.php");
    exit();
}

$userId = (int)$_SESSION["user_id"];
$itemId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$message = "";
$success = false;

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Get the found item
$stmt = $conn->prepare(
    "SELECT item_id, user_id, item_name, item_type, item_status
     FROM items
     WHERE item_id = ? AND item_type = 'found' AND item_status = 'open'
     LIMIT 1"
);

$stmt->bind_param("i", $itemId);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item || (int)$item["user_id"] === $userId) {
    die("This item is unavailable for claiming.");
}

// Get proof questions
$stmt = $conn->prepare(
    "SELECT question_id, question_text
     FROM proof_questions
     WHERE item_id = ?
     ORDER BY question_id"
);

$stmt->bind_param("i", $itemId);
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Submit claim
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {
        $message = "Invalid request. Please refresh the page.";
    } else {

        $check = $conn->prepare(
            "SELECT claim_id FROM claims
             WHERE item_id = ? AND claimant_id = ?
             AND claim_status IN ('pending', 'approved')
             LIMIT 1"
        );

        $check->bind_param("ii", $itemId, $userId);
        $check->execute();
        $existing = $check->get_result()->fetch_assoc();
        $check->close();

        if ($existing) {
            $message = "You have already submitted a claim for this item.";
        } else {

            $answers = [];

            if (count($questions) > 0) {
                foreach ($questions as $question) {
                    $qid = (int)$question["question_id"];
                    $answer = trim($_POST["answers"][$qid] ?? "");

                    if ($answer === "") {
                        $message = "Please answer all proof questions.";
                        break;
                    }

                    $answers[] =
                        $question["question_text"] . "\nAnswer: " . $answer;
                }
            } else {
                $details = trim($_POST["details"] ?? "");

                if ($details === "") {
                    $message = "Please explain how you can identify this item.";
                } else {
                    $answers[] = "Claimant's explanation:\n" . $details;
                }
            }

            if ($message === "") {
                $proofAnswers = implode("\n\n", $answers);

                $insert = $conn->prepare(
                    "INSERT INTO claims
                    (item_id, claimant_id, proof_answers, claim_status)
                    VALUES (?, ?, ?, 'pending')"
                );

                $insert->bind_param(
                    "iis",
                    $itemId,
                    $userId,
                    $proofAnswers
                );

                if ($insert->execute()) {
                    $success = true;
                    $message = "Your claim has been submitted successfully. The administrator will review it.";
                } else {
                    $message = "Could not submit your claim. Please try again.";
                }

                $insert->close();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Claim Item | LostLink</title>
<link rel="stylesheet" href="../assets/css/style.css">

<style>
body {
    background: var(--cream);
    padding: 30px 15px;
}
.claim-container {
    max-width: 650px;
    margin: 35px auto;
    background: white;
    padding: 35px;
    border-radius: 14px;
    border: 1px solid var(--border);
}
.claim-container h1 {
    color: var(--primary);
    margin-bottom: 10px;
}
.item-title {
    background: var(--primary-light);
    padding: 15px;
    border-radius: 9px;
    margin: 20px 0;
    font-weight: 700;
    color: var(--primary);
}
.question {
    margin: 22px 0;
}
.question label {
    display: block;
    font-weight: 600;
    margin-bottom: 9px;
    color: var(--dark);
}
.question textarea {
    width: 100%;
    min-height: 90px;
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
    font: inherit;
    resize: vertical;
}
.submit-btn {
    background: var(--primary);
    color: white;
    border: none;
    padding: 13px 22px;
    border-radius: 8px;
    font-weight: 700;
    cursor: pointer;
}
.message {
    padding: 14px;
    border-radius: 8px;
    margin: 18px 0;
}
.error {
    background: #FBECEC;
    color: #A34A4A;
}
.success {
    background: #EAF3EC;
    color: #286047;
}
.back-link {
    display: inline-block;
    margin-top: 20px;
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
}
</style>
</head>

<body>

<div class="claim-container">

<h1>Claim This Item</h1>
<p>Please answer the questions below to prove that this item belongs to you.</p>

<div class="item-title">
    <?php echo htmlspecialchars($item["item_name"]); ?>
</div>

<?php if ($message !== ""): ?>
    <div class="message <?php echo $success ? 'success' : 'error'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if (!$success): ?>

<form method="POST">

    <input type="hidden" name="csrf_token"
           value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

    <?php if (count($questions) > 0): ?>

        <?php foreach ($questions as $question): ?>
            <div class="question">
                <label>
                    <?php echo htmlspecialchars($question["question_text"]); ?>
                </label>

                <textarea
                    name="answers[<?php echo (int)$question["question_id"]; ?>]"
                    required
                    placeholder="Write your answer..."
                ></textarea>
            </div>
        <?php endforeach; ?>

    <?php else: ?>

        <div class="question">
            <label>Describe how you can identify this item.</label>
            <textarea name="details" required
                placeholder="Mention unique details only the real owner would know..."></textarea>
        </div>

    <?php endif; ?>

    <button type="submit" class="submit-btn">
        Submit Claim
    </button>

</form>

<?php endif; ?>

<a href="item_details.php?id=<?php echo (int)$itemId; ?>" class="back-link">
    ← Back to Item Details
</a>

</div>

</body>
</html>

<?php $conn->close(); ?>
