<?php

require_once "config/database.php";

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $department_id = (int) $_POST["department_id"];
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    // Check required fields
    if (
        empty($name) ||
        empty($email) ||
        empty($department_id) ||
        empty($password) ||
        empty($confirm_password)
    ) {
        $message = "Please fill in all fields.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "error";

    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $message_type = "error";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
        $message_type = "error";

    } else {

        // Check whether email already exists
        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {

            $message = "This email is already registered.";
            $message_type = "error";

        } else {

            // Securely hash the password
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert student into database
            $stmt = $conn->prepare(
                "INSERT INTO users
                (name, email, password, role, department_id)
                VALUES (?, ?, ?, 'student', ?)"
            );

            $stmt->bind_param(
                "sssi",
                $name,
                $email,
                $hashed_password,
                $department_id
            );

            if ($stmt->execute()) {
                $message = "Registration successful! You can now log in.";
                $message_type = "success";
            } else {
                $message = "Registration failed. Please try again.";
                $message_type = "error";
            }

            $stmt->close();
        }

        $check->close();
    }
}

// Fetch departments from database
$departments = $conn->query(
    "SELECT department_id, department_name
     FROM departments
     ORDER BY department_name"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Registration - CampusCare</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <div class="register-container">

        <div class="register-card">

            <h1>Student Registration</h1>

            <p class="form-subtitle">
                Create your CampusCare account
            </p>

            <?php if (!empty($message)) { ?>

                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>

            <?php } ?>

            <form method="POST" action="register.php">

                <label>Full Name</label>
                <input
                    type="text"
                    name="name"
                    placeholder="Enter your full name"
                    maxlength="100"
                    required
                >

                <label>Email Address</label>
                <input
                    type="email"
                    name="email"
                    placeholder="Enter your email"
                    maxlength="100"
                    required
                >

                <label>Department</label>
                <select name="department_id" required>

                    <option value="">Select Department</option>

                    <?php while ($dept = $departments->fetch_assoc()) { ?>

                        <option value="<?php echo $dept['department_id']; ?>">
                            <?php echo htmlspecialchars($dept['department_name']); ?>
                        </option>

                    <?php } ?>

                </select>

                <label>Password</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Create a password"
                    minlength="8"
                    required
                >

                <label>Confirm Password</label>
                <input
                    type="password"
                    name="confirm_password"
                    placeholder="Confirm your password"
                    minlength="8"
                    required
                >

                <button type="submit" class="submit-btn">
                    Register
                </button>

            </form>

            <p class="form-footer">
                Already have an account?
                <a href="login.php">Login here</a>
            </p>

            <p class="form-footer">
                <a href="index.php">Back to Home</a>
            </p>

        </div>

    </div>

</body>
</html>