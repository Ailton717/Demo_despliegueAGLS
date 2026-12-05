<?php
/**
 * Inventario - guardado de un producto nuevo.
 * Recibe el formulario de index.php, valida y redirige con el resultado.
 */
declare(strict_types=1);

require_once __DIR__ . '/src/inventario.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: index.php');
    exit;
}

$nombre   = isset($_POST['nombre']) ? (string) $_POST['nombre'] : '';
$cantidad = isset($_POST['cantidad']) ? (string) $_POST['cantidad'] : '';

$errores = validarProducto($nombre, $cantidad);

if ($errores !== []) {
    header('Location: index.php?estado=error&error=' . rawurlencode(implode('|', $errores)));
    exit;
}

try {
    guardarProducto($nombre, (int) trim($cantidad));
} catch (RuntimeException $e) {
    header('Location: index.php?estado=error&error=' . rawurlencode('No se pudo guardar el producto.'));
    exit;
}

header('Location: index.php?estado=guardado');
exit;
