<?php
// src/handle_quest.php

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

require_once __DIR__ . '/../config/db.php';

$data = json_decode(file_get_contents('php://input'), true);

$barber_id = $data['barber_id'] ?? null;
$service_id = $data['service_id'] ?? null;

if (!$barber_id || !$service_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes.']);
    exit;
}

try {
    // Insérer la quête avec le statut "pending"
    $stmt = $pdo->prepare(
        "INSERT INTO barber_quests (barber_id, service_id, status, submission_date) 
         VALUES (?, ?, 'pending', NOW())"
    );
    $stmt->execute([$barber_id, $service_id]);

    echo json_encode(['success' => true, 'message' => 'Tâche soumise pour validation.']);

} catch (PDOException $e) {
    http_response_code(500);
    // En cas de clé unique violée (si le barbier resoumet la même tâche avant validation)
    if ($e->errorInfo[1] == 1062) {
        echo json_encode(['success' => false, 'message' => 'Cette tâche est déjà en attente de validation.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erreur de base de données.']);
    }
}