<?php
require_once 'session_check.php';
checkAdminSession();

$pdo = getPDO();
$message = '';

// Ajouter un utilisateur
if (isset($_POST['ajouter'])) {
    validateCSRF();
    
    $nom = cleanInput($_POST['nom']);
    $prenom = cleanInput($_POST['prenom']);
    $tel = cleanInput($_POST['tel']);
    $email = cleanInput($_POST['email']);
    $role = cleanInput($_POST['role']);
    $sexe = cleanInput($_POST['sexe']);
    $mot_de_passe = $_POST['mot_de_passe'];
    
    // Validation
    if (empty($nom) || empty($prenom) || empty($email) || empty($mot_de_passe)) {
        $message = "Tous les champs obligatoires doivent être remplis.";
    } elseif (!isValidEmail($email)) {
        $message = "Format d'email invalide.";
    } elseif (strlen($mot_de_passe) < 6) {
        $message = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        try {
            // Vérifier si l'email existe déjà
            $stmt = $pdo->prepare("SELECT id_utilisateurs FROM utilisateurs WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $message = "Cet email est déjà utilisé.";
            } else {
                // Hacher le mot de passe
                $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
                
                // Insérer l'utilisateur
                $sql = "INSERT INTO utilisateurs (nom, prenom, tel, email, role, sexe, mot_de_passe) 
                        VALUES (:nom, :prenom, :tel, :email, :role, :sexe, :mot_de_passe)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nom' => $nom,
                    ':prenom' => $prenom,
                    ':tel' => $tel,
                    ':email' => $email,
                    ':role' => $role,
                    ':sexe' => $sexe,
                    ':mot_de_passe' => $mot_de_passe_hash
                ]);
                
                $userId = $pdo->lastInsertId();
                
                // Journaliser l'action
                logAction("Création utilisateur", [
                    'admin_id' => $_SESSION['user_id'],
                    'user_id' => $userId,
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'email' => $email,
                    'role' => $role
                ]);
                
                $message = "Utilisateur ajouté avec succès.";
            }
        } catch (PDOException $e) {
            $message = "Erreur : " . $e->getMessage();
        }
    }
}

// Supprimer un utilisateur
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    
    // Empêcher la suppression de soi-même
    if ($id == $_SESSION['user_id']) {
        $message = "Vous ne pouvez pas supprimer votre propre compte.";
    } else {
        try {
            // Vérifier si l'utilisateur a des comptes
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM user_comptes WHERE user_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                $message = "Impossible de supprimer un utilisateur qui possède des comptes.";
            } else {
                $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id_utilisateurs = ?");
                $stmt->execute([$id]);
                
                logAction("Suppression utilisateur", ['user_id' => $id]);
                $message = "Utilisateur supprimé avec succès.";
            }
        } catch (PDOException $e) {
            $message = "Erreur : " . $e->getMessage();
        }
    }
}

// Modifier un utilisateur
if (isset($_POST['modifier'])) {
    validateCSRF();
    
    $id = intval($_POST['id']);
    $nom = cleanInput($_POST['nom']);
    $prenom = cleanInput($_POST['prenom']);
    $email = cleanInput($_POST['email']);
    $role = cleanInput($_POST['role']);
    $tel = cleanInput($_POST['tel']);
    $sexe = cleanInput($_POST['sexe']);
    $mot_de_passe = $_POST['mot_de_passe'];
    
    try {
        $sql = "UPDATE utilisateurs SET nom = :nom, prenom = :prenom, tel = :tel, 
                email = :email, role = :role, sexe = :sexe, date_maj = NOW() 
                WHERE id_utilisateurs = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':nom' => $nom,
            ':prenom' => $prenom,
            ':tel' => $tel,
            ':email' => $email,
            ':role' => $role,
            ':sexe' => $sexe,
            ':id' => $id
        ]);
        
        // Mettre à jour le mot de passe si fourni
        if (!empty($mot_de_passe)) {
            if (strlen($mot_de_passe) >= 6) {
                $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
                $sql = "UPDATE utilisateurs SET mot_de_passe = :mdp WHERE id_utilisateurs = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':mdp' => $mot_de_passe_hash, ':id' => $id]);
            } else {
                $message .= " Le mot de passe n'a pas été modifié car il doit contenir au moins 6 caractères.";
            }
        }
        
        logAction("Modification utilisateur", ['user_id' => $id]);
        $message = "Utilisateur modifié avec succès." . ($message ?: '');
    } catch (PDOException $e) {
        $message = "Erreur : " . $e->getMessage();
    }
}

