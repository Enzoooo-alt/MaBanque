<?php
require_once 'session_check.php';
checkClientSession();

$pdo = getPDO();
$message = '';
$success = false;

// Récupérer les comptes de l'utilisateur
$userId = $_SESSION['user_id'];
$sql = "SELECT c.* FROM comptes c 
        INNER JOIN user_comptes uc ON c.id_compte = uc.compte_id 
        WHERE uc.user_id = :user_id AND c.statut = 'actif'";
$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $userId]);
$comptes = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $operation = cleanInput($_POST['operation']);
    $montant = floatval($_POST['montant']);
    $compte_source = intval($_POST['compte_source']);
    $compte_dest = isset($_POST['compte_dest']) ? intval($_POST['compte_dest']) : null;
    $description = isset($_POST['description']) ? cleanInput($_POST['description']) : '';

    // Vérifier que le compte source appartient à l'utilisateur
    $validAccount = false;
    foreach ($comptes as $compte) {
        if ($compte['id_compte'] == $compte_source) {
            $validAccount = true;
            $solde_source = $compte['solde'];
            $decouvert = $compte['decouvert_autorise'];
            break;
        }
    }

    if (!$validAccount) {
        $message = "Compte source invalide.";
    } elseif ($montant <= 0) {
        $message = "Le montant doit être positif.";
    } else {
        try {
            $pdo->beginTransaction();

            if ($operation == 'depot') {
                // Dépôt
                $sql = "UPDATE comptes SET solde = solde + :montant WHERE id_compte = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':montant' => $montant, ':id' => $compte_source]);

                // Enregistrer la transaction
                $reference = 'DEP' . date('YmdHis') . rand(100, 999);
                $sql = "INSERT INTO transactions (operation, montant, code_compte, description, reference) 
                        VALUES ('depot', :montant, :compte, :description, :ref)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':montant' => $montant,
                    ':compte' => $compte_source,
                    ':description' => $description ?: 'Dépôt sur compte',
                    ':ref' => $reference
                ]);

                $message = "Dépôt de " . number_format($montant, 2) . " € effectué avec succès.";
                $success = true;

            } elseif ($operation == 'retrait') {
                // Vérifier le solde (avec découvert éventuel)
                if ($solde_source + $decouvert >= $montant) {
                    $sql = "UPDATE comptes SET solde = solde - :montant WHERE id_compte = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':montant' => $montant, ':id' => $compte_source]);

                    $reference = 'RET' . date('YmdHis') . rand(100, 999);
                    $sql = "INSERT INTO transactions (operation, montant, code_compte, description, reference) 
                            VALUES ('retrait', :montant, :compte, :description, :ref)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':montant' => $montant,
                        ':compte' => $compte_source,
                        ':description' => $description ?: 'Retrait du compte',
                        ':ref' => $reference
                    ]);

                    $message = "Retrait de " . number_format($montant, 2) . " € effectué avec succès.";
                    $success = true;
                } else {
                    $message = "Solde insuffisant. Solde disponible : " . number_format($solde_source + $decouvert, 2) . " €";
                }

            } elseif ($operation == 'virement') {
                if (!$compte_dest) {
                    $message = "Veuillez sélectionner un compte destinataire.";
                } elseif ($compte_source == $compte_dest) {
                    $message = "Le compte source et le compte destinataire doivent être différents.";
                } else {
                    // Vérifier le solde source
                    if ($solde_source + $decouvert >= $montant) {
                        // Vérifier que le compte destinataire existe
                        $stmt = $pdo->prepare("SELECT id_compte FROM comptes WHERE id_compte = ? AND statut = 'actif'");
                        $stmt->execute([$compte_dest]);
                        $dest = $stmt->fetch();

                        if ($dest) {
                            // Débiter le compte source
                            $sql = "UPDATE comptes SET solde = solde - :montant WHERE id_compte = :id";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([':montant' => $montant, ':id' => $compte_source]);

                            // Créditer le compte destinataire
                            $sql = "UPDATE comptes SET solde = solde + :montant WHERE id_compte = :id";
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
                                ':description' => $description ?: 'Virement bancaire',
                                ':ref' => $reference
                            ]);

                            // Journaliser
                            logAction("Virement", [
                                'compte_source' => $compte_source,
                                'compte_dest' => $compte_dest,
                                'montant' => $montant,
                                'reference' => $reference
                            ]);

                            $message = "Virement de " . number_format($montant, 2) . " € effectué avec succès.";
                            $success = true;
                        } else {
                            $message = "Compte destinataire introuvable ou inactif.";
                        }
                    } else {
                        $message = "Solde insuffisant pour effectuer le virement.";
                    }
                }
            }

            if ($success) {
                $pdo->commit();
            } else {
                $pdo->rollBack();
            }

        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Erreur lors de la transaction : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - Ma Banque</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #00796b;
            --secondary-color: #004d40;
            --accent-color: #4db6ac;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        
        h2 {
            text-align: center;
            color: var(--primary-color);
            margin-bottom: 30px;
            font-size: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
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
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .back-button:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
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
        
        .account-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 5px;
            font-size: 14px;
        }
        
        .solde {
            color: var(--primary-color);
            font-weight: 600;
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
        
        .transaction-summary {
            background: var(--primary-color);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-top: 30px;
            text-align: center;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 20px;
                margin: 20px;
            }
            
            h2 {
                font-size: 24px;
            }
        }
        
        .operation-options {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .operation-option {
            text-align: center;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .operation-option:hover {
            border-color: var(--accent-color);
            background: #f8f9fa;
        }
        
        .operation-option.selected {
            border-color: var(--primary-color);
            background: var(--light-color);
        }
        
        .operation-option i {
            font-size: 24px;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="page acces client.php" class="back-button">
            <i class="fas fa-arrow-left"></i> Retour au tableau de bord
        </a>
        
        <h2><i class="fas fa-exchange-alt"></i> Effectuer une Transaction</h2>
        
        <?php if ($message): ?>
            <div class="message <?php echo $success ? 'success' : 'error'; ?>">
                <i class="fas <?php echo $success ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="transactionForm">
            <?php echo csrf_field(); ?>
            
            <!-- Type d'opération -->
            <div class="form-group">
                <label><i class="fas fa-cogs"></i> Type d'opération</label>
                <div class="operation-options">
                    <div class="operation-option <?php echo ($_POST['operation'] ?? '') == 'depot' ? 'selected' : ''; ?>" 
                         onclick="selectOperation('depot')">
                        <i class="fas fa-arrow-down"></i>
                        <div>Dépôt</div>
                    </div>
                    <div class="operation-option <?php echo ($_POST['operation'] ?? '') == 'retrait' ? 'selected' : ''; ?>" 
                         onclick="selectOperation('retrait')">
                        <i class="fas fa-arrow-up"></i>
                        <div>Retrait</div>
                    </div>
                    <div class="operation-option <?php echo ($_POST['operation'] ?? '') == 'virement' ? 'selected' : ''; ?>" 
                         onclick="selectOperation('virement')">
                        <i class="fas fa-paper-plane"></i>
                        <div>Virement</div>
                    </div>
                </div>
                <input type="hidden" name="operation" id="operation" value="<?php echo $_POST['operation'] ?? ''; ?>" required>
            </div>
            
            <!-- Compte source -->
            <div class="form-group">
                <label for="compte_source"><i class="fas fa-credit-card"></i> Compte source</label>
                <select name="compte_source" id="compte_source" required onchange="updateSoldeInfo()">
                    <option value="">Sélectionner un compte</option>
                    <?php foreach ($comptes as $compte): ?>
                        <option value="<?php echo $compte['id_compte']; ?>" 
                                data-solde="<?php echo $compte['solde']; ?>"
                                data-decouvert="<?php echo $compte['decouvert_autorise']; ?>"
                                <?php echo ($_POST['compte_source'] ?? '') == $compte['id_compte'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($compte['num_compte'] . ' (' . $compte['type_compte'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div id="solde-info" class="account-info" style="display: none;">
                    Solde disponible: <span class="solde" id="solde-display">0.00 €</span>
                    <span id="decouvert-info" style="display: none;"> (+ <span id="decouvert-display">0.00 €</span> de découvert autorisé)</span>
                </div>
            </div>
            
            <!-- Compte destinataire (pour virement) -->
            <div class="form-group" id="destinataire-group" style="display: none;">
                <label for="compte_dest"><i class="fas fa-user-friends"></i> Compte destinataire</label>
                <select name="compte_dest" id="compte_dest">
                    <option value="">Sélectionner un compte</option>
                    <?php 
                    // Récupérer tous les comptes actifs (pour les virements)
                    $stmt = $pdo->query("SELECT id_compte, num_compte, type_compte FROM comptes WHERE statut = 'actif'");
                    $all_comptes = $stmt->fetchAll();
                    foreach ($all_comptes as $compte): 
                        if ($compte['id_compte'] != ($_POST['compte_source'] ?? 0)): ?>
                            <option value="<?php echo $compte['id_compte']; ?>"
                                    <?php echo ($_POST['compte_dest'] ?? '') == $compte['id_compte'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($compte['num_compte'] . ' (' . $compte['type_compte'] . ')'); ?>
                            </option>
                        <?php endif;
                    endforeach; ?>
                </select>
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
                <div class="account-info">
                    Montant minimum: 0.01 €
                </div>
            </div>
            
            <!-- Description -->
            <div class="form-group">
                <label for="description"><i class="fas fa-comment"></i> Description (optionnel)</label>
                <textarea id="description" name="description" rows="3" 
                          placeholder="Libellé de l'opération..."><?php echo $_POST['description'] ?? ''; ?></textarea>
            </div>
            
            <!-- Résumé de la transaction -->
            <div id="transaction-summary" class="transaction-summary" style="display: none;">
                <h3 style="margin-top: 0; color: white;">Résumé de la transaction</h3>
                <div class="summary-item">
                    <span>Type:</span>
                    <span id="summary-type"></span>
                </div>
                <div class="summary-item">
                    <span>Montant:</span>
                    <span id="summary-amount"></span>
                </div>
                <div class="summary-item">
                    <span>Compte source:</span>
                    <span id="summary-source"></span>
                </div>
                <div id="summary-dest-item" style="display: none;">
                    <span>Compte destinataire:</span>
                    <span id="summary-dest"></span>
                </div>
            </div>
            
            <button type="submit" id="submit-btn">
                <i class="fas fa-paper-plane"></i> Valider la transaction
            </button>
        </form>
    </div>
    
    <script>
        let currentOperation = '';
        let selectedAccount = null;
        
        function selectOperation(operation) {
            currentOperation = operation;
            document.getElementById('operation').value = operation;
            
            // Mettre à jour l'interface visuelle
            document.querySelectorAll('.operation-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            event.target.closest('.operation-option').classList.add('selected');
            
            // Afficher/masquer le champ destinataire
            const destGroup = document.getElementById('destinataire-group');
            if (operation === 'virement') {
                destGroup.style.display = 'block';
                document.getElementById('compte_dest').required = true;
            } else {
                destGroup.style.display = 'none';
                document.getElementById('compte_dest').required = false;
            }
            
            updateSummary();
        }
        
        function updateSoldeInfo() {
            const select = document.getElementById('compte_source');
            const selectedOption = select.options[select.selectedIndex];
            const soldeInfo = document.getElementById('solde-info');
            
            if (selectedOption.value) {
                const solde = parseFloat(selectedOption.getAttribute('data-solde'));
                const decouvert = parseFloat(selectedOption.getAttribute('data-decouvert'));
                
                document.getElementById('solde-display').textContent = solde.toFixed(2) + ' €';
                
                if (decouvert > 0) {
                    document.getElementById('decouvert-display').textContent = decouvert.toFixed(2) + ' €';
                    document.getElementById('decouvert-info').style.display = 'inline';
                } else {
                    document.getElementById('decouvert-info').style.display = 'none';
                }
                
                soldeInfo.style.display = 'block';
                selectedAccount = {
                    id: selectedOption.value,
                    num: selectedOption.text,
                    solde: solde,
                    decouvert: decouvert
                };
            } else {
                soldeInfo.style.display = 'none';
                selectedAccount = null;
            }
            
            updateSummary();
        }
        
        function validateAmount() {
            const montant = parseFloat(document.getElementById('montant').value);
            const submitBtn = document.getElementById('submit-btn');
            
            if (montant > 0 && selectedAccount) {
                if (currentOperation === 'retrait' || currentOperation === 'virement') {
                    const maxAmount = selectedAccount.solde + selectedAccount.decouvert;
                    if (montant > maxAmount) {
                        submitBtn.disabled = true;
                        submitBtn.title = "Montant supérieur au solde disponible";
                        return;
                    }
                }
                submitBtn.disabled = false;
                submitBtn.title = "";
            } else {
                submitBtn.disabled = true;
            }
            
            updateSummary();
        }
        
        function updateSummary() {
            const summary = document.getElementById('transaction-summary');
            const montant = document.getElementById('montant').value;
            const compteSource = document.getElementById('compte_source');
            const compteDest = document.getElementById('compte_dest');
            
            if (currentOperation && montant && compteSource.value) {
                document.getElementById('summary-type').textContent = 
                    currentOperation === 'depot' ? 'Dépôt' : 
                    currentOperation === 'retrait' ? 'Retrait' : 'Virement';
                
                document.getElementById('summary-amount').textContent = parseFloat(montant).toFixed(2) + ' €';
                document.getElementById('summary-source').textContent = compteSource.options[compteSource.selectedIndex].text;
                
                if (currentOperation === 'virement' && compteDest.value) {
                    document.getElementById('summary-dest').textContent = compteDest.options[compteDest.selectedIndex].text;
                    document.getElementById('summary-dest-item').style.display = 'flex';
                } else {
                    document.getElementById('summary-dest-item').style.display = 'none';
                }
                
                summary.style.display = 'block';
            } else {
                summary.style.display = 'none';
            }
        }
        
        // Initialiser
        document.addEventListener('DOMContentLoaded', function() {
            // Sélectionner l'opération si déjà définie
            const currentOp = document.getElementById('operation').value;
            if (currentOp) {
                selectOperation(currentOp);
            }
            
            // Initialiser les événements
            document.getElementById('compte_source').addEventListener('change', updateSoldeInfo);
            document.getElementById('montant').addEventListener('input', validateAmount);
            document.getElementById('compte_dest').addEventListener('change', updateSummary);
            document.getElementById('description').addEventListener('input', updateSummary);
            
            // Mettre à jour les infos initiales
            updateSoldeInfo();
            validateAmount();
        });
        
        // Empêcher l'envoi du formulaire si invalide
        document.getElementById('transactionForm').addEventListener('submit', function(e) {
            const montant = parseFloat(document.getElementById('montant').value);
            const compteSource = document.getElementById('compte_source').value;
            
            if (!montant || montant <= 0 || !compteSource) {
                e.preventDefault();
                alert('Veuillez remplir tous les champs obligatoires.');
                return;
            }
            
            if (currentOperation === 'virement') {
                const compteDest = document.getElementById('compte_dest').value;
                if (!compteDest) {
                    e.preventDefault();
                    alert('Veuillez sélectionner un compte destinataire pour le virement.');
                    return;
                }
                
                if (compteSource === compteDest) {
                    e.preventDefault();
                    alert('Le compte source et le compte destinataire doivent être différents.');
                    return;
                }
            }
            
            // Confirmation finale
            if (!confirm('Êtes-vous sûr de vouloir effectuer cette transaction ?')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>