<?php
/**
 * Archivo de conexión a la base de datos MySQL usando PDO.
 * Configurado con los valores por defecto de XAMPP en entorno local.
 */

$dbHost = '127.0.0.1';
$dbName = 'sistema_pos_basico';
$dbUser = 'root';
$dbPass = '';
$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

$opciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $opciones);
} catch (PDOException $e) {
    // En producción conviene registrar este error en un log y no mostrar detalles internos
    http_response_code(500);
    die('Error de conexión con la base de datos. Verifica que MySQL esté activo y hayas importado database.sql.');
}
