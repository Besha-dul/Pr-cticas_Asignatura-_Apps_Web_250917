MECAGEST - SISTEMA DE GESTIÓN PARA TALLER MECÁNICO

REQUISITOS
- XAMPP con Apache y MySQL activos.
- PHP con extensión mysqli.
- MySQL/MariaDB.

INSTALACIÓN EN XAMPP
1. Copia la carpeta MecaGest dentro de C:\\xampp\\htdocs\\.
2. Inicia Apache y MySQL desde el panel de XAMPP.
3. Abre http://localhost/phpmyadmin/.
4. Para una instalación NUEVA, importa database/mecagest.sql.
5. Revisa includes/conexion.php y ajusta usuario, contraseña o puerto si tu instalación de MySQL usa otros datos.
6. Abre http://localhost/MecaGest/.

IMPORTANTE SOBRE LA BASE DE DATOS EXISTENTE
La base de datos de desarrollo de este proyecto ya fue actualizada mediante phpMyAdmin. No importes database/mecagest.sql encima de una base que ya contiene las tablas y datos; ese archivo es el esquema final para instalaciones nuevas. Consulta database/LEEME.txt para más información.

REGLAS DE OPERACIÓN
- Los clientes se registran desde la pantalla pública.
- El gerente/administrador crea las cuentas de trabajadores y administra usuarios y catálogo.
- El trabajador registra operaciones únicamente para clientes activos ya registrados.
- Las herramientas se registran como préstamos y, al devolverse, regresan al inventario.
- Las refacciones se registran como entregas y salen del inventario. Solo regresan al inventario cuando se registra que resultaron defectuosas.
- El sistema valida las existencias antes de registrar una operación y actualiza el inventario dentro de una transacción.
- No se registran préstamos ni entregas entre trabajadores.

SEGURIDAD
Los archivos temporales de creación de administrador y prueba de conexión fueron retirados del paquete después de utilizarse. No publiques respaldos de bases de datos que contengan información personal o contraseñas.
