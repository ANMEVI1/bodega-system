# NEXO Bodega · Bodega Los Olivos

Plataforma web integral de gestión comercial, tienda pública con escena 3D interactiva (`Three.js` + Blender `.glb`), catálogo con tarjetas 3D Flip Card y **Punto de Venta (POS)** con dictado por voz e IA local (`Ollama qwen2.5:3b` + respaldo NLP determinístico). Desarrollada con **Laravel 13**, **PHP 8.3+**, **MySQL / MariaDB**, **Tailwind CSS 4**, **Vite 7** y **React 19 + TypeScript**.

---

## 1. Requisitos para correr el proyecto en cualquier PC

- **Base de datos MySQL / MariaDB** (elige cualquiera):
  - **Laragon** (MySQL 8.x) o **XAMPP** (MariaDB 10.4+ / phpMyAdmin) en Windows.
  - O cualquier servidor MySQL 5.7+/8.x o MariaDB 10.4+ en Windows, Linux o macOS.
- **Node.js 20+ / npm** (necesario para compilar el frontend Vite).
- **PHP 8.3+ y Composer 2+** *(en Windows es opcional gracias al modo portátil automático con `scripts/setup-isolated.ps1`, que descarga PHP 8.3 y Composer dentro de `.tools/` sin tocar tu sistema)*.
- *(Opcional)* **Ollama** local (`http://127.0.0.1:11434`) con el modelo `qwen2.5:3b` para interpretar pedidos en lenguaje natural en caja (si no está encendido, el POS usa automáticamente el respaldo local `PosLocalOrderParser`).

---

## 2. Cómo levantar el proyecto desde cero en otra PC

### Opción A — Instalación automática en Windows (1 comando, con PHP portátil)

Ideal si la PC solo tiene **Laragon** o **XAMPP** (MySQL encendido) y **Node.js**, sin depender de versiones globales de PHP o Composer:

1. Inicia **MySQL** desde Laragon o XAMPP.
2. Abre PowerShell en la raíz del proyecto y ejecuta:
   ```powershell
   .\scripts\setup-isolated.ps1
   .\scripts\start-isolated.ps1
   ```
   ¿Qué hace automáticamente `setup-isolated.ps1`?
   - Descarga PHP 8.3 portátil y `composer.phar` en `.tools/` si faltan (con OPcache y extensiones MySQL/SQLite/GD/Zip).
   - Crea `.env` desde `.env.example` y genera `APP_KEY` + `.env.testing`.
   - Crea la base de datos `bodega_los_olivos` si no existe e importa el snapshot real [`database/sql/bodega_los_olivos_mysql.sql`](database/sql/bodega_los_olivos_mysql.sql).
   - Ejecuta `php artisan migrate --force`, instala `node_modules`, compila Vite (`npm run build`) y calienta cachés (`route:cache`, `event:cache`, `view:cache`).
   *(Para restaurar la base de datos al snapshot original en cualquier momento: `.\scripts\setup-isolated.ps1 -ResetFromSql`.)*

### Opción B — Instalación manual estándar (Laragon, XAMPP, Linux o macOS)

1. **Inicia MySQL** (Laragon, XAMPP o servicio local).
2. **Clona/copia el proyecto** e instala dependencias:
   ```powershell
   composer install
   npm ci
   npm run build
   ```
3. **Configura variables de entorno:**
   ```powershell
   copy .env.example .env
   php artisan key:generate
   ```
   Verifica en `.env` los datos de tu MySQL:
   ```env
   APP_URL=http://127.0.0.1:8000
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=bodega_los_olivos
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. **Crea la base e importa los datos reales actuales** (elige 1 método):
   - **Automático multiplataforma (PHP PDO):**
     ```powershell
     php scripts/bootstrap-db.php
     php artisan migrate --force
     ```
   - **XAMPP (phpMyAdmin):** abre `http://localhost/phpmyadmin` → pestaña **Importar** → selecciona `database/sql/bodega_los_olivos_mysql.sql` → **Importar**.
   - **Laragon (HeidiSQL o terminal):**
     ```powershell
     mysql -u root --default-character-set=utf8mb4 < database\sql\bodega_los_olivos_mysql.sql
     ```
5. **Inicia el servidor local:**
   ```powershell
   php artisan serve
   ```

> **Alternativa sin importar el `.sql` (recrear datos base desde seeders Laravel):**
> ```powershell
> php artisan migrate:fresh --seed --force
> php artisan db:seed --class=DemoSeeder --force
> php artisan db:seed --class=BodegaCatalogSeeder --force
> php artisan db:seed --class=DemoUsersSeeder --force
> ```

