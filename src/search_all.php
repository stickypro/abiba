<?php
// src/search_all.php

require_once __DIR__ . '/../config/db.php';

try {
    $searchable_items = [];

    // 1. Récupérer les catégories
     = ->query("SELECT id, name FROM service_categories")->fetchAll();
    foreach ( as ) {
        [] = [
            'id' => ['id'],
            'name' => ['name'],
            'type' => 'category'
        ];
    }

    // 2. Récupérer les services avec leur catégorie
     = ->query("
        SELECT s.id, s.name, s.category_id, sc.name as category_name
        FROM services s
        JOIN service_categories sc ON s.category_id = sc.id
    ")->fetchAll();
    foreach ( as ) {
        [] = [
            'id' => ['id'],
            'name' => ['name'],
            'type' => 'service',
            'category_id' => ['category_id'],
            'category_name' => ['category_name']
        ];
    }

    header('Content-Type: application/json');
    echo json_encode();

} catch (PDOException ) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . ->getMessage()]);
}
