<?php

session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

require_once "../config/database.php";

$message = "";
$error = "";

// Process complaint assignment
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $complaint_id = (int) $_POST["complaint_id"];
    $staff_id = (int) $_POST["staff_id"];
    $admin_id = (int) $_SESSION["user_id"];

    // Get complaint department and current status
    $check = $conn->prepare(
        "SELECT department_id, status
         FROM complaints
         WHERE complaint_id = ?"
    );

    $check->bind_param("i", $complaint_id);
    $check->execute();

    $complaint = $check->get_result()->fetch_assoc();
    $check->close();

    // Get selected staff details
    $staff_check = $conn->prepare(
        "SELECT department_id
         FROM users
         WHERE user_id = ? AND role = 'staff'"
    );

    $staff_check->bind_param("i", $staff_id);
    $staff_check->execute();

    $staff = $staff_check->get_result()->fetch_assoc();
    $staff_check->close();

    if (!$complaint) {

        $error = "Complaint not found.";

    } elseif (!$staff) {

        $error = "Selected staff member does not exist.";

    } elseif ($staff["department_id"] != $complaint["department_id"]) {

        $error = "Staff member must belong to the complaint department.";

    } else {

        // Check whether complaint is already assigned
        $existing = $conn->prepare(
            "SELECT assignment_id
             FROM complaint_assignments
             WHERE complaint_id = ?"
        );

        $existing->bind_param("i", $complaint_id);
        $existing->execute();

        $already_assigned = $existing->get_result()->num_rows > 0;
        $existing->close();

        if ($already_assigned) {

            $error = "This complaint is already assigned.";

        } else {

            // Save assignment and status history together
            $conn->begin_transaction();

            try {

                $assign = $conn->prepare(
                    "INSERT INTO complaint_assignments
                    (complaint_id, staff_id, assigned_by)
                    VALUES (?, ?, ?)"
                );

                $assign->bind_param(
                    "iii",
                    $complaint_id,
                    $staff_id,
                    $admin_id
                );

                if (!$assign->execute()) {
                    throw new Exception("Assignment failed.");
                }

                $assign->close();

                // Update complaint status
                $old_status = $complaint["status"];
                $new_status = "Assigned";

                $update = $conn->prepare(
                    "UPDATE complaints
                     SET status = ?
                     WHERE complaint_id = ?"
                );

                $update->bind_param(
                    "si",
                    $new_status,
                    $complaint_id
                );

                if (!$update->execute()) {
                    throw new Exception("Status update failed.");
                }

                $update->close();

                // Record the status change
                $remarks = "Complaint assigned to staff member.";

                $history = $conn->prepare(
                    "INSERT INTO complaint_updates
                    (complaint_id, updated_by, old_status, new_status, remarks)
                    VALUES (?, ?, ?, ?, ?)"
                );

                $history->bind_param(
                    "iisss",
                    $complaint_id,
                    $admin_id,
                    $old_status,
                    $new_status,
                    $remarks
                );

                if (!$history->execute()) {
                    throw new Exception("History update failed.");
                }

                $history->close();

                $conn->commit();

                $message = "Complaint assigned successfully!";

            } catch (Exception $e) {

                $conn->rollback();

                $error = "Assignment failed. Please try again.";
            }
        }
    }
}

// Fetch complaints that are not assigned yet
$sql = "SELECT
            c.complaint_id,
            c.title,
            c.priority,
            c.status,
            c.department_id,
            d.department_name,
            u.name AS student_name
        FROM complaints c
        JOIN departments d
            ON c.department_id = d.department_id
        JOIN users u
            ON c.user_id = u.user_id
        LEFT JOIN complaint_assignments a
            ON c.complaint_id = a.complaint_id
        WHERE a.assignment_id IS NULL
        ORDER BY c.created_at DESC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Assign Complaints - CampusCare</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="dashboard-container">

    <h1>Assign Complaints</h1>

    <p>Assign complaints to staff members in the correct department.</p>

    <a href="dashboard.php" class="register-btn">
        Back to Dashboard
    </a>

    <?php if ($message !== "") { ?>
        <p style="color:green;">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php } ?>

    <?php if ($error !== "") { ?>
        <p style="color:red;">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php } ?>

    <div class="complaint-list">

        <?php if ($result && $result->num_rows > 0) { ?>

            <?php while ($row = $result->fetch_assoc()) { ?>

                <div class="complaint-card">

                    <h3>
                        <?php echo htmlspecialchars($row["title"]); ?>
                    </h3>

                    <p>
                        <strong>Complaint ID:</strong>
                        <?php echo $row["complaint_id"]; ?>
                    </p>

                    <p>
                        <strong>Student:</strong>
                        <?php echo htmlspecialchars($row["student_name"]); ?>
                    </p>

                    <p>
                        <strong>Department:</strong>
                        <?php echo htmlspecialchars($row["department_name"]); ?>
                    </p>

                    <p>
                        <strong>Priority:</strong>
                        <?php echo htmlspecialchars($row["priority"]); ?>
                    </p>

                    <p>
                        <strong>Status:</strong>
                        <?php echo htmlspecialchars($row["status"]); ?>
                    </p>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="complaint_id"
                            value="<?php echo $row["complaint_id"]; ?>"
                        >

                        <label>Select Staff Member</label>

                        <select name="staff_id" required>

                            <option value="">Choose Staff</option>

                            <?php

                            $staff_query = $conn->prepare(
                                "SELECT user_id, name
                                 FROM users
                                 WHERE role = 'staff'
                                 AND department_id = ?
                                 ORDER BY name"
                            );

                            $staff_query->bind_param(
                                "i",
                                $row["department_id"]
                            );

                            $staff_query->execute();

                            $staff_result = $staff_query->get_result();

                            while ($staff_row = $staff_result->fetch_assoc()) {
                            ?>

                                <option value="<?php echo $staff_row["user_id"]; ?>">
                                    <?php echo htmlspecialchars($staff_row["name"]); ?>
                                </option>

                            <?php
                            }

                            $staff_query->close();
                            ?>

                        </select>

                        <button type="submit">
                            Assign Complaint
                        </button>

                    </form>

                </div>

            <?php } ?>

        <?php } else { ?>

            <p>All complaints have been assigned!</p>

        <?php } ?>

    </div>

</div>

</body>
</html>

<?php
$conn->close();
?>