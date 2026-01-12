<?php
// Script d'installation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = $_POST['db_host'];
    $db_name = $_POST['db_name'];
    $db_user = $_POST['db_user'];
    $db_pass = $_POST['db_pass'];
    
    try {
        $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
        
        // Créer la base de données
        $pdo->exec("CREATE DATABASE IF NOT EXISTS $db_name");
        $pdo->exec("USE $db_name");
        
        // Lire et exécuter le fichier SQL
        $sql = file_get_contents('mabanque.sql');
        $pdo->exec($sql);
        
        // Créer le fichier de configuration
        $config = "<?php\n";
        $config .= "define('DB_HOST', '$db_host');\n";
        $config .= "define('DB_NAME', '$db_name');\n";
        $config .= "define('DB_USER', '$db_user');\n";
        $config .= "define('DB_PASS', '$db_pass');\n";
        $config .= "define('SITE_URL', 'http://" . $_SERVER['HTTP_HOST'] . "');\n";
        
        file_put_contents('config.php', $config);
        
        echo "Installation réussie !";
    } catch (Exception $e) {
        die("Erreur d'installation : " . $e->getMessage());
    }
}
?>

<!-- Formulaire d'installation -->