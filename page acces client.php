<?php
require_once 'config.php';
require_once 'session_check.php';
checkClientSession();

$pdo = getPDO();
$userId = $_SESSION['user_id'];

try {
    // Récupérer les informations utilisateur
    $stmt = $pdo->prepare("SELECT nom, prenom, email, date_creation FROM utilisateurs WHERE id_utilisateurs = ?");
    $stmt->execute([$userId]);
    $userInfo = $stmt->fetch();

    if (!$userInfo) {
        die("Utilisateur non trouvé.");
    }

    // Récupérer les comptes de l'utilisateur
    $sql = "SELECT c.* FROM comptes c
            INNER JOIN user_comptes uc ON c.id_compte = uc.compte_id
            WHERE uc.user_id = :user_id AND c.statut = 'actif'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $userId]);
    $comptes = $stmt->fetchAll();

    // Calculer le solde total
    $soldeTotal = 0;
    foreach ($comptes as $compte) {
        $soldeTotal += $compte['solde'];
    }

    // Récupérer les 5 dernières transactions
    $sqlTrans = "SELECT t.* FROM transactions t
                 WHERE t.code_compte IN (SELECT compte_id FROM user_comptes WHERE user_id = :user_id)
                 ORDER BY t.date_creation DESC
                 LIMIT 5";
    $stmtTrans = $pdo->prepare($sqlTrans);
    $stmtTrans->execute([':user_id' => $userId]);
    $transactions = $stmtTrans->fetchAll();

} catch (PDOException $e) {
    error_log("Erreur dashboard: " . $e->getMessage());
    die("Une erreur est survenue lors du chargement du tableau de bord.");
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - Ma Banque</title>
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

        .user-details h3 {
            margin: 0;
            font-size: 16px;
            color: var(--dark-color);
        }

        .user-details p {
            margin: 2px 0 0;
            font-size: 14px;
            color: #666;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            font-size: 24px;
        }

        .icon-balance { background: #e8f5e9; color: #388e3c; }
        .icon-account { background: #fff3e0; color: #f57c00; }
        .icon-income { background: #e3f2fd; color: #1976d2; }
        .icon-expense { background: #fce4ec; color: #c2185b; }

        .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: var(--dark-color);
            margin: 5px 0;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
        }

        .stat-trend {
            font-size: 12px;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .trend-up { color: #388e3c; }
        .trend-down { color: #d32f2f; }

        /* Cards */
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .card-title {
            color: var(--primary-color);
            font-size: 20px;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-link {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .card-link:hover {
            text-decoration: underline;
        }

        /* Tables */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 15px;
            background: var(--light-color);
            color: var(--dark-color);
            font-weight: 600;
            font-size: 14px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        .transaction-amount {
            font-weight: 600;
        }

        .amount-positive { color: #388e3c; }
        .amount-negative { color: #d32f2f; }

        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-success { background: #e8f5e9; color: #388e3c; }
        .status-pending { background: #fff3e0; color: #f57c00; }
        .status-failed { background: #ffebee; color: #d32f2f; }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .action-btn {
            background: white;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            text-decoration: none;
            color: var(--dark-color);
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }

        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            color: var(--primary-color);
        }

        .action-icon {
            font-size: 30px;
            margin-bottom: 15px;
            color: var(--primary-color);
        }

        .action-title {
            font-weight: 600;
            margin-bottom: 5px;
        }

        .action-desc {
            color: #666;
            font-size: 14px;
        }

        /* Profile Link in Header */
        .profile-link {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .profile-link:hover {
            background: var(--light-color);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .dashboard-container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }

            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .user-info {
                width: 100%;
                justify-content: center;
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
                <a href="page acces client.php" class="nav-item active">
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
                <h1>Bonjour, <?php echo htmlspecialchars($userInfo['prenom']); ?> !</h1>
                <div style="display: flex; align-items: center; gap: 20px;">
                    <a href="profile.php" class="profile-link">
                        <i class="fas fa-user-circle"></i>
                        <span>Mon Profil</span>
                    </a>
                    <div class="user-info">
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
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-balance">
                        <i class="fas fa-euro-sign"></i>
                    </div>
                    <div class="stat-value"><?php echo number_format($soldeTotal, 2); ?> €</div>
                    <div class="stat-label">Solde total</div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-arrow-up"></i>
                        Sur <?php echo count($comptes); ?> compte(s)
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon icon-account">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div class="stat-value"><?php echo count($comptes); ?></div>
                    <div class="stat-label">Comptes actifs</div>
                    <div class="stat-trend">
                        <a href="creer_compte.php" style="color: var(--primary-color); text-decoration: none;">
                            <i class="fas fa-plus-circle"></i> Ajouter un compte
                        </a>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon icon-income">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                    <div class="stat-value">2,850 €</div>
                    <div class="stat-label">Revenus mensuels</div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-arrow-up"></i>
                        +12% vs mois dernier
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon icon-expense">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                    <div class="stat-value">1,240 €</div>
                    <div class="stat-label">Dépenses mensuelles</div>
                    <div class="stat-trend trend-down">
                        <i class="fas fa-arrow-down"></i>
                        -8% vs mois dernier
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="virements.php" class="action-btn">
                    <div class="action-icon">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <div class="action-title">Virement</div>
                    <div class="action-desc">Envoyer de l'argent</div>
                </a>

                <a href="benificiaires.php" class="action-btn">
                    <div class="action-icon">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <div class="action-title">Bénéficiaires</div>
                    <div class="action-desc">Gérer mes contacts</div>
                </a>

                <a href="profile.php" class="action-btn">
                    <div class="action-icon">
                        <i class="fas fa-user-cog"></i>
                    </div>
                    <div class="action-title">Mon Profil</div>
                    <div class="action-desc">Modifier mes infos</div>
                </a>

                <a href="releves.php" class="action-btn">
                    <div class="action-icon">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <div class="action-title">Relevés</div>
                    <div class="action-desc">Télécharger PDF</div>
                </a>
            </div>

            <!-- Mes Comptes -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-wallet"></i> Mes Comptes</h2>
                    <a href="creer_compte.php" class="card-link">
                        <i class="fas fa-plus"></i> Nouveau compte
                    </a>
                </div>

                <?php if (empty($comptes)): ?>
                    <div style="text-align: center; padding: 40px 20px; color: #666;">
                        <i class="fas fa-wallet" style="font-size: 48px; color: #ccc; margin-bottom: 15px;"></i>
                        <h3 style="margin: 10px 0;">Aucun compte</h3>
                        <p>Vous n'avez pas encore de compte bancaire.</p>
                        <a href="creer_compte.php" style="display: inline-block; margin-top: 15px; padding: 10px 20px; background: var(--primary-color); color: white; text-decoration: none; border-radius: 8px;">
                            <i class="fas fa-plus"></i> Créer mon premier compte
                        </a>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>N° de Compte</th>
                                <th>Type</th>
                                <th>Solde</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($comptes as $compte): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($compte['num_compte']); ?></td>
                                <td><?php echo htmlspecialchars($compte['type_compte'] ?? 'Compte Courant'); ?></td>
                                <td style="font-weight: 600; color: <?php echo $compte['solde'] >= 0 ? '#388e3c' : '#d32f2f'; ?>">
                                    <?php echo number_format($compte['solde'], 2); ?> €
                                </td>
                                <td>
                                    <a href="compte_detail.php?id=<?php echo $compte['id_compte']; ?>" title="Voir le détail" style="color: var(--primary-color); margin-right: 10px;">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="virements.php?from=<?php echo $compte['id_compte']; ?>" title="Effectuer un virement" style="color: var(--accent-color); margin-right: 10px;">
                                        <i class="fas fa-paper-plane"></i>
                                    </a>
                                    <a href="historique_transactions.php?compte=<?php echo $compte['id_compte']; ?>" title="Voir l'historique" style="color: #666;">
                                        <i class="fas fa-history"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Dernières Transactions -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-history"></i> Dernières Transactions</h2>
                    <a href="historique_transactions.php" class="card-link">
                        Voir tout <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <?php if (empty($transactions)): ?>
                    <div style="text-align: center; padding: 30px 20px; color: #666;">
                        <i class="fas fa-exchange-alt" style="font-size: 36px; color: #ccc; margin-bottom: 10px;"></i>
                        <p>Aucune transaction récente</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Montant</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $transaction):
                                $montant = floatval($transaction['montant']);
                                $amountClass = $montant >= 0 ? 'amount-positive' : 'amount-negative';
                                $date_formatted = date('d/m/Y H:i', strtotime($transaction['date_creation']));
                                $statut = $transaction['statut'] ?? 'termine';
                                
                                // Déterminer le statut
                                $statutClass = 'status-success';
                                $statutText = 'Terminé';
                                
                                if ($statut === 'en_attente') {
                                    $statutClass = 'status-pending';
                                    $statutText = 'En attente';
                                } elseif ($statut === 'echoue' || $statut === 'failed') {
                                    $statutClass = 'status-failed';
                                    $statutText = 'Échoué';
                                }
                            ?>
                            <tr>
                                <td><?php echo $date_formatted; ?></td>
                                <td><?php echo htmlspecialchars($transaction['libelle'] ?? 'Transaction'); ?></td>
                                <td class="transaction-amount <?php echo $amountClass; ?>">
                                    <?php echo ($montant >= 0 ? '+' : '') . number_format($montant, 2); ?> €
                                </td>
                                <td>
                                    <span class="status <?php echo $statutClass; ?>">
                                        <?php echo $statutText; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Animation pour les cartes
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
                this.style.boxShadow = '0 10px 25px rgba(0,0,0,0.1)';
            });

            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = '0 5px 15px rgba(0,0,0,0.05)';
            });
        });

        // Animation pour les actions rapides
        document.querySelectorAll('.action-btn').forEach(btn => {
            btn.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-3px)';
                this.style.boxShadow = '0 5px 15px rgba(0,0,0,0.1)';
            });

            btn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = '0 3px 10px rgba(0,0,0,0.05)';
            });
        });

        // Vérifier si la page profile.php existe
        document.addEventListener('DOMContentLoaded', function() {
            const profileLinks = document.querySelectorAll('a[href="profile.php"]');
            
            profileLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    // Optionnel: vérifier que le fichier existe avant de rediriger
                    fetch('profile.php')
                        .then(response => {
                            if (!response.ok) {
                                e.preventDefault();
                                alert('La page profil est temporairement indisponible.');
                            }
                        })
                        .catch(error => {
                            console.log('Erreur de vérification:', error);
                        });
                });
            });
            
            // Notification si nouvelle transaction
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('transaction_success')) {
                setTimeout(() => {
                    alert('Transaction effectuée avec succès !');
                }, 500);
            }
            
            if (urlParams.has('profile_updated')) {
                setTimeout(() => {
                    alert('Votre profil a été mis à jour avec succès !');
                }, 500);
            }
        });
    </script>
</body>
</html>
