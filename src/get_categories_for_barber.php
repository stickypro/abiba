<?php
// src/get_categories_for_barber.php

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$barber_id = filter_input(INPUT_GET, 'barber_id', FILTER_VALIDATE_INT);

if (!$barber_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Barber ID is missing or invalid.']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT DISTINCT c.id
        FROM service_categories c
        JOIN services s ON c.id = s.category_id
        JOIN barber_services bs ON s.id = bs.service_id
        WHERE bs.barber_id = ?
    ");
    $stmt->execute([$barber_id]);
    $category_ids = $stmt->fetchAll(PDO::FETCH_COLUMN, 0); // Récupère seulement la colonne 'id'
    echo json_encode($category_ids);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error.']);
}