<?php
$host = 'localhost';
$dbname = 'mabanque';
$user = 'root';
$password = '';
$conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password);

$message = '';

// Annulation
if (isset($_GET['annuler'])) {
    $id = intval($_GET['annuler']);

    $stmt = $conn->prepare("SELECT * FROM transactions WHERE id_transaction = ?");
    $stmt->execute([$id]);
    $transaction = $stmt->fetch();

    if ($transaction) {
        $conn->beginTransaction();

        if ($transaction['operation'] == 'depot') {
            $conn->prepare("UPDATE comptes SET solde = solde - ? WHERE id_compte = ?")
                 ->execute([$transaction['montant'], $transaction['code_compte']]);
        } elseif ($transaction['operation'] == 'retrait') {
            $conn->prepare("UPDATE comptes SET solde = solde + ? WHERE id_compte = ?")
                 ->execute([$transaction['montant'], $transaction['code_compte']]);
        } elseif ($transaction['operation'] == 'virement') {
            $conn->prepare("UPDATE comptes SET solde = solde + ? WHERE id_compte = ?")
                 ->execute([$transaction['montant'], $transaction['code_compte']]);
            $conn->prepare("UPDATE comptes SET solde = solde - ? WHERE id_compte = ?")
                 ->execute([$transaction['montant'], $transaction['id_compte_dest']]);
        }

        $conn->prepare("DELETE FROM transactions WHERE id_transaction = ?")->execute([$id]);
        $conn->commit();
        $message = "Transaction annulée avec succès.";
    } else {
        $message = "Transaction non trouvée.";
    }
}

// Liste des transactions
$stmt = $conn->query("SELECT * FROM transactions ORDER BY id_transaction DESC");
$transactions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Suivi des Transactions</title>
    <style>
        body { font-family: Arial; background-color: #f9f9f9; padding: 30px; }
        table { width: 100%; border-collapse: collapse; background: white; }
        th, td { padding: 12px; border: 1px solid #ccc; text-align: center; }
        th { background-color: #009688; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        .btn { background-color: red; color: white; padding: 5px 10px; border: none; border-radius: 5px; text-decoration: none; }
        .message { color: green; margin-bottom: 20px; }
    </style>
</head>
<body>
    <h2>Suivi des Transactions</h2>
    <?php if ($message): ?>
        <p class="message"><?= $message ?></p>
    <?php endif; ?>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Opération</th>
                <th>Montant</th>
                <th>Compte Source</th>
                <th>Compte Dest (si virement)</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($transactions as $trans): ?>
            <tr>
                <td><?= $trans['id_transaction'] ?></td>
                <td><?= $trans['operation'] ?></td>
                <td><?= number_format($trans['montant'], 2) ?> €</td>
                <td><?= $trans['code_compte'] ?></td>
                <td><?= $trans['id_compte_dest'] ?? '—' ?></td>
                <td><a class="btn" href="?annuler=<?= $trans['id_transaction'] ?>" onclick="return confirm('Annuler cette transaction ?')">Annuler</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>