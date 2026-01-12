<?php
$dsn = 'mysql:host=localhost;dbname=mabanque;charset=utf8';
$username = 'root';
$password = '';
try {
    $bdd = new PDO($dsn, $username, $password);
    $bdd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $prenom = $_POST['prenom'];
        $nom = $_POST['nom'];
        $sexe = $_POST['sexe'];
        $tel = $_POST['tel'];
        $email = $_POST['email'];
        $role = $_POST['role'];
        $mot_de_passe = password_hash($_POST['mot_de_passe'], PASSWORD_DEFAULT);
        if ($role === "Gestionnaire" && (!isset($_POST['secret']) || $_POST['secret'] !== "AdminSio2025!")) {
            echo "<p>Mot de passe secret incorrect pour le rôle Gestionnaire.</p>";
            exit();
        }

        $stmt = $bdd->prepare("SELECT * FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            echo "<p>Email déjà utilisé !</p>";
            exit();
        }

        $stmt = $bdd->prepare("INSERT INTO utilisateurs (nom, prenom, sexe, tel, email, role, mot_de_passe) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$nom, $prenom, $sexe, $tel, $email, $role, $mot_de_passe])) {
            echo "<p>Inscription réussie ! Redirection...</p>";
            echo "<script>setTimeout(function(){ window.location.href = '" . ($role === 'Gestionnaire' ? "page acces admin.php" : "page acces client.php") . "'; }, 2000);</script>";
        } else {
            echo "<p>Erreur lors de l'inscription.</p>";
        }
    } catch (PDOException $e) {
        echo "<p>Erreur : " . $e->getMessage() . "</p>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css">
    <title>Gestion des clients - Inscription</title>
    <style>
        body {
            background-color: #e0f7fa;
        }
    </style>
</head>
<body class="flex flex-col justify-center items-center h-screen space-y-6">
    <h1 class="text-4xl font-bold text-gray-800">Inscription</h1>

    <div class="bg-white p-8 rounded-2xl shadow-xl w-96">
        <form action="page inscription.php" method="post" class="space-y-4">
            <div>
                <label for="nom" class="block text-gray-700">Nom :</label>
                <input type="text" id="nom" name="nom" class="w-full p-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500" required>
            </div>

            <div>
                <label for="prenom" class="block text-gray-700">Prénom :</label>
                <input type="text" id="prenom" name="prenom" class="w-full p-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500" required>
            </div>

            <div>
                <label for="sexe" class="block text-gray-700">Sexe :</label>
                <select id="sexe" name="sexe" class="w-full p-2 border border-gray-300 rounded-lg">
                    <option value="Mr">Mr</option>
                    <option value="Mme">Mme</option>
                </select>
            </div>

            <div>
                <label for="tel" class="block text-gray-700">Téléphone :</label>
                <input type="tel" id="tel" name="tel" class="w-full p-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500" required>
            </div>

            <div>
                <label for="email" class="block text-gray-700">Email :</label>
                <input type="email" id="email" name="email" class="w-full p-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500" required>
            </div>

            <div>
                <label for="role" class="block text-gray-700">Rôle :</label>
                <select id="role" name="role" class="w-full p-2 border border-gray-300 rounded-lg">
                    <option value="Client">Client</option>
                    <option value="Gestionnaire">Gestionnaire</option>
                </select>
            </div>

            <div id="admin-password" class="hidden">
                <label for="secret" class="block text-gray-700">Mot de passe secret :</label>
                <input type="password" id="secret" name="secret" class="w-full p-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
            </div>

            <div>
                <label for="mot_de_passe" class="block text-gray-700">Mot de passe :</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" class="w-full p-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500" required>
            </div>

            <button type="submit" class="w-full bg-green-500 text-white py-2 rounded-lg transition hover:bg-green-600">S'inscrire</button>
        </form>
    </div>

    <div class="text-center mt-4">
        <p class="text-gray-600">Vous possédez déjà un compte ? <a href="page de connexion.php" class="text-blue-500 hover:underline">Connectez-vous ici</a>.</p>
    </div>

    <script>
        document.getElementById("role").addEventListener("change", function() {
            var adminPasswordDiv = document.getElementById("admin-password");
            if (this.value === "Gestionnaire") {
                adminPasswordDiv.classList.remove("hidden");
            } else {
                adminPasswordDiv.classList.add("hidden");
            }
        });
    </script>
</body>
</html>