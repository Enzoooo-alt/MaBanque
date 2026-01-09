<?php
require_once 'session_check.php';
checkClientSession();

$pdo = getPDO();
$userId = $_SESSION['user_id'];

try {
    // Récupérer tous les comptes de l'utilisateur avec plus de détails
    $sql = "SELECT c.*, uc.date_creation as date_attribution 
            FROM comptes c 
            INNER JOIN user_comptes uc ON c.id_compte = uc.compte_id 
            WHERE uc.user_id = :user_id 
            ORDER BY c.date_creation DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $userId]);
    $comptes = $stmt->fetchAll();
    
    // Calculer les totaux
    $totalSolde = 0;
    foreach ($comptes as $compte) {
        $totalSolde += $compte['solde'];
    }
    
} catch (PDOException $e) {
    error_log("Erreur mes_comptes: " . $e->getMessage());
    die("Une erreur est survenue lors du chargement de vos comptes.");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Comptes - Ma Banque</title>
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
        
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .summary-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .summary-value {
            font-size: 28px;
            font-weight: bold;
            color: var(--secondary-color);
            margin: 10px 0;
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
        
        .accounts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .account-card {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        .account-card:hover {
            border-color: var(--accent-color);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .account-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        
        .account-type {
            background: var(--primary-color);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .account-number {
            font-family: monospace;
            font-size: 16px;
            color: #333;
            margin: 5px 0;
        }
        
        .account-balance {
            font-size: 24px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .balance-positive { color: #388e3c; }
        .balance-negative { color: #d32f2f; }
        
        .account-details {
            margin: 15px 0;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }
        
        .detail-label {
            color: #666;
        }
        
        .detail-value {
            font-weight: 600;
        }
        
        .account-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .action-btn {
            flex: 1;
            padding: 10px;
            border-radius: 6px;
            text-decoration: none;
            text-align: center;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .action-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .action-secondary {
            background: #f5f5f5;
            color: #333;
            border: 1px solid #ddd;
        }
        
        .action-btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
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
            .accounts-grid {
                grid-template-columns: 1fr;
            }
            
            .summary-cards {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-wallet"></i> Mes Comptes</h1>
            <a href="page acces client.php" class="back-button">
                <i class="fas fa-arrow-left"></i> Retour au tableau de bord
            </a>
        </div>
        
        <!-- Résumé -->
        <div class="summary-cards">
            <div class="summary-card">
                <h3>Solde Total</h3>
                <div class="summary-value"><?php echo number_format($totalSolde, 2); ?> €</div>
                <p>Sur <?php echo count($comptes); ?> compte(s)</p>
            </div>
            
            <div class="summary-card">
                <h3>Comptes Actifs</h3>
                <div class="summary-value"><?php echo count($comptes); ?></div>
                <p>Dont <?php 
                    $courant = array_filter($comptes, function($c) { return $c['type_compte'] == 'Courant'; });
                    echo count($courant); ?> courant(s)
                </p>
            </div>
            
            <div class="summary-card">
                <h3>Actions Rapides</h3>
                <div style="margin-top: 15px; display: flex; gap: 10px;">
                    <a href="creer_compte.php" class="action-btn action-primary" style="flex: 1;">
                        <i class="fas fa-plus"></i> Nouveau compte
                    </a>
                    <a href="virements.php" class="action-btn action-secondary" style="flex: 1;">
                        <i class="fas fa-paper-plane"></i> Virement
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Liste des comptes -->
        <div class="section">
            <h2><i class="fas fa-list"></i> Liste de mes Comptes</h2>
            
            <?php if (empty($comptes)): ?>
                <div class="empty-state">
                    <i class="fas fa-wallet"></i>
                    <h3>Aucun compte trouvé</h3>
                    <p>Vous n'avez pas encore de compte bancaire.</p>
                    <a href="creer_compte.php" class="action-btn action-primary" style="display: inline-block; margin-top: 15px;">
                        <i class="fas fa-plus"></i> Créer mon premier compte
                    </a>
                </div>
            <?php else: ?>
                <div class="accounts-grid">
                    <?php foreach ($comptes as $compte): ?>
                    <div class="account-card">
                        <div class="account-header">
                            <div>
                                <div class="account-type"><?php echo htmlspecialchars($compte['type_compte']); ?></div>
                                <div class="account-number"><?php echo htmlspecialchars($compte['num_compte']); ?></div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 12px; color: #666;">ID: <?php echo $compte['id_compte']; ?></div>
                                <div style="font-size: 12px; color: #666;">
                                    <?php echo $compte['statut'] == 'actif' ? '● Actif' : '● Inactif'; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="account-balance <?php echo $compte['solde'] >= 0 ? 'balance-positive' : 'balance-negative'; ?>">
                            <?php echo number_format($compte['solde'], 2); ?> €
                        </div>
                        
                        <div class="account-details">
                            <div class="detail-item">
                                <span class="detail-label">Découvert autorisé:</span>
                                <span class="detail-value"><?php echo number_format($compte['decouvert_autorise'], 2); ?> €</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Plafond journalier:</span>
                                <span class="detail-value"><?php echo number_format($compte['plafond_journalier'], 2); ?> €</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Ouvert le:</span>
                                <span class="detail-value"><?php echo date('d/m/Y', strtotime($compte['date_creation'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Dernière opération:</span>
                                <span class="detail-value"><?php echo date('d/m/Y', strtotime($compte['date_maj'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="account-actions">
                            <a href="compte_detail.php?id=<?php echo $compte['id_compte']; ?>" class="action-btn action-primary">
                                <i class="fas fa-eye"></i> Détails
                            </a>
                            <a href="transactions.php?compte=<?php echo $compte['id_compte']; ?>" class="action-btn action-secondary">
                                <i class="fas fa-exchange-alt"></i> Transactions
                            </a>
                            <a href="virements.php?from=<?php echo $compte['id_compte']; ?>" class="action-btn action-secondary">
                                <i class="fas fa-paper-plane"></i> Virement
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>