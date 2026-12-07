<?php
/**
 * Módulo de gestión de inventario:
 * Permite registrar nuevos productos, actualizar precio/stock y eliminar registros.
 */

header('Content-Type: text/html; charset=utf-8');
require_once 'conexion.php';

$mensaje = '';
$tipoMensaje = '';

// Procesamos las acciones enviadas desde los formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $codigo = strtoupper(trim($_POST['codigo'] ?? ''));
        $nombre = trim($_POST['nombre'] ?? '');
        $precio = filter_input(INPUT_POST, 'precio', FILTER_VALIDATE_FLOAT);
        $stock  = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);

        if ($codigo === '' || $nombre === '' || $precio === false || $precio <= 0 || $stock === false || $stock < 0) {
            $mensaje = 'Por favor completa todos los campos con valores válidos.';
            $tipoMensaje = 'error';
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO productos (codigo, nombre, precio, stock)
                     VALUES (:codigo, :nombre, :precio, :stock)'
                );
                $stmt->execute([
                    ':codigo' => $codigo,
                    ':nombre' => $nombre,
                    ':precio' => $precio,
                    ':stock'  => $stock,
                ]);

                $mensaje = "Producto \"{$nombre}\" registrado correctamente.";
                $tipoMensaje = 'exito';
            } catch (PDOException $e) {
                // Código SQLSTATE 23000 corresponde a violación de clave única (código repetido)
                if ($e->getCode() === '23000') {
                    $mensaje = "Ya existe un producto con el código {$codigo}.";
                } else {
                    $mensaje = 'No se pudo registrar el producto.';
                }
                $tipoMensaje = 'error';
            }
        }
    } elseif ($accion === 'actualizar') {
        $id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $precio = filter_input(INPUT_POST, 'precio', FILTER_VALIDATE_FLOAT);
        $stock  = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);

        if (!$id || $precio === false || $precio <= 0 || $stock === false || $stock < 0) {
            $mensaje = 'Los valores de precio y stock no son válidos.';
            $tipoMensaje = 'error';
        } else {
            $stmt = $pdo->prepare(
                'UPDATE productos SET precio = :precio, stock = :stock WHERE id = :id'
            );
            $stmt->execute([
                ':precio' => $precio,
                ':stock'  => $stock,
                ':id'     => $id,
            ]);

            $mensaje = 'Inventario actualizado correctamente.';
            $tipoMensaje = 'exito';
        }
    } elseif ($accion === 'eliminar') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM productos WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $mensaje = 'Producto eliminado del inventario.';
            $tipoMensaje = 'exito';
        }
    }
}

// Consultamos la lista actualizada de productos
$productos = $pdo->query(
    'SELECT id, codigo, nombre, precio, stock FROM productos ORDER BY id DESC'
)->fetchAll();

// Sugerimos el siguiente código consecutivo (ej. P007)
$siguienteCodigo = 'P' . str_pad((string)(count($productos) + 1), 3, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Productos | Punto de Venta</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <header>
        <div>
            <h1>Punto de Venta</h1>
            <p>Módulo de registro y control de inventario</p>
        </div>
        <nav aria-label="Navegación principal">
            <a href="index.php">Caja</a>
            <a href="productos.php" class="activo">Productos</a>
            <a href="ventas.php">Historial</a>
        </nav>
        <div>
            <span id="fecha-actual"></span>
        </div>
    </header>

    <main class="layout-gestion">
        <?php if ($mensaje !== ''): ?>
            <div class="alerta <?= $tipoMensaje === 'exito' ? 'alerta-exito' : 'alerta-error' ?>">
                <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="grid-gestion">
            <!-- Formulario para registrar un nuevo producto -->
            <section class="panel-card">
                <h2>Registrar Nuevo Producto</h2>
                <form method="POST" action="productos.php" class="formulario-producto">
                    <input type="hidden" name="accion" value="crear">

                    <div class="campo">
                        <label for="codigo">Código del producto</label>
                        <input
                            type="text"
                            id="codigo"
                            name="codigo"
                            maxlength="20"
                            placeholder="Ej. <?= htmlspecialchars($siguienteCodigo, ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label for="nombre">Nombre del producto</label>
                        <input
                            type="text"
                            id="nombre"
                            name="nombre"
                            maxlength="120"
                            placeholder="Ej. Capuchino Vainilla"
                            required
                        >
                    </div>

                    <div class="campo-doble">
                        <div class="campo">
                            <label for="precio">Precio (IVA incluido)</label>
                            <input
                                type="number"
                                id="precio"
                                name="precio"
                                min="1"
                                step="50"
                                placeholder="5500"
                                required
                            >
                        </div>

                        <div class="campo">
                            <label for="stock">Stock inicial</label>
                            <input
                                type="number"
                                id="stock"
                                name="stock"
                                min="0"
                                step="1"
                                value="10"
                                required
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn-primario">Guardar Producto</button>
                </form>
            </section>

            <!-- Tabla de inventario actual -->
            <section class="panel-card">
                <h2>Inventario Actual (<?= count($productos) ?> productos)</h2>

                <?php if (empty($productos)): ?>
                    <p class="texto-vacio">Aún no hay productos registrados en la base de datos.</p>
                <?php else: ?>
                    <div class="tabla-contenedor">
                        <table class="tabla-datos">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Producto</th>
                                    <th>Precio</th>
                                    <th>Stock</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($productos as $prod): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($prod['codigo'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                        <td><?= htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <form method="POST" action="productos.php" id="form-editar-<?= (int)$prod['id'] ?>" class="form-inline">
                                                <input type="hidden" name="accion" value="actualizar">
                                                <input type="hidden" name="id" value="<?= (int)$prod['id'] ?>">
                                                <input
                                                    type="number"
                                                    name="precio"
                                                    class="input-corto"
                                                    value="<?= (float)$prod['precio'] ?>"
                                                    min="1"
                                                    step="50"
                                                    aria-label="Precio de <?= htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                                    required
                                                >
                                            </form>
                                        </td>
                                        <td>
                                            <input
                                                type="number"
                                                name="stock"
                                                form="form-editar-<?= (int)$prod['id'] ?>"
                                                class="input-stock"
                                                value="<?= (int)$prod['stock'] ?>"
                                                min="0"
                                                step="1"
                                                aria-label="Stock de <?= htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                                required
                                            >
                                        </td>
                                        <td class="celda-acciones">
                                            <button
                                                type="submit"
                                                form="form-editar-<?= (int)$prod['id'] ?>"
                                                class="btn-guardar-mini"
                                            >
                                                Actualizar
                                            </button>
                                            <form
                                                method="POST"
                                                action="productos.php"
                                                class="form-inline"
                                                onsubmit="return confirm('¿Seguro que deseas eliminar este producto?');"
                                            >
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?= (int)$prod['id'] ?>">
                                                <button type="submit" class="btn-quitar">Eliminar</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Derechos reservados &mdash; Juan Felipe Cardona Correa</p>
    </footer>

    <script src="app.js"></script>
</body>
</html>
