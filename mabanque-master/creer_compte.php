<?php
require_once 'session_check.php';
checkClientSession();

$pdo = getPDO();
$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $solde = floatval($_POST['solde']);
    $mot_de_passe = $_POST['mot_de_passe'];
    $type_compte = $_POST['type_compte'] ?? 'Courant';
    
    // Validation
    if ($solde < 0) {
        $message = "Le solde initial ne peut pas être négatif.";
    } elseif (strlen($mot_de_passe) < 6) {
        $message = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Générer des identifiants uniques
            do {
                $id_compte = rand(1000, 9999);
                $stmt = $pdo->prepare("SELECT id_compte FROM comptes WHERE id_compte = ?");
                $stmt->execute([$id_compte]);
            } while ($stmt->rowCount() > 0);
            
            do {
                $num_compte = generateAccountNumber();
                $stmt = $pdo->prepare("SELECT id_compte FROM comptes WHERE num_compte = ?");
                $stmt->execute([$num_compte]);
            } while ($stmt->rowCount() > 0);
            
            // Créer le compte
            $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
            $sql = "INSERT INTO comptes (id_compte, num_compte, solde, mot_de_passe, type_compte) 
                    VALUES (:id_compte, :num_compte, :solde, :mot_de_passe, :type_compte)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_compte' => $id_compte,
                ':num_compte' => $num_compte,
                ':solde' => $solde,
                ':mot_de_passe' => $mot_de_passe_hash,
                ':type_compte' => $type_compte
            ]);
            
            // Lier le compte à l'utilisateur
            $sql = "INSERT INTO user_comptes (user_id, compte_id) VALUES (:user_id, :compte_id)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':user_id' => $_SESSION['user_id'],
                ':compte_id' => $id_compte
            ]);
            
            // Journaliser l'action
            logAction("Création de compte", [
                'compte_id' => $id_compte,
                'num_compte' => $num_compte,
                'solde_initial' => $solde
            ]);
            
            $pdo->commit();
            $success = true;
            $message = "Compte créé avec succès !";
            
            // Enregistrer les infos pour l'affichage
            $account_info = [
                'id_compte' => $id_compte,
                'num_compte' => $num_compte,
                'solde' => $solde,
                'type_compte' => $type_compte
            ];
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Erreur lors de la création du compte : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un Compte - Ma Banque</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #00796b;
            --secondary-color: #004d40;
            --accent-color: #4db6ac;
            --light-color: #e0f2f1;
            --dark-color: #263238;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 500px;
        }
        
        h2 {
            text-align: center;
            color: var(--primary-color);
            margin-bottom: 30px;
            font-size: 28px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--dark-color);
        }
        
        input, select {
            width: 100%;
            padding: 14px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        input:focus, select:focus {
            border-color: var(--accent-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(77, 182, 172, 0.2);
        }
        
        button {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 16px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            width: 100%;
            font-size: 18px;
            font-weight: 600;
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
        
        .result {
            background: var(--light-color);
            padding: 25px;
            border-radius: 15px;
            margin-top: 30px;
            border-left: 5px solid var(--accent-color);
        }
        
        .result h3 {
            color: var(--secondary-color);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .info-label {
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .info-value {
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .warning {
            background: #fff3e0;
            border-left: 5px solid #ff9800;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .error {
            background: #ffebee;
            color: #d32f2f;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            border-left: 5px solid #d32f2f;
        }
        
        .success {
            background: #e8f5e9;
            color: #388e3c;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            border-left: 5px solid #388e3c;
        }
        
        .password-strength {
            margin-top: 5px;
            height: 4px;
            border-radius: 2px;
            transition: all 0.3s;
        }
        
        .strength-weak { background: #ff5252; width: 25%; }
        .strength-medium { background: #ff9800; width: 50%; }
        .strength-strong { background: #4caf50; width: 75%; }
        .strength-very-strong { background: #388e3c; width: 100%; }
        
        @media (max-width: 768px) {
            .container {
                padding: 20px;
                margin: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2><i class="fas fa-plus-circle"></i> Créer un Nouveau Compte</h2>
        
        <?php if ($message): ?>
            <div class="<?php echo $success ? 'success' : 'error'; ?>">
                <i class="fas <?php echo $success ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!$success): ?>
            <form action="" method="POST">
                <?php echo csrf_field(); ?>
                
                <div class="form-group">
                    <label for="type_compte"><i class="fas fa-credit-card"></i> Type de compte</label>
                    <select name="type_compte" id="type_compte" required>
                        <option value="Courant">Compte Courant</option>
                        <option value="Epargne">Compte Épargne</option>
                        <option value="Jeune">Compte Jeune</option>
                        <option value="Pro">Compte Professionnel</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="solde"><i class="fas fa-euro-sign"></i> Solde initial</label>
                    <input type="number" id="solde" name="solde" step="0.01" min="0" placeholder="0.00" required>
                </div>
                
                <div class="form-group">
                    <label for="mot_de_passe"><i class="fas fa-lock"></i> Mot de passe du compte</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" 
                           placeholder="Minimum 6 caractères" required 
                           oninput="checkPasswordStrength(this.value)">
                    <div id="password-strength" class="password-strength"></div>
                </div>
                
                <button type="submit">
                    <i class="fas fa-plus-circle"></i> Créer le Compte
                </button>
            </form>
        <?php else: ?>
            <div class="result">
                <h3><i class="fas fa-check-circle"></i> Compte créé avec succès</h3>
                
                <div class="info-item">
                    <span class="info-label">ID Compte :</span>
                    <span class="info-value"><?php echo htmlspecialchars($account_info['id_compte']); ?></span>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Numéro de compte :</span>
                    <span class="info-value"><?php echo htmlspecialchars($account_info['num_compte']); ?></span>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Type de compte :</span>
                    <span class="info-value"><?php echo htmlspecialchars($account_info['type_compte']); ?></span>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Solde initial :</span>
                    <span class="info-value"><?php echo number_format($account_info['solde'], 2); ?> €</span>
                </div>
                
                <div class="warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>Important :</strong> Notez bien votre ID Compte et votre mot de passe.
                        Ces informations vous seront nécessaires pour accéder à votre compte.
                    </div>
                </div>
                
                <div style="margin-top: 25px; display: flex; gap: 15px;">
                    <a href="page acces client.php" style="flex: 1;">
                        <button style="background: linear-gradient(135deg, #6c757d, #495057);">
                            <i class="fas fa-home"></i> Retour au tableau de bord
                        </button>
                    </a>
                    <a href="mon_compte.php" style="flex: 1;">
                        <button>
                            <i class="fas fa-eye"></i> Voir mon compte
                        </button>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function checkPasswordStrength(password) {
            const strengthBar = document.getElementById('password-strength');
            let strength = 0;
            
            if (password.length >= 6) strength++;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            strengthBar.className = 'password-strength ';
            if (password.length === 0) {
                strengthBar.style.width = '0';
            } else if (strength <= 1) {
                strengthBar.className += 'strength-weak';
            } else if (strength <= 2) {
                strengthBar.className += 'strength-medium';
            } else if (strength <= 3) {
                strengthBar.className += 'strength-strong';
            } else {
                strengthBar.className += 'strength-very-strong';
            }
        }
        
        // Générer un solde initial aléatoire pour l'exemple
        document.addEventListener('DOMContentLoaded', function() {
            const soldeInput = document.getElementById('solde');
            if (soldeInput && !soldeInput.value) {
                soldeInput.value = (Math.random() * 1000 + 100).toFixed(2);
            }
        });
    </script>
</body>
</html>