# PublicArcade – ADA 7

Aplicación web dinámica para descubrir, publicar y administrar videojuegos. Esta versión conserva la identidad visual oscura con acentos rojos y utiliza PHP del lado del servidor, MySQL/MariaDB y sesiones.

## 1. Tecnologías

- PHP 8.1 o superior.
- MySQL o MariaDB.
- Apache (XAMPP para desarrollo local).
- MySQLi con consultas preparadas.
- HTML5, CSS3, JavaScript y Bootstrap 5.

## 2. Funcionalidades

- Registro de usuarios con contraseña almacenada mediante `password_hash()`.
- Inicio de sesión con `password_verify()` y regeneración del identificador de sesión.
- Cierre de sesión mediante solicitud POST protegida con token CSRF.
- Sesiones HTTP con cookie HttpOnly, SameSite=Lax y expiración por inactividad de 30 minutos.
- Catálogo público con búsqueda por texto y filtro por categoría.
- Consulta de detalles de cada videojuego.
- Publicación, consulta, edición y eliminación de videojuegos (CRUD).
- Cada usuario únicamente puede editar o eliminar sus propias publicaciones.
- Carga de portadas JPG, PNG y WEBP con validación de MIME, contenido real y tamaño máximo de 5 MB.
- Consultas SQL preparadas, escape de salida HTML y validación de enlaces HTTP/HTTPS.
- Mensajes temporales de confirmación y error.

## 3. Instalación local con XAMPP

1. Copia la carpeta `PublicArcade_PHP` en `C:\xampp\htdocs\`.
2. Inicia Apache y MySQL desde el panel de XAMPP.
3. Abre `http://localhost/phpmyadmin`.
4. Importa el archivo `database.sql`. El script crea la base `publicarcade` y las tablas `usuarios` y `juegos`.
5. Revisa `includes/config.php`. En XAMPP, los valores predeterminados son `localhost`, `publicarcade`, `root` y contraseña vacía.
6. Abre `http://localhost/PublicArcade_PHP/`.
7. Registra una cuenta desde **Registrarse** e inicia sesión.

No se incluye una cuenta administrativa con contraseña fija. Cada integrante debe registrar su propia cuenta desde el formulario.

## 4. Configuración para hosting

El hosting debe soportar PHP 8.1+, MySQL/MariaDB, MySQLi, Fileinfo y almacenamiento de archivos. Configura las constantes de conexión en `includes/config.php` con los datos proporcionados por el proveedor o define las variables de entorno `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASS`.

En hostings compartidos que no permiten variables de entorno, edita `includes/config.php` directamente en el servidor y no subas ese archivo con credenciales reales a un repositorio público. Si el proveedor exige un nombre de base de datos con prefijo, usa exactamente el nombre asignado en su panel.

Después de subir los archivos:

1. Crea la base de datos y el usuario desde el panel del hosting.
2. Importa `database.sql` en esa base de datos. Si el hosting no permite `CREATE DATABASE` o `USE`, elimina esas dos instrucciones y ejecuta el resto del esquema dentro de la base ya creada.
3. Configura `includes/config.php` con host, nombre, usuario y contraseña del hosting.
4. Comprueba permisos de escritura en `uploads/portadas/`.
5. Abre la URL pública y prueba registro, login, CRUD, búsqueda, carga de portadas y logout.
6. Comprueba que los datos sigan disponibles después de cerrar sesión y volver a entrar.

**Importante:** no se debe considerar publicado hasta que el equipo compruebe la URL real desde otro navegador o dispositivo.

## 5. Estructura

```text
PublicArcade_PHP/
├── index.php                 # Inicio y juegos recientes
├── explorar.php              # Catálogo, búsqueda y filtro
├── juego.php                 # Detalle de una publicación
├── publicar.php              # CREATE
├── editar.php                # UPDATE
├── eliminar.php              # DELETE (POST + CSRF)
├── mis_juegos.php            # READ de publicaciones propias
├── registro.php              # Alta de usuarios
├── login.php                 # Autenticación
├── logout.php                # Cierre de sesión (POST)
├── acerca.php
├── database.sql              # Esquema relacional
├── includes/
│   ├── config.php            # Configuración y parámetros de sesión
│   ├── conexion.php          # Conexión MySQLi
│   ├── funciones.php         # Sesión, CSRF, validaciones y utilidades
│   ├── header.php
│   └── footer.php
├── css/estilos.css
├── js/app.js
└── uploads/portadas/         # Imágenes de los videojuegos
```

