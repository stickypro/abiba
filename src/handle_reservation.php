<?php
// src/handle_reservation.php

// 1. Vérifier que la requête est bien de type POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /index.php');
    exit;
}

// 2. Inclure la connexion à la base de données
require_once __DIR__ . '/../config/db.php';

// 3. Récupérer et nettoyer les données du formulaire
$client_name = trim($_POST['client_name'] ?? '');
$client_phone = trim($_POST['client_phone'] ?? '');
$barber_id = filter_input(INPUT_POST, 'barber_id', FILTER_VALIDATE_INT);
$service_id = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);
$reservation_time = trim($_POST['reservation_time'] ?? '');

// 4. Validation simple des données
if (empty($client_name) || empty($client_phone) || !$barber_id || !$service_id || empty($reservation_time)) {
    http_response_code(400); // Bad Request
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur : Tous les champs sont obligatoires.']);
    exit;
}

try {
    // 5. Démarrer une transaction pour garantir que toutes les requêtes réussissent ou échouent ensemble
    $pdo->beginTransaction();

    // 6. Gérer le client : vérifier s'il existe par son numéro de téléphone
    $stmt = $pdo->prepare("SELECT id FROM clients WHERE phone = ?");
    $stmt->execute([$client_phone]);
    $client = $stmt->fetch();

    if ($client) {
        // Le client existe, on récupère son ID
        $client_id = $client['id'];
    } else {
        // Le client n'existe pas, on le crée
        $stmt = $pdo->prepare("INSERT INTO clients (name, phone) VALUES (?, ?)");
        $stmt->execute([$client_name, $client_phone]);
        $client_id = $pdo->lastInsertId();
    }

    // 7. Insérer la nouvelle réservation dans la base de données
    $stmt = $pdo->prepare(
        "INSERT INTO reservations (client_id, barber_id, service_id, reservation_time, status) 
         VALUES (?, ?, ?, ?, 'confirmed')"
    );
    $stmt->execute([$client_id, $barber_id, $service_id, $reservation_time]);

    // 8. Mettre à jour l'expérience (XP) du barbier
    // NOTE : Pour éviter la triche, il serait préférable de n'exécuter cette mise à jour 
    // que lorsque la réservation est marquée comme "terminée" par un administrateur.
    $stmt = $pdo->prepare("UPDATE barbers SET xp = xp + 1 WHERE id = ?");
    $stmt->execute([$barber_id]);

    // 9. Valider la transaction
    $pdo->commit();

    // 10. Retourner une réponse de succès
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Réservation confirmée avec succès !']);
    exit;

} catch (PDOException $e) {
    // En cas d'erreur, on annule toutes les opérations de la transaction
    $pdo->rollBack();
    http_response_code(500);
    header('Content-Type: application/json');
    // Ne pas afficher le message d'erreur SQL détaillé à l'utilisateur pour des raisons de sécurité.
    echo json_encode(['success' => false, 'message' => 'Une erreur de base de données est survenue.']);
}