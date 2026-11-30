# Base de Datos MySQL (Laragon / XAMPP), Datos Reales y Seguridad

## 1. Snapshot real en `.sql` compatible con Laragon y XAMPP

El proyecto incluye el volcado relacional completo con el esquema actualizado (**22 migraciones**, claves primarias, índices de rendimiento, **11 claves foráneas `FOREIGN KEY`**, motor `InnoDB`, codificación `utf8mb4_unicode_ci`) y los **datos reales actuales** extraídos de `bodega_los_olivos` en:

- [`database/sql/bodega_los_olivos_mysql.sql`](../database/sql/bodega_los_olivos_mysql.sql)

Es 100 % compatible con **Laragon (MySQL 5.7 / 8.x)** y **XAMPP (MariaDB 10.4+ / phpMyAdmin)** porque convierte colaciones exclusivas de MySQL 8 (`utf8mb4_0900_ai_ci`) a `utf8mb4_unicode_ci` y limita longitudes indexadas a `<= 191` caracteres.

### Inventario real de datos extraídos en el snapshot

| Tabla | Registros | Contenido principal |
|---|---:|---|
| `categories` | **9** | 8 categorías base (`Abarrotes`, `Lácteos`, `Bebidas`, `Panadería`, `Desayunos`, `Limpieza`, `Snacks y Golosinas`, `Cuidado Personal`) + `Peluches` |
| `products` | **41** | 40 productos base (`ABR-*`, `LAC-*`, `BEB-*`, `PAN-*`, `DES-*`, `LIM-*`, `SNK-*`, `CUI-*`) + `BEB-006` (`ECO CAFE - 10G`), todos con `image_path` validado |
| `clients` | **6** | Personas naturales y jurídicas (`DNI`/`RUC`, WhatsApp `+51`, distrito, saldo fiado) |
| `suppliers` | **3** | Cartera inicial (`Distribuidora Santa Clara`, `Lácteos del Valle SRL`, `Tostaduría Selva Alta`) |
| `supplier_purchases` | **4** | Órdenes de compra asociadas a proveedores y productos |
| `sales` | **16** | Ventas históricas pagadas y pendientes (últimos 6 meses para KPIs) |
| `pos_sales` | **2** | Tickets de ejemplo emitidos desde POS (`YAPE` / `EFECTIVO`) |
| `pos_sale_items` | **3** | Detalle por línea de los tickets POS |
| `site_sections` | **5** | Bloques editables `home`, `banner`, `about`, `contact` (`+51987654321`) y `faq` |
| `contact_submissions` | **2** | Consultas recibidas desde el formulario público |
| `roles` | **5** | `super-admin`, `cajero`, `almacenero`, `editor-web`, `consulta` |
| `permissions` | **20** | Permisos granulares por módulo operativo y seguridad |
| `permission_role` | **49** | Matriz asignada por defecto a cada rol |
| `users` | **3** | Cuentas listas para iniciar sesión (`admin@bodega.pe`, `cajero@bodega.pe`, `almacenero@bodega.pe`) |
| `migrations` | **22** | Registro íntegro de todas las migraciones ejecutadas |

*(Las tablas operativas `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens` y `sessions` se exportan únicamente con su estructura `CREATE TABLE` vacía, y `users.remember_token` se exporta como `NULL` por higiene de seguridad.)*

---

## 2. Cómo importar o restaurar el `.sql` en cualquier PC

### Método 1 — Script automático multiplataforma (`PHP PDO`)
```powershell
php scripts/bootstrap-db.php
php artisan migrate --force
```
*(Si la base ya tiene datos y deseas sobrescribirla con el snapshot original: `php scripts/bootstrap-db.php --reset`.)*

### Método 2 — XAMPP (`phpMyAdmin`)
1. Inicia **Apache** y **MySQL** en XAMPP.
2. Abre `http://localhost/phpmyadmin`.
3. Ve a la pestaña **Importar** (el archivo incluye `CREATE DATABASE IF NOT EXISTS bodega_los_olivos`).
4. Elige `database/sql/bodega_los_olivos_mysql.sql` y pulsa **Importar**.

