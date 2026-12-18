<?php
session_start();

require_once "../config/database.php";

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "student"
) {
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION["user_id"];
$message = "";
$complaint_id = (int)($_GET["complaint_id"] ?? $_POST["complaint_id"] ?? 0);

// Verify complaint belongs to student and is resolved
$check = $conn->prepare(
    "SELECT complaint_id, title, status
     FROM complaints
     WHERE complaint_id = ? AND user_id = ?"
);

$check->bind_param("ii", $complaint_id, $student_id);
$check->execute();

$complaint = $check->get_result()->fetch_assoc();
$check->close();

if (!$complaint || $complaint["status"] !== "Resolved") {
    die("Feedback is available only for your resolved complaints.");
}

// Check whether feedback already exists
$existing = $conn->prepare(
    "SELECT feedback_id FROM complaint_feedback
     WHERE complaint_id = ?"
);

$existing->bind_param("i", $complaint_id);
$existing->execute();

$already_submitted = $existing->get_result()->num_rows > 0;
$existing->close();

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$already_submitted) {

    $rating = (int)($_POST["rating"] ?? 0);
    $comments = trim($_POST["comments"] ?? "");

    if ($rating < 1 || $rating > 5) {

        $message = "Please select a rating between 1 and 5.";

    } else {

        $insert = $conn->prepare(
            "INSERT INTO complaint_feedback
             (complaint_id, student_id, rating, comments)
             VALUES (?, ?, ?, ?)"
        );

        $insert->bind_param(
            "iiis",
            $complaint_id,
            $student_id,
            $rating,
            $comments
        );

        if ($insert->execute()) {
            $message = "Thank you! Your feedback was submitted successfully.";
            $already_submitted = true;
        } else {
            $message = "Unable to submit feedback. Please try again.";
        }

        $insert->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Complaint Feedback</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<h1>Complaint Feedback</h1>

<p><strong>Complaint:</strong>
    <?php echo htmlspecialchars($complaint["title"]); ?>
</p>

<p><?php echo htmlspecialchars($message); ?></p>

<?php if ($already_submitted) { ?>

    <h3>Feedback already submitted.</h3>
    <p>Thank you for sharing your experience!</p>

<?php } else { ?>

    <form method="POST"
          action="feedback.php?complaint_id=<?php echo $complaint_id; ?>">

        <input type="hidden"
               name="complaint_id"
               value="<?php echo $complaint_id; ?>">

        <label>Rate your complaint resolution (1–5 stars):</label>

        <select name="rating" required>
            <option value="">Select Rating</option>
            <option value="1">1 - Poor</option>
            <option value="2">2 - Fair</option>
            <option value="3">3 - Good</option>
            <option value="4">4 - Very Good</option>
            <option value="5">5 - Excellent</option>
        </select>

        <br><br>

        <label>Your Comments:</label>

        <textarea
            name="comments"
            rows="4"
            placeholder="Share your experience (optional)">
        </textarea>

        <br><br>

        <button type="submit">Submit Feedback</button>

    </form>

<?php } ?>

<br>

<a href="my_complaints.php">Back to My Complaints</a>

</body>
</html>

<?php
$conn->close();
?>