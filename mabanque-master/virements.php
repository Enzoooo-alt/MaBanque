<?php
require_once 'session_check.php';
checkClientSession();

$pdo = getPDO();
$userId = $_SESSION['user_id'];
$message = '';
$success = false;

// Récupérer les comptes de l'utilisateur
$sql = "SELECT c.* FROM comptes c 
        INNER JOIN user_comptes uc ON c.id_compte = uc.compte_id 
        WHERE uc.user_id = :user_id AND c.statut = 'actif'";
$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $userId]);
$comptes = $stmt->fetchAll();

// Récupérer les bénéficiaires
$sqlBenef = "SELECT * FROM beneficiaires WHERE user_id = :user_id ORDER BY nom, prenom";
$stmtBenef = $pdo->prepare($sqlBenef);
$stmtBenef->execute([':user_id' => $userId]);
$beneficiaires = $stmtBenef->fetchAll();

// Si un bénéficiaire est présélectionné
$beneficiaireId = isset($_GET['beneficiaire']) ? intval($_GET['beneficiaire']) : 0;
$selectedBeneficiaire = null;
if ($beneficiaireId > 0) {
    foreach ($beneficiaires as $benef) {
        if ($benef['id'] == $beneficiaireId) {
            $selectedBeneficiaire = $benef;
            break;
        }
    }
}

