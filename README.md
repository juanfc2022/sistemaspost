# Sistema POS Básico (Punto de Venta)

Aplicación web ligera de Punto de Venta (POS) desarrollada desde cero utilizando tecnologías web nativas (**PHP 8+, MySQL con PDO, HTML5, CSS3 y JavaScript Vanilla**), sin frameworks ni librerías externas.

Diseñada para pequeños comercios o cafeterías que requieren agilizar la facturación en caja, gestionar su catálogo de productos y controlar el descuento automático de inventario en tiempo real.

## Características Principales

- **Catálogo Interactivo en Caja (`index.php`):** Búsqueda instantánea por nombre o código de producto.
- **Gestión de Ticket:** Ajuste de cantidades (`+` / `-`), cálculo automático de base gravable, IVA (19%), total y cambio en efectivo.
- **Control de Stock con Transacciones MySQL (`api.php`):** Validación de existencias en cliente (JS) y servidor (PHP + `PDO::beginTransaction()` con bloqueo `FOR UPDATE`) para descontar inventario de forma segura.
- **Módulo de Registro e Inventario (`productos.php`):** Alta de nuevos productos, actualización rápida de precios y stock, y eliminación de registros.
- **Historial de Ventas (`ventas.php`):** Consulta de todas las facturas emitidas con su desglose de productos y total recaudado.
- **Comprobante Inmediato:** Modal con resumen de factura al finalizar cada venta.

## Estructura del Proyecto

```text
sistema-pos-basico/
├── index.php        # Interfaz principal de ventas (Caja Rápida)
├── productos.php    # Módulo para registrar y administrar productos
├── ventas.php       # Historial de facturas registradas
├── api.php          # Endpoint PHP (PDO) que procesa ventas y descuenta stock
├── conexion.php     # Configuración de conexión PDO a MySQL
├── database.sql     # Esquema de tablas y datos iniciales de ejemplo
├── estilos.css      # Diseño limpio y responsivo
├── app.js           # Lógica del carrito, cálculos y conexión con PHP
└── README.md        # Documentación del proyecto
```

## Tecnologías Utilizadas

- **Frontend:** HTML5 semántico, CSS3 (Grid & Flexbox), JavaScript (ES6+, Fetch API).
- **Backend:** PHP 8+ con PDO (consultas preparadas y transacciones).
- **Base de Datos:** MySQL / MariaDB.

## Instalación y Uso Local

1. Clona o copia este repositorio en la carpeta pública de tu servidor local (`htdocs` en XAMPP o `www` en Laragon):
   ```bash
   git clone https://github.com/juanfc2022/sistema-pos-basico.git
   ```
2. Inicia **Apache** y **MySQL** desde tu panel de control (XAMPP / Laragon).
3. Importa el archivo `database.sql` desde phpMyAdmin (o consola MySQL) para crear la base de datos `sistema_pos_basico` con sus tablas y productos iniciales.
4. Si tu usuario o contraseña de MySQL son distintos a los valores por defecto de XAMPP (`root` sin contraseña), ajusta las credenciales en `conexion.php`.
5. Abre tu navegador e ingresa a:
   ```text
   http://localhost/sistema-pos-basico/
   ```

## Autor

Desarrollado por **Juan Felipe Cardona Correa**  
GitHub: [@juanfc2022](https://github.com/juanfc2022)
