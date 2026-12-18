<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CampusCare | Campus Complaint Management System</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background: #f5f8ff;
            color: #1e293b;
        }

        /* Navigation */

        .navbar {
            background: white;
            padding: 17px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
            position: sticky;
            top: 0;
            z-index: 100;
            gap: 20px;
        }

        .logo {
            color: #1746a2;
            font-size: 25px;
            font-weight: bold;
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 28px;
        }

        .nav-links a {
            text-decoration: none;
            color: #475569;
            font-size: 14px;
            font-weight: 600;
        }

        .nav-links a:hover {
            color: #2563eb;
        }

        .nav-buttons {
            display: flex;
            gap: 9px;
            align-items: center;
            flex-wrap: wrap;
        }

        .login-btn,
        .register-btn {
            text-decoration: none;
            padding: 10px 14px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: bold;
        }

        .login-btn {
            color: #1746a2;
            border: 1px solid #1746a2;
        }

        .login-btn:hover {
            background: #eaf1ff;
        }

        .register-btn {
            background: #1746a2;
            color: white;
        }

        .register-btn:hover {
            background: #12377f;
        }

        /* Hero Section */

        .hero {
            background: linear-gradient(120deg, #12377f, #3478d4);
            color: white;
            padding: 95px 8%;
            text-align: center;
        }

        .tagline {
            display: inline-block;
            background: #ffffff20;
            border: 1px solid #ffffff45;
            padding: 9px 17px;
            border-radius: 25px;
            font-size: 12px;
            letter-spacing: 1.5px;
            font-weight: bold;
            margin-bottom: 23px;
        }

        .hero h1 {
            font-size: 45px;
            line-height: 1.25;
            margin-bottom: 20px;
        }

        .hero h1 span {
            display: block;
            color: #c9ddff;
        }

        .hero p {
            max-width: 650px;
            margin: 0 auto 30px;
            color: #e4edff;
            font-size: 16px;
            line-height: 1.8;
        }

        .primary-btn {
            display: inline-block;
            background: white;
            color: #1746a2;
            padding: 14px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            transition: 0.2s;
        }

        .primary-btn:hover {
            background: #eaf1ff;
            transform: translateY(-2px);
        }

        /* Common Section */

        .section {
            padding: 70px 8%;
            text-align: center;
        }

        .section-heading {
            color: #173b75;
            font-size: 29px;
            margin-bottom: 12px;
        }

        .section-subtitle {
            color: #64748b;
            font-size: 15px;
            line-height: 1.7;
            margin-bottom: 35px;
        }

        /* Login Options */

        .login-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 23px;
            max-width: 1100px;
            margin: auto;
        }

        .login-card {
            background: white;
            padding: 30px 23px;
            border-radius: 13px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 5px 18px rgba(15, 40, 80, 0.05);
            transition: 0.25s;
        }

        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(15, 40, 80, 0.10);
        }

        .role-icon {
            width: 58px;
            height: 58px;
            margin: 0 auto 17px;
            border-radius: 15px;
            background: #e8f0ff;
            color: #1746a2;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 27px;
        }

        .login-card h3 {
            color: #1e3a68;
            font-size: 20px;
            margin-bottom: 12px;
        }

        .login-card p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.7;
            min-height: 70px;
            margin-bottom: 20px;
        }

        .card-btn {
            display: inline-block;
            background: #1746a2;
            color: white;
            padding: 11px 20px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .card-btn:hover {
            background: #12377f;
        }

        /* About */

        .about {
            background: white;
        }

        .about-content {
            max-width: 800px;
            margin: auto;
        }

        .about-content p {
            color: #64748b;
            font-size: 15px;
            line-height: 1.9;
        }

        /* Features */

        .feature-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            max-width: 1150px;
            margin: auto;
        }

        .feature-card {
            background: white;
            padding: 25px 18px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            text-align: left;
            box-shadow: 0 4px 15px rgba(15, 40, 80, 0.04);
        }

        .feature-card h3 {
            color: #1e3a68;
            font-size: 17px;
            margin-bottom: 12px;
        }

        .feature-card p {
            color: #64748b;
            font-size: 13px;
            line-height: 1.8;
        }

        /* Footer */

        footer {
            background: #102e60;
            color: white;
            text-align: center;
            padding: 25px 15px;
            font-size: 13px;
        }

        footer p {
            color: #dbeafe;
            line-height: 1.7;
        }

        /* Responsive Design */

        @media (max-width: 1000px) {
            .navbar {
                flex-wrap: wrap;
            }

            .nav-buttons {
                justify-content: center;
            }

            .feature-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 700px) {
            .navbar {
                justify-content: center;
                text-align: center;
            }

            .nav-links {
                justify-content: center;
                gap: 20px;
            }

            .nav-buttons {
                width: 100%;
            }

            .hero {
                padding: 70px 20px;
            }

            .hero h1 {
                font-size: 33px;
            }

            .login-container {
                grid-template-columns: 1fr;
            }

            .feature-container {
                grid-template-columns: 1fr;
            }

            .section {
                padding: 55px 20px;
            }
        }
    </style>
