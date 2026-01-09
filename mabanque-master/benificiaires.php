<?php
require_once 'session_check.php';
checkClientSession();

$pdo = getPDO();
$userId = $_SESSION['user_id'];
$message = '';

// Ajouter un bénéficiaire
if (isset($_POST['ajouter_beneficiaire'])) {
    $nom = cleanInput($_POST['nom']);
    $prenom = cleanInput($_POST['prenom']);
    $iban = strtoupper(str_replace(' ', '', cleanInput($_POST['iban'])));
    $bic = strtoupper(cleanInput($_POST['bic']));
    $alias = cleanInput($_POST['alias']);
    
    // Validation IBAN (simplifiée)
    if (strlen($iban) >= 14 && strlen($iban) <= 34) {
        // Vérifier si le bénéficiaire existe déjà
        $stmt = $pdo->prepare("SELECT id FROM beneficiaires WHERE user_id = ? AND iban = ?");
        $stmt->execute([$userId, $iban]);
        
        if ($stmt->rowCount() == 0) {
            try {
                $sql = "INSERT INTO beneficiaires (user_id, nom, prenom, iban, bic, alias) 
                        VALUES (:user_id, :nom, :prenom, :iban, :bic, :alias)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':user_id' => $userId,
                    ':nom' => $nom,
                    ':prenom' => $prenom,
                    ':iban' => $iban,
                    ':bic' => $bic,
                    ':alias' => $alias
                ]);
                
                logAction("Ajout bénéficiaire", [
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'iban' => $iban
                ]);
                
                $message = "Bénéficiaire ajouté avec succès.";
            } catch (PDOException $e) {
                $message = "Erreur : " . $e->getMessage();
            }
        } else {
            $message = "Ce bénéficiaire existe déjà dans votre liste.";
        }
    } else {
        $message = "IBAN invalide.";
    }
}

// Supprimer un bénéficiaire
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM beneficiaires WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        
        logAction("Suppression bénéficiaire", ['beneficiaire_id' => $id]);
        $message = "Bénéficiaire supprimé avec succès.";
    } catch (PDOException $e) {
        $message = "Erreur : " . $e->getMessage();
    }
}