// Si un compte source est présélectionné
$compteSourceId = isset($_GET['from']) ? intval($_GET['from']) : 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    validateCSRF();
    
    $compte_source = intval($_POST['compte_source']);
    $type_destinataire = cleanInput($_POST['type_destinataire']);
    $montant = floatval($_POST['montant']);
    $description = cleanInput($_POST['description']);
    
    // Validation
    if ($montant <= 0) {
        $message = "Le montant doit être positif.";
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
        } elseif ($compteSourceInfo['solde'] + $compteSourceInfo['decouvert_autorise'] < $montant) {
            $message = "Solde insuffisant. Solde disponible : " . 
                      number_format($compteSourceInfo['solde'] + $compteSourceInfo['decouvert_autorise'], 2) . " €";
        } else {
            try {
                $pdo->beginTransaction();
                
                if ($type_destinataire == 'beneficiaire') {
                    // Virement vers un bénéficiaire
                    $beneficiaire_id = intval($_POST['beneficiaire_id']);
                    
                    // Récupérer les infos du bénéficiaire
                    $stmt = $pdo->prepare("SELECT * FROM beneficiaires WHERE id = ? AND user_id = ?");
                    $stmt->execute([$beneficiaire_id, $userId]);
                    $beneficiaire = $stmt->fetch();
                    
                    if (!$beneficiaire) {
                        throw new Exception("Bénéficiaire invalide.");
                    }
                    
                    // Ici, dans un vrai système, on ferait appel à un service de virement externe
                    // Pour la démo, on simule juste le débit
                    
                    // Débiter le compte source
                    $sql = "UPDATE comptes SET solde = solde - :montant, date_maj = NOW() 
                            WHERE id_compte = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':montant' => $montant, ':id' => $compte_source]);
                    
                    // Enregistrer la transaction
                    $reference = 'VIR' . date('YmdHis') . rand(100, 999);
                    $sql = "INSERT INTO transactions (operation, montant, code_compte, description, reference) 
                            VALUES ('virement', :montant, :compte_source, :description, :ref)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':montant' => $montant,
                        ':compte_source' => $compte_source,
                        ':description' => $description ?: ('Virement vers ' . $beneficiaire['prenom'] . ' ' . $beneficiaire['nom']),
                        ':ref' => $reference
                    ]);
                    
                    $transactionId = $pdo->lastInsertId();
                    
                    // Journaliser
                    logAction("Virement bénéficiaire", [
                        'compte_source' => $compte_source,
                        'beneficiaire_id' => $beneficiaire_id,
                        'montant' => $montant,
                        'transaction_id' => $transactionId,
                        'reference' => $reference
                    ]);
                    
                    $message = "Virement de " . number_format($montant, 2) . " € programmé vers " . 
                              $beneficiaire['prenom'] . ' ' . $beneficiaire['nom'] . ". Référence: " . $reference;
                    $success = true;
                    
                } elseif ($type_destinataire == 'autre_compte') {
                    // Virement vers un autre compte de la banque
                    $compte_dest = intval($_POST['compte_dest']);
                    $iban_dest = cleanInput($_POST['iban_dest']);
                    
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
                            $sql = "UPDATE comptes SET solde = solde - :montant, date_maj = NOW() 
                                    WHERE id_compte = :id";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([':montant' => $montant, ':id' => $compte_source]);
                            
                            // Créditer le compte destinataire
                            $sql = "UPDATE comptes SET solde = solde + :montant, date_maj = NOW() 
                                    WHERE id_compte = :id";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([':montant' => $montant, ':id' => $compte_dest]);
                            
                            // Enregistrer la transaction
                            $reference = 'VIR' . date('YmdHis') . rand(100, 999);
                            $sql = "INSERT INTO transactions (operation, montant, code_compte, id_compte_dest, description, reference) 
                                    VALUES ('virement', :montant, :compte_source, :compte_dest, :description, :ref)";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([
                                ':montant' => $montant,
                                ':compte_source' => $compte_source,
                                ':compte_dest' => $compte_dest,
                                ':description' => $description ?: 'Virement interne',
                                ':ref' => $reference
                            ]);
                            
                            $transactionId = $pdo->lastInsertId();
                            
                            // Journaliser
                            logAction("Virement interne", [
                                'compte_source' => $compte_source,
                                'compte_dest' => $compte_dest,
                                'montant' => $montant,
                                'transaction_id' => $transactionId,
                                'reference' => $reference
                            ]);
                            
                            $message = "Virement de " . number_format($montant, 2) . " € effectué avec succès. Référence: " . $reference;
                            $success = true;
                        }
                    }
                } elseif ($type_destinataire == 'iban') {
                    // Virement vers un IBAN externe
                    $iban_dest = strtoupper(str_replace(' ', '', cleanInput($_POST['iban_externe'])));
                    $bic_dest = strtoupper(cleanInput($_POST['bic_externe']));
                    $nom_dest = cleanInput($_POST['nom_dest']);
                    
                    if (strlen($iban_dest) < 14 || strlen($iban_dest) > 34) {
                        $message = "IBAN invalide.";
                    } else {
                        // Débiter le compte source
                        $sql = "UPDATE comptes SET solde = solde - :montant, date_maj = NOW() 
                                WHERE id_compte = :id";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([':montant' => $montant, ':id' => $compte_source]);
                        
                        // Enregistrer la transaction
                        $reference = 'VIR' . date('YmdHis') . rand(100, 999);
                        $sql = "INSERT INTO transactions (operation, montant, code_compte, description, reference) 
                                VALUES ('virement_externe', :montant, :compte_source, :description, :ref)";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            ':montant' => $montant,
                            ':compte_source' => $compte_source,
                            ':description' => $description ?: ('Virement externe vers ' . $nom_dest . ' (IBAN: ' . substr($iban_dest, 0, 8) . '...)'),
                            ':ref' => $reference
                        ]);
                        
                        $transactionId = $pdo->lastInsertId();
                        
                        // Journaliser
                        logAction("Virement externe", [
                            'compte_source' => $compte_source,
                            'destinataire' => $nom_dest,
                            'iban_dest' => substr($iban_dest, 0, 8) . '...', // Masquer pour la sécurité
                            'montant' => $montant,
                            'transaction_id' => $transactionId,
                            'reference' => $reference
                        ]);
                        
                        $message = "Virement de " . number_format($montant, 2) . " € programmé vers " . 
                                  $nom_dest . ". Référence: " . $reference;
                        $success = true;
                    }
                }
                
                if ($success) {
                    $pdo->commit();
                } else {
                    $pdo->rollBack();
                }
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $message = "Erreur lors du virement : " . $e->getMessage();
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
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f5f7fa;
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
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
            padding: 14px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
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
            padding: 20px;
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
            background: #e0f2f1;
        }
        
        .dest-option i {
            font-size: 24px;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .destinataire-form {
            display: none;
            animation: fadeIn 0.3s ease;
        }
        
        .destinataire-form.active {
            display: block;
        }
        
        .beneficiaire-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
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
            .destinataire-options {
                grid-template-columns: 1fr;
            }
            
            .card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="page acces client.php" class="back-button">
            <i class="fas fa-arrow-left"></i> Retour au tableau de bord
        </a>
        
        <div class="card">
            <h2><i class="fas fa-paper-plane"></i> Effectuer un Virement</h2>
            
            <?php if ($message): ?>
                <div class="message <?php echo $success ? 'success' : 'error'; ?>">
                    <i class="fas <?php echo $success ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="virementForm">
                <?php echo csrf_field(); ?>
                
                <!-- Compte source -->
                <div class="form-group">
                    <label for="compte_source"><i class="fas fa-credit-card"></i> Compte à débiter</label>
                    <select name="compte_source" id="compte_source" required onchange="updateSoldeInfo()">
                        <option value="">Sélectionner un compte</option>
                        <?php foreach ($comptes as $compte): ?>
                            <option value="<?php echo $compte['id_compte']; ?>" 
                                    data-solde="<?php echo $compte['solde']; ?>"
                                    data-decouvert="<?php echo $compte['decouvert_autorise']; ?>"
                                    <?php echo ($compte_sourceId == $compte['id_compte'] || ($_POST['compte_source'] ?? '') == $compte['id_compte']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($compte['num_compte'] . ' (' . $compte['type_compte'] . ')'); ?>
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
                        <select name="beneficiaire_id" id="beneficiaire_id" required>
                            <option value="">Sélectionner un bénéficiaire</option>
                            <?php foreach ($beneficiaires as $benef): ?>
                                <option value="<?php echo $benef['id']; ?>"
                                        data-iban="<?php echo $benef['iban']; ?>"
                                        data-bic="<?php echo $benef['bic']; ?>"
                                        data-nom="<?php echo htmlspecialchars($benef['prenom'] . ' ' . $benef['nom']); ?>"
                                        <?php echo (($selectedBeneficiaire && $selectedBeneficiaire['id'] == $benef['id']) || ($_POST['beneficiaire_id'] ?? '') == $benef['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($benef['prenom'] . ' ' . $benef['nom']); ?>
                                    <?php if ($benef['alias']): ?>
                                        (<?php echo htmlspecialchars($benef['alias']); ?>)
                                    <?php endif; ?>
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
                    
                    <div id="beneficiaire-details" class="beneficiaire-info" style="display: none;">
                        <div><strong>IBAN:</strong> <span id="benef-iban"></span></div>
                        <div><strong>BIC:</strong> <span id="benef-bic"></span></div>
                    </div>
                </div>
                
                <!-- Formulaire compte interne -->
                <div id="form-autre-compte" class="destinataire-form <?php echo ($_POST['type_destinataire'] ?? '') == 'autre_compte' ? 'active' : ''; ?>">
                    <div class="form-group">
                        <label for="compte_dest"><i class="fas fa-credit-card"></i> Compte destinataire</label>
                        <select name="compte_dest" id="compte_dest">
                            <option value="">Sélectionner un compte</option>
                            <?php 
                            // Récupérer tous les comptes actifs
                            $stmt = $pdo->query("SELECT id_compte, num_compte, type_compte FROM comptes WHERE statut = 'actif' ORDER BY num_compte");
                            $allComptes = $stmt->fetchAll();
                            foreach ($allComptes as $compte): 
                                if ($compte['id_compte'] != ($compte_sourceId ?: ($_POST['compte_source'] ?? 0))): ?>
                                    <option value="<?php echo $compte['id_compte']; ?>"
                                            <?php echo ($_POST['compte_dest'] ?? '') == $compte['id_compte'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($compte['num_compte'] . ' (' . $compte['type_compte'] . ')'); ?>
                                    </option>
                                <?php endif;
                            endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="iban_dest">IBAN destinataire (optionnel)</label>
                        <input type="text" id="iban_dest" name="iban_dest" 
                               class="iban-input" placeholder="FR76 XXXX XXXX XXXX"
                               oninput="formatIBAN(this)">
                    </div>
                </div>
                
                <!-- Formulaire IBAN externe -->
                <div id="form-iban" class="destinataire-form <?php echo ($_POST['type_destinataire'] ?? '') == 'iban' ? 'active' : ''; ?>">
                    <div class="form-group">
                        <label for="nom_dest"><i class="fas fa-user"></i> Nom du destinataire</label>
                        <input type="text" id="nom_dest" name="nom_dest" 
                               value="<?php echo $_POST['nom_dest'] ?? ''; ?>"
                               placeholder="Nom et prénom" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="iban_externe"><i class="fas fa-credit-card"></i> IBAN</label>
                        <input type="text" id="iban_externe" name="iban_externe" 
                               class="iban-input" 
                               placeholder="FR76 3000 1000 12345678901 85"
                               value="<?php echo $_POST['iban_externe'] ?? ''; ?>"
                               oninput="formatIBAN(this)" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="bic_externe"><i class="fas fa-building"></i> BIC</label>
                        <input type="text" id="bic_externe" name="bic_externe" 
                               placeholder="BNPAFRPPXXX"
                               value="<?php echo $_POST['bic_externe'] ?? ''; ?>"
                               required>
                    </div>
                </div>
                
                <!-- Montant -->
                <div class="form-group">
                    <label for="montant"><i class="fas fa-euro-sign"></i> Montant</label>
                    <div class="montant-container">
                        <input type="number" id="montant" name="montant" 
                               step="0.01" min="0.01" 
                               value="<?php echo $_POST['montant'] ?? ''; ?>" 
                               placeholder="0.00" required
                               oninput="validateAmount()">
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
    </div>
    
    <script>
        let selectedDestType = '';
        let selectedAccount = null;
        
        function selectDestinataireType(type) {
            selectedDestType = type;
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
            
            // Mettre à jour les champs requis
            updateRequiredFields();
        }
        
        function updateSoldeInfo() {
            const select = document.getElementById('compte_source');
            const selectedOption = select.options[select.selectedIndex];
            
            if (selectedOption.value) {
                const solde = parseFloat(selectedOption.getAttribute('data-solde'));
                const decouvert = parseFloat(selectedOption.getAttribute('data-decouvert'));
                const disponible = solde + decouvert;
                
                document.getElementById('solde-display').textContent = 
                    disponible.toFixed(2) + ' € (solde: ' + solde.toFixed(2) + ' € + découvert: ' + decouvert.toFixed(2) + ' €)';
                
                selectedAccount = {
                    solde: solde,
                    decouvert: decouvert,
                    disponible: disponible
                };
            } else {
                document.getElementById('solde-display').textContent = '0.00 €';
                selectedAccount = null;
            }
            
            validateAmount();
        }
        
        function validateAmount() {
            const montant = parseFloat(document.getElementById('montant').value) || 0;
            const submitBtn = document.getElementById('submit-btn');
            
            if (montant > 0 && selectedAccount && montant <= selectedAccount.disponible) {
                submitBtn.disabled = false;
                submitBtn.title = "";
            } else {
                submitBtn.disabled = true;
                if (montant > 0 && selectedAccount && montant > selectedAccount.disponible) {
                    submitBtn.title = "Montant supérieur au solde disponible";
                }
            }
        }
        
        function updateRequiredFields() {
            const beneficiaireId = document.getElementById('beneficiaire_id');
            const compteDest = document.getElementById('compte_dest');
            const ibanExterne = document.getElementById('iban_externe');
            const bicExterne = document.getElementById('bic_externe');
            const nomDest = document.getElementById('nom_dest');
            
            // Réinitialiser tous les champs requis
            [beneficiaireId, compteDest, ibanExterne, bicExterne, nomDest].forEach(field => {
                if (field) field.required = false;
            });
            
            // Définir les champs requis en fonction du type
            if (selectedDestType === 'beneficiaire' && beneficiaireId) {
                beneficiaireId.required = true;
            } else if (selectedDestType === 'autre_compte' && compteDest) {
                compteDest.required = true;
            } else if (selectedDestType === 'iban') {
                if (ibanExterne) ibanExterne.required = true;
                if (bicExterne) bicExterne.required = true;
                if (nomDest) nomDest.required = true;
            }
        }
        
        // Formater l'IBAN automatiquement
        function formatIBAN(input) {
            let value = input.value.replace(/\s/g, '').toUpperCase();
            if (value.length > 0) {
                value = value.match(/.{1,4}/g).join(' ');
            }
            input.value = value;
        }
        
        // Afficher les détails du bénéficiaire
        document.getElementById('beneficiaire_id')?.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const detailsDiv = document.getElementById('beneficiaire-details');
            
            if (selectedOption.value) {
                document.getElementById('benef-iban').textContent = 
                    selectedOption.getAttribute('data-iban').replace(/(.{4})/g, '$1 ');
                document.getElementById('benef-bic').textContent = 
                    selectedOption.getAttribute('data-bic');
                detailsDiv.style.display = 'block';
            } else {
                detailsDiv.style.display = 'none';
            }
        });
        
        // Initialiser
        document.addEventListener('DOMContentLoaded', function() {
            // Sélectionner le type de destinataire si déjà défini
            const currentType = document.getElementById('type_destinataire').value;
            if (currentType) {
                selectDestinataireType(currentType);
            }
            
            // Initialiser les événements
            document.getElementById('compte_source')?.addEventListener('change', updateSoldeInfo);
            document.getElementById('montant')?.addEventListener('input', validateAmount);
            
            // Mettre à jour les infos initiales
            updateSoldeInfo();
            validateAmount();
            
            // Afficher les détails du bénéficiaire présélectionné
            const benefSelect = document.getElementById('beneficiaire_id');
            if (benefSelect && benefSelect.value) {
                benefSelect.dispatchEvent(new Event('change'));
            }
        });
        
        // Empêcher l'envoi du formulaire si invalide
        document.getElementById('virementForm')?.addEventListener('submit', function(e) {
            const montant = parseFloat(document.getElementById('montant').value);
            const compteSource = document.getElementById('compte_source').value;
            const typeDest = document.getElementById('type_destinataire').value;
            
            if (!montant || montant <= 0 || !compteSource || !typeDest) {
                e.preventDefault();
                alert('Veuillez remplir tous les champs obligatoires.');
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
                if (compteSource === compteDest) {
                    e.preventDefault();
                    alert('Le compte source et le compte destinataire doivent être différents.');
                    return;
                }
            } else if (typeDest === 'iban') {
                const iban = document.getElementById('iban_externe').value.replace(/\s/g, '');
                if (iban.length < 14 || iban.length > 34) {
                    e.preventDefault();
                    alert('IBAN invalide. Un IBAN doit contenir entre 14 et 34 caractères.');
                    return;
                }
            }
            
            // Confirmation finale
            if (!confirm('Êtes-vous sûr de vouloir effectuer ce virement ?')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>