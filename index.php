<?php
// index.php - Main Landing Page
require_once 'config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Enterprise Voting Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --dark: #1a1a2e;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }
        
        /* Navbar */
        .navbar {
            padding: 20px 0;
            transition: all 0.3s ease;
            background: transparent;
        }
        
        .navbar.scrolled {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 0;
        }
        
        .navbar.scrolled .nav-link {
            color: var(--dark);
        }
        
        .navbar.scrolled .navbar-brand {
            color: var(--primary);
        }
        
        .navbar-brand {
            font-size: 28px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .nav-link {
            font-weight: 500;
            margin: 0 15px;
            color: white;
            transition: all 0.3s;
        }
        
        .nav-link:hover {
            color: var(--primary);
        }
        
        /* Hero Section */
        .hero {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
        }
        
        .hero-content {
            padding-top: 120px;
            color: white;
        }
        
        .hero-title {
            font-size: 56px;
            font-weight: 800;
            margin-bottom: 24px;
            line-height: 1.2;
        }
        
        .hero-subtitle {
            font-size: 20px;
            margin-bottom: 32px;
            opacity: 0.9;
        }
        
        .hero-buttons .btn {
            padding: 14px 32px;
            border-radius: 50px;
            font-weight: 600;
            margin-right: 15px;
            transition: all 0.3s;
        }
        
        .btn-primary-custom {
            background: white;
            color: var(--primary);
            border: none;
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        
        .btn-outline-custom {
            border: 2px solid white;
            color: white;
            background: transparent;
        }
        
        .btn-outline-custom:hover {
            background: white;
            color: var(--primary);
            transform: translateY(-3px);
        }
        
        .hero-image {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
        
        /* Wave Effect */
        .wave {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            overflow: hidden;
            line-height: 0;
        }
        
        /* Features Section */
        .features {
            padding: 100px 0;
            background: #f8f9fa;
        }
        
        .section-title {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 16px;
            text-align: center;
        }
        
        .section-subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 60px;
        }
        
        .feature-card {
            background: white;
            border-radius: 20px;
            padding: 40px 30px;
            text-align: center;
            transition: all 0.3s;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            height: 100%;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
        }
        
        .feature-icon i {
            font-size: 40px;
            color: white;
        }
        
        .feature-title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 16px;
        }
        
        /* Stats Section */
        .stats-section {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            padding: 80px 0;
            color: white;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 8px;
        }
        
        .stat-label {
            font-size: 16px;
            opacity: 0.9;
        }
        
        /* Pricing Section */
        .pricing {
            padding: 100px 0;
            background: white;
        }
        
        .pricing-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border: 1px solid #e0e0e0;
            position: relative;
            height: 100%;
        }
        
        .pricing-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .pricing-card.popular {
            border: 2px solid var(--primary);
            transform: scale(1.05);
        }
        
        .popular-badge {
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--primary);
            color: white;
            padding: 5px 20px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .pricing-price {
            font-size: 48px;
            font-weight: 800;
            color: var(--primary);
            margin: 20px 0;
        }
        
        .pricing-price span {
            font-size: 16px;
            color: #666;
        }
        
        .pricing-features {
            list-style: none;
            padding: 0;
            margin: 30px 0;
        }
        
        .pricing-features li {
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .pricing-features i {
            color: #10b981;
            margin-right: 10px;
        }
        
        /* Testimonials */
        .testimonials {
            background: #f8f9fa;
            padding: 100px 0;
        }
        
        .testimonial-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .testimonial-text {
            font-size: 16px;
            line-height: 1.6;
            color: #666;
            margin-bottom: 20px;
        }
        
        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .testimonial-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 18px;
        }
        
        /* CTA Section */
        .cta {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            padding: 80px 0;
            color: white;
            text-align: center;
        }
        
        .cta h2 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        .cta .btn {
            background: white;
            color: var(--primary);
            padding: 14px 40px;
            border-radius: 50px;
            font-weight: 600;
            margin-top: 20px;
        }
        
        /* Footer */
        .footer {
            background: var(--dark);
            color: white;
            padding: 60px 0 20px;
        }
        
        .footer-logo {
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 20px;
            display: inline-block;
        }
        
        .footer-links h5 {
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .footer-links ul {
            list-style: none;
            padding: 0;
        }
        
        .footer-links li {
            margin-bottom: 10px;
        }
        
        .footer-links a {
            color: #aaa;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-links a:hover {
            color: white;
        }
        
        .social-links a {
            display: inline-block;
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            text-align: center;
            line-height: 40px;
            margin-right: 10px;
            transition: all 0.3s;
        }
        
        .social-links a:hover {
            background: var(--primary);
            transform: translateY(-3px);
        }
        
        .copyright {
            text-align: center;
            padding-top: 40px;
            margin-top: 40px;
            border-top: 1px solid rgba(255,255,255,0.1);
            color: #aaa;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 36px;
            }
            .pricing-card.popular {
                transform: scale(1);
            }
            .stat-number {
                font-size: 32px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg fixed-top" id="navbar">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-vote-yea me-2"></i> VoteSaaS
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
                    <li class="nav-item"><a class="nav-link" href="#pricing">Pricing</a></li>
                    <li class="nav-item"><a class="nav-link" href="#testimonials">Testimonials</a></li>
                    <li class="nav-item"><a class="nav-link" href="auth/login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="auth/register.php">Register</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 hero-content" data-aos="fade-right">
                    <h1 class="hero-title">Enterprise Voting Management System</h1>
                    <p class="hero-subtitle">Secure, transparent, and efficient election management for organisations of all sizes. Run flawless elections with our comprehensive voting platform.</p>
                    <div class="hero-buttons">
                        <a href="auth/register.php" class="btn btn-primary-custom">Get Started Free</a>
                        <a href="#features" class="btn btn-outline-custom">Learn More</a>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <img src="https://cdn-icons-png.flaticon.com/512/2933/2933248.png" alt="Voting" class="img-fluid hero-image">
                </div>
            </div>
        </div>
        <div class="wave">
            <svg viewBox="0 0 1200 120" preserveAspectRatio="none">
                <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z" fill="#f8f9fa"></path>
            </svg>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Powerful Features</h2>
            <p class="section-subtitle" data-aos="fade-up">Everything you need to manage elections seamlessly</p>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3 class="feature-title">Secure Voting</h3>
                        <p>End-to-end encryption, blockchain verification, and secure authentication methods to ensure vote integrity.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h3 class="feature-title">Real-Time Analytics</h3>
                        <p>Live dashboards, interactive charts, and comprehensive reports to track election progress.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-face-smile"></i>
                        </div>
                        <h3 class="feature-title">Face Authentication</h3>
                        <p>Advanced facial recognition technology to prevent voter fraud and ensure identity verification.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-qrcode"></i>
                        </div>
                        <h3 class="feature-title">QR Code Verification</h3>
                        <p>Unique QR codes for each voter for easy identification and verification at polling stations.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="500">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-database"></i>
                        </div>
                        <h3 class="feature-title">Audit Logs</h3>
                        <p>Complete tracking of all activities with detailed audit logs for transparency and compliance.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="600">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h3 class="feature-title">Export Reports</h3>
                        <p>Generate detailed reports in PDF and Excel formats for analysis and record keeping.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-3 col-6 stat-item" data-aos="zoom-in">
                    <div class="stat-number" id="statOrganisations">0</div>
                    <div class="stat-label">Organisations</div>
                </div>
                <div class="col-md-3 col-6 stat-item" data-aos="zoom-in" data-aos-delay="100">
                    <div class="stat-number" id="statUsers">0</div>
                    <div class="stat-label">Active Users</div>
                </div>
                <div class="col-md-3 col-6 stat-item" data-aos="zoom-in" data-aos-delay="200">
                    <div class="stat-number" id="statElections">0</div>
                    <div class="stat-label">Elections Held</div>
                </div>
                <div class="col-md-3 col-6 stat-item" data-aos="zoom-in" data-aos-delay="300">
                    <div class="stat-number" id="statVotes">0</div>
                    <div class="stat-label">Votes Cast</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Pricing Section -->
    <section id="pricing" class="pricing">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Simple, Transparent Pricing</h2>
            <p class="section-subtitle" data-aos="fade-up">Choose the plan that fits your organisation's needs</p>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="100">
                    <div class="pricing-card">
                        <h3>Free</h3>
                        <div class="pricing-price">$0<span>/month</span></div>
                        <ul class="pricing-features">
                            <li><i class="fas fa-check"></i> Up to 100 users</li>
                            <li><i class="fas fa-check"></i> Basic features</li>
                            <li><i class="fas fa-check"></i> Create elections</li>
                            <li><i class="fas fa-check"></i> Basic reports</li>
                            <li><i class="fas fa-check"></i> Email support</li>
                        </ul>
                        <a href="auth/register.php" class="btn btn-outline-custom" style="color: var(--primary); border-color: var(--primary);">Get Started</a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="200">
                    <div class="pricing-card">
                        <h3>Basic</h3>
                        <div class="pricing-price">$49<span>/month</span></div>
                        <ul class="pricing-features">
                            <li><i class="fas fa-check"></i> Up to 500 users</li>
                            <li><i class="fas fa-check"></i> All free features</li>
                            <li><i class="fas fa-check"></i> Advanced reports</li>
                            <li><i class="fas fa-check"></i> Priority email support</li>
                            <li><i class="fas fa-check"></i> API access</li>
                        </ul>
                        <a href="auth/register.php" class="btn btn-primary-custom" style="background: var(--primary); color: white;">Get Started</a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="300">
                    <div class="pricing-card popular">
                        <div class="popular-badge">Most Popular</div>
                        <h3>Premium</h3>
                        <div class="pricing-price">$99<span>/month</span></div>
                        <ul class="pricing-features">
                            <li><i class="fas fa-check"></i> Up to 1000 users</li>
                            <li><i class="fas fa-check"></i> All basic features</li>
                            <li><i class="fas fa-check"></i> Custom reports</li>
                            <li><i class="fas fa-check"></i> Priority support</li>
                            <li><i class="fas fa-check"></i> Advanced analytics</li>
                        </ul>
                        <a href="auth/register.php" class="btn btn-primary-custom" style="background: var(--primary); color: white;">Get Started</a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="400">
                    <div class="pricing-card">
                        <h3>Enterprise</h3>
                        <div class="pricing-price">Custom</div>
                        <ul class="pricing-features">
                            <li><i class="fas fa-check"></i> Unlimited users</li>
                            <li><i class="fas fa-check"></i> All premium features</li>
                            <li><i class="fas fa-check"></i> 24/7 support</li>
                            <li><i class="fas fa-check"></i> Dedicated account manager</li>
                            <li><i class="fas fa-check"></i> Custom solutions</li>
                        </ul>
                        <a href="contact.php" class="btn btn-outline-custom" style="color: var(--primary); border-color: var(--primary);">Contact Us</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section id="testimonials" class="testimonials">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">What Our Clients Say</h2>
            <p class="section-subtitle" data-aos="fade-up">Trusted by organisations worldwide</p>
            
            <div class="row">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="testimonial-card">
                        <div class="testimonial-text">
                            "This platform transformed how we conduct elections. The face verification feature eliminated all fraud concerns."
                        </div>
                        <div class="testimonial-author">
                            <div class="testimonial-avatar">RS</div>
                            <div>
                                <h6 class="mb-0">Rahul Sharma</h6>
                                <small class="text-muted">CEO, TechZone</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="testimonial-card">
                        <div class="testimonial-text">
                            "Excellent platform with great support. The real-time analytics helped us track election progress perfectly."
                        </div>
                        <div class="testimonial-author">
                            <div class="testimonial-avatar">PV</div>
                            <div>
                                <h6 class="mb-0">Priya Verma</h6>
                                <small class="text-muted">Director, Green Valley</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="testimonial-card">
                        <div class="testimonial-text">
                            "The QR code system made voter verification so easy. Our election turnout increased by 40%!"
                        </div>
                        <div class="testimonial-author">
                            <div class="testimonial-avatar">AK</div>
                            <div>
                                <h6 class="mb-0">Amit Kumar</h6>
                                <small class="text-muted">Dean, City College</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container" data-aos="fade-up">
            <h2>Ready to Get Started?</h2>
            <p>Join thousands of organisations using our platform for secure and transparent elections</p>
            <a href="auth/register.php" class="btn">Start Free Trial</a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="footer-logo">
                        <i class="fas fa-vote-yea me-2"></i> VoteSaaS
                    </div>
                    <p>Enterprise Voting Management System that makes elections secure, transparent, and efficient.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-github"></i></a>
                    </div>
                </div>
                <div class="col-md-2 mb-4">
                    <div class="footer-links">
                        <h5>Product</h5>
                        <ul>
                            <li><a href="#features">Features</a></li>
                            <li><a href="#pricing">Pricing</a></li>
                            <li><a href="#">Security</a></li>
                            <li><a href="#">Enterprise</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-2 mb-4">
                    <div class="footer-links">
                        <h5>Company</h5>
                        <ul>
                            <li><a href="#">About Us</a></li>
                            <li><a href="#">Blog</a></li>
                            <li><a href="#">Careers</a></li>
                            <li><a href="#">Contact</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="footer-links">
                        <h5>Contact Info</h5>
                        <ul>
                            <li><i class="fas fa-envelope me-2"></i> support@votesaas.com</li>
                            <li><i class="fas fa-phone me-2"></i> +1 (555) 123-4567</li>
                            <li><i class="fas fa-map-marker-alt me-2"></i> 123 Voting St, Election City</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="copyright">
                &copy; 2024 VoteSaaS. All rights reserved. | <a href="#">Privacy Policy</a> | <a href="#">Terms of Service</a>
            </div>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script>
        AOS.init({
            duration: 1000,
            once: true
        });
        
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
        
        // Animate stats counter
        function animateStats() {
            const stats = [
                { id: 'statOrganisations', target: 5000 },
                { id: 'statUsers', target: 250000 },
                { id: 'statElections', target: 15000 },
                { id: 'statVotes', target: 2500000 }
            ];
            
            stats.forEach(stat => {
                let current = 0;
                const increment = stat.target / 100;
                const element = document.getElementById(stat.id);
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= stat.target) {
                        element.textContent = stat.target.toLocaleString();
                        clearInterval(timer);
                    } else {
                        element.textContent = Math.floor(current).toLocaleString();
                    }
                }, 20);
            });
        }
        
        // Trigger animation when stats section is visible
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateStats();
                    observer.disconnect();
                }
            });
        });
        
        observer.observe(document.querySelector('.stats-section'));
    </script>
</body>
</html>