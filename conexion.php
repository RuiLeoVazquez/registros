<?php
// Conexión a MySQL. En XAMPP funciona con la configuración predeterminada.
// En otro equipo/servidor se pueden definir SAE_DB_HOST, SAE_DB_USER,
// SAE_DB_PASS y SAE_DB_NAME como variables de entorno.

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conexion = null;
$bd_disponible = false;

$host = getenv('SAE_DB_HOST') ?: 'localhost';
$usuario = getenv('SAE_DB_USER') ?: 'root';
$clave = getenv('SAE_DB_PASS');
$clave = ($clave === false) ? '' : $clave;
$base = getenv('SAE_DB_NAME') ?: 'sae_escolar';

try {
    // Primero intenta entrar a la base ya creada.
    try {
        $conexion = new mysqli($host, $usuario, $clave, $base);
    } catch (mysqli_sql_exception $error) {
        // Si no existe, intenta crearla (comportamiento práctico para XAMPP).
        if ((int) $error->getCode() !== 1049) {
            throw $error;
        }
        $conexion = new mysqli($host, $usuario, $clave);
        $conexion->query("CREATE DATABASE IF NOT EXISTS `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci");
        $conexion->select_db($base);
    }

    $conexion->set_charset('utf8mb4');

    // Crea las tablas que falten usando las sentencias CREATE TABLE del SQL.
    $rutaSql = __DIR__ . '/base_datos_sae.sql';
    if (!is_file($rutaSql) || !is_readable($rutaSql)) {
        throw new RuntimeException('No se encontró base_datos_sae.sql.');
    }

    $sql = file_get_contents($rutaSql);
    foreach (explode(';', $sql) as $sentencia) {
        $sentencia = trim($sentencia);
        if (preg_match('/^CREATE\s+TABLE\b/i', $sentencia)) {
            $conexion->query($sentencia);
        }
    }

    $bd_disponible = true;
} catch (Throwable $e) {
    error_log('SAE - Error de conexión o estructura de base de datos: ' . $e->getMessage());
    $conexion = null;
}
