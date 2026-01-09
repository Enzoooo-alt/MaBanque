<?php
require_once 'config.php';

// Démarrer la session si pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier la session admin
function checkAdminSession() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'Gestionnaire') {
        $_SESSION['error'] = "Accès réservé aux administrateurs";
        
        if (isset($_SESSION['user_id'])) {
            // L'utilisateur est connecté mais pas admin
            header("Location: page acces client.php");
        } else {
            // Pas connecté du tout
            header("Location: page de connexion.php");
        }
        exit();
    }
}

// Vérifier la session client
function checkClientSession() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        $_SESSION['error'] = "Veuillez vous connecter pour accéder à cette page";
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: page de connexion.php");
        exit();
    }
}

// Vérifier que l'utilisateur a bien un compte
function checkUserHasAccount($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM user_comptes WHERE user_id = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result['count'] > 0;
}

// Afficher les messages d'erreur/succès
function displayMessages() {
    if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-danger" style="background: #f8d7da; color: #721c24; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 15px 0;">' 
             . htmlspecialchars($_SESSION['error']) 
             . '</div>';
        unset($_SESSION['error']);
    }
    
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 15px 0;">' 
             . htmlspecialchars($_SESSION['success']) 
             . '</div>';
        unset($_SESSION['success']);
    }
    
    if (isset($_SESSION['warning'])) {
        echo '<div class="alert alert-warning" style="background: #fff3cd; color: #856404; padding: 15px; border: 1px solid #ffeaa7; border-radius: 5px; margin: 15px 0;">' 
             . htmlspecialchars($_SESSION['warning']) 
             . '</div>';
        unset($_SESSION['warning']);
    }
}

// Vérifier automatiquement CSRF pour les formulaires POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['csrf_token']) && !verifyCSRFToken($_POST['csrf_token'])) {
        die("Erreur de sécurité : Token CSRF invalide");
    }
}

// Rediriger après connexion si une URL de redirection existe
function redirectAfterLogin() {
    if (isset($_SESSION['redirect_url'])) {
        $url = $_SESSION['redirect_url'];
        unset($_SESSION['redirect_url']);
        header("Location: " . $url);
        exit();
    }
}
?>