<?php
/**
 * Historial de facturas registradas en la base de datos MySQL.
 */

header('Content-Type: text/html; charset=utf-8');
require_once 'conexion.php';

// Consultamos las ventas más recientes primero
$ventas = $pdo->query(
    'SELECT id, factura, fecha, subtotal, iva, total, efectivo, cambio
     FROM ventas
     ORDER BY id DESC'
)->fetchAll();

// Agrupamos el detalle de productos por cada venta para evitar consultas N+1
$detallesPorVenta = [];
if (!empty($ventas)) {
    $stmtDetalles = $pdo->query(
        'SELECT venta_id, nombre_producto, precio_unitario, cantidad, subtotal
         FROM detalle_ventas
         ORDER BY id ASC'
    );
    foreach ($stmtDetalles->fetchAll() as $detalle) {
        $detallesPorVenta[$detalle['venta_id']][] = $detalle;
    }
}

// Calculamos métricas generales del historial
$totalRecaudado = array_sum(array_column($ventas, 'total'));
$cantidadVentas = count($ventas);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Ventas | Punto de Venta</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <header>
        <div>
            <h1>Punto de Venta</h1>
            <p>Historial de facturas generadas</p>
        </div>
        <nav aria-label="Navegación principal">
            <a href="index.php">Caja</a>
            <a href="productos.php">Productos</a>
            <a href="ventas.php" class="activo">Historial</a>
        </nav>
        <div>
            <span id="fecha-actual"></span>
        </div>
    </header>

    <main class="layout-gestion">
        <section class="resumen-kpi">
            <div class="kpi-card">
                <span>Ventas Registradas</span>
                <strong><?= $cantidadVentas ?></strong>
            </div>
            <div class="kpi-card">
                <span>Total Recaudado</span>
                <strong>$<?= number_format((float)$totalRecaudado, 0, ',', '.') ?></strong>
            </div>
        </section>

        <section class="panel-card">
            <h2>Facturas Emitidas</h2>

            <?php if (empty($ventas)): ?>
                <p class="texto-vacio">
                    Todavía no se ha registrado ninguna venta.
                    <a href="index.php">Ir a la caja para cobrar la primera</a>.
                </p>
            <?php else: ?>
                <div class="tabla-contenedor">
                    <table class="tabla-datos">
                        <thead>
                            <tr>
                                <th>Factura</th>
                                <th>Fecha</th>
                                <th>Detalle de Productos</th>
                                <th>IVA (19%)</th>
                                <th>Total</th>
                                <th>Efectivo / Cambio</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ventas as $venta): ?>
                                <?php $items = $detallesPorVenta[$venta['id']] ?? []; ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($venta['factura'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= htmlspecialchars($venta['fecha'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <ul class="lista-detalle">
                                            <?php foreach ($items as $item): ?>
                                                <li>
                                                    <?= (int)$item['cantidad'] ?>x
                                                    <?= htmlspecialchars($item['nombre_producto'], ENT_QUOTES, 'UTF-8') ?>
                                                    ($<?= number_format((float)$item['subtotal'], 0, ',', '.') ?>)
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </td>
                                    <td>$<?= number_format((float)$venta['iva'], 0, ',', '.') ?></td>
                                    <td><strong>$<?= number_format((float)$venta['total'], 0, ',', '.') ?></strong></td>
                                    <td>
                                        $<?= number_format((float)$venta['efectivo'], 0, ',', '.') ?>
                                        <small class="texto-secundario">
                                            (Cambio: $<?= number_format((float)$venta['cambio'], 0, ',', '.') ?>)
                                        </small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Derechos reservados &mdash; Juan Felipe Cardona Correa</p>
    </footer>

    <script src="app.js"></script>
</body>
</html>
