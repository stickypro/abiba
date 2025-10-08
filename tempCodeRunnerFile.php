<?php
// /barbershop/config/db.php

$host = '127.0.0.1';
   = 'barbershop_db';
 = 'root'; // Votre utilisateur DB
 = ''; // Votre mot de passe DB
 = 'utf8mb4';

 = "mysql:host=;dbname=;charset=";
 = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
      = new PDO(, , , );
} catch (\PDOException ) {
     throw new \PDOException(->getMessage(), (int)->getCode());
}