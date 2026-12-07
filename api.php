<?php
/**
 * Endpoint REST sencillo para registrar una venta en MySQL
 * y descontar automáticamente el stock de los productos vendidos.
 */

header('Content-Type: application/json; charset=utf-8');

// Solo aceptamos peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido']);
    exit;
}

require_once 'conexion.php';

// Leemos el JSON enviado desde JavaScript (fetch)
$entrada = json_decode(file_get_contents('php://input'), true);

if (!$entrada || empty($entrada['carrito']) || !is_array($entrada['carrito'])) {
    http_response_code(400);
    echo json_encode(['exito' => false, 'mensaje' => 'El carrito está vacío']);
    exit;
}

$efectivo = isset($entrada['efectivo']) ? (float)$entrada['efectivo'] : 0;

try {
    // Iniciamos transacción para garantizar integridad entre venta e inventario
    $pdo->beginTransaction();

    $stmtBuscarProducto = $pdo->prepare(
        'SELECT id, nombre, precio, stock FROM productos WHERE id = :id FOR UPDATE'
    );
    $stmtDescontarStock = $pdo->prepare(
        'UPDATE productos SET stock = stock - :cantidad WHERE id = :id'
    );

    $itemsValidados = [];
    $totalVenta = 0;

    // Validamos cada producto directamente contra la base de datos
    foreach ($entrada['carrito'] as $item) {
        $productoId = isset($item['id']) ? (int)$item['id'] : 0;
        $cantidad = isset($item['cantidad']) ? (int)$item['cantidad'] : 0;

        if ($productoId <= 0 || $cantidad <= 0) {
            throw new RuntimeException('Datos de producto inválidos en el carrito.');
        }

        $stmtBuscarProducto->execute([':id' => $productoId]);
        $producto = $stmtBuscarProducto->fetch();

        if (!$producto) {
            throw new RuntimeException('Uno de los productos no existe en el inventario.');
        }

        if ((int)$producto['stock'] < $cantidad) {
            throw new RuntimeException('Stock insuficiente para: ' . $producto['nombre']);
        }

        $precioUnitario = (float)$producto['precio'];
        $subtotalItem = $precioUnitario * $cantidad;
        $totalVenta += $subtotalItem;

        // Descontamos el inventario
        $stmtDescontarStock->execute([
            ':cantidad' => $cantidad,
            ':id'       => $productoId,
        ]);

        $itemsValidados[] = [
            'id'              => $productoId,
            'nombre'          => $producto['nombre'],
            'precio'          => $precioUnitario,
            'cantidad'        => $cantidad,
            'subtotal'        => $subtotalItem,
        ];
    }

    // Verificamos que el efectivo cubra el total calculado en el servidor
    if ($efectivo < $totalVenta) {
        throw new RuntimeException('El efectivo recibido es menor al total a pagar.');
    }

    // Desglose asumiendo precios con IVA incluido del 19%
    $baseGravable = round($totalVenta / 1.19, 2);
    $iva = round($totalVenta - $baseGravable, 2);
    $cambio = round($efectivo - $totalVenta, 2);
    $fecha = date('Y-m-d H:i:s');

    // Generamos un número de factura temporal y luego usamos el ID definitivo para evitar colisiones
    $stmtInsertVenta = $pdo->prepare(
        'INSERT INTO ventas (factura, fecha, subtotal, iva, total, efectivo, cambio)
         VALUES (:factura, :fecha, :subtotal, :iva, :total, :efectivo, :cambio)'
    );

    $facturaTemp = 'TMP-' . uniqid();
    $stmtInsertVenta->execute([
        ':factura'  => $facturaTemp,
        ':fecha'    => $fecha,
        ':subtotal' => $baseGravable,
        ':iva'      => $iva,
        ':total'    => $totalVenta,
        ':efectivo' => $efectivo,
        ':cambio'   => $cambio,
    ]);

    $ventaId = (int)$pdo->lastInsertId();
    $numeroFactura = 'FAC-' . str_pad((string)$ventaId, 4, '0', STR_PAD_LEFT);

    $stmtActualizarFactura = $pdo->prepare(
        'UPDATE ventas SET factura = :factura WHERE id = :id'
    );
    $stmtActualizarFactura->execute([
        ':factura' => $numeroFactura,
        ':id'      => $ventaId,
    ]);

    // Insertamos el detalle de cada producto vendido
    $stmtInsertDetalle = $pdo->prepare(
        'INSERT INTO detalle_ventas (venta_id, producto_id, nombre_producto, precio_unitario, cantidad, subtotal)
         VALUES (:venta_id, :producto_id, :nombre_producto, :precio_unitario, :cantidad, :subtotal)'
    );

    foreach ($itemsValidados as $item) {
        $stmtInsertDetalle->execute([
            ':venta_id'        => $ventaId,
            ':producto_id'     => $item['id'],
            ':nombre_producto' => $item['nombre'],
            ':precio_unitario' => $item['precio'],
            ':cantidad'        => $item['cantidad'],
            ':subtotal'        => $item['subtotal'],
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'exito'   => true,
        'mensaje' => 'Venta registrada correctamente',
        'venta'   => [
            'id'       => $ventaId,
            'factura'  => $numeroFactura,
            'fecha'    => $fecha,
            'items'    => $itemsValidados,
            'subtotal' => $baseGravable,
            'iva'      => $iva,
            'total'    => $totalVenta,
            'efectivo' => $efectivo,
            'cambio'   => $cambio,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode([
        'exito'   => false,
        'mensaje' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'exito'   => false,
        'mensaje' => 'Error interno al procesar la venta.',
    ], JSON_UNESCAPED_UNICODE);
}
