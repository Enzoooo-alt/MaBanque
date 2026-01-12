<?php
header('Content-Type: application/json');
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$token = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

// Vérifier le token JWT
function verifyToken($token) {
    // Implémentation JWT
    return true; // Simplifié pour l'exemple
}

if (verifyToken($token)) {
    switch($method) {
        case 'GET':
            // Récupérer les transactions
            echo json_encode(['transactions' => []]);
            break;
        case 'POST':
            // Créer une transaction
            $data = json_decode(file_get_contents('php://input'), true);
            echo json_encode(['success' => true, 'transaction' => $data]);
            break;
    }
} else {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé']);
}
?>