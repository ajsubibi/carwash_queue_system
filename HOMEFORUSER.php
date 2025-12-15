<?php
// Home page for public customers
require_once 'config/session_config.php';
require_once 'classes/Service.php';

$service = new Service();
$services = $service->getAllServiceTypes();

// Check for role parameter to load appropriate CSS
$role = $_GET['role'] ?? 'default';
$cssFile = 'assets/css/style.css'; // default

if ($role === 'admin') {
    $cssFile = 'assets/css/unified-layout.css';
} elseif ($role === 'staff') {
    $cssFile = 'assets/css/unified-layout.css';
} elseif ($role === 'manager') {
    $cssFile = 'assets/css/unified-layout.css';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Wash Pro - Staff & Admin Portal</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="<?php echo $cssFile; ?>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        /* Back to Main Button */
        .back-to-main-btn-staff {
            position: fixed;
            top: 20px;
            left: 20px;
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            z-index: 9999;
            font-family: 'Poppins', sans-serif;
            opacity: 0;
            animation: fadeInDown 0.6s ease forwards;
        }

        .back-to-main-btn-staff:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        /* Remove header color - make it transparent */
        .header {
            background: transparent !important;
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 100;
            padding: 1rem 0;
        }

        .header .logo {
            color: white;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }

        .header-line {
            display: none;
        }

        /* Fix hero section */
        .hero {
            background-size: cover !important;
            background-position: center !important;
            background-repeat: no-repeat !important;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
        }

      
        /* Fix background image repeating */
        .hero {
            background-size: cover !important;
            background-position: center !important;
            background-repeat: no-repeat !important;
        }

        /* Remove conflicting hero background styles */

        /* Fade in animations */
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

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Login button animation */
        .btn-primary {
            opacity: 0;
            animation: fadeInUp 1s ease 0.7s forwards;
        }

    

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.08); }
        }

        /* Button ripple effect */
        .btn {
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn:hover::before {
            width: 300px;
            height: 300px;
        }

        /* Smooth scrolling */
        html {
            scroll-behavior: smooth;
        }

        /* Loading animation */
        .page-loader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #dfdce3ff 0%, #e9eaf1ff 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 99999;
            transition: opacity 0.5s ease;
        }

        .page-loader.hidden {
            opacity: 0;
            pointer-events: none;
        }

        .loader-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* RESPONSIVE DESIGN - Mobile & Tablet */
        @media (max-width: 1024px) {
            .services-grid {
                grid-template-columns: repeat(2, 1fr) !important;
            }

            .motivation-grid {
                grid-template-columns: 1fr !important;
            }
        }

        @media (max-width: 768px) {
            .hero h2 {
                font-size: 2rem !important;
            }

            .hero p {
                font-size: 1rem !important;
            }

            .features-grid {
                grid-template-columns: 1fr !important;
            }

            .services-grid {
                grid-template-columns: 1fr !important;
                gap: 1.5rem !important;
            }

            .motivation-grid {
                grid-template-columns: 1fr !important;
            }

            .back-to-main-btn-staff {
                top: 10px;
                left: 10px;
                padding: 8px 16px;
                font-size: 12px;
            }

            .logo {
                font-size: 1.2rem;
            }

            .portal-text {
                display: none;
            }

            .nav {
                flex-direction: row;
                gap: 0.5rem;
            }

            h3 {
                font-size: 1.8rem !important;
            }

            .feature-card {
                height: 250px;
            }
        }

        @media (max-width: 480px) {
            .hero h2 {
                font-size: 1.5rem !important;
            }

            .hero p {
                font-size: 0.9rem !important;
            }

            .hero {
                height: 70vh;
            }

            h3 {
                font-size: 1.5rem !important;
            }

            .btn {
                padding: 10px 20px;
                font-size: 14px;
            }

            .feature-card {
                height: 200px;
            }

            .service-card h4 {
                font-size: 16px !important;
            }

            .service-card p {
                font-size: 13px !important;
            }

            .motivation-card {
                padding: 1rem;
            }

            blockquote {
                font-size: 0.9rem !important;
            }
        }
    </style>
