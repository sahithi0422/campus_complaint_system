<?php
session_start();

include "../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION['user_id'];

$sql = "SELECT
            c.*,
            cat.category_name,
            d.department_name
        FROM complaints c
        JOIN categories cat
            ON c.category_id = cat.category_id
        JOIN departments d
            ON c.department_id = d.department_id
        WHERE c.user_id = ?
        ORDER BY c.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Complaints</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<h1>My Complaints</h1>

<p>Track your complaints and view their progress.</p>

<a href="dashboard.php">Back to Dashboard</a>

<?php if ($result->num_rows > 0) { ?>

    <?php while ($row = $result->fetch_assoc()) { ?>

        <div class="complaint-card">

            <h2><?php echo htmlspecialchars($row['title']); ?></h2>

            <p><strong>Complaint ID:</strong>
                <?php echo $row['complaint_id']; ?>
            </p>

            <p><strong>Category:</strong>
                <?php echo htmlspecialchars($row['category_name']); ?>
            </p>

            <p><strong>Department:</strong>
                <?php echo htmlspecialchars($row['department_name']); ?>
            </p>

            <p><strong>Description:</strong>
                <?php echo htmlspecialchars($row['description']); ?>
            </p>
            <?php if (!empty($row['evidence'])) { ?>

    <p><strong>Uploaded Evidence:</strong></p>

    <img
        src="../<?php echo htmlspecialchars($row['evidence']); ?>"
        alt="Complaint Evidence"
        width="250"
        style="border-radius: 8px;"
    >

<?php } else { ?>

    <p><strong>Evidence:</strong> No image uploaded.</p>

<?php } ?>

            <p><strong>Priority:</strong>
                <?php echo htmlspecialchars($row['priority']); ?>
            </p>

            <p><strong>Current Status:</strong>
                <?php echo htmlspecialchars($row['status']); ?>
            </p>
            <?php if ($row['status'] === 'Resolved') { ?>

    <a href="feedback.php?complaint_id=<?php echo $row['complaint_id']; ?>">
        Give Feedback
    </a>

<?php } ?>

            <p><strong>Submitted On:</strong>
                <?php echo htmlspecialchars($row['created_at']); ?>
            </p>

            <hr>

            <h3>Complaint Update History</h3>

            <?php
            $complaint_id = $row['complaint_id'];

            $history_sql = "SELECT
                                cu.old_status,
                                cu.new_status,
                                cu.remarks,
                                cu.updated_at,
                                u.name AS updated_by_name,
                                u.role AS updated_by_role
                            FROM complaint_updates cu
                            JOIN users u
                                ON cu.updated_by = u.user_id
                            WHERE cu.complaint_id = ?
                            ORDER BY cu.updated_at ASC";

            $history_stmt = $conn->prepare($history_sql);
            $history_stmt->bind_param("i", $complaint_id);
            $history_stmt->execute();

            $history_result = $history_stmt->get_result();

            if ($history_result->num_rows > 0) {

                while ($history = $history_result->fetch_assoc()) {
            ?>

                    <div class="history-item">

                        <p>
                            <strong>Status:</strong>
                            <?php echo htmlspecialchars($history['old_status'] ?? 'New'); ?>
                            →
                            <?php echo htmlspecialchars($history['new_status']); ?>
                        </p>

                        <p>
                            <strong>Remarks:</strong>
                            <?php echo htmlspecialchars($history['remarks'] ?? 'No remarks'); ?>
                        </p>

                        <p>
                            <strong>Updated By:</strong>
                            <?php echo htmlspecialchars($history['updated_by_name']); ?>
                            (<?php echo htmlspecialchars($history['updated_by_role']); ?>)
                        </p>

                        <p>
                            <strong>Date:</strong>
                            <?php echo htmlspecialchars($history['updated_at']); ?>
                        </p>

                    </div>

                    <hr>

            <?php
                }

            } else {
                echo "<p>No updates available yet.</p>";
            }

            $history_stmt->close();
            ?>

        </div>

    <?php } ?>

<?php } else { ?>

    <p>You have not submitted any complaints yet.</p>

<?php } ?>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>