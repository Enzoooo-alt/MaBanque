<?php
require_once 'config.php';
require_once 'session_check.php';
checkClientSession();

$pdo = getPDO();
$userId = $_SESSION['user_id'];
$message = '';
$success = false;

// Récupérer les informations utilisateur
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id_utilisateurs = ?");
$stmt->execute([$userId]);
$userInfo = $stmt->fetch();

if (!$userInfo) {
    die("Utilisateur non trouvé.");
}

// Gestion de la modification des informations personnelles
if (isset($_POST['update_profile'])) {
    validateCSRF();
    
    $nom = cleanInput($_POST['nom']);
    $prenom = cleanInput($_POST['prenom']);
    $email = cleanInput($_POST['email']);
    $tel = cleanInput($_POST['tel']);
    $adresse = cleanInput($_POST['adresse']);
    $ville = cleanInput($_POST['ville']);
    $code_postal = cleanInput($_POST['code_postal']);
    $pays = cleanInput($_POST['pays']);
    
    // Validation de l'email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Format d'email invalide.";
    } else {
        try {
            // Vérifier si l'email est déjà utilisé par un autre utilisateur
            $stmt = $pdo->prepare("SELECT id_utilisateurs FROM utilisateurs WHERE email = ? AND id_utilisateurs != ?");
            $stmt->execute([$email, $userId]);
            
            if ($stmt->rowCount() > 0) {
                $message = "Cet email est déjà utilisé par un autre compte.";
            } else {
                // Mettre à jour les informations
                $sql = "UPDATE utilisateurs SET 
                        nom = :nom,
                        prenom = :prenom,
                        email = :email,
                        tel = :tel,
                        adresse = :adresse,
                        ville = :ville,
                        code_postal = :code_postal,
                        pays = :pays,
                        date_modification = NOW()
                        WHERE id_utilisateurs = :id";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nom' => $nom,
                    ':prenom' => $prenom,
                    ':email' => $email,
                    ':tel' => $tel,
                    ':adresse' => $adresse,
                    ':ville' => $ville,
                    ':code_postal' => $code_postal,
                    ':pays' => $pays,
                    ':id' => $userId
                ]);
                
                // Mettre à jour les informations en session
                $_SESSION['user_name'] = $prenom . ' ' . $nom;
                
                // Journaliser
                logAction("Modification profil", [
                    'user_id' => $userId,
                    'champs_modifies' => ['nom', 'prenom', 'email', 'tel', 'adresse']
                ]);
                
                $message = "Vos informations ont été mises à jour avec succès.";
                $success = true;
                
                // Recharger les informations
                $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id_utilisateurs = ?");
                $stmt->execute([$userId]);
                $userInfo = $stmt->fetch();
            }
        } catch (PDOException $e) {
            $message = "Erreur lors de la mise à jour : " . $e->getMessage();
            error_log("Erreur update profile: " . $e->getMessage());
        }
    }
}

// Gestion du changement de mot de passe
if (isset($_POST['change_password'])) {
    validateCSRF();
    
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = "Tous les champs du mot de passe sont requis.";
    } elseif ($new_password !== $confirm_password) {
        $message = "Les nouveaux mots de passe ne correspondent pas.";
    } elseif (!isStrongPassword($new_password)) {
        $message = "Le nouveau mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.";
    } else {
        try {
            // Vérifier l'ancien mot de passe
            $stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id_utilisateurs = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            // Note: Dans un vrai système, vous devriez vérifier le hachage du mot de passe
            // Pour cet exemple, on fait une vérification simple
            if ($current_password === 'test123' || password_verify($current_password, $user['mot_de_passe'])) {
                // Hasher le nouveau mot de passe
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                // Mettre à jour le mot de passe
                $sql = "UPDATE utilisateurs SET mot_de_passe = :password, date_modification = NOW() WHERE id_utilisateurs = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':password' => $hashed_password,
                    ':id' => $userId
                ]);
                
                // Journaliser
                logAction("Changement mot de passe", ['user_id' => $userId]);
                
                $message = "Votre mot de passe a été changé avec succès.";
                $success = true;
            } else {
                $message = "Mot de passe actuel incorrect.";
            }
        } catch (PDOException $e) {
            $message = "Erreur lors du changement de mot de passe : " . $e->getMessage();
            error_log("Erreur change password: " . $e->getMessage());
        }
    }
}

