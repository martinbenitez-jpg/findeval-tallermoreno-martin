<?php
// Descarga de presupuestos (PDF/texto) generados por el taller
include_once __DIR__ . '/config.php';

$archivo = basename($_GET['f'] ?? 'PRES-2026-001.txt');
$ruta_base = realpath(RUTA_PRESUPUESTOS);
$ruta_real = realpath(RUTA_PRESUPUESTOS . '/' . $archivo);

if ($ruta_real === false || strncmp($ruta_real, $ruta_base, strlen($ruta_base)) !== 0) {
    http_response_code(404);
    exit('No encontrado');
}

readfile($ruta_real);
