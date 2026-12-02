# SC-502 · Práctica programada 4 — CRUD de productos


- Estudiante: Kimberly Jimena Arias Leal
- Carné: FI25047509
- Repositorio: (https://github.com/ALKimsz/Practica4.git)

## Contenido

```
sql/instalacion.sql   Script SQL: base de datos, tablas categorias y productos, y datos de prueba
backend/              API en PHP (MVC)
  index.php             Punto de entrada y rutas
  config.php            Datos de conexión y lista de orígenes CORS
  Database.php          Conexión PDO
  Producto.php          Modelo de productos
  Categoria.php         Modelo de categorías
  ProductoController.php, CategoriaController.php   Controladores
  JsonView.php          Vista JSON
frontend/             index.html, style.css, app.js (Fetch)
tests/probar_api.sh   Pruebas de la API con curl
docs/                 Informe de procedimientos
```

## Requisitos

PHP 8 o superior con la extensión `pdo_mysql`, y MySQL o MariaDB (por ejemplo, el de XAMPP).

## Instalación

1. Crear la base de datos y las tablas:

   ```
   mysql -u root -p < sql/instalacion.sql
   ```

2. Si el usuario `root` de MySQL tiene contraseña, definirla antes de iniciar el backend
   (no se escribe en el código):

   - Windows: `set DB_PASS=su_contraseña`
   - Linux / Mac: `export DB_PASS=su_contraseña`

3. Iniciar el backend (terminal 1):

   ```
   php -S localhost:8000 -t backend
   ```

4. Iniciar el frontend (terminal 2):

   ```
   php -S localhost:8080 -t frontend
   ```

5. Abrir en el navegador: **http://localhost:8080**

## URL y puertos

| Parte    | URL                              |
|----------|----------------------------------|
| Backend  | http://localhost:8000/index.php  |
| Frontend | http://localhost:8080            |

Si cambia el puerto del backend, edite la constante `API` al inicio de `frontend/app.js`.
Si cambia el del frontend, agréguelo a `ORIGENES_PERMITIDOS` en `backend/config.php`.

## Datos de prueba

No hay usuarios ni contraseñas. El script SQL crea tres categorías (Bebidas, Uso diario, Limpieza)
y dos productos de ejemplo.

## API

| Método | Recurso          | Resultado                                   |
|--------|------------------|---------------------------------------------|
| GET    | /productos       | 200: listado                                |
| GET    | /productos/{id}  | 200: detalle (404 si no existe)             |
| POST   | /productos       | 201: producto creado (422 si hay datos inválidos) |
| PUT    | /productos/{id}  | 200: producto actualizado (404, 422)        |
| DELETE | /productos/{id}  | 204: eliminado, sin cuerpo (404)            |
| GET, POST, PUT, DELETE | /categorias y /categorias/{id} | CRUD de categorías; DELETE con productos asociados → 409 |

Ejemplo: `curl http://localhost:8000/index.php/productos`

## Pruebas

Con el backend encendido, ejecutar `bash tests/probar_api.sh`.

Pruebas manuales desde el navegador (http://localhost:8080):

| Prueba | Qué hacer | Resultado esperado |
|--------|-----------|--------------------|
| Crear y consultar | Llenar el formulario y guardar | El producto aparece en el listado con su categoría |
| Editar y eliminar | Botón Editar, cambiar datos y guardar; botón Eliminar y confirmar | El listado cambia sin recargar la página |
| Persistencia | Recargar la página (F5) | Los cambios siguen ahí (están en MySQL) |
| Datos inválidos | Precio negativo, existencias inválidas o categoría inexistente | El servidor responde 422 y se muestra el error |
| Integridad | `curl -X DELETE http://localhost:8000/index.php/categorias/1` | 409: no se elimina una categoría con productos |

## Seguridad

- CORS con lista de orígenes autorizados (`backend/config.php`).
- En el frontend los datos se muestran con `textContent`, no con `innerHTML`.
- Consultas preparadas con PDO en todas las operaciones.
- No se incluyen contraseñas ni tokens.