## 6. Modelo de datos

- `usuarios`: almacena identificador, nombre, correo único, hash de contraseña y fecha de registro.
- `juegos`: almacena propietario, título, descripción, categoría, URL opcional, nombre de portada y fecha de publicación.
- Relación: `usuarios.id` → `juegos.usuario_id` (uno a muchos). La eliminación de una cuenta elimina sus publicaciones mediante `ON DELETE CASCADE`.

## 7. Seguridad implementada

- `password_hash()` y `password_verify()` para contraseñas.
- `session_regenerate_id(true)` al autenticar y al registrar.
- Cookie de sesión HttpOnly y SameSite=Lax; Secure cuando la conexión detectada usa HTTPS.
- Expiración por 30 minutos de inactividad.
- Token CSRF en operaciones POST.
- Consultas preparadas MySQLi.
- `htmlspecialchars()` al presentar datos del usuario.
- Autorización por propietario en edición y eliminación.
- Validación de imágenes y bloqueo de ejecución de scripts en `uploads/portadas/`.

## 8. Pruebas funcionales

| ID | Prueba | Resultado esperado |
|---|---|---|
| T01 | Registrar cuenta válida | La cuenta queda almacenada y se inicia sesión. |
| T02 | Registrar correo repetido | El sistema rechaza el registro duplicado. |
| T03 | Iniciar sesión con contraseña incorrecta | Se rechaza el acceso. |
| T04 | Abrir Publicar sin iniciar sesión | Se redirige al login. |
| T05 | Publicar videojuego con datos válidos | Aparece en el catálogo y en Mis juegos. |
| T06 | Buscar por título y filtrar categoría | Se muestran coincidencias. |
| T07 | Editar una publicación propia | Los cambios quedan guardados. |
| T08 | Intentar editar/eliminar publicación ajena | El servidor niega la operación. |
| T09 | Eliminar publicación propia | Se elimina del catálogo. |
| T10 | Enviar formulario sin token CSRF | El servidor rechaza la solicitud. |
| T11 | Cargar archivo no permitido o mayor a 5 MB | Se rechaza la portada. |
| T12 | Cerrar sesión e intentar abrir Mis juegos | Se solicita iniciar sesión. |

Ejecuta las pruebas manualmente desde el navegador. No marques una prueba como aprobada hasta comprobarla.

## 9. Entrega ADA 7

La actividad solicita tres enlaces: sitio publicado, repositorio GitHub actualizado y video demostrativo de 3 a 5 minutos. El video debe presentar al equipo, mostrar el sitio funcionando, explicar el hosting, ubicar los scripts del servidor, describir el CRUD y el manejo de sesiones.

Completar al final:

- Sitio publicado: **[agregar URL pública comprobada]**
- Repositorio GitHub: **[agregar URL del repositorio actualizado]**
- Video: **[agregar enlace con permisos de visualización]**

También se debe realizar al menos un comentario constructivo por integrante en los sitios de otros equipos. La lista de verificación de la actividad menciona dos comentarios; para evitar incumplimientos, se recomienda realizar dos.

## 10. Publicación en GitHub

Antes de subir, revisa `git status`, confirma que no haya credenciales reales y comprueba que `includes/config.php` contenga solo valores locales o variables de entorno. Después:

```bash
git add .
git commit -m "Finalizar PublicArcade para ADA 7"
git push origin ADA-6-Gestión-de-datos-remotos
```

Usa la rama que realmente tenga configurada el equipo. Si el repositorio ya utiliza otra rama de trabajo, no cambies de rama sin revisar primero los cambios locales.
