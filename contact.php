<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | IMS Pro Enterprise Intelligence</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome 6.5.2 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        :root {
            --bg-deep: #03050a;
            --bg-surface: #080c18;
            --bg-card: #0e1526;
            --border-glass: rgba(255, 255, 255, 0.08);
            --border-glass-hover: rgba(99, 102, 241, 0.4);
            --primary-indigo: #6366f1;
            --primary-hover: #4f46e5;
            --accent-cyan: #06b6d4;
            --accent-purple: #a855f7;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --gradient-main: linear-gradient(135deg, #6366f1 0%, #a855f7 50%, #06b6d4 100%);
            --gradient-glow: radial-gradient(circle, rgba(99, 102, 241, 0.2) 0%, rgba(3, 5, 10, 0) 70%);
            --gradient-card-border: linear-gradient(135deg, rgba(99, 102, 241, 0.3), rgba(168, 85, 247, 0.1), rgba(6, 182, 212, 0.3));
        }

        * {
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        body {
            background-color: var(--bg-deep);
            color: var(--text-main);
            overflow-x: hidden;
            margin: 0;
            padding: 0;
        }

        .ambient-glow {
            position: absolute;
            width: 700px;
            height: 700px;
            background: var(--gradient-glow);
            top: -200px;
            right: -200px;
            z-index: 0;
            pointer-events: none;
            filter: blur(80px);
        }

        .ambient-glow-bottom {
            position: absolute;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(6, 182, 212, 0.12) 0%, rgba(3, 5, 10, 0) 70%);
            bottom: 50px;
            left: -150px;
            z-index: 0;
            pointer-events: none;
            filter: blur(70px);
        }

        .navbar {
            background: rgba(8, 12, 24, 0.85) !important;
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-glass);
            padding: 1.1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.4rem;
            letter-spacing: -0.03em;
            color: #fff !important;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
        }

        .brand-icon-box {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.25), rgba(168, 85, 247, 0.25));
            border: 1px solid rgba(99, 102, 241, 0.4);
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #818cf8;
            font-size: 1.05rem;
            box-shadow: 0 4px 20px rgba(99, 102, 241, 0.25);
        }

        .nav-link {
            color: var(--text-muted) !important;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.25s ease;
            margin-left: 0.5rem;
            padding: 0.5rem 0.85rem !important;
            border-radius: 8px;
        }

        .nav-link:hover, .nav-link.active {
            color: #fff !important;
            background: rgba(255, 255, 255, 0.05);
        }

        .page-header {
            padding: 6.5rem 0 3.5rem 0;
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .badge-sem {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.45rem 1.1rem;
            background: rgba(99, 102, 241, 0.1);
            border: 1px solid rgba(99, 102, 241, 0.3);
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #818cf8;
            margin-bottom: 1.5rem;
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.1);
        }

        .page-header h1 {
            font-size: 3.5rem;
            font-weight: 800;
            letter-spacing: -0.035em;
            margin-bottom: 1.2rem;
        }

        .page-header h1 span {
            background: var(--gradient-main);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .page-header p {
            color: var(--text-muted);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.7;
        }

        .content-section {
            padding: 2rem 0 7rem 0;
            position: relative;
            z-index: 1;
        }

        /* Glass Card Wrapper with Gradient Border Effect */
        .contact-card-wrapper {
            position: relative;
            border-radius: 30px;
            background: var(--gradient-card-border);
            padding: 1px;
            box-shadow: 0 40px 80px -20px rgba(0, 0, 0, 0.7);
            height: 100%;
        }

        .contact-card {
            background: linear-gradient(145deg, var(--bg-surface), var(--bg-card));
            border-radius: 29px;
            padding: 3.5rem;
            height: 100%;
        }

        .form-control, .form-control:focus {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-glass);
            color: #fff;
            border-radius: 14px;
            padding: 0.9rem 1.1rem;
            font-size: 0.95rem;
            transition: all 0.25s ease;
        }

        .form-control:focus {
            border-color: rgba(99, 102, 241, 0.5);
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.2);
            background: rgba(255, 255, 255, 0.05);
        }

        .form-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            letter-spacing: -0.01em;
        }

        .btn-submit {
            background: var(--primary-indigo);
            color: #fff;
            border: none;
            padding: 0.95rem 1.5rem;
            border-radius: 14px;
            font-weight: 700;
            font-size: 0.95rem;
            width: 100%;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 10px 25px -5px rgba(99, 102, 241, 0.5);
        }

        .btn-submit:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -5px rgba(99, 102, 241, 0.7);
        }

        .info-item {
            display: flex;
            align-items: flex-start;
            gap: 1.25rem;
            margin-bottom: 2.2rem;
            padding-bottom: 2.2rem;
            border-bottom: 1px solid var(--border-glass);
        }

        .info-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .info-icon {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            background: rgba(99, 102, 241, 0.1);
            border: 1px solid rgba(99, 102, 241, 0.25);
            color: #818cf8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.15);
        }

        .info-content h5 {
            font-size: 1.1rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.35rem;
            letter-spacing: -0.01em;
        }

        .info-content p {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin: 0;
            line-height: 1.6;
        }

        footer {
            background: var(--bg-surface);
            border-top: 1px solid var(--border-glass);
            padding: 4.5rem 0;
            text-align: center;
            position: relative;
            z-index: 1;
        }

        footer h4 {
            font-size: 1.25rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
        }

        footer p {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin: 0.3rem 0;
        }
    </style>
    <link rel="stylesheet" href="assets/ims-design-system.css">
    <script src="assets/ims-navigation.js" defer></script>
