<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ma Banque - Votre partenaire financier de confiance</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary-color: #003d82;
            --secondary-color: #0066cc;
            --accent-color: #00a8e1;
            --gold-color: #d4af37;
            --dark-blue: #001f4d;
            --light-blue: #e6f2ff;
            --success-green: #00a651;
            --gray-100: #f8f9fa;
            --gray-300: #dee2e6;
            --gray-700: #495057;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--gray-700);
            overflow-x: hidden;
        }
        
        /* Header & Navigation */
        .header {
            background: linear-gradient(135deg, var(--dark-blue) 0%, var(--primary-color) 100%);
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }
        
        .navbar {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.2rem 2rem;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 28px;
            font-weight: 700;
            color: white;
            text-decoration: none;
        }
        
        .logo-icon {
            width: 50px;
            height: 50px;
            background: var(--gold-color);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
        }
        
        .nav-buttons {
            display: flex;
            gap: 15px;
        }
        
        .btn {
            padding: 12px 30px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-login {
            background: white;
            color: var(--primary-color);
        }
        
        .btn-login:hover {
            background: var(--light-blue);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255,255,255,0.3);
        }
        
        .btn-signup {
            background: var(--gold-color);
            color: white;
        }
        
        .btn-signup:hover {
            background: #c09d2f;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(212, 175, 55, 0.4);
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, var(--dark-blue) 0%, var(--primary-color) 50%, var(--secondary-color) 100%);
            padding: 140px 2rem 80px;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(0, 168, 225, 0.2) 0%, transparent 70%);
            border-radius: 50%;
            top: -200px;
            right: -200px;
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        .hero-content {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
        }
        
        .hero-text h1 {
            font-size: 52px;
            font-weight: 800;
            margin-bottom: 20px;
            line-height: 1.2;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        
        .hero-text .highlight {
            color: var(--gold-color);
        }
        
        .hero-text p {
            font-size: 20px;
            margin-bottom: 35px;
            opacity: 0.95;
            line-height: 1.7;
        }
        
        .hero-buttons {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .btn-primary {
            background: var(--gold-color);
            color: white;
            padding: 16px 40px;
            font-size: 18px;
        }
        
        .btn-primary:hover {
            background: #c09d2f;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.4);
        }
        
        .btn-secondary {
            background: transparent;
            color: white;
            border: 2px solid white;
            padding: 14px 38px;
            font-size: 18px;
        }
        
        .btn-secondary:hover {
            background: white;
            color: var(--primary-color);
            transform: translateY(-3px);
        }
        
        .hero-image {
            position: relative;
            z-index: 1;
        }
        
        .family-illustration {
            width: 100%;
            max-width: 550px;
            margin: 0 auto;
            filter: drop-shadow(0 10px 30px rgba(0,0,0,0.2));
        }
        
        /* Features Section */
        .features {
            padding: 80px 2rem;
            background: var(--gray-100);
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 60px;
        }
        
        .section-title h2 {
            font-size: 42px;
            color: var(--primary-color);
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        .section-title p {
            font-size: 18px;
            color: var(--gray-700);
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 35px;
        }
        
        .feature-card {
            background: white;
            padding: 40px 30px;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
            border-color: var(--accent-color);
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--accent-color), var(--secondary-color));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            color: white;
            margin-bottom: 25px;
            box-shadow: 0 6px 20px rgba(0, 168, 225, 0.3);
        }
        
        .feature-card h3 {
            color: var(--primary-color);
            font-size: 22px;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .feature-card p {
            color: var(--gray-700);
            line-height: 1.7;
        }
        
        /* Services Section */
        .services {
            padding: 80px 2rem;
            background: white;
        }
        
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 40px;
            margin-top: 50px;
        }
        
        .service-card {
            background: linear-gradient(135deg, var(--dark-blue) 0%, var(--primary-color) 100%);
            padding: 45px 35px;
            border-radius: 20px;
            color: white;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .service-card::before {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
            top: -100px;
            right: -100px;
        }
        
        .service-card:hover {
            transform: scale(1.05);
            box-shadow: 0 15px 40px rgba(0, 61, 130, 0.3);
        }
        
        .service-icon {
            font-size: 52px;
            margin-bottom: 20px;
            color: var(--gold-color);
        }
        
        .service-card h3 {
            font-size: 24px;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .service-card p {
            opacity: 0.9;
            line-height: 1.7;
            margin-bottom: 20px;
        }
        
        /* Trust Section */
        .trust {
            padding: 80px 2rem;
            background: var(--light-blue);
        }
        
        .trust-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .trust-image {
            width: 100%;
            max-width: 500px;
        }
        
        .trust-text h2 {
            font-size: 38px;
            color: var(--primary-color);
            margin-bottom: 25px;
            font-weight: 700;
        }
        
        .trust-text p {
            font-size: 18px;
            margin-bottom: 20px;
            line-height: 1.8;
        }
        
        .trust-points {
            margin-top: 30px;
        }
        
        .trust-point {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .trust-point-icon {
            width: 50px;
            height: 50px;
            background: var(--success-green);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            flex-shrink: 0;
        }
        
        .trust-point h4 {
            color: var(--primary-color);
            font-size: 19px;
            margin-bottom: 8px;
        }
        
        /* Stats Section */
        .stats {
            background: linear-gradient(135deg, var(--dark-blue) 0%, var(--primary-color) 100%);
            padding: 60px 2rem;
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 52px;
            font-weight: 800;
            color: var(--gold-color);
            margin-bottom: 10px;
        }
        
        .stat-label {
            font-size: 18px;
            opacity: 0.9;
        }
        
        /* CTA Section */
        .cta {
            padding: 100px 2rem;
            background: var(--gray-100);
            text-align: center;
        }
        
        .cta h2 {
            font-size: 42px;
            color: var(--primary-color);
            margin-bottom: 25px;
            font-weight: 700;
        }
        
        .cta p {
            font-size: 20px;
            margin-bottom: 40px;
            color: var(--gray-700);
        }
        
        /* Footer */
        .footer {
            background: var(--dark-blue);
            color: white;
            padding: 50px 2rem 25px;
        }
        
        .footer-content {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 30px;
        }
        
        .footer-section h3 {
            color: var(--gold-color);
            margin-bottom: 20px;
            font-size: 20px;
        }
        
        .footer-section ul {
            list-style: none;
        }
        
        .footer-section ul li {
            margin-bottom: 12px;
        }
        
        .footer-section a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-section a:hover {
            color: white;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid rgba(255,255,255,0.1);
            opacity: 0.7;
        }
        
        /* Responsive */
        @media (max-width: 968px) {
            .hero-content, .trust-content {
                grid-template-columns: 1fr;
            }
            
            .hero-text h1 {
                font-size: 36px;
            }
            
            .navbar {
                flex-wrap: wrap;
                justify-content: center;
                gap: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="navbar">
            <a href="index.php" class="logo">
                <div class="logo-icon">
                    <i class="fas fa-university"></i>
                </div>
                <span>Ma Banque</span>
            </a>
            <div class="nav-buttons">
                <a href="page de connexion.php" class="btn btn-login">
                    <i class="fas fa-sign-in-alt"></i> Connexion
                </a>
                <a href="page inscription.php" class="btn btn-signup">
                    <i class="fas fa-user-plus"></i> Ouvrir un compte
                </a>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <div class="hero-text">
                <h1>Votre <span class="highlight">avenir financier</span> commence ici</h1>
                <p>Découvrez une banque moderne qui place votre famille au centre de ses priorités. Solutions sur mesure, sécurité maximale et accompagnement personnalisé.</p>
                <div class="hero-buttons">
                    <a href="page inscription.php" class="btn btn-primary">
                        <i class="fas fa-rocket"></i> Démarrer maintenant
                    </a>
                    <a href="#features" class="btn btn-secondary">
                        <i class="fas fa-info-circle"></i> En savoir plus
                    </a>
                </div>
            </div>
            <div class="hero-image">
                <svg class="family-illustration" viewBox="0 0 500 400" xmlns="http://www.w3.org/2000/svg">
                    <!-- Arrière-plan -->
                    <circle cx="250" cy="200" r="180" fill="#e6f2ff" opacity="0.5"/>
                    
                    <!-- Papa -->
                    <ellipse cx="180" cy="260" rx="40" ry="50" fill="#003d82"/>
                    <circle cx="180" cy="200" r="35" fill="#ffcc99"/>
                    <circle cx="170" cy="195" r="4" fill="#333"/>
                    <circle cx="190" cy="195" r="4" fill="#333"/>
                    <path d="M 170 210 Q 180 215 190 210" stroke="#333" stroke-width="2" fill="none"/>
                    <rect x="165" y="175" width="30" height="20" rx="15" fill="#1a1a1a"/>
                    
                    <!-- Maman -->
                    <ellipse cx="260" cy="255" rx="40" ry="50" fill="#d4af37"/>
                    <circle cx="260" cy="200" r="35" fill="#ffcc99"/>
                    <circle cx="250" cy="195" r="4" fill="#333"/>
                    <circle cx="270" cy="195" r="4" fill="#333"/>
                    <path d="M 250 210 Q 260 215 270 210" stroke="#333" stroke-width="2" fill="none"/>
                    <path d="M 240 180 Q 260 170 280 180" stroke="#8B4513" stroke-width="8" fill="none" stroke-linecap="round"/>
                    
                    <!-- Enfant -->
                    <ellipse cx="340" cy="280" rx="30" ry="40" fill="#00a8e1"/>
                    <circle cx="340" cy="235" r="28" fill="#ffcc99"/>
                    <circle cx="332" cy="232" r="3" fill="#333"/>
                    <circle cx="348" cy="232" r="3" fill="#333"/>
                    <path d="M 332 245 Q 340 250 348 245" stroke="#333" stroke-width="2" fill="none"/>
                    <circle cx="340" cy="215" r="22" fill="#654321"/>
                    
                    <!-- Maison en fond -->
                    <rect x="80" y="100" width="120" height="90" fill="#ffffff" stroke="#003d82" stroke-width="3"/>
                    <polygon points="80,100 140,50 200,100" fill="#003d82"/>
                    <rect x="110" y="140" width="30" height="50" fill="#d4af37"/>
                    <rect x="150" y="120" width="25" height="25" fill="#00a8e1"/>
                    
                    <!-- Soleil -->
                    <circle cx="420" cy="80" r="30" fill="#FFD700"/>
                    <g fill="#FFD700">
                        <circle cx="420" cy="40" r="4"/>
                        <circle cx="420" cy="120" r="4"/>
                        <circle cx="380" cy="80" r="4"/>
                        <circle cx="460" cy="80" r="4"/>
                        <circle cx="390" cy="55" r="4"/>
                        <circle cx="450" cy="105" r="4"/>
                        <circle cx="390" cy="105" r="4"/>
                        <circle cx="450" cy="55" r="4"/>
                    </g>
                    
                    <!-- Coeurs/Love -->
                    <path d="M 220 160 Q 210 150 220 140 Q 230 150 220 160 Z" fill="#ff6b9d"/>
                    <path d="M 300 170 Q 290 160 300 150 Q 310 160 300 170 Z" fill="#ff6b9d"/>
                </svg>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="container">
            <div class="section-title">
                <h2>Pourquoi choisir Ma Banque ?</h2>
                <p>Des services pensés pour simplifier votre quotidien</p>
            </div>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Sécurité maximale</h3>
                    <p>Vos données sont protégées par les technologies de cryptage les plus avancées. Garantie et assurance sur tous vos comptes.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3>Banque mobile</h3>
                    <p>Gérez vos comptes depuis votre smartphone 24h/24. Application intuitive et rapide à votre service.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <h3>Cartes bancaires</h3>
                    <p>Carte Visa ou Mastercard gratuite avec plafonds personnalisables. Paiements sans contact et sécurisés.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3>Épargne rentable</h3>
                    <p>Comptes d'épargne avec taux attractifs. Faites fructifier votre argent en toute sérénité.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3>Support 24/7</h3>
                    <p>Notre équipe est à votre écoute jour et nuit. Assistance rapide et professionnelle garantie.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <h3>Virements instantanés</h3>
                    <p>Transférez de l'argent en quelques secondes vers n'importe quel compte. Gratuit et illimité.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="services">
        <div class="container">
            <div class="section-title">
                <h2>Nos services bancaires</h2>
                <p>Des solutions complètes pour tous vos besoins</p>
            </div>
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <h3>Comptes courants</h3>
                    <p>Compte bancaire avec carte gratuite, application mobile et conseiller dédié</p>
                </div>
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-piggy-bank"></i>
                    </div>
                    <h3>Comptes épargne</h3>
                    <p>Épargnez en toute simplicité avec des taux compétitifs et une disponibilité totale</p>
                </div>
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <h3>Crédits & Prêts</h3>
                    <p>Financez vos projets avec nos solutions de crédit personnalisées et avantageuses</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Trust Section -->
    <section class="trust">
        <div class="trust-content">
            <svg class="trust-image" viewBox="0 0 400 350" xmlns="http://www.w3.org/2000/svg">
                <!-- Illustration sécurité famille -->
                <circle cx="200" cy="175" r="150" fill="#003d82" opacity="0.1"/>
                
                <!-- Bouclier de sécurité -->
                <path d="M 200 80 L 240 100 L 240 160 Q 240 200 200 240 Q 160 200 160 160 L 160 100 Z" fill="#00a651" stroke="#003d82" stroke-width="4"/>
                <path d="M 185 150 L 195 160 L 220 130" stroke="#ffffff" stroke-width="8" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
                
                <!-- Personnages protégés -->
                <g transform="translate(120, 250)">
                    <circle cx="0" cy="0" r="18" fill="#ffcc99"/>
                    <ellipse cx="0" cy="25" rx="20" ry="25" fill="#003d82"/>
                </g>
                <g transform="translate(170, 250)">
                    <circle cx="0" cy="0" r="18" fill="#ffcc99"/>
                    <ellipse cx="0" cy="25" rx="20" ry="25" fill="#d4af37"/>
                </g>
                <g transform="translate(210, 250)">
                    <circle cx="0" cy="0" r="15" fill="#ffcc99"/>
                    <ellipse cx="0" cy="22" rx="16" ry="20" fill="#00a8e1"/>
                </g>
                <g transform="translate(250, 250)">
                    <circle cx="0" cy="0" r="15" fill="#ffcc99"/>
                    <ellipse cx="0" cy="22" rx="16" ry="20" fill="#ff6b9d"/>
                </g>
                
                <!-- Icônes sécurité -->
                <circle cx="80" cy="120" r="25" fill="#ffffff" stroke="#003d82" stroke-width="3"/>
                <text x="80" y="130" text-anchor="middle" font-size="24" fill="#003d82"></text>
                
                <circle cx="320" cy="120" r="25" fill="#ffffff" stroke="#003d82" stroke-width="3"/>
                <text x="320" y="130" text-anchor="middle" font-size="24" fill="#003d82"></text>
                
                <circle cx="80" cy="220" r="25" fill="#ffffff" stroke="#003d82" stroke-width="3"/>
                <text x="80" y="230" text-anchor="middle" font-size="24" fill="#003d82"></text>
                
                <circle cx="320" cy="220" r="25" fill="#ffffff" stroke="#003d82" stroke-width="3"/>
                <text x="320" y="230" text-anchor="middle" font-size="24" fill="#003d82"></text>
            </svg>
            
            <div class="trust-text">
                <h2>Une banque de confiance pour votre famille</h2>
                <p>Depuis plus de 20 ans, nous accompagnons des milliers de familles dans la gestion de leurs finances avec professionnalisme et transparence.</p>
                
                <div class="trust-points">
                    <div class="trust-point">
                        <div class="trust-point-icon">
                            <i class="fas fa-check"></i>
                        </div>
                        <div>
                            <h4>Agréée par l'ACPR</h4>
                            <p>Régulée et contrôlée par les autorités bancaires françaises</p>
                        </div>
                    </div>
                    <div class="trust-point">
                        <div class="trust-point-icon">
                            <i class="fas fa-check"></i>
                        </div>
                        <div>
                            <h4>Garantie des dépôts</h4>
                            <p>Vos dépôts sont garantis jusqu'à 100 000€ par le FGDR</p>
                        </div>
                    </div>
                    <div class="trust-point">
                        <div class="trust-point-icon">
                            <i class="fas fa-check"></i>
                        </div>
                        <div>
                            <h4>Protection des données</h4>
                            <p>Conformité RGPD et cryptage bancaire de niveau militaire</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-number">500K+</div>
                <div class="stat-label">Clients satisfaits</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">20+</div>
                <div class="stat-label">Années d'expérience</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">98%</div>
                <div class="stat-label">Taux de satisfaction</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">24/7</div>
                <div class="stat-label">Support disponible</div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <h2>Prêt à rejoindre Ma Banque ?</h2>
        <p>Ouvrez votre compte en 5 minutes et profitez de tous nos services dès aujourd'hui</p>
        <a href="page inscription.php" class="btn btn-primary" style="font-size: 20px; padding: 18px 50px;">
            <i class="fas fa-rocket"></i> Ouvrir mon compte gratuitement
        </a>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>Ma Banque</h3>
                <p>Votre partenaire financier de confiance pour construire l'avenir de votre famille.</p>
            </div>
            <div class="footer-section">
                <h3>Services</h3>
                <ul>
                    <li><a href="#">Comptes bancaires</a></li>
                    <li><a href="#">Épargne</a></li>
                    <li><a href="#">Crédits</a></li>
                    <li><a href="#">Assurances</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Aide</h3>
                <ul>
                    <li><a href="#">Centre d'aide</a></li>
                    <li><a href="#">FAQ</a></li>
                    <li><a href="#">Nous contacter</a></li>
                    <li><a href="#">Sécurité</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Légal</h3>
                <ul>
                    <li><a href="#">Mentions légales</a></li>
                    <li><a href="#">CGU</a></li>
                    <li><a href="#">Politique de confidentialité</a></li>
                    <li><a href="#">Cookies</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 Ma Banque. Tous droits réservés. | Établissement de crédit agréé par l'ACPR</p>
        </div>
    </footer>
</body>
</html>