// Récupérer la liste des bénéficiaires
$stmt = $pdo->prepare("SELECT * FROM beneficiaires WHERE user_id = ? ORDER BY date_ajout DESC");
$stmt->execute([$userId]);
$beneficiaires = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Bénéficiaires - Ma Banque</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #00796b;
            --secondary-color: #004d40;
            --accent-color: #4db6ac;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f5f7fa;
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--primary-color);
        }
        
        .header h1 {
            color: var(--secondary-color);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .back-button:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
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
        
        .section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .section h2 {
            color: var(--primary-color);
            margin-top: 0;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .beneficiaires-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .beneficiaire-card {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            transition: all 0.3s;
            position: relative;
        }
        
        .beneficiaire-card:hover {
            border-color: var(--accent-color);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .beneficiaire-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .beneficiaire-nom {
            font-weight: 600;
            font-size: 18px;
            color: var(--dark-color);
        }
        
        .beneficiaire-alias {
            color: var(--primary-color);
            font-style: italic;
        }
        
        .beneficiaire-info {
            margin-bottom: 10px;
        }
        
        .beneficiaire-label {
            font-weight: 600;
            color: #666;
            font-size: 14px;
        }
        
        .beneficiaire-value {
            color: #333;
            font-family: monospace;
        }
        
        .actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .action-btn {
            flex: 1;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            text-align: center;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .virement-btn {
            background: var(--primary-color);
            color: white;
        }
        
        .delete-btn {
            background: #f44336;
            color: white;
        }
        
        .action-btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }
        
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        input:focus {
            border-color: var(--accent-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(77, 182, 172, 0.2);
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
        
        .iban-input {
            font-family: monospace;
            letter-spacing: 1px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 48px;
            color: #ccc;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .beneficiaires-grid {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-user-friends"></i> Mes Bénéficiaires</h1>
            <a href="page acces client.php" class="back-button">
                <i class="fas fa-arrow-left"></i> Retour au tableau de bord
            </a>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'succès') !== false ? 'success' : 'error'; ?>">
                <i class="fas <?php echo strpos($message, 'succès') !== false ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Formulaire d'ajout -->
        <div class="section">
            <h2><i class="fas fa-user-plus"></i> Ajouter un Bénéficiaire</h2>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nom">Nom</label>
                        <input type="text" id="nom" name="nom" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="prenom">Prénom</label>
                        <input type="text" id="prenom" name="prenom" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="iban">IBAN</label>
                        <input type="text" id="iban" name="iban" class="iban-input" 
                               placeholder="FR76 3000 1000 12345678901 85" required
                               oninput="formatIBAN(this)">
                    </div>
                    
                    <div class="form-group">
                        <label for="bic">BIC</label>
                        <input type="text" id="bic" name="bic" 
                               placeholder="BNPAFRPPXXX" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="alias">Alias (optionnel)</label>
                        <input type="text" id="alias" name="alias" 
                               placeholder="Ex: Facture Électricité">
                    </div>
                </div>
                
                <button type="submit" name="ajouter_beneficiaire" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Ajouter le Bénéficiaire
                </button>
            </form>
        </div>
        
        <!-- Liste des bénéficiaires -->
        <div class="section">
            <h2><i class="fas fa-list"></i> Liste des Bénéficiaires</h2>
            
            <?php if (empty($beneficiaires)): ?>
                <div class="empty-state">
                    <i class="fas fa-user-friends"></i>
                    <h3>Aucun bénéficiaire enregistré</h3>
                    <p>Ajoutez votre premier bénéficiaire pour effectuer des virements plus rapidement.</p>
                </div>
            <?php else: ?>
                <div class="beneficiaires-grid">
                    <?php foreach ($beneficiaires as $beneficiaire): ?>
                    <div class="beneficiaire-card">
                        <div class="beneficiaire-header">
                            <div class="beneficiaire-nom">
                                <?php echo htmlspecialchars($beneficiaire['prenom'] . ' ' . $beneficiaire['nom']); ?>
                            </div>
                            <?php if ($beneficiaire['alias']): ?>
                                <div class="beneficiaire-alias">"<?php echo htmlspecialchars($beneficiaire['alias']); ?>"</div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="beneficiaire-info">
                            <div class="beneficiaire-label">IBAN</div>
                            <div class="beneficiaire-value"><?php echo wordwrap(htmlspecialchars($beneficiaire['iban']), 4, ' ', true); ?></div>
                        </div>
                        
                        <div class="beneficiaire-info">
                            <div class="beneficiaire-label">BIC</div>
                            <div class="beneficiaire-value"><?php echo htmlspecialchars($beneficiaire['bic']); ?></div>
                        </div>
                        
                        <div class="beneficiaire-info">
                            <div class="beneficiaire-label">Ajouté le</div>
                            <div class="beneficiaire-value"><?php echo date('d/m/Y', strtotime($beneficiaire['date_ajout'])); ?></div>
                        </div>
                        
                        <div class="actions">
                            <a href="virements.php?beneficiaire=<?php echo $beneficiaire['id']; ?>" class="action-btn virement-btn">
                                <i class="fas fa-paper-plane"></i> Effectuer un virement
                            </a>
                            <a href="?supprimer=<?php echo $beneficiaire['id']; ?>" 
                               class="action-btn delete-btn"
                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce bénéficiaire ?');">
                                <i class="fas fa-trash"></i> Supprimer
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Formater l'IBAN automatiquement
        function formatIBAN(input) {
            let value = input.value.replace(/\s/g, '').toUpperCase();
            if (value.length > 0) {
                value = value.match(/.{1,4}/g).join(' ');
            }
            input.value = value;
        }
        
        // Valider l'IBAN (validation simplifiée)
        function validateIBAN(iban) {
            iban = iban.replace(/\s/g, '');
            return iban.length >= 14 && iban.length <= 34;
        }
        
        // Valider le BIC
        function validateBIC(bic) {
            return bic.length >= 8 && bic.length <= 11;
        }
        
        // Validation du formulaire
        document.querySelector('form').addEventListener('submit', function(e) {
            const iban = document.getElementById('iban').value.replace(/\s/g, '');
            const bic = document.getElementById('bic').value;
            
            if (!validateIBAN(iban)) {
                e.preventDefault();
                alert('IBAN invalide. Un IBAN doit contenir entre 14 et 34 caractères.');
                return;
            }
            
            if (!validateBIC(bic)) {
                e.preventDefault();
                alert('BIC invalide. Un BIC doit contenir entre 8 et 11 caractères.');
                return;
            }
        });
    </script>
</body>
</html>