<?php
// Inclure config.php d'abord
require_once 'config.php';
require_once 'session_check.php';
checkClientSession();

$userId = $_SESSION['user_id'];
$message = '';
$success = false;

try {
    $pdo = getPDO();

    // Récupérer les comptes de l'utilisateur
    $sql = "SELECT c.* FROM comptes c 
            INNER JOIN user_comptes uc ON c.id_compte = uc.compte_id 
            WHERE uc.user_id = :user_id AND c.statut = 'actif'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $userId]);
    $comptes = $stmt->fetchAll();

    // Récupérer les bénéficiaires
    $sqlBenef = "SELECT * FROM beneficiaires WHERE user_id = :user_id AND statut = 'actif'";
    $stmtBenef = $pdo->prepare($sqlBenef);
    $stmtBenef->execute([':user_id' => $userId]);
    $beneficiaires = $stmtBenef->fetchAll();

    // Si un compte source est présélectionné
    $compteSourceId = isset($_GET['from']) ? intval($_GET['from']) : 0;

} catch (PDOException $e) {
    error_log("Erreur virements: " . $e->getMessage());
    die("Une erreur est survenue lors du chargement de la page.");
}

// Gestion du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    validateCSRF(); // Utiliser la fonction de config.php
    
    $compte_source = intval($_POST['compte_source'] ?? 0);
    $type_destinataire = cleanInput($_POST['type_destinataire'] ?? '');
    $montant = floatval($_POST['montant'] ?? 0);
    $description = cleanInput($_POST['description'] ?? '');
    
    // Validation
    if ($montant <= 0) {
        $message = "Le montant doit être positif.";
    } elseif ($compte_source <= 0) {
        $message = "Veuillez sélectionner un compte source.";
    } elseif (empty($type_destinataire)) {
        $message = "Veuillez sélectionner un type de destinataire.";
    } else {
        // Vérifier que le compte source appartient à l'utilisateur
        $validAccount = false;
        $compteSourceInfo = null;
        foreach ($comptes as $compte) {
            if ($compte['id_compte'] == $compte_source) {
                $validAccount = true;
                $compteSourceInfo = $compte;
                break;
            }
        }
        
        if (!$validAccount) {
            $message = "Compte source invalide.";
        } elseif ($compteSourceInfo['solde'] < $montant) {
            $message = "Solde insuffisant. Solde disponible : " . 
                      number_format($compteSourceInfo['solde'], 2) . " €";
        } else {
            try {
                $pdo->beginTransaction();
                
                if ($type_destinataire == 'beneficiaire') {
                    // Virement vers un bénéficiaire
                    $beneficiaire_id = intval($_POST['beneficiaire_id'] ?? 0);
                    
                    if ($beneficiaire_id <= 0) {
                        throw new Exception("Veuillez sélectionner un bénéficiaire.");
                    }
                    
                    // Récupérer les infos du bénéficiaire
                    $stmt = $pdo->prepare("SELECT * FROM beneficiaires WHERE id_beneficiaire = ? AND user_id = ?");
                    $stmt->execute([$beneficiaire_id, $userId]);
                    $beneficiaire = $stmt->fetch();
                    
                    if (!$beneficiaire) {
                        throw new Exception("Bénéficiaire invalide.");
                    }
                    
                    // Débiter le compte source
                    $sql = "UPDATE comptes SET solde = solde - :montant WHERE id_compte = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':montant' => $montant, ':id' => $compte_source]);
                    
                    // Enregistrer la transaction avec statut 'termine'
                    $reference = 'VIR' . date('YmdHis') . rand(100, 999);
                    $sql = "INSERT INTO transactions (type_transaction, montant, code_compte, libelle, reference, date_creation, statut) 
                            VALUES ('virement', :montant, :compte_source, :description, :ref, NOW(), 'termine')";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':montant' => -$montant, // Montant négatif pour un débit
                        ':compte_source' => $compte_source,
                        ':description' => $description ?: ('Virement vers ' . $beneficiaire['prenom_beneficiaire'] . ' ' . $beneficiaire['nom_beneficiaire']),
                        ':ref' => $reference
                    ]);
                    
                    // Journaliser
                    logAction("Virement bénéficiaire", [
                        'compte_source' => $compte_source,
                        'beneficiaire_id' => $beneficiaire_id,
                        'montant' => $montant,
                        'reference' => $reference
                    ]);
                    
                    $message = "Virement de " . number_format($montant, 2) . " € effectué avec succès vers " . 
                              $beneficiaire['prenom_beneficiaire'] . ' ' . $beneficiaire['nom_beneficiaire'] . ". Référence: " . $reference;
                    $success = true;
                    
                } elseif ($type_destinataire == 'autre_compte') {
                    // Virement vers un autre compte de la banque
                    $compte_dest = intval($_POST['compte_dest'] ?? 0);
                    
                    if ($compte_source == $compte_dest) {
                        $message = "Le compte source et le compte destinataire doivent être différents.";
                    } else {
                        // Vérifier que le compte destinataire existe
                        $stmt = $pdo->prepare("SELECT * FROM comptes WHERE id_compte = ? AND statut = 'actif'");
                        $stmt->execute([$compte_dest]);
                        $compteDest = $stmt->fetch();
                        
                        if (!$compteDest) {
                            $message = "Compte destinataire introuvable ou inactif.";
                        } else {
                            // Effectuer le virement interne
                            // Débiter le compte source
                            $sql = "UPDATE comptes SET solde = solde - :montant WHERE id_compte = :id";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([':montant' => $montant, ':id' => $compte_source]);
                            
                            // Créditer le compte destinataire
                            $sql = "UPDATE comptes SET solde = solde + :montant WHERE id_compte = :id";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([':montant' => $montant, ':id' => $compte_dest]);
                            
                            // Enregistrer la transaction pour le compte source (débit) avec statut 'termine'
                            $reference = 'VIR' . date('YmdHis') . rand(100, 999);
                            $sql = "INSERT INTO transactions (type_transaction, montant, code_compte, id_compte_dest, libelle, reference, date_creation, statut) 
                                    VALUES ('virement', :montant, :compte_source, :compte_dest, :description, :ref, NOW(), 'termine')";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([
                                ':montant' => -$montant,
                                ':compte_source' => $compte_source,
                                ':compte_dest' => $compte_dest,
                                ':description' => $description ?: 'Virement interne',
                                ':ref' => $reference
                            ]);
                            
                            // Enregistrer aussi une transaction pour le compte destinataire (crédit)
                            $sql = "INSERT INTO transactions (type_transaction, montant, code_compte, id_compte_dest, libelle, reference, date_creation, statut) 
                                    VALUES ('virement', :montant, :compte_dest, :compte_source, :description, :ref, NOW(), 'termine')";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([
                                ':montant' => $montant,
                                ':compte_source' => $compte_dest,
                                ':compte_dest' => $compte_source,
                                ':description' => $description ?: 'Virement reçu',
                                ':ref' => $reference
                            ]);
                            
                            // Journaliser
                            logAction("Virement interne", [
                                'compte_source' => $compte_source,
                                'compte_dest' => $compte_dest,
                                'montant' => $montant,
                                'reference' => $reference
                            ]);
                            
                            $message = "Virement de " . number_format($montant, 2) . " € effectué avec succès. Référence: " . $reference;
                            $success = true;
                        }
                    }
                } elseif ($type_destinataire == 'iban') {
                    // Virement vers un IBAN externe
                    $iban_dest = strtoupper(str_replace(' ', '', cleanInput($_POST['iban_externe'] ?? '')));
                    $bic_dest = strtoupper(cleanInput($_POST['bic_externe'] ?? ''));
                    $nom_dest = cleanInput($_POST['nom_dest'] ?? '');
                    
                    if (empty($nom_dest)) {
                        throw new Exception("Veuillez saisir le nom du destinataire.");
                    }
                    
                    if (strlen($iban_dest) < 14) {
                        $message = "IBAN invalide (trop court).";
                    } else {
                        // Débiter le compte source
                        $sql = "UPDATE comptes SET solde = solde - :montant WHERE id_compte = :id";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([':montant' => $montant, ':id' => $compte_source]);
                        
                        // Enregistrer la transaction avec statut 'en_attente' pour virement externe
                        $reference = 'VIR' . date('YmdHis') . rand(100, 999);
                        $sql = "INSERT INTO transactions (type_transaction, montant, code_compte, libelle, reference, date_creation, statut) 
                                VALUES ('virement_externe', :montant, :compte_source, :description, :ref, NOW(), 'en_attente')";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            ':montant' => -$montant,
                            ':compte_source' => $compte_source,
                            ':description' => $description ?: ('Virement externe vers ' . $nom_dest),
                            ':ref' => $reference
                        ]);
                        
                        // Journaliser
                        logAction("Virement externe", [
                            'compte_source' => $compte_source,
                            'destinataire' => $nom_dest,
                            'iban_dest' => substr($iban_dest, 0, 8) . '...',
                            'montant' => $montant,
                            'reference' => $reference,
                            'statut' => 'en_attente'
                        ]);
                        
                        $message = "Virement de " . number_format($montant, 2) . " € programmé vers " . 
                                  $nom_dest . ". Référence: " . $reference . " (Statut: En attente de traitement)";
                        $success = true;
                    }
                }
                
                if ($success) {
                    $pdo->commit();
                } else {
                    $pdo->rollBack();
                }
                
            } catch (Exception $e) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $message = "Erreur lors du virement : " . $e->getMessage();
                error_log("Erreur virement: " . $e->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Virements - Ma Banque</title>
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

        /* Sidebar - même style que les autres pages */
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

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            background: white;
            padding: 10px 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            font-weight: bold;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        
        .card h2 {
            color: var(--primary-color);
            margin-top: 0;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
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
        
        .message.info {
            background: #e3f2fd;
            color: #1976d2;
            border-left: 5px solid #1976d2;
        }
        
        .form-group {
            margin-bottom: 25px;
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
        
        select, input, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        select:focus, input:focus, textarea:focus {
            border-color: var(--accent-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(77, 182, 172, 0.2);
        }
        
        .montant-container {
            position: relative;
        }
        
        .montant-container::after {
            content: '€';
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
            font-weight: 600;
        }
        
        .montant-container input {
            padding-right: 40px;
        }
        
        .destinataire-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .dest-option {
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .dest-option:hover {
            border-color: var(--accent-color);
            background: #f8f9fa;
        }
        
        .dest-option.selected {
            border-color: var(--primary-color);
            background: var(--light-color);
        }
        
        .dest-option i {
            font-size: 24px;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .destinataire-form {
            display: none;
        }
        
        .destinataire-form.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        
        button {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 20px rgba(0, 121, 107, 0.3);
        }
        
        button:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .iban-input {
            font-family: monospace;
            letter-spacing: 1px;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @media (max-width: 768px) {
            .dashboard-container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .destinataire-options {
                grid-template-columns: 1fr;
            }
            
            .card {
                padding: 20px;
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
                <a href="virements.php" class="nav-item active">
                    <i class="fas fa-paper-plane"></i> Virements
                </a>
                <a href="benificiaires.php" class="nav-item">
                    <i class="fas fa-user-friends"></i> Bénéficiaires
                </a>
                <a href="profile.php" class="nav-item">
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
                <h1>Effectuer un Virement</h1>
                <?php 
                $stmt = $pdo->prepare("SELECT nom, prenom FROM utilisateurs WHERE id_utilisateurs = ?");
                $stmt->execute([$userId]);
                $userInfo = $stmt->fetch();
                ?>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($userInfo['prenom'] ?? 'U', 0, 1) . substr($userInfo['nom'] ?? 'S', 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <h3><?php echo htmlspecialchars(($userInfo['prenom'] ?? '') . ' ' . ($userInfo['nom'] ?? '')); ?></h3>
                        <p style="font-size: 12px;">Service Virements</p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <h2><i class="fas fa-paper-plane"></i> Nouveau Virement</h2>
                
                <?php if ($message): ?>
                    <div class="message <?php 
                        if ($success) echo 'success';
                        elseif (strpos($message, 'En attente') !== false) echo 'info';
                        else echo 'error';
                    ?>">
                        <i class="fas <?php 
                            if ($success) echo 'fa-check-circle';
                            elseif (strpos($message, 'En attente') !== false) echo 'fa-clock';
                            else echo 'fa-exclamation-circle';
                        ?>"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="virementForm">
                    <?php echo csrf_field(); ?>
                    
                    <!-- Compte source -->
                    <div class="form-group">
                        <label for="compte_source"><i class="fas fa-credit-card"></i> Compte à débiter</label>
                        <select name="compte_source" id="compte_source" required>
                            <option value="">Sélectionner un compte</option>
                            <?php foreach ($comptes as $compte): ?>
                                <option value="<?php echo $compte['id_compte']; ?>" 
                                        data-solde="<?php echo $compte['solde']; ?>"
                                        <?php echo ($compteSourceId == $compte['id_compte'] || ($_POST['compte_source'] ?? '') == $compte['id_compte']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($compte['num_compte'] . ' (' . ($compte['type_compte'] ?? 'Compte Courant') . ')'); ?>
                                    - Solde: <?php echo number_format($compte['solde'], 2); ?> €
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="solde-info" style="margin-top: 5px; font-size: 14px; color: #666;">
                            Solde disponible: <span id="solde-display">0.00 €</span>
                        </div>
                    </div>
                    
                    <!-- Type de destinataire -->
                    <div class="form-group">
                        <label><i class="fas fa-user-friends"></i> Type de destinataire</label>
                        <div class="destinataire-options">
                            <div class="dest-option <?php echo ($_POST['type_destinataire'] ?? '') == 'beneficiaire' ? 'selected' : ''; ?>" 
                                 onclick="selectDestinataireType('beneficiaire')">
                                <i class="fas fa-user-friends"></i>
                                <div>Bénéficiaire</div>
                                <small>Dans ma liste</small>
                            </div>
                            <div class="dest-option <?php echo ($_POST['type_destinataire'] ?? '') == 'autre_compte' ? 'selected' : ''; ?>" 
                                 onclick="selectDestinataireType('autre_compte')">
                                <i class="fas fa-university"></i>
                                <div>Compte interne</div>
                                <small>Même banque</small>
                            </div>
                            <div class="dest-option <?php echo ($_POST['type_destinataire'] ?? '') == 'iban' ? 'selected' : ''; ?>" 
                                 onclick="selectDestinataireType('iban')">
                                <i class="fas fa-globe"></i>
                                <div>IBAN externe</div>
                                <small>Autre banque</small>
                            </div>
                        </div>
                        <input type="hidden" name="type_destinataire" id="type_destinataire" value="<?php echo $_POST['type_destinataire'] ?? ''; ?>" required>
                    </div>
                    
                    <!-- Formulaire bénéficiaire -->
                    <div id="form-beneficiaire" class="destinataire-form <?php echo ($_POST['type_destinataire'] ?? '') == 'beneficiaire' ? 'active' : ''; ?>">
                        <div class="form-group">
                            <label for="beneficiaire_id"><i class="fas fa-user"></i> Bénéficiaire</label>
                            <select name="beneficiaire_id" id="beneficiaire_id">
                                <option value="">Sélectionner un bénéficiaire</option>
                                <?php foreach ($beneficiaires as $benef): ?>
                                    <option value="<?php echo $benef['id_beneficiaire']; ?>"
                                            data-nom="<?php echo htmlspecialchars(($benef['prenom_beneficiaire'] ?? '') . ' ' . ($benef['nom_beneficiaire'] ?? '')); ?>"
                                            <?php echo ($_POST['beneficiaire_id'] ?? '') == $benef['id_beneficiaire'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars(($benef['prenom_beneficiaire'] ?? '') . ' ' . ($benef['nom_beneficiaire'] ?? '')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (empty($beneficiaires)): ?>
                                <div style="text-align: center; margin-top: 10px;">
                                    <a href="benificiaires.php" style="color: var(--primary-color); text-decoration: none;">
                                        <i class="fas fa-plus"></i> Ajouter un bénéficiaire
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Formulaire compte interne -->
                    <div id="form-autre-compte" class="destinataire-form <?php echo ($_POST['type_destinataire'] ?? '') == 'autre_compte' ? 'active' : ''; ?>">
                        <div class="form-group">
                            <label for="compte_dest"><i class="fas fa-credit-card"></i> Compte destinataire</label>
                            <select name="compte_dest" id="compte_dest">
                                <option value="">Sélectionner un compte</option>
                                <?php 
                                try {
                                    $stmt = $pdo->query("SELECT id_compte, num_compte, type_compte FROM comptes WHERE statut = 'actif' ORDER BY num_compte");
                                    $allComptes = $stmt->fetchAll();
                                    foreach ($allComptes as $compte): 
                                        if ($compte['id_compte'] != ($compteSourceId ?: ($_POST['compte_source'] ?? 0))): ?>
                                            <option value="<?php echo $compte['id_compte']; ?>"
                                                    <?php echo ($_POST['compte_dest'] ?? '') == $compte['id_compte'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($compte['num_compte'] . ' (' . ($compte['type_compte'] ?? 'Compte') . ')'); ?>
                                            </option>
                                        <?php endif;
                                    endforeach; 
                                } catch (Exception $e) {
                                    echo '<option value="">Erreur de chargement des comptes</option>';
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Formulaire IBAN externe -->
                    <div id="form-iban" class="destinataire-form <?php echo ($_POST['type_destinataire'] ?? '') == 'iban' ? 'active' : ''; ?>">
                        <div class="form-group">
                            <label for="nom_dest"><i class="fas fa-user"></i> Nom du destinataire</label>
                            <input type="text" id="nom_dest" name="nom_dest" 
                                   value="<?php echo $_POST['nom_dest'] ?? ''; ?>"
                                   placeholder="Nom et prénom">
                        </div>
                        
                        <div class="form-group">
                            <label for="iban_externe"><i class="fas fa-credit-card"></i> IBAN</label>
                            <input type="text" id="iban_externe" name="iban_externe" 
                                   class="iban-input" 
                                   placeholder="FR76 3000 1000 12345678901 85"
                                   value="<?php echo $_POST['iban_externe'] ?? ''; ?>"
                                   oninput="formatIBAN(this)">
                        </div>
                        
                        <div class="form-group">
                            <label for="bic_externe"><i class="fas fa-building"></i> BIC</label>
                            <input type="text" id="bic_externe" name="bic_externe" 
                                   placeholder="BNPAFRPPXXX"
                                   value="<?php echo $_POST['bic_externe'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <!-- Montant -->
                    <div class="form-group">
                        <label for="montant"><i class="fas fa-euro-sign"></i> Montant</label>
                        <div class="montant-container">
                            <input type="number" id="montant" name="montant" 
                                   step="0.01" min="0.01" 
                                   value="<?php echo $_POST['montant'] ?? ''; ?>" 
                                   placeholder="0.00" required>
                        </div>
                    </div>
                    
                    <!-- Description -->
                    <div class="form-group">
                        <label for="description"><i class="fas fa-comment"></i> Description (optionnel)</label>
                        <textarea id="description" name="description" rows="3" 
                                  placeholder="Libellé du virement..."><?php echo $_POST['description'] ?? ''; ?></textarea>
                    </div>
                    
                    <button type="submit" id="submit-btn">
                        <i class="fas fa-paper-plane"></i> Valider le virement
                    </button>
                </form>
            </div>
        </main>
    </div>
    
    <script>
        function selectDestinataireType(type) {
            document.getElementById('type_destinataire').value = type;
            
            // Mettre à jour l'interface visuelle
            document.querySelectorAll('.dest-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            event.target.closest('.dest-option').classList.add('selected');
            
            // Afficher le bon formulaire
            document.querySelectorAll('.destinataire-form').forEach(form => {
                form.classList.remove('active');
            });
            
            document.getElementById('form-' + (type === 'autre_compte' ? 'autre-compte' : type)).classList.add('active');
        }
        
        // Mettre à jour les informations de solde
        function updateSoldeInfo() {
            const select = document.getElementById('compte_source');
            const selectedOption = select.options[select.selectedIndex];
            
            if (selectedOption.value && selectedOption.getAttribute('data-solde')) {
                const solde = parseFloat(selectedOption.getAttribute('data-solde'));
                document.getElementById('solde-display').textContent = solde.toFixed(2) + ' €';
            } else {
                document.getElementById('solde-display').textContent = '0.00 €';
            }
        }
        
        // Formater l'IBAN
        function formatIBAN(input) {
            let value = input.value.replace(/\s/g, '').toUpperCase();
            if (value.length > 0) {
                value = value.match(/.{1,4}/g).join(' ');
            }
            input.value = value;
        }
        
        // Initialiser
        document.addEventListener('DOMContentLoaded', function() {
            // Mettre à jour les infos de solde
            const compteSource = document.getElementById('compte_source');
            if (compteSource) {
                compteSource.addEventListener('change', updateSoldeInfo);
                updateSoldeInfo();
            }
            
            // Initialiser le type de destinataire
            const currentType = document.getElementById('type_destinataire').value;
            if (currentType) {
                // Trouver l'option correspondante et la sélectionner
                const destOptions = document.querySelectorAll('.dest-option');
                destOptions.forEach(opt => {
                    const text = opt.querySelector('div').textContent.toLowerCase();
                    if ((currentType === 'beneficiaire' && text.includes('bénéficiaire')) ||
                        (currentType === 'autre_compte' && text.includes('interne')) ||
                        (currentType === 'iban' && text.includes('externe'))) {
                        opt.classList.add('selected');
                    }
                });
                
                // Afficher le bon formulaire
                document.querySelectorAll('.destinataire-form').forEach(form => {
                    form.classList.remove('active');
                });
                document.getElementById('form-' + (currentType === 'autre_compte' ? 'autre-compte' : currentType)).classList.add('active');
            }
            
            // Confirmation avant soumission
            document.getElementById('virementForm').addEventListener('submit', function(e) {
                const montant = parseFloat(document.getElementById('montant').value);
                const compteSource = document.getElementById('compte_source').value;
                const typeDest = document.getElementById('type_destinataire').value;
                
                if (!montant || montant <= 0) {
                    e.preventDefault();
                    alert('Veuillez saisir un montant valide.');
                    return;
                }
                
                if (!compteSource) {
                    e.preventDefault();
                    alert('Veuillez sélectionner un compte source.');
                    return;
                }
                
                if (!typeDest) {
                    e.preventDefault();
                    alert('Veuillez sélectionner un type de destinataire.');
                    return;
                }
                
                // Validation spécifique au type
                if (typeDest === 'beneficiaire') {
                    const beneficiaireId = document.getElementById('beneficiaire_id').value;
                    if (!beneficiaireId) {
                        e.preventDefault();
                        alert('Veuillez sélectionner un bénéficiaire.');
                        return;
                    }
                } else if (typeDest === 'autre_compte') {
                    const compteDest = document.getElementById('compte_dest').value;
                    if (!compteDest) {
                        e.preventDefault();
                        alert('Veuillez sélectionner un compte destinataire.');
                        return;
                    }
                } else if (typeDest === 'iban') {
                    const nomDest = document.getElementById('nom_dest').value;
                    const iban = document.getElementById('iban_externe').value.replace(/\s/g, '');
                    if (!nomDest.trim()) {
                        e.preventDefault();
                        alert('Veuillez saisir le nom du destinataire.');
                        return;
                    }
                    if (iban.length < 14) {
                        e.preventDefault();
                        alert('IBAN invalide (trop court).');
                        return;
                    }
                }
                
                if (!confirm('Êtes-vous sûr de vouloir effectuer ce virement de ' + montant.toFixed(2) + ' € ?')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
