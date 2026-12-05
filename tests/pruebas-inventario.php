<?php
/**
 * Pruebas automatizadas del inventario.
 * Se ejecutan con: php tests/pruebas-inventario.php
 * Devuelven codigo de salida 1 si alguna prueba falla (asi el pipeline se detiene).
 */
declare(strict_types=1);

$archivoTemporal = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'inventario-pruebas-' . getmypid() . '.json';
putenv('INVENTARIO_DATOS=' . $archivoTemporal);

$archivoLog = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'inventario-pruebas-' . getmypid() . '.log';
putenv('INVENTARIO_LOGS=' . $archivoLog);

require_once dirname(__DIR__) . '/src/inventario.php';
require_once dirname(__DIR__) . '/src/registro.php';

$totalPruebas = 0;
$fallos       = [];

function comprobar(string $descripcion, bool $condicion): void
{
    global $totalPruebas, $fallos;

    $totalPruebas++;
    if ($condicion) {
        echo "  OK   - {$descripcion}\n";
        return;
    }

    $fallos[] = $descripcion;
    echo "  FALLA- {$descripcion}\n";
}

function limpiarDatos(): void
{
    foreach ([rutaArchivoDatos(), rutaArchivoLog()] as $ruta) {
        if (is_file($ruta)) {
            unlink($ruta);
        }
    }
}

function leerLog(): string
{
    $ruta = rutaArchivoLog();

    return is_file($ruta) ? (string) file_get_contents($ruta) : '';
}

echo "Pruebas del inventario\n";
limpiarDatos();

// 1. Sin datos el inventario empieza vacio.
comprobar('El inventario empieza vacio', leerProductos() === []);

// 2. Se puede registrar un producto y se guarda con id, fecha y cantidad.
$producto = guardarProducto('Cafe', 10);
comprobar('El producto registrado recibe el id 1', $producto['id'] === 1);
comprobar('El producto guarda el nombre enviado', $producto['nombre'] === 'Cafe');
comprobar('El producto guarda la cantidad enviada', $producto['cantidad'] === 10);
comprobar('El producto guarda la fecha', (bool) preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $producto['fecha']));

// 3. El producto registrado se muestra en el listado.
$productos = leerProductos();
comprobar('El listado muestra 1 producto', count($productos) === 1);
comprobar('El listado muestra el producto registrado', $productos[0]['nombre'] === 'Cafe');

// 4. Los id son consecutivos y no se pierden los productos anteriores.
guardarProducto('Galletas', 20);
$productos = leerProductos();
comprobar('El listado muestra 2 productos', count($productos) === 2);
comprobar('El segundo producto recibe el id 2', $productos[1]['id'] === 2);

// 5. Se quitan los espacios sobrantes del nombre.
$conEspacios = guardarProducto('   Azucar   ', 4);
comprobar('El nombre se guarda sin espacios sobrantes', $conEspacios['nombre'] === 'Azucar');

// 6. Estado segun la cantidad.
comprobar('Cantidad mayor que cero es Disponible', estadoProducto(5) === 'Disponible');
comprobar('Cantidad cero es Sin existencia', estadoProducto(0) === 'Sin existencia');
comprobar('Cantidad negativa es Sin existencia', estadoProducto(-2) === 'Sin existencia');

// 7. Validacion del formulario.
comprobar('Un producto valido no genera errores', validarProducto('Leche', '3') === []);
comprobar('El nombre vacio genera error', validarProducto('   ', '3') !== []);
comprobar('La cantidad vacia genera error', validarProducto('Leche', '') !== []);
comprobar('La cantidad con texto genera error', validarProducto('Leche', 'diez') !== []);
comprobar('La cantidad decimal genera error', validarProducto('Leche', '1.5') !== []);
comprobar('La cantidad negativa genera error', validarProducto('Leche', '-2') !== []);
comprobar('Un nombre demasiado largo genera error', validarProducto(str_repeat('a', 61), '3') !== []);

// 8. El texto peligroso se escapa antes de mostrarlo.
comprobar('El texto HTML se escapa', e('<script>') === '&lt;script&gt;');

// 9. Logs: cada evento deja una linea con fecha, nivel y mensaje.
registrarEvento('INFO', 'Producto registrado correctamente', 'abc123');
$log = leerLog();
comprobar('El log guarda el nivel INFO', str_contains($log, '| INFO |'));
comprobar('El log guarda el mensaje del evento', str_contains($log, 'Producto registrado correctamente'));
comprobar('El log guarda el identificador de la solicitud', str_contains($log, 'solicitud=abc123'));
comprobar('El log guarda la fecha en formato ISO', (bool) preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $log));

registrarEvento('WARNING', 'Registro rechazado: cantidad invalida', 'abc123');
$log = leerLog();
comprobar('El log guarda el nivel WARNING', str_contains($log, '| WARNING |'));
comprobar('El log acumula los eventos sin borrar los anteriores', substr_count($log, PHP_EOL) >= 2);

// 10. Trazas: cada etapa deja el identificador, el nombre y los milisegundos.
limpiarDatos();
$inicio = microtime(true);
registrarEtapa('trz001', 'recepcion', $inicio);
registrarEtapa('trz001', 'envio_redireccion', $inicio);
$log = leerLog();
comprobar('La traza guarda la etapa recepcion', str_contains($log, 'etapa=recepcion'));
comprobar('La traza guarda la etapa envio_redireccion', str_contains($log, 'etapa=envio_redireccion'));
comprobar('La traza guarda los milisegundos transcurridos', (bool) preg_match('/transcurrido_ms=\d+(\.\d+)?/', $log));
comprobar('Las etapas de una solicitud comparten el identificador', substr_count($log, 'solicitud=trz001') === 2);

limpiarDatos();

echo "\n";
if ($fallos === []) {
    echo "Resultado: {$totalPruebas} pruebas, todas correctas.\n";
    exit(0);
}

echo 'Resultado: ' . count($fallos) . " prueba(s) fallaron de {$totalPruebas}.\n";
foreach ($fallos as $fallo) {
    echo " - {$fallo}\n";
}
exit(1);
