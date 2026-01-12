<?php
require_once 'session_check.php';
checkAdminSession();

$pdo = getPDO();
$message = '';

// Ajouter un compte
if (isset($_POST['ajouter'])) {
    $num_compte = cleanInput($_POST['num_compte']);
    $solde = floatval($_POST['solde']);
    $mot_de_passe = $_POST['mot_de_passe'];
    $type_compte = cleanInput($_POST['type_compte']);
    $user_id = intval($_POST['user_id']);
    
    if ($solde >= 0 && strlen($mot_de_passe) >= 6) {
        try {
            $pdo->beginTransaction();
            
            // Vérifier si l'utilisateur existe
            $stmt = $pdo->prepare("SELECT id_utilisateurs FROM utilisateurs WHERE id_utilisateurs = ?");
            $stmt->execute([$user_id]);
            
            if ($stmt->rowCount() > 0) {
                // Générer un ID unique
                do {
                    $id_compte = rand(1000, 9999);
                    $stmt = $pdo->prepare("SELECT id_compte FROM comptes WHERE id_compte = ?");
                    $stmt->execute([$id_compte]);
                } while ($stmt->rowCount() > 0);
                
                // Vérifier si le numéro de compte existe déjà
                $stmt = $pdo->prepare("SELECT id_compte FROM comptes WHERE num_compte = ?");
                $stmt->execute([$num_compte]);
                
                if ($stmt->rowCount() === 0) {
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
                        ':user_id' => $user_id,
                        ':compte_id' => $id_compte
                    ]);
                    
                    // Journaliser
                    logAction("Admin création compte", [
                        'admin_id' => $_SESSION['user_id'],
                        'user_id' => $user_id,
                        'compte_id' => $id_compte,
                        'num_compte' => $num_compte
                    ]);
                    
                    $pdo->commit();
                    $message = "Compte créé avec succès pour l'utilisateur ID: $user_id";
                } else {
                    $message = "Ce numéro de compte existe déjà.";
                }
            } else {
                $message = "Utilisateur introuvable.";
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Erreur : " . $e->getMessage();
        }
    } else {
        $message = "Données invalides.";
    }
}

// Supprimer un compte
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    
    try {
        $stmt = $pdo->prepare("SELECT solde FROM comptes WHERE id_compte = ?");
        $stmt->execute([$id]);
        $compte = $stmt->fetch();
        
        if ($compte && $compte['solde'] == 0) {
            $pdo->beginTransaction();
            
            // Supprimer les liaisons
            $stmt = $pdo->prepare("DELETE FROM user_comptes WHERE compte_id = ?");
            $stmt->execute([$id]);
            
            // Supprimer le compte
            $stmt = $pdo->prepare("DELETE FROM comptes WHERE id_compte = ?");
            $stmt->execute([$id]);
            
            // Journaliser
            logAction("Suppression compte", ['compte_id' => $id]);
            
            $pdo->commit();
            $message = "Compte supprimé avec succès.";
        } else {
            $message = "Impossible de supprimer un compte avec un solde non nul.";
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $message = "Erreur : " . $e->getMessage();
    }
}

// Modifier un compte
if (isset($_POST['modifier'])) {
    $id = intval($_POST['id']);
    $num_compte = cleanInput($_POST['num_compte']);
    $solde = floatval($_POST['solde']);
    $type_compte = cleanInput($_POST['type_compte']);
    
    try {
        $sql = "UPDATE comptes SET num_compte = :num_compte, solde = :solde, type_compte = :type_compte 
                WHERE id_compte = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':num_compte' => $num_compte,
            ':solde' => $solde,
            ':type_compte' => $type_compte,
            ':id' => $id
        ]);
        
        if (!empty($_POST['mot_de_passe'])) {
            $mot_de_passe_hash = password_hash($_POST['mot_de_passe'], PASSWORD_DEFAULT);
            $sql = "UPDATE comptes SET mot_de_passe = :mdp WHERE id_compte = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':mdp' => $mot_de_passe_hash, ':id' => $id]);
        }
        
        logAction("Modification compte", ['compte_id' => $id]);
        $message = "Compte modifié avec succès.";
    } catch (PDOException $e) {
        $message = "Erreur : " . $e->getMessage();
    }
}