---

## 3. URLs principales y credenciales precargadas

- **Tienda pública:** `http://127.0.0.1:8000/`
- **Acceso administrador / caja:** `http://127.0.0.1:8000/login?panel=1`
- **Punto de Venta (protegido):** `http://127.0.0.1:8000/punto-de-venta`

| Rol RBAC | Correo | Contraseña | Acceso al POS | Módulos permitidos |
| :--- | :--- | :--- | :---: | :--- |
| **Super Administrador** | `admin@bodega.pe` | `AdminBodega2026!` | Sí | Control total, usuarios y matriz RBAC |
| **Cajero / Ventas** | `cajero@bodega.pe` | `CajeroBodega2026!` | Sí | Dashboard, POS, Ventas, Clientes, Consultas |
| **Almacenero y Compras** | `almacenero@bodega.pe` | `AlmacenBodega2026!` | Bloqueado (`403`) | Productos, Categorías, Inventario, Proveedores |

---

## 4. Cómo extraer los datos reales actuales del proyecto

Cada vez que registres productos nuevos, categorías, imágenes, ventas o cambios en el editor web y quieras llevarte tu base real actualizada a otra PC, ejecuta:

```powershell
php artisan db:export-sql
```

Esto regenera [`database/sql/bodega_los_olivos_mysql.sql`](database/sql/bodega_los_olivos_mysql.sql) directamente desde tu MySQL activo:
- Normaliza automáticamente colaciones (`utf8mb4_unicode_ci`) para compatibilidad total entre **MySQL 8 (Laragon)** y **MariaDB 10.4+ (XAMPP)**.
- Excluye filas efímeras de `sessions`, `cache`, `jobs` y borra `remember_token` de usuarios por seguridad.
- Recuerda copiar también la carpeta [`public/images/products/`](public/images/products/) (donde se guardan las fotos subidas de productos) junto con el repositorio.

---

## 5. Snapshot real incluido actualmente en el proyecto

Los datos extraídos en `database/sql/bodega_los_olivos_mysql.sql` corresponden al estado real vigente de la base `bodega_los_olivos`:

- **41 productos** activos y públicos con fotografía local en `public/images/products/` (`40` `.jpg` optimizados a 480×480 + `beb-006-czs5kc.png`).
- **9 categorías** (`Abarrotes`, `Lácteos`, `Bebidas`, `Panadería`, `Desayunos`, `Limpieza`, `Snacks y Golosinas`, `Cuidado Personal`, `Peluches`).
- **6 clientes** (personas naturales y empresas con DNI/RUC) y **3 proveedores** con **4 compras registradas**.
- **16 ventas** de historial en 6 meses + **2 tickets POS** con **3 ítems**.
- **5 secciones editables** de portada (`home`, `banner`, `about`, `contact`, `faq`) y **2 consultas web**.
- **5 roles RBAC**, **20 permisos granulares** y **3 usuarios** operativos.

---

## 6. Documentación técnica complementaria

- [`docs/ARQUITECTURA_Y_MODULOS.md`](docs/ARQUITECTURA_Y_MODULOS.md) — Arquitectura completa, flujo 3D, Flip Cards, buscador/paginación, SKU automático por categoría, editor en vivo, Excel `.xlsx`, rendimiento y guía de resolución de problemas.
- [`docs/BASE_DATOS_Y_SEGURIDAD.md`](docs/BASE_DATOS_Y_SEGURIDAD.md) — Esquema relacional MySQL completo, conteos reales, exportación/importación `.sql`, RBAC y capas de seguridad anti-XSS / anti-SQLi.
- [`docs/MIGRACION_POS_NEGOIA.md`](docs/MIGRACION_POS_NEGOIA.md) — Especificación del módulo Punto de Venta (React + TypeScript), Modo Manos Libres por voz e integración Ollama.

---

## 7. Comandos de verificación y pruebas

```powershell
# Pruebas automatizadas (SQLite en memoria, sin tocar MySQL)
php artisan test

# Exportar snapshot SQL desde MySQL real
php artisan db:export-sql

# Verificar conectividad Ollama para POS
php artisan ollama:check --warm

# Verificar TypeScript y compilar Vite
npx tsc --noEmit
npm run build
```

> **Nota:** Para que las pruebas (`php artisan test`) sigan usando SQLite `:memory:` definido en `phpunit.xml`, nunca ejecutes `php artisan config:cache` en entorno de desarrollo/pruebas (`route:cache`, `event:cache` y `view:cache` sí son seguros).
