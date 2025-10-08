<?php
// src/get_services.php

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$category_id = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);
$barber_id = filter_input(INPUT_GET, 'barber_id', FILTER_VALIDATE_INT);

if (!$category_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Category ID is missing or invalid.']);
    exit;
}

try {
    if ($barber_id) {
        // Si un barbier est spécifié, on ne retourne que les services qu'il peut faire dans cette catégorie
        $stmt = $pdo->prepare("
            SELECT s.id, s.name, s.price, s.image_url
            FROM services s
            JOIN barber_services bs ON s.id = bs.service_id
            WHERE s.category_id = :category_id AND bs.barber_id = :barber_id
            ORDER BY s.name
        ");
        $stmt->execute([':category_id' => $category_id, ':barber_id' => $barber_id]);
    } else {
        // Sinon, on retourne tous les services de la catégorie qui sont réalisables par au moins un barbier
        $stmt = $pdo->prepare("
            SELECT DISTINCT s.id, s.name, s.price, s.image_url
            FROM services s
            JOIN barber_services bs ON s.id = bs.service_id
            WHERE s.category_id = ?
            ORDER BY s.name
        ");
        $stmt->execute([$category_id]);
    }

    $services = $stmt->fetchAll();
    echo json_encode($services);

} catch (PDOException $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}