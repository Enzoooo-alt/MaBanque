<?php
require_once 'session_check.php';
checkClientSession();

// Configuration de la connexion PDO
$host = 'localhost';
$dbname = 'mabanque';
$username = 'mabanque_user';
$password = 'MotDePasseFort123!';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $userId = $_SESSION['user_id'];

    // Récupérer les informations utilisateur
    $stmt = $pdo->prepare("SELECT nom, prenom FROM utilisateurs WHERE id_utilisateurs = ?");
    $stmt->execute([$userId]);
    $userInfo = $stmt->fetch();

    if (!$userInfo) {
        die("Utilisateur non trouvé.");
    }

    // Récupérer tous les comptes de l'utilisateur pour le filtre
    $sqlComptes = "SELECT c.id_compte, c.num_compte, c.type_compte 
                   FROM comptes c
                   INNER JOIN user_comptes uc ON c.id_compte = uc.compte_id
                   WHERE uc.user_id = :user_id AND c.statut = 'actif'
                   ORDER BY c.date_creation DESC";
    $stmtComptes = $pdo->prepare($sqlComptes);
    $stmtComptes->execute([':user_id' => $userId]);
    $comptes = $stmtComptes->fetchAll();

    // Traitement des filtres
    $filtreCompte = isset($_GET['compte']) ? $_GET['compte'] : 'tous';
    $filtreType = isset($_GET['type']) ? $_GET['type'] : 'tous';
    $filtreDateDebut = isset($_GET['date_debut']) ? $_GET['date_debut'] : '';
    $filtreDateFin = isset($_GET['date_fin']) ? $_GET['date_fin'] : '';
    
    // Construire la requête avec filtres
    $sqlTrans = "SELECT t.*, c1.num_compte as compte_source, c2.num_compte as compte_dest,
                        c1.devise as devise_source
                 FROM transactions t
                 LEFT JOIN comptes c1 ON t.code_compte = c1.id_compte
                 LEFT JOIN comptes c2 ON t.id_compte_dest = c2.id_compte
                 WHERE (t.code_compte IN (SELECT compte_id FROM user_comptes WHERE user_id = :user_id)
                    OR t.id_compte_dest IN (SELECT compte_id FROM user_comptes WHERE user_id = :user_id))";
    
    $params = [':user_id' => $userId];
    
    // Filtrer par compte
    if ($filtreCompte !== 'tous' && is_numeric($filtreCompte)) {
        $sqlTrans .= " AND (t.code_compte = :compte_id OR t.id_compte_dest = :compte_id)";
        $params[':compte_id'] = $filtreCompte;
    }
    
    // Filtrer par type
    if ($filtreType !== 'tous') {
        $sqlTrans .= " AND t.type_transaction = :type_transaction";
        $params[':type_transaction'] = $filtreType;
    }
    
    // Filtrer par date début
    if (!empty($filtreDateDebut)) {
        $sqlTrans .= " AND DATE(t.date_creation) >= :date_debut";
        $params[':date_debut'] = $filtreDateDebut;
    }
    
    // Filtrer par date fin
    if (!empty($filtreDateFin)) {
        $sqlTrans .= " AND DATE(t.date_creation) <= :date_fin";
        $params[':date_fin'] = $filtreDateFin;
    }
    
    $sqlTrans .= " ORDER BY t.date_creation DESC";
    
    $stmtTrans = $pdo->prepare($sqlTrans);
    $stmtTrans->execute($params);
    $transactions = $stmtTrans->fetchAll();

    // Calculer les statistiques
    $totalDepots = 0;
    $totalRetraits = 0;
    $totalVirements = 0;
    
    foreach ($transactions as $transaction) {
        $montant = floatval($transaction['montant']);
        switch ($transaction['type_transaction']) {
            case 'depot':
                $totalDepots += $montant;
                break;
            case 'retrait':
                $totalRetraits += abs($montant);
                break;
            case 'virement':
                $totalVirements += abs($montant);
                break;
        }
    }
    
    $nombreTransactions = count($transactions);

} catch (PDOException $e) {
    error_log("Erreur historique_transactions: " . $e->getMessage());
    die("Une erreur est survenue lors du chargement de l'historique.");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique des Transactions - Ma Banque</title>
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            text-align: center;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 20px;
        }

        .icon-transactions { background: #e8f5e9; color: #388e3c; }
        .icon-depots { background: #e3f2fd; color: #1976d2; }
        .icon-retraits { background: #fce4ec; color: #c2185b; }
        .icon-virements { background: #fff3e0; color: #f57c00; }

        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: var(--dark-color);
            margin: 5px 0;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
        }

        /* Filtres */
        .filtres-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .filtres-title {
            color: var(--primary-color);
            font-size: 18px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filtres-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            margin-bottom: 8px;
            color: var(--dark-color);
            font-weight: 500;
            font-size: 14px;
        }

        .form-select, .form-input {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .form-select:focus, .form-input:focus {
            outline: none;
            border-color: var(--accent-color);
        }

        .btn-group {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--secondary-color);
        }

        .btn-secondary {
            background: #f0f0f0;
            color: var(--dark-color);
        }

        .btn-secondary:hover {
            background: #e0e0e0;
        }

        /* Transactions Card */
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

        .export-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 15px;
            background: var(--light-color);
            color: var(--primary-color);
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }

        .export-btn:hover {
            background: var(--accent-color);
            color: white;
        }

        /* Table */
        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        th {
            text-align: left;
            padding: 15px;
            background: var(--light-color);
            color: var(--dark-color);
            font-weight: 600;
            font-size: 14px;
            white-space: nowrap;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
            vertical-align: top;
        }

        .transaction-amount {
            font-weight: 600;
            font-size: 16px;
        }

        .amount-positive { color: #388e3c; }
        .amount-negative { color: #d32f2f; }

        .type-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .type-depot { background: #e3f2fd; color: #1976d2; }
        .type-retrait { background: #fce4ec; color: #c2185b; }
        .type-virement { background: #fff3e0; color: #f57c00; }
        .type-prelevement { background: #e8f5e9; color: #388e3c; }

        .transaction-description {
            max-width: 300px;
            word-wrap: break-word;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-icon {
            font-size: 48px;
            color: #ccc;
            margin-bottom: 20px;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 30px;
        }

        .page-btn {
            padding: 8px 12px;
            border: 1px solid #ddd;
            background: white;
            color: var(--dark-color);
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .page-btn:hover {
            background: var(--light-color);
        }

        .page-btn.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .dashboard-container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .header {
                flex-direction: column;
                gap: 15px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .btn-group {
                grid-column: span 2;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .btn-group {
                grid-column: span 1;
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
                <a href="transactions.php" class="nav-item">
                    <i class="fas fa-exchange-alt"></i> Transactions
                </a>
                <a href="historique_transactions.php" class="nav-item active">
                    <i class="fas fa-history"></i> Historique
                </a>
                <a href="virements.php" class="nav-item">
                    <i class="fas fa-paper-plane"></i> Virements
                </a>
                <a href="benificiaires.php" class="nav-item">
                    <i class="fas fa-user-friends"></i> Bénéficiaires
                </a>
                <a href="releves.php" class="nav-item">
                    <i class="fas fa-file-invoice"></i> Relevés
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
                <h1>Historique des Transactions</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($userInfo['prenom'], 0, 1) . substr($userInfo['nom'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <h3><?php echo htmlspecialchars($userInfo['prenom'] . ' ' . $userInfo['nom']); ?></h3>
                        <p style="font-size: 12px;"><?php echo $nombreTransactions; ?> transactions</p>
                    </div>
                </div>
            </div>

            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-transactions">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stat-value"><?php echo $nombreTransactions; ?></div>
                    <div class="stat-label">Transactions totales</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon icon-depots">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                    <div class="stat-value"><?php echo number_format($totalDepots, 2); ?> €</div>
                    <div class="stat-label">Total dépôts</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon icon-retraits">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                    <div class="stat-value"><?php echo number_format($totalRetraits, 2); ?> €</div>
                    <div class="stat-label">Total retraits</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon icon-virements">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <div class="stat-value"><?php echo number_format($totalVirements, 2); ?> €</div>
                    <div class="stat-label">Total virements</div>
                </div>
            </div>

            <!-- Filtres -->
            <div class="filtres-card">
                <h3 class="filtres-title"><i class="fas fa-filter"></i> Filtrer les transactions</h3>
                <form method="GET" action="" class="filtres-form">
                    <div class="form-group">
                        <label class="form-label">Compte</label>
                        <select name="compte" class="form-select">
                            <option value="tous">Tous les comptes</option>
                            <?php foreach ($comptes as $compte): ?>
                                <option value="<?php echo $compte['id_compte']; ?>" <?php echo $filtreCompte == $compte['id_compte'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($compte['num_compte'] . ' - ' . $compte['type_compte']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Type de transaction</label>
                        <select name="type" class="form-select">
                            <option value="tous">Tous les types</option>
                            <option value="depot" <?php echo $filtreType == 'depot' ? 'selected' : ''; ?>>Dépôts</option>
                            <option value="retrait" <?php echo $filtreType == 'retrait' ? 'selected' : ''; ?>>Retraits</option>
                            <option value="virement" <?php echo $filtreType == 'virement' ? 'selected' : ''; ?>>Virements</option>
                            <option value="prelevement" <?php echo $filtreType == 'prelevement' ? 'selected' : ''; ?>>Prélèvements</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Date début</label>
                        <input type="date" name="date_debut" class="form-input" value="<?php echo htmlspecialchars($filtreDateDebut); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Date fin</label>
                        <input type="date" name="date_fin" class="form-input" value="<?php echo htmlspecialchars($filtreDateFin); ?>">
                    </div>

                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filtrer
                        </button>
                        <a href="historique_transactions.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Réinitialiser
                        </a>
                    </div>
                </form>
            </div>

            <!-- Liste des Transactions -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-list"></i> Transactions</h2>
                    <a href="javascript:window.print()" class="export-btn">
                        <i class="fas fa-print"></i> Imprimer
                    </a>
                </div>

                <?php if (empty($transactions)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <h3>Aucune transaction trouvée</h3>
                        <p>Aucune transaction ne correspond à vos critères de recherche.</p>
                        <a href="historique_transactions.php" class="btn btn-primary" style="margin-top: 15px;">
                            Voir toutes les transactions
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Description</th>
                                    <th>Type</th>
                                    <th>Compte source</th>
                                    <th>Compte destinataire</th>
                                    <th>Montant</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $transaction):
                                    $montant = floatval($transaction['montant']);
                                    $isPositive = $montant >= 0;
                                    
                                    // Formater la date
                                    $dateFormatted = date('d/m/Y H:i', strtotime($transaction['date_creation']));
                                    
                                    // Déterminer le type de badge
                                    $typeClass = 'type-' . $transaction['type_transaction'];
                                    $typeLabels = [
                                        'depot' => 'Dépôt',
                                        'retrait' => 'Retrait',
                                        'virement' => 'Virement',
                                        'prelevement' => 'Prélèvement'
                                    ];
                                    $typeLabel = $typeLabels[$transaction['type_transaction']] ?? ucfirst($transaction['type_transaction']);
                                    
                                    // Description
                                    $description = $transaction['libelle'] ?? 'Transaction';
                                    $description = htmlspecialchars(substr($description, 0, 50)) . (strlen($description) > 50 ? '...' : '');
                                ?>
                                <tr>
                                    <td><?php echo $dateFormatted; ?></td>
                                    <td class="transaction-description"><?php echo $description; ?></td>
                                    <td>
                                        <span class="type-badge <?php echo $typeClass; ?>">
                                            <?php echo $typeLabel; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($transaction['compte_source']): ?>
                                            <?php echo htmlspecialchars($transaction['compte_source']); ?>
                                        <?php else: ?>
                                            <span style="color: #999;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($transaction['compte_dest']): ?>
                                            <?php echo htmlspecialchars($transaction['compte_dest']); ?>
                                        <?php else: ?>
                                            <span style="color: #999;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="transaction-amount <?php echo $isPositive ? 'amount-positive' : 'amount-negative'; ?>">
                                        <?php echo ($isPositive ? '+' : '') . number_format($montant, 2); ?> €
                                    </td>
                                    <td>
                                        <?php if ($transaction['statut'] == 'termine'): ?>
                                            <span style="color: #388e3c; font-weight: 600;">
                                                <i class="fas fa-check-circle"></i> Terminé
                                            </span>
                                        <?php elseif ($transaction['statut'] == 'en_attente'): ?>
                                            <span style="color: #f57c00; font-weight: 600;">
                                                <i class="fas fa-clock"></i> En attente
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #d32f2f; font-weight: 600;">
                                                <i class="fas fa-times-circle"></i> Échoué
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination (exemple simple) -->
                    <?php if ($nombreTransactions > 50): ?>
                    <div class="pagination">
                        <button class="page-btn"><i class="fas fa-chevron-left"></i></button>
                        <button class="page-btn active">1</button>
                        <button class="page-btn">2</button>
                        <button class="page-btn">3</button>
                        <button class="page-btn">...</button>
                        <button class="page-btn">10</button>
                        <button class="page-btn"><i class="fas fa-chevron-right"></i></button>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Confirmation pour réinitialiser les filtres
        document.querySelectorAll('.btn-secondary').forEach(btn => {
            if (btn.href.includes('historique_transactions.php')) {
                btn.addEventListener('click', function(e) {
                    if (window.location.search !== '') {
                        if (!confirm('Voulez-vous vraiment réinitialiser tous les filtres ?')) {
                            e.preventDefault();
                        }
                    }
                });
            }
        });

        // Mise en forme des dates pour aujourd'hui
        document.querySelectorAll('td').forEach(td => {
            if (td.textContent.includes('<?php echo date("d/m/Y"); ?>')) {
                td.style.fontWeight = 'bold';
                td.style.color = 'var(--primary-color)';
            }
        });

        // Imprimer seulement le tableau
        document.querySelector('.export-btn[href*="print"]').addEventListener('click', function(e) {
            e.preventDefault();
            
            // Créer une fenêtre d'impression avec seulement le contenu important
            const printContent = `
                <html>
                <head>
                    <title>Historique des Transactions - Ma Banque</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        h1 { color: #00796b; text-align: center; }
                        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                        th { background: #f0f0f0; padding: 10px; border: 1px solid #ddd; }
                        td { padding: 10px; border: 1px solid #ddd; }
                        .positive { color: green; }
                        .negative { color: red; }
                        .footer { text-align: center; margin-top: 30px; font-size: 12px; color: #666; }
                    </style>
                </head>
                <body>
                    <h1>Historique des Transactions</h1>
                    <p>Client : <?php echo htmlspecialchars($userInfo['prenom'] . ' ' . $userInfo['nom']); ?></p>
                    <p>Date d'impression : <?php echo date('d/m/Y H:i'); ?></p>
                    ${document.querySelector('table').outerHTML}
                    <div class="footer">
                        <p>Ma Banque - Extrait de compte</p>
                    </div>
                </body>
                </html>
            `;
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(printContent);
            printWindow.document.close();
            printWindow.print();
        });
    </script>
</body>
</html>
