<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthCare Plus - Medical Record System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            list-style: none;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            transition: opacity 0.3s;
            font-weight: 500;
        }

        .nav-links a:hover { opacity: 0.8; }

        .cta-buttons {
            display: flex;
            gap: 1rem;
        }

        .btn {
            padding: 0.7rem 1.5rem;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: white;
            color: #667eea;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .btn-outline {
            background: transparent;
            color: white;
            border: 2px solid white;
        }

        .btn-outline:hover {
            background: white;
            color: #667eea;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.9), rgba(118, 75, 162, 0.9)),
                        url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 600"><rect fill="%23f0f4f8" width="1200" height="600"/></svg>');
            padding: 6rem 20px;
            text-align: center;
            color: white;
        }

        .hero-content {
            max-width: 800px;
            margin: 0 auto;
        }

        .hero h1 {
            font-size: 3rem;
            margin-bottom: 1.5rem;
            animation: fadeInUp 1s;
        }

        .hero p {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            animation: fadeInUp 1s 0.2s backwards;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            animation: fadeInUp 1s 0.4s backwards;
        }

        /* Features Section */
        .features {
            padding: 5rem 20px;
            background: #f8f9fa;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .section-title {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #2d3748;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }

        .feature-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            text-align: center;
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: white;
            font-size: 2rem;
        }

        .feature-card h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: #2d3748;
        }

        /* Portal Access Section */
        .portal-access {
            padding: 5rem 20px;
            background: white;
        }

        .portal-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .portal-card {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 2.5rem;
            border-radius: 15px;
            text-align: center;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .portal-card:nth-child(2) {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .portal-card:nth-child(3) {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }

        .portal-card:nth-child(4) {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }

        .portal-card:hover {
            transform: scale(1.05);
        }

        .portal-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .portal-card h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        /* Stats Section */
        .stats {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 4rem 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .stat-item h3 {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }

        /* Footer */
        .footer {
            background: #2d3748;
            color: white;
            padding: 3rem 20px;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .footer h4 {
            margin-bottom: 1rem;
        }

        .footer a {
            color: #cbd5e0;
            text-decoration: none;
            display: block;
            margin-bottom: 0.5rem;
        }

        .footer a:hover { color: white; }

        .footer-bottom {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #4a5568;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .nav-links { display: none; }
            .hero h1 { font-size: 2rem; }
            .hero p { font-size: 1.1rem; }
            .hero-buttons { flex-direction: column; }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="nav-container">
            <div class="logo">
                <i class="fas fa-hospital"></i>
                <span>HealthCare Plus</span>
            </div>
            <ul class="nav-links">
                <li><a href="#home">Home</a></li>
                <li><a href="#services">Services</a></li>
                <li><a href="#portals">Patient Portal</a></li>
                <li><a href="#contact">Contact</a></li>
            </ul>
            <div class="cta-buttons">
                <a href="user_login.php" class="btn btn-primary">Login</a>
                <a href="user_register.php" class="btn btn-outline">Register</a>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-content">
            <h1>Your Health, Our Priority</h1>
            <p>Access your medical records securely anytime, anywhere. Connect with healthcare professionals and manage your health journey digitally.</p>
            <div class="hero-buttons">
                <a href="user_register.php" class="btn btn-primary">Get Started</a>
                <a href="#portals" class="btn btn-outline">Learn More</a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="services">
        <div class="container">
            <h2 class="section-title">Why Choose HealthCare Plus?</h2>
            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Secure & Private</h3>
                    <p>Your medical data is encrypted and protected with industry-leading security standards.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>24/7 Access</h3>
                    <p>View your medical records, prescriptions, and lab results anytime from anywhere.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <h3>Expert Care</h3>
                    <p>Connect with qualified doctors and healthcare professionals instantly.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <h3>Easy Scheduling</h3>
                    <p>Book appointments online and manage your healthcare schedule efficiently.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Portal Access Section -->
    <section class="portal-access" id="portals">
        <div class="container">
            <h2 class="section-title">Access Your Portal</h2>
            <div class="portal-grid">
                <a href="user_login.php?role=patient" class="portal-card">
                    <div class="portal-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <h3>Patient Portal</h3>
                    <p>Access your health records and manage appointments</p>
                </a>
                <a href="user_login.php?role=doctor" class="portal-card">
                    <div class="portal-icon">
                        <i class="fas fa-stethoscope"></i>
                    </div>
                    <h3>Doctor Portal</h3>
                    <p>Manage patient care and medical documentation</p>
                </a>
                <a href="user_login.php?role=nurse" class="portal-card">
                    <div class="portal-icon">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <h3>Nurse Portal</h3>
                    <p>Update vitals and assist in patient care</p>
                </a>
                <a href="user_login.php?role=receptionist" class="portal-card">
                    <div class="portal-icon">
                        <i class="fas fa-desktop"></i>
                    </div>
                    <h3>Staff Portal</h3>
                    <p>Manage registrations and appointments</p>
                </a>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <h3>15K+</h3>
                    <p>Active Patients</p>
                </div>
                <div class="stat-item">
                    <h3>50+</h3>
                    <p>Medical Experts</p>
                </div>
                <div class="stat-item">
                    <h3>99.9%</h3>
                    <p>Uptime</p>
                </div>
                <div class="stat-item">
                    <h3>24/7</h3>
                    <p>Support Available</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer" id="contact">
        <div class="footer-content">
            <div>
                <h4>HealthCare Plus</h4>
                <p>Providing quality healthcare services with cutting-edge technology.</p>
            </div>
            <div>
                <h4>Quick Links</h4>
                <a href="#home">Home</a>
                <a href="#services">Services</a>
                <a href="user_login.php">Patient Login</a>
                <a href="user_register.php">Register</a>
            </div>
            <div>
                <h4>Contact Us</h4>
                <p><i class="fas fa-phone"></i> +92 321 1234567</p>
                <p><i class="fas fa-envelope"></i> info@healthcareplus.com</p>
                <p><i class="fas fa-map-marker-alt"></i> Karachi, Pakistan</p>
            </div>
            <div>
                <h4>Office Hours</h4>
                <p>Monday - Friday: 8AM - 8PM</p>
                <p>Saturday: 9AM - 5PM</p>
                <p>Sunday: Emergency Only</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 HealthCare Plus. All rights reserved. | <a href="#">Privacy Policy</a> | <a href="#">Terms of Service</a></p>
        </div>
    </footer>
</body>
</html>