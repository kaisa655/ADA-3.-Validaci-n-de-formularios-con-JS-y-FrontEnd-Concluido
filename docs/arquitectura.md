# Arquitectura de PublicArcade

## Flujo general

```text
Navegador
   | Solicitud HTTP (GET/POST)
   v
Páginas PHP (control de solicitudes)
   |-- includes/funciones.php: sesión, autorización, CSRF y validaciones
   |-- includes/conexion.php: conexión MySQLi
   v
Consultas preparadas SQL
   v
MySQL/MariaDB
   |
   v
Resultado procesado por PHP
   |
   v
HTML generado y enviado al navegador
```

## Responsabilidades

| Archivo | Responsabilidad |
|---|---|
| `includes/config.php` | Parámetros de conexión y configuración de cookies/sesiones. |
| `includes/conexion.php` | Crear conexión MySQLi y seleccionar UTF-8. |
| `includes/funciones.php` | Sesión, autorización, CSRF, escape HTML, validación de URL y carga de portadas. |
| `registro.php` | Crear cuentas y almacenar hashes de contraseña. |
| `login.php` | Verificar credenciales y regenerar identificador de sesión. |
| `logout.php` | Invalidar sesión mediante POST protegido por CSRF. |
| `publicar.php` | CREATE: validar e insertar un videojuego. |
| `explorar.php` | READ: listar, buscar y filtrar videojuegos. |
| `juego.php` | READ: consultar detalle de una publicación. |
| `editar.php` | UPDATE: modificar una publicación propia. |
| `eliminar.php` | DELETE: eliminar una publicación propia mediante POST. |
| `mis_juegos.php` | Consultar las publicaciones del usuario autenticado. |

## Modelo relacional

```text
USUARIOS (1) -------------------- (N) JUEGOS
 id  PK                              id PK
 nombre                              usuario_id FK -> usuarios.id
 correo UNIQUE                       titulo
 contrasena (hash)                   descripcion
 fecha_registro                      categoria
                                     url_juego
                                     portada
                                     fecha_publicacion
```

## Reglas de autorización

- Solo una sesión autenticada puede publicar o administrar contenido.
- La edición y eliminación siempre filtran por `id` del videojuego y `usuario_id` de la sesión.
- Las acciones que cambian datos usan POST y token CSRF.
- Las portadas se guardan con nombre aleatorio, validación de tipo real y límite de tamaño.