// Récupérer tous les comptes avec les utilisateurs
$sql = "SELECT c.*, u.nom, u.prenom, u.email 
        FROM comptes c 
        LEFT JOIN user_comptes uc ON c.id_compte = uc.compte_id 
        LEFT JOIN utilisateurs u ON uc.user_id = u.id_utilisateurs 
        ORDER BY c.date_creation DESC";
$comptes = $pdo->query($sql)->fetchAll();

// Récupérer tous les utilisateurs pour le formulaire d'ajout
$utilisateurs = $pdo->query("SELECT id_utilisateurs, nom, prenom, email FROM utilisateurs WHERE role = 'Client'")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Comptes - Administration</title>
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
        }
        
        .container {
            max-width: 1200px;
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
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        th {
            background: var(--primary-color);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        tr:hover {
            background: #f9f9f9;
        }
        
        .actions {
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .edit-btn {
            background: #2196f3;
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
        
        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        input:focus, select:focus {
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
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .solde-positive {
            color: #388e3c;
            font-weight: 600;
        }
        
        .solde-negative {
            color: #d32f2f;
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            table {
                display: block;
                overflow-x: auto;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-wallet"></i> Gestion des Comptes Bancaires</h1>
            <a href="page acces admin.php" class="back-button">
                <i class="fas fa-arrow-left"></i> Retour à l'administration
            </a>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'succès') !== false ? 'success' : 'error'; ?>">
                <i class="fas <?php echo strpos($message, 'succès') !== false ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Liste des comptes -->
        <div class="section">
            <h2><i class="fas fa-list"></i> Liste des Comptes</h2>
            <?php if (empty($comptes)): ?>
                <p>Aucun compte trouvé.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Numéro de Compte</th>
                            <th>Type</th>
                            <th>Solde</th>
                            <th>Titulaire</th>
                            <th>Date Création</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($comptes as $compte): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($compte['id_compte']); ?></td>
                            <td><?php echo htmlspecialchars($compte['num_compte']); ?></td>
                            <td><?php echo htmlspecialchars($compte['type_compte']); ?></td>
                            <td class="<?php echo $compte['solde'] >= 0 ? 'solde-positive' : 'solde-negative'; ?>">
                                <?php echo number_format($compte['solde'], 2); ?> €
                            </td>
                            <td>
                                <?php if ($compte['nom']): ?>
                                    <?php echo htmlspecialchars($compte['prenom'] . ' ' . $compte['nom']); ?><br>
                                    <small><?php echo htmlspecialchars($compte['email']); ?></small>
                                <?php else: ?>
                                    <em>Non attribué</em>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($compte['date_creation'])); ?></td>
                            <td>
                                <span style="color: <?php echo $compte['statut'] == 'actif' ? '#388e3c' : '#d32f2f'; ?>;">
                                    <?php echo htmlspecialchars($compte['statut']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="?modifier=<?php echo $compte['id_compte']; ?>" class="action-btn edit-btn">
                                        <i class="fas fa-edit"></i> Modifier
                                    </a>
                                    <a href="?supprimer=<?php echo $compte['id_compte']; ?>" 
                                       class="action-btn delete-btn"
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce compte ?');">
                                        <i class="fas fa-trash"></i> Supprimer
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- Formulaire d'ajout -->
        <div class="section">
            <h2><i class="fas fa-plus-circle"></i> Ajouter un Compte</h2>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="num_compte">Numéro de compte</label>
                        <input type="text" id="num_compte" name="num_compte" 
                               placeholder="FR76 XXXX XXXX XXXX" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="solde">Solde initial</label>
                        <input type="number" id="solde" name="solde" step="0.01" 
                               min="0" value="100.00" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="type_compte">Type de compte</label>
                        <select id="type_compte" name="type_compte" required>
                            <option value="Courant">Compte Courant</option>
                            <option value="Epargne">Compte Épargne</option>
                            <option value="Jeune">Compte Jeune</option>
                            <option value="Pro">Compte Professionnel</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="user_id">Titulaire</label>
                        <select id="user_id" name="user_id" required>
                            <option value="">Sélectionner un utilisateur</option>
                            <?php foreach ($utilisateurs as $user): ?>
                                <option value="<?php echo $user['id_utilisateurs']; ?>">
                                    <?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom'] . ' (' . $user['email'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="mot_de_passe">Mot de passe</label>
                        <input type="password" id="mot_de_passe" name="mot_de_passe" 
                               placeholder="Minimum 6 caractères" required>
                    </div>
                </div>
                
                <button type="submit" name="ajouter" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Ajouter le Compte
                </button>
            </form>
        </div>
        
        <!-- Formulaire de modification -->
        <?php if (isset($_GET['modifier'])):
            $id = intval($_GET['modifier']);
            $stmt = $pdo->prepare("SELECT * FROM comptes WHERE id_compte = ?");
            $stmt->execute([$id]);
            $compte = $stmt->fetch();
            
            if ($compte):
        ?>
        <div class="section">
            <h2><i class="fas fa-edit"></i> Modifier le Compte #<?php echo $compte['id_compte']; ?></h2>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo $compte['id_compte']; ?>">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="modif_num_compte">Numéro de compte</label>
                        <input type="text" id="modif_num_compte" name="num_compte" 
                               value="<?php echo htmlspecialchars($compte['num_compte']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modif_solde">Solde</label>
                        <input type="number" id="modif_solde" name="solde" step="0.01" 
                               value="<?php echo $compte['solde']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modif_type_compte">Type de compte</label>
                        <select id="modif_type_compte" name="type_compte" required>
                            <option value="Courant" <?php echo $compte['type_compte'] == 'Courant' ? 'selected' : ''; ?>>Compte Courant</option>
                            <option value="Epargne" <?php echo $compte['type_compte'] == 'Epargne' ? 'selected' : ''; ?>>Compte Épargne</option>
                            <option value="Jeune" <?php echo $compte['type_compte'] == 'Jeune' ? 'selected' : ''; ?>>Compte Jeune</option>
                            <option value="Pro" <?php echo $compte['type_compte'] == 'Pro' ? 'selected' : ''; ?>>Compte Professionnel</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="modif_mot_de_passe">Nouveau mot de passe (laisser vide pour ne pas modifier)</label>
                        <input type="password" id="modif_mot_de_passe" name="mot_de_passe">
                    </div>
                </div>
                
                <div style="display: flex; gap: 15px;">
                    <button type="submit" name="modifier" class="btn btn-primary">
                        <i class="fas fa-save"></i> Enregistrer les modifications
                    </button>
                    <a href="gerer_comptes.php" class="btn" style="background: #6c757d; color: white;">
                        <i class="fas fa-times"></i> Annuler
                    </a>
                </div>
            </form>
        </div>
        <?php endif; endif; ?>
    </div>
    
    <script>
        // Générer un numéro de compte IBAN aléatoire
        function generateIBAN() {
            const country = 'FR76';
            const bankCode = '3000';
            const branchCode = Math.floor(Math.random() * 10000).toString().padStart(4, '0');
            const accountNumber = Math.floor(Math.random() * 10000000000).toString().padStart(10, '0');
            const rib = Math.floor(Math.random() * 100).toString().padStart(2, '0');
            
            return `${country} ${bankCode} ${branchCode} ${accountNumber} ${rib}`;
        }
        
        // Remplir automatiquement le numéro de compte
        document.addEventListener('DOMContentLoaded', function() {
            const numCompteInput = document.getElementById('num_compte');
            if (numCompteInput && !numCompteInput.value) {
                numCompteInput.value = generateIBAN();
            }
            
            // Format automatique IBAN
            numCompteInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\s/g, '');
                if (value.length > 0) {
                    value = value.match(/.{1,4}/g).join(' ');
                }
                e.target.value = value;
            });
        });
    </script>
</body>
</html>