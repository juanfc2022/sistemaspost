// Estado global del carrito de compras
let carrito = [];
let totalVenta = 0;

// Mostrar fecha actual en el encabezado al cargar
document.addEventListener('DOMContentLoaded', () => {
    const fechaElemento = document.getElementById('fecha-actual');
    if (fechaElemento) {
        const opciones = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        fechaElemento.textContent = new Date().toLocaleDateString('es-ES', opciones);
    }

    const buscador = document.getElementById('buscador');
    if (buscador) {
        buscador.addEventListener('input', filtrarProductos);
    }

    const pagoCliente = document.getElementById('pago-cliente');
    if (pagoCliente) {
        pagoCliente.addEventListener('input', calcularCambio);
    }
});

// Filtro de búsqueda en tiempo real por nombre o código
function filtrarProductos(e) {
    const texto = e.target.value.toLowerCase().trim();
    const tarjetas = document.querySelectorAll('#lista-productos article');

    tarjetas.forEach(tarjeta => {
        const nombre = tarjeta.getAttribute('data-nombre') || '';
        const codigo = tarjeta.getAttribute('data-codigo') || '';

        if (nombre.includes(texto) || codigo.includes(texto)) {
            tarjeta.style.display = 'flex';
        } else {
            tarjeta.style.display = 'none';
        }
    });
}

// Lee los atributos data-* del botón de producto para evitar problemas con comillas
function agregarDesdeBoton(boton) {
    const id = parseInt(boton.dataset.id, 10);
    const nombre = boton.dataset.nombre;
    const precio = parseFloat(boton.dataset.precio);
    const stockDisponible = parseInt(boton.dataset.stock, 10);

    agregarAlCarrito(id, nombre, precio, stockDisponible);
}

function agregarAlCarrito(id, nombre, precio, stockDisponible) {
    const existente = carrito.find(item => item.id === id);

    if (existente) {
        if (existente.cantidad >= stockDisponible) {
            alert('No hay más unidades disponibles en inventario.');
            return;
        }
        existente.cantidad++;
    } else {
        if (stockDisponible <= 0) {
            alert('Este producto está agotado.');
            return;
        }
        carrito.push({
            id: id,
            nombre: nombre,
            precio: precio,
            cantidad: 1,
            stockMaximo: stockDisponible
        });
    }

    renderizarCarrito();
}

function cambiarCantidad(id, delta) {
    const item = carrito.find(prod => prod.id === id);
    if (!item) return;

    const nuevaCantidad = item.cantidad + delta;

    if (nuevaCantidad <= 0) {
        eliminarDelCarrito(id);
        return;
    }

    if (nuevaCantidad > item.stockMaximo) {
        alert('Has alcanzado el máximo disponible en inventario.');
        return;
    }

    item.cantidad = nuevaCantidad;
    renderizarCarrito();
}

function eliminarDelCarrito(id) {
    carrito = carrito.filter(item => item.id !== id);
    renderizarCarrito();
}

function vaciarCarrito() {
    if (carrito.length === 0) return;

    carrito = [];
    document.getElementById('pago-cliente').value = '';
    renderizarCarrito();
}

function formatearMoneda(valor) {
    return '$' + Math.round(valor).toLocaleString('es-CO');
}

function escaparHtml(texto) {
    const div = document.createElement('div');
    div.textContent = texto;
    return div.innerHTML;
}