</head>
<body>

    <div class="ambient-glow"></div>
    <div class="ambient-glow-bottom"></div>

    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <div class="brand-icon-box">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
                IMS Pro
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu" aria-controls="navbarMenu" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarMenu">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="contact.php">Contact</a>
                    </li>
                    <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                        <a href="user/login.php" class="btn btn-sm btn-primary px-3 py-2" style="background: var(--primary-indigo); border: none; border-radius: 10px; font-weight: 600;">Sign In</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <header class="page-header">
        <div class="container">
            <div class="badge-sem">
                <i class="fa-solid fa-headset"></i> Support & Inquiries
            </div>
            <h1>Get in Touch with <span>Our Team</span></h1>
            <p>Have questions regarding the IMS Pro architecture, system deployment, or project review? Drop us a message below.</p>
        </div>
    </header>

    <section class="content-section">
        <div class="container">
            <div class="row g-5">
                <!-- Contact Information Column -->
                <div class="col-lg-5">
                    <div class="contact-card-wrapper">
                        <div class="contact-card">
                            <h3 class="text-white fw-bold mb-4" style="letter-spacing: -0.02em;">Contact Information</h3>
                            
                            <div class="info-item">
                                <div class="info-icon">
                                    <i class="fa-solid fa-location-dot"></i>
                                </div>
                                <div class="info-content">
                                    <h5>Project Location</h5>
                                    <p>Academic Department & Workspace Hub, Semester 5 Capstone Center.</p>
                                </div>
                            </div>

                            <div class="info-item">
                                <div class="info-icon" style="background: rgba(6, 182, 212, 0.1); color: var(--accent-cyan); border-color: rgba(6, 182, 212, 0.25); box-shadow: 0 4px 15px rgba(6, 182, 212, 0.15);">
                                    <i class="fa-solid fa-envelope"></i>
                                </div>
                                <div class="info-content">
                                    <h5>Support Email</h5>
                                    <p>support@imspro-workspace.local</p>
                                </div>
                            </div>

                            <div class="info-item">
                                <div class="info-icon" style="background: rgba(168, 85, 247, 0.1); color: #c084fc; border-color: rgba(168, 85, 247, 0.25); box-shadow: 0 4px 15px rgba(168, 85, 247, 0.15);">
                                    <i class="fa-solid fa-clock"></i>
                                </div>
                                <div class="info-content">
                                    <h5>Response Hours</h5>
                                    <p>Monday – Friday: 9:00 AM – 6:00 PM</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Form Column -->
                <div class="col-lg-7">
                    <div class="contact-card-wrapper">
                        <div class="contact-card">
                            <h3 class="text-white fw-bold mb-4" style="letter-spacing: -0.02em;">Send a Message</h3>
                            
                            <form action="#" method="POST">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Your Name</label>
                                        <input type="text" class="form-control" placeholder="John Doe" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" class="form-control" placeholder="john@example.com" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Subject</label>
                                    <input type="text" class="form-control" placeholder="Project Inquiry / Feedback" required>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">Message</label>
                                    <textarea class="form-control" rows="5" placeholder="Write your message here..." required></textarea>
                                </div>

                                <button type="submit" class="btn-submit">
                                    <i class="fa-solid fa-paper-plane me-2"></i> Send Message
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <h4>
                <i class="fa-solid fa-boxes-stacked" style="color: #818cf8;"></i> IMS Pro
            </h4>
            <p>Enterprise Inventory Intelligence & Management System</p>
            <p style="margin-top: 1rem; opacity: 0.6;">&copy; 2026 IMS Pro. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>