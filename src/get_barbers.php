<?php
// src/get_barbers.php

if (!isset($_GET['service_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Service ID is missing']);
    exit;
}

require_once __DIR__ . '/../config/db.php';

$serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT);

if ($serviceId === false) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid Service ID']);
    exit;
}

try {
    // On récupère les barbiers qui peuvent réaliser ce service grâce à la table de liaison
    $stmt = $pdo->prepare(
        "SELECT b.id, b.name, b.photo_url
         FROM barbers b
         JOIN barber_services bs ON b.id = bs.barber_id
         WHERE bs.service_id = ?
         ORDER BY b.name"
    );
    $stmt->execute([$serviceId]);
    $barbers = $stmt->fetchAll();

    header('Content-Type: application/json');
    echo json_encode($barbers);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}