</head>

<body>

    <!-- Navigation Bar -->

    <header>
        <nav class="navbar">

            <div class="logo">CampusCare</div>

            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="#features">Features</a></li>
            </ul>

            <div class="nav-buttons">
                <a href="login.php" class="login-btn">Student Login</a>
                <a href="admin/login.php" class="login-btn">Admin Login</a>
                <a href="staff/login.php" class="login-btn">Staff Login</a>
                <a href="register.php" class="register-btn">Register</a>
            </div>

        </nav>
    </header>

    <!-- Hero Section -->

    <section class="hero">

        <div class="hero-content">

            <p class="tagline">YOUR CAMPUS, YOUR VOICE</p>

            <h1>
                Making Campus Life
                <span>Better Together</span>
            </h1>

            <p>
                Report campus problems, track complaints,
                and help create a better learning environment.
                CampusCare connects students, administrators
                and staff through one simple platform.
            </p>

            <a href="register.php" class="primary-btn">
                Get Started →
            </a>

        </div>

    </section>

    <!-- Login Options -->

    <section class="section login-options">

        <h2 class="section-heading">Welcome to CampusCare</h2>

        <p class="section-subtitle">
            Choose your role to access the CampusCare platform.
        </p>

        <div class="login-container">

            <div class="login-card">

                <div class="role-icon">🎓</div>

                <h3>Student</h3>

                <p>
                    Submit campus complaints, track their status
                    and share feedback after resolution.
                </p>

                <a href="login.php" class="card-btn">
                    Student Login
                </a>

            </div>

            <div class="login-card">

                <div class="role-icon">🛡️</div>

                <h3>Administrator</h3>

                <p>
                    Manage complaints, assign department staff
                    and monitor campus complaint reports.
                </p>

                <a href="admin/login.php" class="card-btn">
                    Admin Login
                </a>

            </div>

            <div class="login-card">

                <div class="role-icon">👨‍💼</div>

                <h3>Department Staff</h3>

                <p>
                    View assigned complaints, update progress
                    and help resolve campus issues.
                </p>

                <a href="staff/login.php" class="card-btn">
                    Staff Login
                </a>

            </div>

        </div>

    </section>

    <!-- About Section -->

    <section class="section about" id="about">

        <div class="about-content">

            <h2 class="section-heading">About CampusCare</h2>

            <p class="section-subtitle">
                A smarter way to manage campus complaints.
            </p>

            <p>
                CampusCare is a digital Campus Complaint Management
                System designed to make reporting and resolving
                campus issues easier. Students can submit complaints
                and track their progress, while administrators can
                assign complaints to the appropriate departments.
                Department staff can manage assigned complaints
                and update their resolution status.
            </p>

        </div>

    </section>

    <!-- Features Section -->

    <section class="section features" id="features">

        <h2 class="section-heading">Our Key Features</h2>

        <p class="section-subtitle">
            Everything needed to make campus issue management easier.
        </p>

        <div class="feature-container">

            <div class="feature-card">
                <h3>📝 Submit Complaints</h3>
                <p>
                    Report problems related to classrooms,
                    hostels, internet and campus facilities.
                </p>
            </div>

            <div class="feature-card">
                <h3>📊 Track Status</h3>
                <p>
                    Monitor complaint progress from submission
                    to resolution.
                </p>
            </div>

            <div class="feature-card">
                <h3>🏢 Department Assignment</h3>
                <p>
                    Direct complaints to the appropriate
                    department for action.
                </p>
            </div>

            <div class="feature-card">
                <h3>⭐ Give Feedback</h3>
                <p>
                    Share your experience after a complaint
                    has been resolved.
                </p>
            </div>

        </div>

    </section>

    <!-- Footer -->

    <footer>
        <p>
            &copy; <?php echo date("Y"); ?>
            CampusCare - Campus Complaint Management System
        </p>
        <p>Making campus life better, together.</p>
    </footer>

</body>
</html