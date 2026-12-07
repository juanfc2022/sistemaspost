<?php
header('Content-Type: text/html; charset=utf-8');
require_once 'conexion.php';

// Consultamos todos los productos ordenados por código para mostrarlos en el catálogo
$stmt = $pdo->query('SELECT id, codigo, nombre, precio, stock FROM productos ORDER BY codigo ASC');
$productos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punto de Venta | Caja Rápida</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <header>
        <div>
            <h1>Punto de Venta</h1>
            <p>Sistema de facturación rápida e inventario</p>
        </div>
        <nav aria-label="Navegación principal">
            <a href="index.php" class="activo">Caja</a>
            <a href="productos.php">Productos</a>
            <a href="ventas.php">Historial</a>
        </nav>
        <div>
            <span id="fecha-actual"></span>
        </div>
    </header>

    <main class="layout-caja">
        <!-- Sección izquierda: Catálogo de productos -->
        <section class="catalogo">
            <div class="barra-busqueda">
                <input
                    type="text"
                    id="buscador"
                    placeholder="Buscar producto por nombre o código..."
                    autocomplete="off"
                >
            </div>

            <div id="lista-productos" class="grid-productos">
                <?php if (empty($productos)): ?>
                    <p class="mensaje-vacio">
                        No hay productos registrados todavía.
                        <a href="productos.php">Agrega el primero aquí</a>.
                    </p>
                <?php else: ?>
                    <?php foreach ($productos as $prod): ?>
                        <article
                            class="tarjeta-producto"
                            data-nombre="<?= htmlspecialchars(mb_strtolower($prod['nombre'], 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>"
                            data-codigo="<?= htmlspecialchars(mb_strtolower($prod['codigo'], 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>"
                        >
                            <span><?= htmlspecialchars($prod['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                            <h3><?= htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p>$<?= number_format((float)$prod['precio'], 0, ',', '.') ?></p>
                            <small>
                                Disponibles:
                                <strong id="stock-<?= (int)$prod['id'] ?>"><?= (int)$prod['stock'] ?></strong>
                            </small>
                            <button
                                type="button"
                                class="btn-agregar"
                                data-id="<?= (int)$prod['id'] ?>"
                                data-nombre="<?= htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                data-precio="<?= (float)$prod['precio'] ?>"
                                data-stock="<?= (int)$prod['stock'] ?>"
                                onclick="agregarDesdeBoton(this)"
                                <?= (int)$prod['stock'] <= 0 ? 'disabled' : '' ?>
                            >
                                <?= (int)$prod['stock'] > 0 ? '+ Agregar' : 'Agotado' ?>
                            </button>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- Sección derecha: Ticket / Carrito de compra -->
        <aside class="panel-ticket">
            <h2>Ticket de Venta</h2>

            <table class="tabla-ticket">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cant.</th>
                        <th>Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="cuerpo-carrito">
                    <tr>
                        <td colspan="4" class="texto-vacio">No hay productos en el ticket</td>
                    </tr>
                </tbody>
            </table>

            <div class="resumen-totales">
                <div>
                    <span>Subtotal:</span>
                    <span id="subtotal">$0</span>
                </div>
                <div>
                    <span>IVA (19%):</span>
                    <span id="iva">$0</span>
                </div>
                <div class="fila-total">
                    <strong>Total a Pagar:</strong>
                    <strong id="total">$0</strong>
                </div>
            </div>

            <div class="caja-pago">
                <label for="pago-cliente">Efectivo recibido:</label>
                <input type="number" id="pago-cliente" placeholder="0" min="0" step="100">
                <p>Cambio: <strong id="cambio">$0</strong></p>
            </div>

            <div class="acciones-ticket">
                <button type="button" id="btn-cancelar" onclick="vaciarCarrito()">Cancelar</button>
                <button type="button" id="btn-cobrar" onclick="procesarVenta()">Cobrar Venta</button>
            </div>
        </aside>
    </main>

    <!-- Modal simple para mostrar el recibo final -->
    <dialog id="modal-recibo">
        <h3>Venta Exitosa</h3>
        <div id="detalle-recibo"></div>
        <button type="button" onclick="cerrarRecibo()">Nueva Venta</button>
    </dialog>

    <footer>
        <p>&copy; <?= date('Y') ?> Derechos reservados &mdash; Juan Felipe Cardona Correa</p>
    </footer>

    <script src="app.js"></script>
</body>
</html>
