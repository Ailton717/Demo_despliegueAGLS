<?php
/**
 * Inventario - guardado de un producto nuevo.
 * Recibe el formulario de index.php, valida, guarda y redirige con el resultado.
 *
 * Ademas deja constancia de lo ocurrido:
 * - Logs: un evento INFO cuando el producto se registra y WARNING cuando se rechaza.
 * - Trazas: cada etapa de la solicitud con su identificador y el tiempo transcurrido.
 */
declare(strict_types=1);

// Identificador y tiempo de inicio de esta solicitud: con ellos se arma la traza.
$idSolicitud     = bin2hex(random_bytes(8));
$inicioSolicitud = microtime(true);

require_once __DIR__ . '/src/inventario.php';
require_once __DIR__ . '/src/registro.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: index.php');
    exit;
}

registrarEtapa($idSolicitud, 'recepcion', $inicioSolicitud);

// Obtener los datos del formulario
$nombre   = isset($_POST['nombre']) ? (string) $_POST['nombre'] : '';
$cantidad = isset($_POST['cantidad']) ? (string) $_POST['cantidad'] : '';

$errores = validarProducto($nombre, $cantidad);

if ($errores !== []) {
    registrarEvento('WARNING', 'Registro rechazado: ' . implode(' ', $errores), $idSolicitud);
    header('Location: index.php?estado=error&error=' . rawurlencode(implode('|', $errores)));
    exit;
}

registrarEtapa($idSolicitud, 'validacion_correcta', $inicioSolicitud);

// Guardar el producto
try {
    registrarEtapa($idSolicitud, 'inicio_insercion', $inicioSolicitud);
    guardarProducto($nombre, (int) trim($cantidad));
    registrarEtapa($idSolicitud, 'fin_insercion', $inicioSolicitud);
} catch (RuntimeException $e) {
    registrarEvento('ERROR', 'No fue posible guardar el producto: ' . $e->getMessage(), $idSolicitud);
    header('Location: index.php?estado=error&error=' . rawurlencode('No se pudo guardar el producto.'));
    exit;
}

registrarEvento('INFO', 'Producto registrado correctamente', $idSolicitud);
registrarEtapa($idSolicitud, 'envio_redireccion', $inicioSolicitud);

header('Location: index.php?estado=guardado');
exit;
