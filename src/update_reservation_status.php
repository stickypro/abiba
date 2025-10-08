<?php
// src/update_reservation_status.php

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

require_once __DIR__ . '/../config/db.php';

$data = json_decode(file_get_contents('php://input'), true);

$reservation_id = $data['reservation_id'] ?? null;
$new_status = $data['new_status'] ?? null;

if (!$reservation_id || !in_array($new_status, ['confirmed', 'completed', 'cancelled'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données invalides.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // On récupère l'ID du barbier et le statut actuel AVANT la mise à jour
    $stmt = $pdo->prepare("SELECT barber_id, status FROM reservations WHERE id = ?");
    $stmt->execute([$reservation_id]);
    $reservation_before = $stmt->fetch();

    // Mettre à jour le statut de la réservation
    $stmt = $pdo->prepare("UPDATE reservations SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $reservation_id]);

    // Si le nouveau statut est "Terminée", augmenter l'XP du barbier
    $response = ['success' => true, 'message' => 'Statut mis à jour avec succès.'];

    // On ne donne l'XP que si la réservation passe à "completed" et ne l'était pas déjà
    if ($new_status === 'completed' && $reservation_before && $reservation_before['status'] !== 'completed') {
        if ($reservation_before['barber_id']) {
            $barber_id = $reservation_before['barber_id'];
            // On augmente son XP
            $xpStmt = $pdo->prepare("UPDATE barbers SET xp = xp + 1 WHERE id = ?");
            $xpStmt->execute([$barber_id]);

            // On récupère le nouvel XP pour le renvoyer au client
            $xpQuery = $pdo->prepare("SELECT xp FROM barbers WHERE id = ?");
            $xpQuery->execute([$barber_id]);
            $new_xp = $xpQuery->fetchColumn();

            $response['updated_xp_data'] = [
                'barber_id' => $barber_id,
                'new_xp' => $new_xp
            ];
        }
    }

    $pdo->commit();
    echo json_encode($response);

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données.']);
}