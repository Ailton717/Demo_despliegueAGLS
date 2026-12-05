<?php
/**
 * Registro de eventos (logs) y trazas del inventario.
 *
 * - Un log guarda QUE paso y CUANDO: fecha, nivel (INFO / WARNING / ERROR) y mensaje.
 * - Una traza guarda el RECORRIDO de una misma solicitud: identificador, etapa y
 *   milisegundos transcurridos desde que empezo la solicitud.
 */
declare(strict_types=1);

/**
 * Ruta del archivo de registros.
 * Se puede cambiar con la variable de entorno INVENTARIO_LOGS (lo usan las pruebas).
 */
function rutaArchivoLog(): string
{
    $personalizada = getenv('INVENTARIO_LOGS');
    if (is_string($personalizada) && $personalizada !== '') {
        return $personalizada;
    }

    // Equipo local con XAMPP: la carpeta que pide la actividad.
    if (is_dir('C:/xampp')) {
        return 'C:/xampp/inventario-logs/eventos.log';
    }

    // Servidor de hosting u otro equipo sin XAMPP.
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'inventario-logs' . DIRECTORY_SEPARATOR . 'eventos.log';
}

/**
 * Escribe una linea en el archivo de registros.
 * Nunca interrumpe la aplicacion: si no se puede escribir, simplemente no registra.
 */
function escribirLinea(string $linea): void
{
    $ruta    = rutaArchivoLog();
    $carpeta = dirname($ruta);

    if (!is_dir($carpeta)) {
        if (!mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
            return;
        }
        // Evita que el registro quede visible desde el navegador en el hosting.
        $htaccess = $carpeta . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "Require all denied\n");
        }
    }

    error_log($linea, 3, $ruta);
}

/**
 * Registra un evento: fecha | solicitud | nivel | mensaje.
 *
 * Ejemplo:
 * 2026-12-05T10:15:02+01:00 | solicitud=798f890cd40e7616 | INFO | Producto registrado correctamente
 */
function registrarEvento(string $nivel, string $mensaje, ?string $idSolicitud = null): void
{
    $linea = date('c');

    if ($idSolicitud !== null && $idSolicitud !== '') {
        $linea .= ' | solicitud=' . $idSolicitud;
    }

    $linea .= ' | ' . $nivel . ' | ' . $mensaje . PHP_EOL;

    escribirLinea($linea);
}

/**
 * Registra una etapa de la traza con los milisegundos transcurridos desde el inicio
 * de la solicitud.
 *
 * Ejemplo:
 * 2026-12-05T10:15:02+01:00 | solicitud=f7ad4db3f450e953 | etapa=recepcion | transcurrido_ms=4.13
 */
function registrarEtapa(string $id, string $etapa, float $inicio): void
{
    $tiempoMs = round((microtime(true) - $inicio) * 1000, 2);

    $mensaje = date('c')
        . ' | solicitud=' . $id
        . ' | etapa=' . $etapa
        . ' | transcurrido_ms=' . $tiempoMs
        . PHP_EOL;

    escribirLinea($mensaje);
}