function renderizarCarrito() {
    const tbody = document.getElementById('cuerpo-carrito');
    tbody.innerHTML = '';

    if (carrito.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="texto-vacio">No hay productos en el ticket</td></tr>';
        actualizarTotales(0);
        return;
    }

    let sumaTotal = 0;

    carrito.forEach(item => {
        const subtotalItem = item.precio * item.cantidad;
        sumaTotal += subtotalItem;

        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${escaparHtml(item.nombre)}</td>
            <td class="celda-cantidad">
                <button type="button" class="btn-qty" onclick="cambiarCantidad(${item.id}, -1)">-</button>
                <span>${item.cantidad}</span>
                <button type="button" class="btn-qty" onclick="cambiarCantidad(${item.id}, 1)">+</button>
            </td>
            <td>${formatearMoneda(subtotalItem)}</td>
            <td>
                <button type="button" class="btn-quitar" onclick="eliminarDelCarrito(${item.id})" title="Quitar">X</button>
            </td>
        `;
        tbody.appendChild(fila);
    });

    actualizarTotales(sumaTotal);
}

function actualizarTotales(totalConIva) {
    totalVenta = totalConIva;

    // Desglose asumiendo precios con IVA incluido del 19%
    const base = totalVenta / 1.19;
    const iva = totalVenta - base;

    document.getElementById('subtotal').textContent = formatearMoneda(base);
    document.getElementById('iva').textContent = formatearMoneda(iva);
    document.getElementById('total').textContent = formatearMoneda(totalVenta);

    calcularCambio();
}

function calcularCambio() {
    const efectivo = parseFloat(document.getElementById('pago-cliente').value) || 0;
    const cambio = efectivo - totalVenta;
    const etiquetaCambio = document.getElementById('cambio');

    if (efectivo > 0 && cambio >= 0) {
        etiquetaCambio.textContent = formatearMoneda(cambio);
    } else {
        etiquetaCambio.textContent = '$0';
    }
}

async function procesarVenta() {
    if (carrito.length === 0) {
        alert('Agrega al menos un producto para realizar la venta.');
        return;
    }

    const efectivo = parseFloat(document.getElementById('pago-cliente').value) || 0;

    if (efectivo < totalVenta) {
        alert('El efectivo recibido es menor al total a pagar.');
        return;
    }

    const btnCobrar = document.getElementById('btn-cobrar');
    btnCobrar.disabled = true;
    btnCobrar.textContent = 'Procesando...';

    const datosVenta = {
        carrito: carrito.map(({ id, cantidad }) => ({ id, cantidad })),
        efectivo: efectivo
    };

    try {
        const respuesta = await fetch('api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(datosVenta)
        });

        const resultado = await respuesta.json();

        if (resultado.exito) {
            mostrarRecibo(resultado.venta);
        } else {
            alert('Error: ' + resultado.mensaje);
        }
    } catch (error) {
        alert('Ocurrió un error al conectar con el servidor.');
        console.error(error);
    } finally {
        btnCobrar.disabled = false;
        btnCobrar.textContent = 'Cobrar Venta';
    }
}

function mostrarRecibo(venta) {
    const contenedor = document.getElementById('detalle-recibo');

    let listaHtml = `
        <hr>
        <p><strong>Factura:</strong> ${escaparHtml(venta.factura)}</p>
        <p><strong>Fecha:</strong> ${escaparHtml(venta.fecha)}</p>
        <hr>
    `;

    venta.items.forEach(item => {
        listaHtml += `<p>${item.cantidad}x ${escaparHtml(item.nombre)} - ${formatearMoneda(item.precio * item.cantidad)}</p>`;
    });

    listaHtml += `
        <hr>
        <p><strong>Subtotal:</strong> ${formatearMoneda(venta.subtotal)}</p>
        <p><strong>IVA (19%):</strong> ${formatearMoneda(venta.iva)}</p>
        <p><strong>Total:</strong> ${formatearMoneda(venta.total)}</p>
        <p><strong>Efectivo:</strong> ${formatearMoneda(venta.efectivo)}</p>
        <p><strong>Cambio:</strong> ${formatearMoneda(venta.cambio)}</p>
    `;

    contenedor.innerHTML = listaHtml;
    document.getElementById('modal-recibo').showModal();
}

function cerrarRecibo() {
    document.getElementById('modal-recibo').close();
    // Recargamos la página para reflejar el stock actualizado desde MySQL
    location.reload();
}
