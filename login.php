<?php

session_start();

require_once "config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    // Find student using email
    $stmt = $conn->prepare(
        "SELECT user_id, name, email, password, role
         FROM users
         WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $user = $result->fetch_assoc();

        // Verify password
        if (
            password_verify($password, $user["password"])
            && $user["role"] == "student"
        ) {

            // Create session
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["name"] = $user["name"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

            // Redirect to student dashboard
            header("Location: student/dashboard.php");
            exit();

        } else {
            $message = "Invalid email or password.";
        }

    } else {
        $message = "Invalid email or password.";
    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Login - CampusCare</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <div class="register-container">

        <div class="register-card">

            <h1>Student Login</h1>

            <p class="form-subtitle">
                Welcome back to CampusCare
            </p>

            <?php if (!empty($message)) { ?>

                <div class="message error">
                    <?php echo htmlspecialchars($message); ?>
                </div>

            <?php } ?>

            <form method="POST" action="login.php">

                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    placeholder="Enter your registered email"
                    required
                >

                <label>Password</label>

                <input
                    type="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                >

                <button type="submit" class="submit-btn">
                    Login
                </button>

            </form>

            <p class="form-footer">
                Don't have an account?
                <a href="register.php">Register here</a>
            </p>

            <p class="form-footer">
                <a href="index.php">Back to Home</a>
            </p>

        </div>

    </div>

</body>
</html>