// Récupérer tous les utilisateurs
$sql = "SELECT * FROM utilisateurs ORDER BY date_creation DESC";
$utilisateurs = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - Administration</title>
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
        
        .message.warning {
            background: #fff3e0;
            color: #f57c00;
            border-left: 5px solid #f57c00;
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
            gap: 8px;
        }
        
        .action-btn {
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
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
        
        .role-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .role-client {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .role-admin {
            background: #fce4ec;
            color: #c2185b;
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
            <h1><i class="fas fa-users-cog"></i> Gestion des Utilisateurs</h1>
            <a href="page acces admin.php" class="back-button">
                <i class="fas fa-arrow-left"></i> Retour à l'administration
            </a>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php 
                echo strpos($message, 'succès') !== false ? 'success' : 
                (strpos($message, 'Impossible') !== false ? 'warning' : 'error'); 
            ?>">
                <i class="fas <?php 
                    echo strpos($message, 'succès') !== false ? 'fa-check-circle' : 
                    (strpos($message, 'Impossible') !== false ? 'fa-exclamation-triangle' : 'fa-exclamation-circle'); 
                ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Liste des utilisateurs -->
        <div class="section">
            <h2><i class="fas fa-list"></i> Liste des Utilisateurs</h2>
            <?php if (empty($utilisateurs)): ?>
                <p>Aucun utilisateur trouvé.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Téléphone</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Sexe</th>
                            <th>Date Création</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($utilisateurs as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['id_utilisateurs']); ?></td>
                            <td><?php echo htmlspecialchars($user['nom']); ?></td>
                            <td><?php echo htmlspecialchars($user['prenom']); ?></td>
                            <td><?php echo htmlspecialchars($user['tel']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <span class="role-badge <?php echo $user['role'] === 'Gestionnaire' ? 'role-admin' : 'role-client'; ?>">
                                    <?php echo htmlspecialchars($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($user['sexe']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($user['date_creation'])); ?></td>
                            <td>
                                <span style="color: <?php echo $user['statut'] == 'actif' ? '#388e3c' : '#d32f2f'; ?>;">
                                    <?php echo htmlspecialchars($user['statut'] ?? 'actif'); ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="?modifier=<?php echo $user['id_utilisateurs']; ?>" class="action-btn edit-btn">
                                        <i class="fas fa-edit"></i> Modifier
                                    </a>
                                    <?php if ($user['id_utilisateurs'] != $_SESSION['user_id']): ?>
                                    <a href="?supprimer=<?php echo $user['id_utilisateurs']; ?>" 
                                       class="action-btn delete-btn"
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                        <i class="fas fa-trash"></i> Supprimer
                                    </a>
                                    <?php endif; ?>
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
            <h2><i class="fas fa-user-plus"></i> Ajouter un Utilisateur</h2>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nom">Nom *</label>
                        <input type="text" id="nom" name="nom" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="prenom">Prénom *</label>
                        <input type="text" id="prenom" name="prenom" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="tel">Téléphone *</label>
                        <input type="tel" id="tel" name="tel" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Rôle *</label>
                        <select id="role" name="role" required>
                            <option value="Client">Client</option>
                            <option value="Gestionnaire">Gestionnaire</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="sexe">Sexe *</label>
                        <select id="sexe" name="sexe" required>
                            <option value="Mr">Mr</option>
                            <option value="Mme">Mme</option>
                            <option value="Autre">Autre</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="mot_de_passe">Mot de passe *</label>
                        <input type="password" id="mot_de_passe" name="mot_de_passe" 
                               placeholder="Minimum 6 caractères" required>
                    </div>
                </div>
                
                <button type="submit" name="ajouter" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Ajouter l'Utilisateur
                </button>
            </form>
        </div>
        
        <!-- Formulaire de modification -->
        <?php if (isset($_GET['modifier'])):
            $id = intval($_GET['modifier']);
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id_utilisateurs = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            
            if ($user):
        ?>
        <div class="section">
            <h2><i class="fas fa-edit"></i> Modifier l'Utilisateur</h2>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo $user['id_utilisateurs']; ?>">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="modif_nom">Nom *</label>
                        <input type="text" id="modif_nom" name="nom" 
                               value="<?php echo htmlspecialchars($user['nom']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modif_prenom">Prénom *</label>
                        <input type="text" id="modif_prenom" name="prenom" 
                               value="<?php echo htmlspecialchars($user['prenom']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modif_tel">Téléphone *</label>
                        <input type="tel" id="modif_tel" name="tel" 
                               value="<?php echo htmlspecialchars($user['tel']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modif_email">Email *</label>
                        <input type="email" id="modif_email" name="email" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modif_role">Rôle *</label>
                        <select id="modif_role" name="role" required>
                            <option value="Client" <?php echo $user['role'] == 'Client' ? 'selected' : ''; ?>>Client</option>
                            <option value="Gestionnaire" <?php echo $user['role'] == 'Gestionnaire' ? 'selected' : ''; ?>>Gestionnaire</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="modif_sexe">Sexe *</label>
                        <select id="modif_sexe" name="sexe" required>
                            <option value="Mr" <?php echo $user['sexe'] == 'Mr' ? 'selected' : ''; ?>>Mr</option>
                            <option value="Mme" <?php echo $user['sexe'] == 'Mme' ? 'selected' : ''; ?>>Mme</option>
                            <option value="Autre" <?php echo $user['sexe'] == 'Autre' ? 'selected' : ''; ?>>Autre</option>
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
                    <a href="gerer_utilisateurs.php" class="btn" style="background: #6c757d; color: white;">
                        <i class="fas fa-times"></i> Annuler
                    </a>
                </div>
            </form>
        </div>
        <?php endif; endif; ?>
    </div>
    
    <script>
        // Validation du formulaire d'ajout
        document.addEventListener('DOMContentLoaded', function() {
            const addForm = document.querySelector('form[action=""]');
            if (addForm) {
                addForm.addEventListener('submit', function(e) {
                    const password = document.getElementById('mot_de_passe');
                    if (password && password.value.length < 6) {
                        e.preventDefault();
                        alert('Le mot de passe doit contenir au moins 6 caractères.');
                        password.focus();
                    }
                });
            }
            
            // Validation du formulaire de modification
            const modifForm = document.querySelector('form[action=""] input[name="id"]');
            if (modifForm) {
                const modifFormElement = modifForm.closest('form');
                modifFormElement.addEventListener('submit', function(e) {
                    const password = document.getElementById('modif_mot_de_passe');
                    if (password && password.value && password.value.length < 6) {
                        e.preventDefault();
                        alert('Le mot de passe doit contenir au moins 6 caractères.');
                        password.focus();
                    }
                });
            }
        });
    </script>
</body>
</html>