<?php
require_once 'session_check.php';
checkClientSession();

$pdo = getPDO();
$userId = $_SESSION['user_id'];

// Récupérer l'ID du compte depuis l'URL
$compteId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Vérifier que l'utilisateur a accès à ce compte
try {
    $sql = "SELECT c.* FROM comptes c 
            INNER JOIN user_comptes uc ON c.id_compte = uc.compte_id 
            WHERE uc.user_id = :user_id AND c.id_compte = :compte_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $userId, ':compte_id' => $compteId]);
    $compte = $stmt->fetch();
    
    if (!$compte) {
        header("Location: mes_comptes.php");
        exit();
    }
    
    // Récupérer les transactions récentes du compte
    $sqlTrans = "SELECT * FROM transactions 
                 WHERE code_compte = :compte_id OR id_compte_dest = :compte_id2
                 ORDER BY date_creation DESC 
                 LIMIT 10";
    $stmtTrans = $pdo->prepare($sqlTrans);
    $stmtTrans->execute([':compte_id' => $compteId, ':compte_id2' => $compteId]);
    $transactions = $stmtTrans->fetchAll();
    
} catch (PDOException $e) {
    error_log("Erreur compte_detail: " . $e->getMessage());
    die("Une erreur est survenue lors du chargement des détails du compte.");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail du Compte - Ma Banque</title>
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
        
        .account-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .account-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .account-type {
            background: rgba(255, 255, 255, 0.2);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        
        .account-number {
            font-family: monospace;
            font-size: 18px;
            margin: 10px 0;
        }
        
        .account-balance {
            font-size: 36px;
            font-weight: bold;
            margin: 20px 0;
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
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .info-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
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
            color: #333;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        th {
            text-align: left;
            padding: 15px;
            background: var(--primary-color);
            color: white;
            font-weight: 600;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .transaction-amount {
            font-weight: 600;
        }
        
        .amount-positive { color: #388e3c; }
        .amount-negative { color: #d32f2f; }
        
        .quick-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            flex: 1;
            min-width: 150px;
            padding: 20px;
            background: white;
            border-radius: 12px;
            text-align: center;
            text-decoration: none;
            color: var(--dark-color);
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-color: var(--primary-color);
        }
        
        .action-icon {
            font-size: 30px;
            margin-bottom: 10px;
            color: var(--primary-color);
        }
        
        @media (max-width: 768px) {
            .account-title {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .quick-actions {
                flex-direction: column;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="mes_comptes.php" class="back-button">
                <i class="fas fa-arrow-left"></i> Retour à mes comptes
            </a>
        </div>
        
        <!-- En-tête du compte -->
        <div class="account-header">
            <div class="account-title">
                <h1 style="margin: 0;">Détail du Compte</h1>
                <span class="account-type"><?php echo htmlspecialchars($compte['type_compte']); ?></span>
            </div>
            
            <div class="account-number"><?php echo htmlspecialchars($compte['num_compte']); ?></div>
            
            <div class="account-balance">
                <?php echo number_format($compte['solde'], 2); ?> €
            </div>
            
            <div style="opacity: 0.8;">
                ID Compte: <?php echo $compte['id_compte']; ?> • 
                Statut: <?php echo $compte['statut'] == 'actif' ? 'Actif' : 'Inactif'; ?>
            </div>
        </div>
        
        <!-- Actions rapides -->
        <div class="section">
            <h2><i class="fas fa-bolt"></i> Actions Rapides</h2>
            <div class="quick-actions">
                <a href="transactions.php?operation=depot&compte=<?php echo $compteId; ?>" class="action-btn">
                    <div class="action-icon">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                    <div>Dépôt</div>
                </a>
                
                <a href="transactions.php?operation=retrait&compte=<?php echo $compteId; ?>" class="action-btn">
                    <div class="action-icon">
                        <i class="fas fa-minus-circle"></i>
                    </div>
                    <div>Retrait</div>
                </a>
                
                <a href="virements.php?from=<?php echo $compteId; ?>" class="action-btn">
                    <div class="action-icon">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <div>Virement</div>
                </a>
                
                <a href="releves.php?compte=<?php echo $compteId; ?>" class="action-btn">
                    <div class="action-icon">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <div>Relevé</div>
                </a>
            </div>
        </div>
        
        <!-- Informations du compte -->
        <div class="section">
            <h2><i class="fas fa-info-circle"></i> Informations du Compte</h2>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Type de compte</div>
                    <div class="info-value"><?php echo htmlspecialchars($compte['type_compte']); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Solde actuel</div>
                    <div class="info-value"><?php echo number_format($compte['solde'], 2); ?> €</div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Découvert autorisé</div>
                    <div class="info-value"><?php echo number_format($compte['decouvert_autorise'], 2); ?> €</div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Plafond journalier</div>
                    <div class="info-value"><?php echo number_format($compte['plafond_journalier'], 2); ?> €</div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Date d'ouverture</div>
                    <div class="info-value"><?php echo date('d/m/Y', strtotime($compte['date_creation'])); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Dernière opération</div>
                    <div class="info-value"><?php echo date('d/m/Y H:i', strtotime($compte['date_maj'])); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Statut</div>
                    <div class="info-value" style="color: <?php echo $compte['statut'] == 'actif' ? '#388e3c' : '#d32f2f'; ?>;">
                        <?php echo $compte['statut'] == 'actif' ? 'Actif' : 'Inactif'; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Dernières transactions -->
        <div class="section">
            <h2><i class="fas fa-history"></i> Dernières Transactions</h2>
            
            <?php if (empty($transactions)): ?>
                <p style="text-align: center; color: #666; padding: 20px;">
                    Aucune transaction pour ce compte.
                </p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Opération</th>
                            <th>Description</th>
                            <th>Montant</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $transaction): 
                            $isCredit = $transaction['operation'] == 'depot' || 
                                      ($transaction['operation'] == 'virement' && $transaction['id_compte_dest'] == $compteId);
                            $amountClass = $isCredit ? 'amount-positive' : 'amount-negative';
                            $amountSign = $isCredit ? '+' : '-';
                        ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($transaction['date_creation'])); ?></td>
                            <td><?php echo ucfirst($transaction['operation']); ?></td>
                            <td><?php echo htmlspecialchars($transaction['description']); ?></td>
                            <td class="transaction-amount <?php echo $amountClass; ?>">
                                <?php echo $amountSign . number_format($transaction['montant'], 2); ?> €
                            </td>
                            <td>
                                <span style="color: <?php echo $transaction['statut'] == 'completed' ? '#388e3c' : '#f57c00'; ?>;">
                                    <?php echo $transaction['statut'] == 'completed' ? 'Terminé' : 'En attente'; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div style="text-align: center; margin-top: 20px;">
                    <a href="historique_transactions.php?compte=<?php echo $compteId; ?>" 
                       style="color: var(--primary-color); text-decoration: none;">
                        Voir tout l'historique <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>