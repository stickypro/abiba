<?php
// src/validate_quest.php

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

require_once __DIR__ . '/../config/db.php';

$data = json_decode(file_get_contents('php://input'), true);
$quest_id = $data['quest_id'] ?? null;

if (!$quest_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de la tâche manquant.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Récupérer l'ID du barbier et vérifier que la quête est bien en attente
    $stmt = $pdo->prepare("SELECT barber_id, status FROM barber_quests WHERE id = ?");
    $stmt->execute([$quest_id]);
    $quest = $stmt->fetch();

    if (!$quest || $quest['status'] !== 'pending') {
        throw new Exception('Tâche non trouvée ou déjà traitée.');
    }
    $barber_id = $quest['barber_id'];

    // 2. Mettre à jour le statut de la quête à "completed"
    $stmt = $pdo->prepare("UPDATE barber_quests SET status = 'completed' WHERE id = ?");
    $stmt->execute([$quest_id]);

    // 3. Augmenter l'XP du barbier
    $stmt = $pdo->prepare("UPDATE barbers SET xp = xp + 1 WHERE id = ?");
    $stmt->execute([$barber_id]);

    // 4. Récupérer le nouvel XP pour le renvoyer
    $stmt = $pdo->prepare("SELECT xp FROM barbers WHERE id = ?");
    $stmt->execute([$barber_id]);
    $new_xp = $stmt->fetchColumn();

    $pdo->commit();

    echo json_encode(['success' => true, 'barber_id' => $barber_id, 'new_xp' => $new_xp]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}