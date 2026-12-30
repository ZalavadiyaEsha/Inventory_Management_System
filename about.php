<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | IMS Pro Enterprise Intelligence</title>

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
            --bg-deep: #05070f;
            --bg-surface: #0b101d;
            --bg-card: #111827;
            --border-glass: rgba(255, 255, 255, 0.07);
            --border-glass-hover: rgba(99, 102, 241, 0.3);
            --primary-indigo: #6366f1;
            --primary-hover: #4f46e5;
            --accent-cyan: #06b6d4;
            --accent-purple: #a855f7;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --gradient-main: linear-gradient(135deg, #6366f1 0%, #a855f7 50%, #06b6d4 100%);
            --gradient-glow: radial-gradient(circle, rgba(99, 102, 241, 0.15) 0%, rgba(5, 7, 15, 0) 70%);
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
            width: 600px;
            height: 600px;
            background: var(--gradient-glow);
            top: -150px;
            left: -150px;
            z-index: 0;
            pointer-events: none;
            filter: blur(60px);
        }

        .navbar {
            background: rgba(11, 16, 29, 0.85) !important;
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
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(168, 85, 247, 0.2));
            border: 1px solid rgba(99, 102, 241, 0.4);
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #818cf8;
            font-size: 1.05rem;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2);
        }

        .nav-link {
            color: var(--text-muted) !important;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.2s ease;
            margin-left: 0.5rem;
            padding: 0.5rem 0.85rem !important;
            border-radius: 8px;
        }

        .nav-link:hover, .nav-link.active {
            color: #fff !important;
            background: rgba(255, 255, 255, 0.05);
        }

        .page-header {
            padding: 6rem 0 3rem 0;
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .badge-sem {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.4rem 1rem;
            background: rgba(99, 102, 241, 0.1);
            border: 1px solid rgba(99, 102, 241, 0.3);
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #818cf8;
            margin-bottom: 1.5rem;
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
            max-width: 650px;
            margin: 0 auto;
            line-height: 1.7;
        }

        .content-section {
            padding: 3rem 0 7rem 0;
            position: relative;
            z-index: 1;
        }

        .vision-card {
            background: linear-gradient(145deg, var(--bg-surface), var(--bg-card));
            border: 1px solid var(--border-glass);
            border-radius: 28px;
            padding: 3.5rem;
            box-shadow: 0 30px 60px -15px rgba(0, 0, 0, 0.6);
            margin-bottom: 3rem;
            position: relative;
        }

        .vision-card h3 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 1.25rem;
        }

        .vision-card p {
            color: var(--text-muted);
            font-size: 1.05rem;
            line-height: 1.8;
            margin-bottom: 1.5rem;
        }

        .tech-stack-box {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-glass);
            border-radius: 20px;
            padding: 2rem;
            height: 100%;
        }

        .value-box {
            background: var(--bg-surface);
            border: 1px solid var(--border-glass);
            border-radius: 22px;
            padding: 2.5rem 2rem;
            height: 100%;
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .value-box:hover {
            border-color: var(--border-glass-hover);
            transform: translateY(-6px);
            background: var(--bg-card);
            box-shadow: 0 25px 50px -15px rgba(0, 0, 0, 0.6);
        }

        .value-icon {
            width: 54px;
            height: 54px;
            border-radius: 16px;
            background: rgba(99, 102, 241, 0.1);
            border: 1px solid rgba(99, 102, 241, 0.2);
            color: #818cf8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
        }

        .value-box h4 {
            font-size: 1.2rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.85rem;
        }

        .value-box p {
            color: var(--text-muted);
            font-size: 0.92rem;
            line-height: 1.65;
            margin: 0;
        }

        footer {
            background: var(--bg-surface);
            border-top: 1px solid var(--border-glass);
            padding: 4rem 0;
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
                        <a class="nav-link active" href="about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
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
            <h1>Engineered for Control, <span>Built for Scale</span></h1>
            <p>Discover the system objectives, architectural choices, and structural foundation driving the IMS Pro inventory system.</p>
        </div>
    </header>

    <section class="content-section">
        <div class="container">
            <div class="vision-card">
                <div class="row align-items-center g-5">
                    <div class="col-lg-7">
                        <h3>About the Project Architecture</h3>
                        <p>
                            <strong>IMS Pro</strong> is designed as a robust enterprise management platform tailored for academic and industrial operational setups. The project solves common inventory challenges such as stock-outs, delayed adjustments, and tracking discrepancies across distributed supply nodes.
                        </p>
                        <p>
                            By separating user environments from administrative oversight, the platform enforces proper privilege segregation, ensuring that operational logs remain accurate, secure, and fully auditable.
                        </p>
                    </div>
                    <div class="col-lg-5">
                        <div class="tech-stack-box">
                            <h5 class="text-white mb-3 fw-bold"><i class="fa-solid fa-code text-indigo me-2"></i> Tech Stack Overview</h5>
                            <ul class="list-unstyled text-muted mb-0 small" style="line-height: 2.2;">
                                <li><i class="fa-solid fa-check text-success me-2"></i> Frontend: Bootstrap 5 & Custom Glassmorphism</li>
                                <li><i class="fa-solid fa-check text-success me-2"></i> Core Backend: Native PHP 8+ Architecture</li>
                                <li><i class="fa-solid fa-check text-success me-2"></i> Database: MySQLi with Prepared Statements</li>
                                <li><i class="fa-solid fa-check text-success me-2"></i> Auth Layer: Password Hashing & Role Control</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="value-box">
                        <div class="value-icon">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <h4>Strict Data Security</h4>
                        <p>Incorporates strong cryptographic hashing regimens and strict prepared statement database calls to block common vulnerabilities.</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="value-box">
                        <div class="value-icon" style="background: rgba(6, 182, 212, 0.1); color: var(--accent-cyan); border-color: rgba(6, 182, 212, 0.2);">
                            <i class="fa-solid fa-bolt"></i>
                        </div>
                        <h4>Instant Telemetry</h4>
                        <p>Real-time item count adjustments update instantaneously upon processing checkout logs and distribution requests.</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="value-box">
                        <div class="value-icon" style="background: rgba(168, 85, 247, 0.1); color: #c084fc; border-color: rgba(168, 85, 247, 0.2);">
                            <i class="fa-solid fa-chart-line"></i>
                        </div>
                        <h4>Executive Insights</h4>
                        <p>Clean dashboard overviews designed to cut down operational friction and deliver immediate clarity during heavy transactions.</p>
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