</head>
<body>
    <!-- Page Loader -->
    <div class="page-loader" id="pageLoader">
        <div class="loader-spinner"></div>
    </div>


    <header class="header">
        <div class="container">
            <nav class="nav">
                <div class="logo">Car Wash Pro <span class="portal-text">| Staff & Admin Portal</span></div>
                <a href="login/login.php" class="btn btn-primary">Login</a>
            </nav>
            <hr class="header-line">
        </div>
    </header>
    <main>
        <section class="hero" style="background-image: url('assets/images/Mercedes.jpg');">
            <div class="hero-overlay">
                <div class="container">
                    <h2>Welcome to Car Wash Pro</h2>
                    <p>Staff & Admin Portal - Access the management system.</p>
                </div>
            </div>
        </section>

        <section class="features scroll-reveal">
            <div class="container">
                <h3>
                    Why Choose Us?
                    <div></div>
                </h3>
                <div class="features-grid">
                    <div class="feature-card" style="background-image: url('assets/images/professional_admin.jpg');">
                        <div class="feature-overlay">
                            <h4>Expert Service</h4>
                            <p>Professional technicians using premium products and equipment.</p>
                        </div>
                    </div>
                    <div class="feature-card" style="background-image: url('assets/images/professional_staff.jpg');">
                        <div class="feature-overlay">
                            <h4>Quick & Efficient</h4>
                            <p>Fast service without compromising on quality.</p>
                        </div>
                    </div>
                    <div class="feature-card" style="background-image: url('assets/images/professional_main_admin.jpg');">
                        <div class="feature-overlay">
                            <h4>Affordable Prices</h4>
                            <p>Competitive pricing for all our services.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="motivation scroll-reveal">
            <div class="container">
                <h3>
                    Motivation for Our Team
                    <div></div>
                </h3>
                <div class="motivation-grid">
                    <div class="motivation-card">
                        <div class="motivation-content">
                            <h4>For Our Admins</h4>
                            <blockquote>"Leadership is not about being in charge. It's about taking care of those in your charge."</blockquote>
                            <cite>- Simon Sinek</cite>
                            <p>Keep driving excellence and inspiring our team to deliver the best service every day!</p>
                        </div>
                    </div>
                    <div class="motivation-card">
                        <div class="motivation-content">
                            <h4>For Our Staff</h4>
                            <blockquote>"The best way to predict the future is to create it."</blockquote>
                            <cite>- Peter Drucker</cite>
                            <p>Your dedication and hard work make every car shine and every customer smile. Keep pushing forward!</p>
                        </div>
                    </div>
                    <div class="motivation-card">
                        <div class="motivation-content">
                            <h4>Team Spirit</h4>
                            <blockquote>"Alone we can do so little; together we can do so much."</blockquote>
                            <cite>- Helen Keller</cite>
                            <p>United as a team, we achieve greatness. Let's continue to support each other and grow our business!</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="services scroll-reveal">
            <div class="container">
                <h3>
                    Our Services
                </h3>
                <div class="services-grid">
                    <div class="service-card">
                        <h4>Quick Wash</h4>
                        <p>Fast exterior wash</p>
                        <div class="service-details">
                            <span class="duration"><?php echo $services[0]['duration_minutes'] ?? 15; ?> min</span>
                            <span class="price">₱<?php echo number_format($services[0]['price'] ?? 150.00, 2); ?></span>
                        </div>
                    </div>
                    <div class="service-card">
                        <h4>Basic Wash</h4>
                        <p>Exterior wash and dry</p>
                        <div class="service-details">
                            <span class="duration"><?php echo $services[1]['duration_minutes'] ?? 30; ?> min</span>
                            <span class="price">₱<?php echo number_format($services[1]['price'] ?? 250.00, 2); ?></span>
                        </div>
                    </div>
                    <div class="service-card">
                        <h4>Full Service Wash</h4>
                        <p>Interior and exterior cleaning</p>
                        <div class="service-details">
                            <span class="duration"><?php echo $services[2]['duration_minutes'] ?? 60; ?> min</span>
                            <span class="price">₱<?php echo number_format($services[2]['price'] ?? 450.00, 2); ?></span>
                        </div>
                    </div>
                    <div class="service-card">
                        <h4>Deluxe Detailing</h4>
                        <p>Complete detailing service</p>
                        <div class="service-details">
                            <span class="duration"><?php echo $services[3]['duration_minutes'] ?? 120; ?> min</span>
                            <span class="price">₱<?php echo number_format($services[3]['price'] ?? 800.00, 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 Car Wash Pro. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Page loader
        window.addEventListener('load', function() {
            setTimeout(function() {
                document.getElementById('pageLoader').classList.add('hidden');
            }, 500);
        });

        // Scroll reveal animation
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('active');
                }
            });
        }, observerOptions);

        // Observe all scroll reveal elements
        document.querySelectorAll('.scroll-reveal').forEach(el => observer.observe(el));
        document.querySelectorAll('.feature-card').forEach(el => observer.observe(el));
        document.querySelectorAll('.motivation-card').forEach(el => observer.observe(el));
        document.querySelectorAll('.service-card').forEach(el => observer.observe(el));

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // Add ripple effect to buttons
        document.querySelectorAll('.btn').forEach(button => {
            button.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple');
                
                this.appendChild(ripple);
                
                setTimeout(() => ripple.remove(), 600);
            });
        });
    </script>
</body>
</html>