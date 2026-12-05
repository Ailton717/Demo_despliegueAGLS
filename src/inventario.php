<?php
/**
 * Logica del inventario: lectura, validacion y guardado de productos.
 * Los datos se guardan en un archivo JSON para no depender de una base de datos.
 */
declare(strict_types=1);

/**
 * Ruta del archivo donde se guardan los productos.
 * Se puede cambiar con la variable de entorno INVENTARIO_DATOS (lo usan las pruebas).
 */
function rutaArchivoDatos(): string
{
    $personalizada = getenv('INVENTARIO_DATOS');
    if (is_string($personalizada) && $personalizada !== '') {
        return $personalizada;
    }

    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'datos' . DIRECTORY_SEPARATOR . 'productos.json';
}

/**
 * Devuelve todos los productos registrados, del mas reciente al mas antiguo.
 *
 * @return array<int, array{id:int, nombre:string, cantidad:int, fecha:string}>
 */
function leerProductos(): array
{
    $ruta = rutaArchivoDatos();

    if (!is_file($ruta)) {
        return [];
    }

    $contenido = file_get_contents($ruta);
    if ($contenido === false || trim($contenido) === '') {
        return [];
    }

    $productos = json_decode($contenido, true);
    if (!is_array($productos)) {
        return [];
    }

    return array_values($productos);
}

/**
 * Valida los datos que llegan del formulario.
 *
 * @return array<int, string> Lista de errores (vacia si todo esta bien).
 */
function validarProducto(string $nombre, string $cantidad): array
{
    $errores = [];

    $nombre = trim($nombre);
    if ($nombre === '') {
        $errores[] = 'El nombre del producto es obligatorio.';
    } elseif (mb_strlen($nombre) > 60) {
        $errores[] = 'El nombre no puede tener mas de 60 caracteres.';
    }

    $cantidad = trim($cantidad);
    if ($cantidad === '') {
        $errores[] = 'La cantidad es obligatoria.';
    } elseif (!preg_match('/^-?\d+$/', $cantidad)) {
        $errores[] = 'La cantidad debe ser un numero entero.';
    } elseif ((int) $cantidad < 0) {
        $errores[] = 'La cantidad no puede ser negativa.';
    }

    return $errores;
}

/**
 * Regla de negocio: un producto con 0 o menos unidades no esta disponible.
 */
function estadoProducto(int $cantidad): string
{
    return $cantidad > 0 ? 'Disponible' : 'Sin existencia';
}

/**
 * Guarda un producto nuevo y devuelve el registro creado.
 *
 * @return array{id:int, nombre:string, cantidad:int, fecha:string}
 * @throws RuntimeException Si no se puede escribir el archivo de datos.
 */
function guardarProducto(string $nombre, int $cantidad): array
{
    $productos = leerProductos();

    $ultimoId = 0;
    foreach ($productos as $producto) {
        if (isset($producto['id']) && (int) $producto['id'] > $ultimoId) {
            $ultimoId = (int) $producto['id'];
        }
    }

    $nuevo = [
        'id'       => $ultimoId + 1,
        'nombre'   => trim($nombre),
        'cantidad' => $cantidad,
        'fecha'    => date('Y-m-d H:i:s'),
    ];

    $productos[] = $nuevo;
    escribirProductos($productos);

    return $nuevo;
}

/**
 * Escribe la lista completa de productos en el archivo JSON.
 *
 * @param array<int, array<string, mixed>> $productos
 * @throws RuntimeException
 */
function escribirProductos(array $productos): void
{
    $ruta = rutaArchivoDatos();
    $carpeta = dirname($ruta);

    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
        throw new RuntimeException('No se pudo crear la carpeta de datos: ' . $carpeta);
    }

    $json = json_encode($productos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        throw new RuntimeException('No se pudieron convertir los productos a JSON.');
    }

    if (file_put_contents($ruta, $json, LOCK_EX) === false) {
        throw new RuntimeException('No se pudo escribir el archivo de datos: ' . $ruta);
    }
}

/**
 * Escapa texto antes de mostrarlo en el HTML.
 */
function e(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
