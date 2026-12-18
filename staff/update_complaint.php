<?php
session_start();

include "../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit();
}

$staff_id = $_SESSION['user_id'];
$message = "";

// Process status update
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $complaint_id = (int)$_POST['complaint_id'];
    $new_status = $_POST['status'];
    $remarks = trim($_POST['remarks']);

    $allowed_statuses = ['In Progress', 'Resolved'];

    if (!in_array($new_status, $allowed_statuses, true)) {
        $message = "Invalid status selected.";
    } elseif ($remarks === "") {
        $message = "Please enter remarks.";
    } else {

        // Check whether complaint belongs to this staff member
        $check = $conn->prepare(
            "SELECT c.status
             FROM complaints c
             JOIN complaint_assignments a
             ON c.complaint_id = a.complaint_id
             WHERE c.complaint_id = ? AND a.staff_id = ?"
        );

        $check->bind_param("ii", $complaint_id, $staff_id);
        $check->execute();
        $complaint = $check->get_result()->fetch_assoc();
        $check->close();

        if (!$complaint) {
            $message = "Complaint not found or not assigned to you.";
        } else {

            $old_status = $complaint['status'];

            if ($old_status === 'Resolved') {
                $message = "This complaint is already resolved.";
            } elseif (
                $new_status === 'Resolved' &&
                $old_status !== 'In Progress'
            ) {
                $message = "Please mark the complaint In Progress first.";
            } else {

                $conn->begin_transaction();

                try {
                    $update = $conn->prepare(
                        "UPDATE complaints SET status = ? WHERE complaint_id = ?"
                    );
                    $update->bind_param("si", $new_status, $complaint_id);
                    $update->execute();
                    $update->close();

                    $history = $conn->prepare(
                        "INSERT INTO complaint_updates
                         (complaint_id, updated_by, old_status, new_status, remarks)
                         VALUES (?, ?, ?, ?, ?)"
                    );

                    $history->bind_param(
                        "iisss",
                        $complaint_id,
                        $staff_id,
                        $old_status,
                        $new_status,
                        $remarks
                    );

                    $history->execute();
                    $history->close();

                    $conn->commit();

                    $message = "Complaint status updated successfully!";
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = "Unable to update complaint. Please try again.";
                }
            }
        }
    }
}

// Fetch complaints assigned to this staff member
$sql = "SELECT c.complaint_id, c.title, c.status
        FROM complaints c
        JOIN complaint_assignments a
        ON c.complaint_id = a.complaint_id
        WHERE a.staff_id = ?
        ORDER BY c.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Update Complaint Status</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<h1>Update Complaint Status</h1>

<p><?php echo htmlspecialchars($message); ?></p>

<a href="dashboard.php">Back to Dashboard</a>

<?php if ($result->num_rows > 0) { ?>

    <?php while ($row = $result->fetch_assoc()) { ?>

        <div class="complaint-card">

            <h3><?php echo htmlspecialchars($row['title']); ?></h3>

            <p>
                Complaint ID:
                <?php echo $row['complaint_id']; ?>
            </p>

            <p>
                Current Status:
                <?php echo htmlspecialchars($row['status']); ?>
            </p>

            <?php if ($row['status'] !== 'Resolved') { ?>

                <form method="POST">

                    <input type="hidden"
                           name="complaint_id"
                           value="<?php echo $row['complaint_id']; ?>">

                    <label>New Status:</label>

                    <select name="status" required>
                        <?php if ($row['status'] === 'Assigned') { ?>
                            <option value="In Progress">In Progress</option>
                        <?php } elseif ($row['status'] === 'In Progress') { ?>
                            <option value="Resolved">Resolved</option>
                        <?php } ?>
                    </select>

                    <br><br>

                    <label>Remarks:</label>

                    <textarea name="remarks"
                              rows="3"
                              required
                              placeholder="Enter work details..."></textarea>

                    <br><br>

                    <button type="submit">Update Status</button>

                </form>

            <?php } else { ?>

                <p>Complaint resolved.</p>

            <?php } ?>

        </div>

    <?php } ?>

<?php } else { ?>

    <p>No assigned complaints available.</p>

<?php } ?>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>