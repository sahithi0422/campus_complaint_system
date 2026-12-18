<?php

session_start();

// Only admins can access this page
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

require_once "../config/database.php";

$message = "";
$error = "";

// Add a new staff member
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $department_id = (int) $_POST["department_id"];
    $password = $_POST["password"];

    if (
        $name === "" ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $department_id <= 0 ||
        strlen($password) < 8
    ) {
        $error = "Enter valid details. Password must contain at least 8 characters.";

    } else {

        // Check whether email already exists
        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();

        $existing = $check->get_result();

        if ($existing->num_rows > 0) {

            $error = "This email is already registered.";

        } else {

            // Verify that selected department exists
            $dept = $conn->prepare(
                "SELECT department_id FROM departments WHERE department_id = ?"
            );

            $dept->bind_param("i", $department_id);
            $dept->execute();

            $dept_result = $dept->get_result();

            if ($dept_result->num_rows === 0) {

                $error = "Please select a valid department.";

            } else {

                // Securely hash the password
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Insert staff account
                $stmt = $conn->prepare(
                    "INSERT INTO users
                    (name, email, password, role, department_id)
                    VALUES (?, ?, ?, 'staff', ?)"
                );

                $stmt->bind_param(
                    "sssi",
                    $name,
                    $email,
                    $hashed_password,
                    $department_id
                );

                if ($stmt->execute()) {
                    $message = "Staff account created successfully!";
                } else {
                    $error = "Unable to create staff account.";
                }

                $stmt->close();
            }

            $dept->close();
        }

        $check->close();
    }
}

// Fetch departments for dropdown
$departments = $conn->query(
    "SELECT department_id, department_name
     FROM departments
     ORDER BY department_name"
);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Staff - CampusCare</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="form-container">

    <h2>Add Staff Member</h2>

    <p>Create accounts for college department staff.</p>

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

    <form method="POST">

        <label>Staff Name</label>
        <input
            type="text"
            name="name"
            placeholder="Enter staff name"
            required
        >

        <label>Staff Email</label>
        <input
            type="email"
            name="email"
            placeholder="Enter staff email"
            required
        >

        <label>Department</label>

        <select name="department_id" required>
            <option value="">Select Department</option>

            <?php while ($row = $departments->fetch_assoc()) { ?>

                <option value="<?php echo $row["department_id"]; ?>">
                    <?php echo htmlspecialchars($row["department_name"]); ?>
                </option>

            <?php } ?>

        </select>

        <label>Password</label>
        <input
            type="password"
            name="password"
            placeholder="Minimum 8 characters"
            minlength="8"
            required
        >

        <button type="submit">Create Staff Account</button>

    </form>

    <p>
        <a href="dashboard.php">Back to Admin Dashboard</a>
    </p>

</div>

</body>
</html>

<?php
$conn->close();
?>