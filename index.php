<?php
/**
 * Inventario - pantalla principal.
 * Muestra el formulario de registro y la lista de productos guardados.
 */
declare(strict_types=1);

require_once __DIR__ . '/src/inventario.php';

$estado   = isset($_GET['estado']) ? (string) $_GET['estado'] : '';
$errores  = [];
if (isset($_GET['error'])) {
    $errores = array_filter(explode('|', (string) $_GET['error']));
}

$productos = leerProductos();
$total     = count($productos);
$listado   = array_reverse($productos);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inventario</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <header class="encabezado">
        <h1>INVENTARIO</h1>
        <p>Registro y consulta de productos</p>
    </header>

    <main class="contenido">
        <section class="tarjeta formulario">
            <h2>Registrar producto</h2>
            <p class="ayuda">Escriba el nombre del producto y su cantidad.</p>

            <?php if ($estado === 'guardado'): ?>
                <p class="aviso aviso-ok">Producto registrado correctamente.</p>
            <?php endif; ?>

            <?php if ($estado === 'error' && $errores !== []): ?>
                <div class="aviso aviso-error">
                    <?php foreach ($errores as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="guardar.php" method="post" class="form-inventario">
                <label for="nombre">Nombre del producto</label>
                <input type="text" id="nombre" name="nombre" maxlength="60" placeholder="Ejemplo: Cafe" required>

                <label for="cantidad">Cantidad</label>
                <input type="number" id="cantidad" name="cantidad" step="1" placeholder="Ejemplo: 10" required>

                <button type="submit" class="boton">Registrar producto</button>
            </form>
        </section>

        <section class="tarjeta listado">
            <div class="listado-cabecera">
                <h2>Productos registrados</h2>
                <span class="total">Total: <?= $total ?></span>
            </div>

            <?php if ($listado === []): ?>
                <p class="ayuda">Todavia no hay productos registrados.</p>
            <?php else: ?>
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($listado as $producto): ?>
                        <?php $cantidad = (int) $producto['cantidad']; ?>
                        <tr>
                            <td><?= (int) $producto['id'] ?></td>
                            <td><?= e((string) $producto['nombre']) ?></td>
                            <td><?= $cantidad ?></td>
                            <td>
                                <span class="etiqueta <?= $cantidad > 0 ? 'etiqueta-ok' : 'etiqueta-sin' ?>">
                                    <?= e(estadoProducto($cantidad)) ?>
                                </span>
                            </td>
                            <td><?= e((string) $producto['fecha']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>

    <footer class="pie">
        <p>Despliegue automatico con GitHub Actions - Demo_despliegueAGLS</p>
    </footer>
</body>
</html>
