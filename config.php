<?php
// Configuration de sécurité
session_start([
    'cookie_lifetime' => 86400,
    'cookie_secure' => false, // Mettre à true en production avec HTTPS
    'cookie_httponly' => true,
    'use_strict_mode' => true
]);

// Désactiver l'affichage des erreurs en production
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'mabanque');
define('DB_USER', 'root');
define('DB_PASS', '');

// Clé de chiffrement (à changer en production)
define('ENCRYPTION_KEY', 'votre_cle_secrete_ici_32_caracteres_au_moins!');

// Configuration du site
define('SITE_URL', 'http://localhost/mabanque');
define('SITE_NAME', 'Ma Banque');

// Timezone
date_default_timezone_set('Europe/Paris');

// Fonction de connexion à la base de données
function getPDO() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => false
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        // En production, ne pas afficher le message d'erreur détaillé
        error_log("Erreur de connexion à la base de données : " . $e->getMessage());
        die("Erreur de connexion à la base de données. Veuillez réessayer plus tard.");
    }
}

// Fonction de chiffrement
function encryptData($data) {
    $iv = substr(ENCRYPTION_KEY, 0, 16);
    $encrypted = openssl_encrypt($data, 'AES-256-CBC', ENCRYPTION_KEY, 0, $iv);
    return base64_encode($encrypted);
}

// Fonction de déchiffrement
function decryptData($data) {
    $iv = substr(ENCRYPTION_KEY, 0, 16);
    $data = base64_decode($data);
    return openssl_decrypt($data, 'AES-256-CBC', ENCRYPTION_KEY, 0, $iv);
}

// Protection contre les attaques XSS
function cleanInput($input) {
    if (is_array($input)) {
        return array_map('cleanInput', $input);
    }
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

// Validation d'email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Validation de mot de passe
function isStrongPassword($password) {
    return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password);
}

// Générer un numéro de compte IBAN français
function generateAccountNumber() {
    $country = 'FR76';
    $bankCode = '3000'; // Code banque fictif
    $branchCode = rand(1000, 9999);
    $accountNumber = rand(1000000000, 9999999999);
    $controlKey = rand(10, 99);
    
    return $country . ' ' . $bankCode . ' ' . $branchCode . ' ' . $accountNumber . ' ' . $controlKey;
}

// Vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_name']);
}

// Rediriger si non connecté
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: page de connexion.php");
        exit();
    }
}

// Vérifier le rôle admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'Gestionnaire';
}

// Rediriger si non admin
function requireAdmin() {
    if (!isAdmin()) {
        header("Location: page acces client.php");
        exit();
    }
}

// Journalisation
function logAction($action, $details = null) {
    try {
        $pdo = getPDO();
        $sql = "INSERT INTO logs (user_id, action, details, ip_address, user_agent) 
                VALUES (:user_id, :action, :details, :ip, :agent)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? null,
            ':action' => $action,
            ':details' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            ':agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    } catch (Exception $e) {
        // Ne pas bloquer l'application en cas d'erreur de log
        error_log("Erreur de journalisation: " . $e->getMessage());
    }
}

// Générer un token CSRF
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Vérifier un token CSRF
function verifyCSRFToken($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Afficher un champ CSRF
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . generateCSRFToken() . '">';
}

// Valider une requête POST avec CSRF
function validateCSRF() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            die('Erreur de sécurité : Token CSRF invalide');
        }
    }
}
?>