### Método 3 — Laragon (`HeidiSQL` o consola)
- **HeidiSQL:** Botón **Database** → `Archivo` → `Cargar archivo SQL` → `database/sql/bodega_los_olivos_mysql.sql` → **F9**.
- **Consola:**
  ```powershell
  mysql -u root --default-character-set=utf8mb4 < database\sql\bodega_los_olivos_mysql.sql
  ```

---

## 3. Cómo volver a extraer los datos reales tras hacer cambios

El proyecto incluye el comando Artisan [`ExportDatabaseSqlCommand`](../app/Console/Commands/ExportDatabaseSqlCommand.php):

```powershell
php artisan db:export-sql
```

Opciones disponibles:
- `--path=ruta/personalizada.sql`: exporta a otra ruta.
- `--include-runtime`: incluye filas de `cache`, `sessions` y `jobs` si fuera necesario para depuración.

---

## 4. Usuarios, Roles RBAC y Protección de Rutas

| Rol | Correo | Contraseña | Acceso al POS (`/punto-de-venta`) | Módulos habilitados |
|---|---|---|---|---|
| **Super Administrador** | `admin@bodega.pe` | `AdminBodega2026!` | Sí (`*`) | Todos los módulos, reportes, usuarios y matriz RBAC |
| **Cajero / Ventas** | `cajero@bodega.pe` | `CajeroBodega2026!` | Sí (`pos.use`, `sales.create`) | Dashboard, POS, Ventas, Clientes, Catálogo (lectura), Consultas |
| **Almacenero y Compras** | `almacenero@bodega.pe` | `AlmacenBodega2026!` | **Bloqueado (`403`)** | Dashboard, Productos, Categorías, Inventario, Proveedores, Exportaciones |

### Protección por capas
- **Panel administrativo (`/admin/*`):** Middleware `auth` + `permission:<permiso>` (`EnsurePermission` memoiza la carga RBAC por solicitud).
- **Punto de Venta (`/punto-de-venta`, `/pos`, `/api/pos/*`):** Protegido con `auth` + `permission:pos.use|sales.create`. En portada (`/`) se oculta para visitantes no autenticados y aparece únicamente al iniciar sesión con permisos de caja; además cuenta con acceso directo desde el menú lateral y la cabecera del panel admin.
- **Asistente operativo (`/admin/asistente`):** Comprueba permisos específicos (`clients.manage`, `products.manage`, `sales.view`) antes de ejecutar acciones para impedir escalación de privilegios.
- **Anti-bloqueo de administración:** Impide desactivar o degradar al último Super Administrador activo y revoca sesiones de usuarios desactivados.

---

## 5. Seguridad de Entradas: Anti-XSS y Anti-SQL Injection

1. **Middleware global [`SanitizeAndGuardInputs`](../app/Http/Middleware/SanitizeAndGuardInputs.php):**
   - **Anti-XSS / HTML:** Sanitiza recursivamente entradas mediante `InputGuard::sanitizeHtml()`, removiendo `<script>`, `<iframe>`, `<svg>`, `<style>`, `<object>`, `<embed>`, entidades HTML codificadas, esquemas `javascript:` / `vbscript:` / `data:text/html` y eventos inline (`onerror=`, `onclick=`, etc.).
   - **Anti-SQLi:** En `POST`, `PUT`, `PATCH`, `InputGuard::containsSqlInjection()` rechaza con **HTTP 422** patrones SQL maliciosos en cajas de texto (excluyendo contraseñas, tokens CSRF y archivos).
2. **Validación estricta Perú (`+51` y nombres):** Lock en navegador y backend para celulares (`+519XXXXXXXX`) y nombres propios Unicode sin dígitos ni símbolos anómalos.
3. **Consultas parametrizadas + escape de `LIKE`:** Todos los buscadores usan `InputGuard::escapeLike()` para neutralizar `%`, `_` y `\`.
4. **Salida segura y cabeceras HTTP ([`SecurityHeaders`](../app/Http/Middleware/SecurityHeaders.php)):** Escape Blade `{{ }}`, construcción DOM vía `textContent`/`createElement` en JavaScript (sin `innerHTML`), neutralización anti-fórmulas (`=`, `+`, `-`, `@`) en exportación Excel y cabeceras `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy` y `Permissions-Policy`.
