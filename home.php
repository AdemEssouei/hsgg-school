<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

if ($user['role'] === 'admin') {
    header('Location: admin.php');
    exit;
}

$userEmail = $user['email'];

// Load subjects from database
$db = getDB();
$stmt = $db->query("SELECT * FROM subjects ORDER BY name ASC");
$subjects = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HSGG - Bildung für die Zukunft</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            color: #333;
            line-height: 1.6;
        }

        /* Header & Nav */
        header {
            background: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.25rem;
            font-weight: bold;
            color: #2c5f7f;
        }

        .logo-img {
            height: 50px;
            width: auto;
        }

        /* Navigation Links */
        .nav-links {
            display: flex;
            list-style: none;
            gap: 2rem;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: #666;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: #2c5f7f;
        }

        .apply-btn {
            background: #2c5f7f;
            color: white !important;
            padding: 0.65rem 1.5rem;
            border-radius: 5px;
        }

        .apply-btn:hover {
            background: #1e4459;
        }

        /* Mobile Menu */
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.8rem;
            color: #2c5f7f;
            cursor: pointer;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 4rem 0 6rem;
            text-align: center;
        }

        .hero h1 {
            font-size: 2.5rem;
            color: #2c5f7f;
            margin-bottom: 1rem;
        }

        .hero p {
            font-size: 1.2rem;
            color: #666;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Programs Grid */
        .programs {
            padding: 4rem 0;
        }

        .programs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .program-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .program-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .program-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .program-content {
            padding: 2rem;
        }

        .program-content h3 {
            color: #2c5f7f;
            font-size: 1.5rem;
            margin-bottom: 0.75rem;
        }

        .program-content p {
            color: #666;
            margin-bottom: 1.5rem;
        }

        .program-features {
            list-style: none;
            margin-bottom: 1.5rem;
        }

        .program-features li {
            padding: 0.5rem 0;
            color: #555;
            padding-left: 1.5rem;
            position: relative;
        }

        .program-features li:before {
            content: "✓";
            color: #2c5f7f;
            font-weight: bold;
            position: absolute;
            left: 0;
        }

        .learn-more-btn {
            display: block;
            width: 100%;
            background: #2c5f7f;
            color: white;
            text-align: center;
            padding: 0.85rem;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.3s;
        }

        .learn-more-btn:hover {
            background: #1e4459;
        }

        /* About Section */
        .about-section {
            background: #f8f9fa;
            padding: 4rem 0;
        }

        .about-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
        }

        .about-text h2 {
            color: #2c5f7f;
            font-size: 2rem;
            margin-bottom: 1.5rem;
        }

        .about-text p {
            margin-bottom: 1rem;
            font-size: 1.1rem;
            color: #555;
        }

        .about-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            margin-top: 2rem;
        }

        .stat-item {
            text-align: center;
            padding: 1.5rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #2c5f7f;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        /* Contact Section */
        .contact-section {
            padding: 4rem 0;
            background: white;
        }

        .contact-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
        }

        .contact-info h2 {
            color: #2c5f7f;
            font-size: 2rem;
            margin-bottom: 1.5rem;
        }

        .contact-details {
            margin-top: 2rem;
        }

        .contact-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1.5rem;
        }

        .contact-icon {
            background: #2c5f7f;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            flex-shrink: 0;
        }

        .contact-text h4 {
            color: #333;
            margin-bottom: 0.25rem;
        }

        .contact-text p {
            color: #666;
        }

        .contact-form {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 10px;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: bold;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .form-group textarea {
            height: 150px;
            resize: vertical;
        }

        .submit-btn {
            background: #2c5f7f;
            color: white;
            padding: 0.75rem 2rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            transition: background 0.3s;
        }

        .submit-btn:hover {
            background: #1e4459;
        }

        footer {
            background: #2c5f7f;
            color: white;
            text-align: center;
            padding: 2rem 0;
            margin-top: 4rem;
        }

        /* Mobile Optimizations */
        @media (max-width: 768px) {
            .container {
                padding: 0 1.5rem;
            }

            .menu-toggle {
                display: block;
            }

            .nav-links {
                display: none;
                width: 100%;
                flex-direction: column;
                margin-top: 1rem;
                padding-top: 1rem;
                border-top: 1px solid #eee;
                gap: 0;
            }

            .nav-links.active {
                display: flex;
                animation: slideDown 0.3s ease-out;
            }

            .nav-links li {
                width: 100%;
                text-align: center;
            }

            .nav-links a,
            .nav-links .user-info {
                display: block;
                padding: 1rem 0;
                width: 100%;
                border-bottom: 1px solid #f9f9f9;
            }

            .apply-btn {
                background: none;
                color: #2c5f7f !important;
                font-weight: bold;
                padding: 1rem 0;
            }

            .hero h1 {
                font-size: 2rem;
            }

            .programs-grid {
                grid-template-columns: 1fr;
            }

            .about-content,
            .contact-content {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .about-stats {
                grid-template-columns: 1fr;
            }

            .contact-item {
                flex-direction: row;
            }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>
    <header>
        <nav class="container">
            <div class="logo">
                <img src="images/HSGG-Logo.png" alt="HSGG Logo" class="logo-img">
                <span>HSGG</span>
            </div>

            <button class="menu-toggle" id="mobile-menu-btn" aria-label="Menu">☰</button>

            <ul class="nav-links" id="nav-links">
                <li><a href="home.php">Startseite</a></li>
                <li><a href="#about">Über uns</a></li>
                <li><a href="#programs">Fächer</a></li>
                <li><a href="#contact">Kontakt</a></li>
                <li class="user-info" style="color: #666; font-size: 0.9rem;">
                    <?php echo htmlspecialchars($userEmail); ?>
                </li>
                <li><a href="logout.php" class="apply-btn">Abmelden</a></li>
            </ul>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Willkommen bei HSGG</h1>
            <p>Lernen für die Zukunft - mit Freude und Erfolg</p>
        </div>
    </section>

    <!-- About Section -->
    <section class="about-section" id="about">
        <div class="container">
            <div class="about-content">
                <div class="about-text">
                    <h2>Über uns</h2>
                    <p>Die <strong>Hermann-Stockmann-Gesamtschule (HSGG)</strong> ist eine innovative
                        Bildungseinrichtung, die seit über 50 Jahren junge Menschen auf ihrem Bildungsweg begleitet.
                        Unser Ziel ist es, eine inspirierende Lernumgebung zu schaffen, in der jede Schülerin und jeder
                        Schüler ihr volles Potenzial entfalten kann.</p>
                    <p>Unser Motto "Bildung mit Herz und Verstand" spiegelt sich in unserem ganzheitlichen Ansatz wider.
                        Wir verbinden akademische Exzellenz mit sozialem Engagement und individueller Förderung.</p>
                    <p>Unser engagiertes Lehrerkollegium besteht aus erfahrenen Pädagogen, die kontinuierlich an
                        Fortbildungen teilnehmen, um modernste Unterrichtsmethoden anzuwenden.</p>

                    <div class="about-stats">
                        <div class="stat-item">
                            <div class="stat-number">1.250+</div>
                            <div class="stat-label">Schülerinnen & Schüler</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">85</div>
                            <div class="stat-label">Lehrkräfte</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">98%</div>
                            <div class="stat-label">Empfehlungsrate</div>
                        </div>
                    </div>
                </div>
                <div>
                    <img src="images/HSGG-Logo.png" alt="HSGG Schule"
                        style="width: 100%; border-radius: 10px; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
                </div>
            </div>
        </div>
    </section>

    <!-- Subjects Section -->
    <section class="programs" id="programs">
        <div class="container">
            <h2 style="text-align: center; color: #2c5f7f; font-size: 2rem; margin-bottom: 3rem;">Unsere Fächer</h2>
            <div class="programs-grid">
                <?php foreach ($subjects as $subj): ?>
                    <div class="program-card">
                        <img src="<?php echo htmlspecialchars($subj['image_url'] ?: 'https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?w=600&h=400&fit=crop'); ?>"
                            alt="<?php echo htmlspecialchars($subj['name']); ?>" class="program-image">
                        <div class="program-content">
                            <h3><?php echo htmlspecialchars($subj['name']); ?></h3>
                            <p><?php echo htmlspecialchars($subj['description']); ?></p>
                            <ul class="program-features">
                                <?php if ($subj['features']): ?>
                                    <?php $features = explode('|', $subj['features']); ?>
                                    <?php foreach ($features as $feature): ?>
                                        <li><?php echo htmlspecialchars(trim($feature)); ?></li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                            <a href="subject.php?slug=<?php echo htmlspecialchars($subj['slug']); ?>"
                                class="learn-more-btn">Mehr erfahren</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section" id="contact">
        <div class="container">
            <div class="contact-content">
                <div class="contact-info">
                    <h2>Kontaktieren Sie uns</h2>
                    <p>Wir freuen uns auf Ihre Fragen, Anregungen und Feedback. Unser Sekretariat ist für Sie da.</p>

                    <div class="contact-details">
                        <div class="contact-item">
                            <div class="contact-icon">📍</div>
                            <div class="contact-text">
                                <h4>Adresse</h4>
                                <p>Hermann-Stockmann-Gesamtschule<br>Musterstraße 123<br>50674 Köln</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">📞</div>
                            <div class="contact-text">
                                <h4>Telefon</h4>
                                <p>+49 (0)221 12345678<br>Mo-Fr: 8:00 - 16:00 Uhr</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">📧</div>
                            <div class="contact-text">
                                <h4>Email</h4>
                                <p>info@hsgg.de<br>sekretariat@hsgg.de</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">🕒</div>
                            <div class="contact-text">
                                <h4>Sprechzeiten</h4>
                                <p>Elternsprechzeiten:<br>Dienstag: 14:00 - 17:00<br>Donnerstag: 15:00 - 18:00</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="contact-form">
                    <h3 style="color: #2c5f7f; margin-bottom: 1.5rem;">Nachricht senden</h3>
                    <form id="contactForm">
                        <div class="form-group">
                            <label for="name">Name *</label>
                            <input type="text" id="name" name="name" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email"
                                value="<?php echo htmlspecialchars($userEmail); ?>" readonly
                                style="background-color: #e9ecef; cursor: not-allowed;">
                        </div>

                        <div class="form-group">
                            <label for="subject">Betreff</label>
                            <input type="text" id="subject" name="subject">
                        </div>

                        <div class="form-group">
                            <label for="message">Nachricht *</label>
                            <textarea id="message" name="message" required></textarea>
                        </div>

                        <button type="submit" class="submit-btn">Nachricht senden</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <p>&copy; 2025 Hermann-Stockmann-Gesamtschule (HSGG). Alle Rechte vorbehalten.</p>
            <p style="margin-top: 1rem; font-size: 0.9rem; opacity: 0.8;">
                <a href="#" style="color: white; margin: 0 1rem;">Datenschutz</a> |
                <a href="#" style="color: white; margin: 0 1rem;">Impressum</a> |
                <a href="#" style="color: white; margin: 0 1rem;">AGB</a>
            </p>
        </div>
    </footer>

    <script>
        // Toggle mobile menu
        const menuBtn = document.getElementById('mobile-menu-btn');
        const navLinks = document.getElementById('nav-links');

        menuBtn.addEventListener('click', () => {
            navLinks.classList.toggle('active');
        });

        // Close menu when a link is clicked
        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', () => {
                navLinks.classList.remove('active');
            });
        });

        // Contact Form Handling (AJAX)
        document.getElementById('contactForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerText;

            submitBtn.disabled = true;
            submitBtn.innerText = 'Wird gesendet...';

            fetch('send_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        alert(result.message);
                        this.reset();
                    } else {
                        alert('Fehler: ' + (result.error || 'Ein unbekannter Fehler ist aufgetreten.'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Es gab ein Problem beim Senden Ihrer Nachricht. Bitte versuchen Sie es später erneut.');
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerText = originalText;
                });
        });

        // Smooth Scrolling for Anchor Links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                if (targetId === '#') return;

                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    const headerOffset = 80;
                    const elementPosition = targetElement.getBoundingClientRect().top;
                    const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

                    window.scrollTo({
                        top: offsetPosition,
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>

</html>