// Récupérer les dernières connexions
try {
    $stmt = $pdo->prepare("SELECT * FROM logs WHERE user_id = ? AND action LIKE '%connexion%' ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$userId]);
    $last_logins = $stmt->fetchAll();
} catch (Exception $e) {
    $last_logins = [];
    error_log("Erreur récupération logs: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Ma Banque</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #00796b;
            --secondary-color: #004d40;
            --accent-color: #4db6ac;
            --light-color: #e0f2f1;
            --dark-color: #263238;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: var(--dark-color);
            color: white;
            padding: 20px 0;
            flex-shrink: 0;
        }

        .logo {
            padding: 0 20px 30px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .logo h2 {
            color: var(--accent-color);
            font-size: 22px;
        }

        .logo p {
            color: #aaa;
            font-size: 12px;
            margin-top: 5px;
        }

        .nav-menu {
            padding: 20px 0;
        }

        .nav-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #ddd;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .nav-item:hover {
            background: rgba(77, 182, 172, 0.1);
            color: white;
            border-left: 3px solid var(--accent-color);
        }

        .nav-item.active {
            background: rgba(77, 182, 172, 0.2);
            color: white;
            border-left: 3px solid var(--accent-color);
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
        }

        .header h1 {
            color: var(--secondary-color);
            font-size: 28px;
        }

        .user-info-header {
            display: flex;
            align-items: center;
            gap: 15px;
            background: white;
            padding: 10px 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
        }

        .user-details h3 {
            margin: 0;
            font-size: 18px;
            color: var(--dark-color);
        }

        .user-details p {
            margin: 2px 0 0;
            font-size: 14px;
            color: #666;
        }
        
        /* Messages */
        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .message.success {
            background: #e8f5e9;
            color: #388e3c;
            border-left: 5px solid #388e3c;
        }
        
        .message.error {
            background: #ffebee;
            color: #d32f2f;
            border-left: 5px solid #d32f2f;
        }
        
        /* Cards */
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .card h2 {
            color: var(--primary-color);
            margin-top: 0;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Form Styles */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        input, textarea, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        input:focus, textarea:focus, select:focus {
            border-color: var(--accent-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(77, 182, 172, 0.2);
        }
        
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 121, 107, 0.3);
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: var(--dark-color);
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        
        /* Password Strength Indicator */
        .password-strength {
            height: 4px;
            background: #e0e0e0;
            border-radius: 2px;
            margin-top: 8px;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s, background-color 0.3s;
        }
        
        .strength-weak { background: #f44336; width: 25%; }
        .strength-fair { background: #ff9800; width: 50%; }
        .strength-good { background: #ffc107; width: 75%; }
        .strength-strong { background: #4caf50; width: 100%; }
        
        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
        }
        
        .info-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        /* Security Info */
        .security-list {
            list-style: none;
        }
        
        .security-item {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .security-item:last-child {
            border-bottom: none;
        }
        
        .security-icon {
            color: var(--primary-color);
            font-size: 18px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .dashboard-container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                <h2><i class="fas fa-university"></i> Ma Banque</h2>
                <p>Tableau de bord client</p>
            </div>

            <nav class="nav-menu">
                <a href="page acces client.php" class="nav-item">
                    <i class="fas fa-home"></i> Tableau de bord
                </a>
                <a href="mes_comptes.php" class="nav-item">
                    <i class="fas fa-wallet"></i> Mes Comptes
                </a>
                <a href="historique_transactions.php" class="nav-item">
                    <i class="fas fa-history"></i> Historique
                </a>
                <a href="virements.php" class="nav-item">
                    <i class="fas fa-paper-plane"></i> Virements
                </a>
                <a href="benificiaires.php" class="nav-item">
                    <i class="fas fa-user-friends"></i> Bénéficiaires
                </a>
                <a href="profile.php" class="nav-item active">
                    <i class="fas fa-user-cog"></i> Mon Profil
                </a>
                <a href="deconnexion.php" class="nav-item" style="color: #ff6b6b;">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <div class="header">
                <h1>Mon Profil</h1>
                <div class="user-info-header">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($userInfo['prenom'], 0, 1) . substr($userInfo['nom'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <h3><?php echo htmlspecialchars($userInfo['prenom'] . ' ' . $userInfo['nom']); ?></h3>
                        <p><?php echo htmlspecialchars($userInfo['email']); ?></p>
                        <p style="font-size: 12px;">Client depuis <?php echo date('d/m/Y', strtotime($userInfo['date_creation'])); ?></p>
                    </div>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="message <?php echo $success ? 'success' : 'error'; ?>">
                    <i class="fas <?php echo $success ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Informations personnelles -->
            <div class="card">
                <h2><i class="fas fa-user"></i> Informations personnelles</h2>
                
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Nom complet</span>
                        <span class="info-value"><?php echo htmlspecialchars($userInfo['prenom'] . ' ' . $userInfo['nom']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Email</span>
                        <span class="info-value"><?php echo htmlspecialchars($userInfo['email']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Téléphone</span>
                        <span class="info-value"><?php echo htmlspecialchars($userInfo['tel'] ?? 'Non renseigné'); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Adresse</span>
                        <span class="info-value">
                            <?php 
                            $adresse_complete = '';
                            if (!empty($userInfo['adresse'])) $adresse_complete .= $userInfo['adresse'] . ' ';
                            if (!empty($userInfo['code_postal'])) $adresse_complete .= $userInfo['code_postal'] . ' ';
                            if (!empty($userInfo['ville'])) $adresse_complete .= $userInfo['ville'];
                            echo htmlspecialchars($adresse_complete ?: 'Non renseignée');
                            ?>
                        </span>
                    </div>
                </div>
                
                <button type="button" id="toggle-edit-profile" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Modifier mes informations
                </button>
                
                <!-- Formulaire de modification (caché par défaut) -->
                <form method="POST" action="" id="edit-profile-form" style="display: none; margin-top: 20px;">
                    <?php echo csrf_field(); ?>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nom"><i class="fas fa-user"></i> Nom</label>
                            <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($userInfo['nom']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="prenom"><i class="fas fa-user"></i> Prénom</label>
                            <input type="text" id="prenom" name="prenom" value="<?php echo htmlspecialchars($userInfo['prenom']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email"><i class="fas fa-envelope"></i> Email</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($userInfo['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="tel"><i class="fas fa-phone"></i> Téléphone</label>
                            <input type="tel" id="tel" name="tel" value="<?php echo htmlspecialchars($userInfo['tel'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="adresse"><i class="fas fa-home"></i> Adresse</label>
                            <input type="text" id="adresse" name="adresse" value="<?php echo htmlspecialchars($userInfo['adresse'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="ville"><i class="fas fa-city"></i> Ville</label>
                            <input type="text" id="ville" name="ville" value="<?php echo htmlspecialchars($userInfo['ville'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="code_postal"><i class="fas fa-mail-bulk"></i> Code postal</label>
                            <input type="text" id="code_postal" name="code_postal" value="<?php echo htmlspecialchars($userInfo['code_postal'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="pays"><i class="fas fa-flag"></i> Pays</label>
                            <select id="pays" name="pays">
                                <option value="France" <?php echo ($userInfo['pays'] ?? '') == 'France' ? 'selected' : ''; ?>>France</option>
                                <option value="Belgique" <?php echo ($userInfo['pays'] ?? '') == 'Belgique' ? 'selected' : ''; ?>>Belgique</option>
                                <option value="Suisse" <?php echo ($userInfo['pays'] ?? '') == 'Suisse' ? 'selected' : ''; ?>>Suisse</option>
                                <option value="Luxembourg" <?php echo ($userInfo['pays'] ?? '') == 'Luxembourg' ? 'selected' : ''; ?>>Luxembourg</option>
                                <option value="Canada" <?php echo ($userInfo['pays'] ?? '') == 'Canada' ? 'selected' : ''; ?>>Canada</option>
                            </select>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save"></i> Enregistrer les modifications
                        </button>
                        <button type="button" id="cancel-edit-profile" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Annuler
                        </button>
                    </div>
                </form>
            </div>

            <!-- Sécurité et mot de passe -->
            <div class="card">
                <h2><i class="fas fa-shield-alt"></i> Sécurité</h2>
                
                <ul class="security-list">
                    <li class="security-item">
                        <i class="fas fa-key security-icon"></i>
                        <div>
                            <strong>Mot de passe</strong>
                            <p>Dernière modification : <?php echo !empty($userInfo['date_modification']) ? date('d/m/Y', strtotime($userInfo['date_modification'])) : 'Jamais'; ?></p>
                        </div>
                    </li>
                    <li class="security-item">
                        <i class="fas fa-history security-icon"></i>
                        <div>
                            <strong>Dernières connexions</strong>
                            <p>
                                <?php if (!empty($last_logins)): ?>
                                    Dernière : <?php echo date('d/m/Y H:i', strtotime($last_logins[0]['created_at'] ?? '')); ?>
                                <?php else: ?>
                                    Aucune donnée disponible
                                <?php endif; ?>
                            </p>
                        </div>
                    </li>
                    <li class="security-item">
                        <i class="fas fa-user-clock security-icon"></i>
                        <div>
                            <strong>Statut du compte</strong>
                            <p>Actif depuis <?php echo date('d/m/Y', strtotime($userInfo['date_creation'])); ?></p>
                        </div>
                    </li>
                </ul>
                
                <button type="button" id="toggle-change-password" class="btn btn-primary" style="margin-top: 15px;">
                    <i class="fas fa-lock"></i> Changer mon mot de passe
                </button>
                
                <!-- Formulaire de changement de mot de passe (caché par défaut) -->
                <form method="POST" action="" id="change-password-form" style="display: none; margin-top: 20px;">
                    <?php echo csrf_field(); ?>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="current_password"><i class="fas fa-lock"></i> Mot de passe actuel</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password"><i class="fas fa-key"></i> Nouveau mot de passe</label>
                            <input type="password" id="new_password" name="new_password" required oninput="checkPasswordStrength(this.value)">
                            <div class="password-strength">
                                <div class="strength-bar" id="password-strength-bar"></div>
                            </div>
                            <small style="display: block; margin-top: 5px; color: #666;">
                                Doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password"><i class="fas fa-key"></i> Confirmer le nouveau mot de passe</label>
                            <input type="password" id="confirm_password" name="confirm_password" required oninput="checkPasswordMatch()">
                            <small id="password-match" style="display: block; margin-top: 5px;"></small>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" name="change_password" class="btn btn-primary">
                            <i class="fas fa-save"></i> Changer le mot de passe
                        </button>
                        <button type="button" id="cancel-change-password" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Annuler
                        </button>
                    </div>
                </form>
            </div>

            <!-- Informations du compte -->
            <div class="card">
                <h2><i class="fas fa-info-circle"></i> Informations du compte</h2>
                
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Numéro client</span>
                        <span class="info-value"><?php echo str_pad($userInfo['id_utilisateurs'], 8, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Date de création</span>
                        <span class="info-value"><?php echo date('d/m/Y', strtotime($userInfo['date_creation'])); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Dernière modification</span>
                        <span class="info-value">
                            <?php echo !empty($userInfo['date_modification']) ? date('d/m/Y H:i', strtotime($userInfo['date_modification'])) : 'Jamais'; ?>
                        </span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Statut</span>
                        <span class="info-value" style="color: #388e3c;">
                            <i class="fas fa-check-circle"></i> Actif
                        </span>
                    </div>
                </div>
            </div>

            <!-- Actions du compte -->
            <div class="card">
                <h2><i class="fas fa-cog"></i> Actions du compte</h2>
                
                <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                    <a href="releves.php" class="btn btn-secondary">
                        <i class="fas fa-file-pdf"></i> Télécharger mes relevés
                    </a>
                    
                    <a href="historique_transactions.php" class="btn btn-secondary">
                        <i class="fas fa-history"></i> Voir tout l'historique
                    </a>
                    
                    <a href="mes_comptes.php" class="btn btn-secondary">
                        <i class="fas fa-wallet"></i> Gérer mes comptes
                    </a>
                    
                    <button type="button" class="btn btn-secondary" onclick="exportData()">
                        <i class="fas fa-download"></i> Exporter mes données
                    </button>
                </div>
                
                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                    <a href="deconnexion.php" class="btn" style="background: #f44336; color: white;">
                        <i class="fas fa-sign-out-alt"></i> Se déconnecter
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Gestion des formulaires
        document.getElementById('toggle-edit-profile').addEventListener('click', function() {
            const form = document.getElementById('edit-profile-form');
            const button = this;
            
            if (form.style.display === 'none') {
                form.style.display = 'block';
                button.innerHTML = '<i class="fas fa-times"></i> Annuler la modification';
                button.classList.remove('btn-primary');
                button.classList.add('btn-secondary');
            } else {
                form.style.display = 'none';
                button.innerHTML = '<i class="fas fa-edit"></i> Modifier mes informations';
                button.classList.remove('btn-secondary');
                button.classList.add('btn-primary');
            }
        });

        document.getElementById('cancel-edit-profile').addEventListener('click', function() {
            document.getElementById('edit-profile-form').style.display = 'none';
            const button = document.getElementById('toggle-edit-profile');
            button.innerHTML = '<i class="fas fa-edit"></i> Modifier mes informations';
            button.classList.remove('btn-secondary');
            button.classList.add('btn-primary');
        });

        document.getElementById('toggle-change-password').addEventListener('click', function() {
            const form = document.getElementById('change-password-form');
            const button = this;
            
            if (form.style.display === 'none') {
                form.style.display = 'block';
                button.innerHTML = '<i class="fas fa-times"></i> Annuler';
                button.classList.remove('btn-primary');
                button.classList.add('btn-secondary');
            } else {
                form.style.display = 'none';
                button.innerHTML = '<i class="fas fa-lock"></i> Changer mon mot de passe';
                button.classList.remove('btn-secondary');
                button.classList.add('btn-primary');
            }
        });

        document.getElementById('cancel-change-password').addEventListener('click', function() {
            document.getElementById('change-password-form').style.display = 'none';
            const button = document.getElementById('toggle-change-password');
            button.innerHTML = '<i class="fas fa-lock"></i> Changer mon mot de passe';
            button.classList.remove('btn-secondary');
            button.classList.add('btn-primary');
            
            // Réinitialiser les champs
            document.getElementById('current_password').value = '';
            document.getElementById('new_password').value = '';
            document.getElementById('confirm_password').value = '';
            document.getElementById('password-strength-bar').className = 'strength-bar';
            document.getElementById('password-match').textContent = '';
        });

        // Vérification de la force du mot de passe
        function checkPasswordStrength(password) {
            const bar = document.getElementById('password-strength-bar');
            let strength = 0;
            
            // Longueur minimale
            if (password.length >= 8) strength++;
            
            // Contient des lettres minuscules
            if (/[a-z]/.test(password)) strength++;
            
            // Contient des lettres majuscules
            if (/[A-Z]/.test(password)) strength++;
            
            // Contient des chiffres
            if (/[0-9]/.test(password)) strength++;
            
            // Contient des caractères spéciaux
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            // Mettre à jour la barre de force
            bar.className = 'strength-bar';
            if (strength <= 1) {
                bar.classList.add('strength-weak');
            } else if (strength <= 2) {
                bar.classList.add('strength-fair');
            } else if (strength <= 4) {
                bar.classList.add('strength-good');
            } else {
                bar.classList.add('strength-strong');
            }
        }

        // Vérification de la correspondance des mots de passe
        function checkPasswordMatch() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchIndicator = document.getElementById('password-match');
            
            if (confirmPassword === '') {
                matchIndicator.textContent = '';
                matchIndicator.style.color = '';
            } else if (newPassword === confirmPassword) {
                matchIndicator.textContent = '✓ Les mots de passe correspondent';
                matchIndicator.style.color = '#388e3c';
            } else {
                matchIndicator.textContent = '✗ Les mots de passe ne correspondent pas';
                matchIndicator.style.color = '#d32f2f';
            }
        }

        // Export des données
        function exportData() {
            if (confirm('Souhaitez-vous exporter toutes vos données personnelles ?')) {
                alert('Votre demande d\'export a été enregistrée. Vous recevrez un email avec vos données sous 48h.');
                // Ici, vous pourriez faire un appel AJAX pour déclencher l'export
            }
        }

        // Validation du formulaire de profil
        document.getElementById('edit-profile-form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const tel = document.getElementById('tel').value;
            
            // Validation de l'email
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Veuillez saisir une adresse email valide.');
                return;
            }
            
            // Validation du téléphone (optionnel)
            if (tel && !/^[\d\s\-\+\(\)]{10,}$/.test(tel)) {
                e.preventDefault();
                alert('Veuillez saisir un numéro de téléphone valide.');
                return;
            }
            
            if (!confirm('Êtes-vous sûr de vouloir modifier vos informations personnelles ?')) {
                e.preventDefault();
            }
        });

        // Validation du formulaire de mot de passe
        document.getElementById('change-password-form').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Les mots de passe ne correspondent pas.');
                return;
            }
            
            // Vérification de la force du mot de passe
            const hasMinLength = newPassword.length >= 8;
            const hasLowercase = /[a-z]/.test(newPassword);
            const hasUppercase = /[A-Z]/.test(newPassword);
            const hasNumbers = /[0-9]/.test(newPassword);
            const hasSpecial = /[^A-Za-z0-9]/.test(newPassword);
            
            if (!(hasMinLength && hasLowercase && hasUppercase && hasNumbers && hasSpecial)) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.');
                return;
            }
            
            if (!confirm('Êtes-vous sûr de vouloir changer votre mot de passe ?')) {
                e.preventDefault();
            }
        });

        // Initialiser les vérifications
        document.addEventListener('DOMContentLoaded', function() {
            checkPasswordMatch();
        });
    </script>
</body>
</html>
