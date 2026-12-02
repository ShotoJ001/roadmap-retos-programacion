<?php
$db_host = getenv('DB_HOST') ?: '127.0.0.1';
$db_port = (int)(getenv('DB_PORT') ?: 3306);
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_name = getenv('DB_NAME') ?: 'Escuela';

mysqli_report(MYSQLI_REPORT_OFF);

$conexion = @new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);

if ($conexion->connect_errno) {
    $conexion = @new mysqli('localhost', $db_user, $db_pass, $db_name, $db_port);
}

if ($conexion->connect_errno) {
    http_response_code(500);
    die("Error de conexión a MySQL (" . $conexion->connect_errno . "): " . htmlspecialchars($conexion->connect_error));
}

$conexion->set_charset("utf8mb4");