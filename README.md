# Red Social de Julián

Una pequeña red social desarrollada en PHP y MySQL para gestionar usuarios y amistades.

## Características

- **Sistema de autenticación** con roles de administrador y usuario
- **Login flexible** que acepta nombre o email + contraseña
- **Panel de administración** completo para gestionar usuarios y amistades
- **Vista de usuario** (Wall) para ver amigos
- **Gestión de avatares** con 3 opciones diferentes
- **Sistema de amistades** bidireccional
- **Sistema de eventos** para crear fiestas y invitar amigos
- **Interfaz moderna** con Bootstrap 5

## Requisitos

- PHP 7.4 o superior
- MySQL 5.7 o superior
- Servidor web (Apache/Nginx) o XAMPP

## Instalación

1. **Clona o descarga** el proyecto en tu servidor web
2. **Crea la base de datos** manualmente:
   - Crea una nueva base de datos con nombre: `redsocial`
   - Importa el archivo `config/database.sql`
3. **Configura la conexión** editando `config/database.php` si es necesario:
   - Host: `localhost`
   - Base de datos: `redsocial`
   - Usuario: `root`
   - Contraseña: (vacía por defecto en XAMPP)

4. **Accede** a `http://localhost/redsocial/login.php`

## Credenciales por defecto

### Administrador
- **Usuario o Email:** julian@admin.com / Julian
- **Contraseña:** 12345678

### Usuario de ejemplo
- **Usuario o Email:** karla@email.com / Karla
- **Contraseña:** 12345678

### Todos los usuarios disponibles
- **Julian** (Admin): julian@admin.com o Julian / 12345678
- **Karla**: karla@email.com o Karla / 12345678
- **Carlos**: carlos@email.com o Carlos / 12345678
- **Ana**: ana@email.com o Ana / 12345678
- **Pedro**: pedro@email.com o Pedro / 12345678

### Nota sobre el login
Puedes iniciar sesión usando tu **nombre** o tu **email** + contraseña.

## Estructura del proyecto

```
redsocial/
├── admin/                 # Panel de administración
│   ├── panel.php         # Panel principal
│   ├── crear_usuario.php # Crear usuarios
│   ├── editar_usuario.php # Editar usuarios
│   ├── eliminar_usuario.php # Eliminar usuarios
│   ├── ver_usuario.php   # Ver detalles de usuario
│   ├── crear_amistad.php # Crear amistades
│   └── ver_amistades.php # Ver todas las amistades
├── config/               # Configuración
│   ├── database.php      # Conexión a BD
│   └── database.sql      # Estructura de BD
├── includes/             # Funciones auxiliares
│   └── functions.php     # Funciones comunes
├── img/                  # Imágenes de avatar
│   ├── avatar1.jpg
│   ├── avatar2.jpg
│   └── avatar3.jpg
├── login.php             # Página de login
├── wall.php              # Vista de usuario
├── eventos.php           # Crear eventos
├── mis_eventos.php       # Listar eventos creados
├── eventos_edit.php      # Editar eventos
├── eventos_show.php      # Ver detalles de eventos
└── README.md             # Este archivo
```

## Funcionalidades del Administrador

- **Visualizar** todos los usuarios de la red
- **Crear** nuevos usuarios
- **Editar** información de usuarios existentes
- **Eliminar** usuarios
- **Crear amistades** entre usuarios
- **Ver información detallada** de usuarios y sus amigos
- **Ver estadísticas** de la red social

## Cómo crear amistades

### Opción 1: Desde el Panel Principal
1. Accede al **Panel de Administración** con las credenciales de admin
2. En la sección "Acciones Rápidas" haz clic en **"Crear Amistad"**
3. Selecciona dos usuarios del dropdown
4. Confirma la creación

### Opción 2: Desde la página de amistades
1. Ve a **"Ver Amistades"** en el panel de administración
2. Haz clic en **"Crear Amistad"** en la barra de navegación
3. Completa el formulario con los usuarios

### Opción 3: Acceso directo
- Ve directamente a: `http://localhost/redsocial/admin/crear_amistad.php`

### Notas importantes sobre amistades:
- Las amistades son **bidireccionales** (si A es amigo de B, B es amigo de A)
- No se pueden crear amistades duplicadas
- Un usuario no puede ser amigo de sí mismo
- Al eliminar un usuario, se eliminan automáticamente todas sus amistades

## Cómo buscar y añadir amigos

### Desde el Wall del Usuario:
1. **Buscar usuarios** usando el buscador en la sección "Buscar Usuarios"
2. **Ingresa al menos 3 caracteres** (nombre o email)
3. **Revisa los resultados** que muestran usuarios que NO son tus amigos
4. **Haz clic en "Añadir Amigo"** para crear la amistad
5. **La amistad se crea automáticamente** sin necesidad de confirmación

### Características de la búsqueda:
- **Búsqueda por nombre o email** con coincidencia parcial
- **Mínimo 3 caracteres** requeridos
- **Muestra TODOS los usuarios** que coincidan con la búsqueda
- **Indica el estado de amistad** en cada resultado:
  - ✅ "Ya son amigos" si ya son amigos
  - ➕ "Añadir Amigo" si no son amigos
- **Muestra información completa** del usuario (nombre, edad, email, avatar)
- **Botón directo** para añadir amigo (solo si no son amigos)

## Sistema de Eventos

### Crear un Evento:
1. **Accede a tu Wall** como usuario normal
2. **Haz clic en "Crear Evento"** en la barra de navegación
3. **Completa el formulario:**
   - **Nombre del evento:** Título de tu fiesta/evento
   - **Fecha:** Formato dd/mm/YYYY (ej: 25/12/2024)
   - **Descripción:** Detalles del evento (opcional)
4. **Selecciona amigos** que quieres invitar usando los checkboxes
5. **Haz clic en "Crear Evento"**

### Características del sistema de eventos:
- **Formato de fecha** dd/mm/YYYY con validación automática
- **Lista de amigos** con avatares y checkboxes para selección
- **Validación de campos** obligatorios
- **Mensajes de confirmación** al crear eventos exitosamente
- **Navegación fácil** entre wall y eventos
- **Interfaz intuitiva** con diseño moderno

### Notas sobre eventos:
- Solo puedes invitar a tus **amigos** a eventos
- Si no tienes amigos, verás un mensaje indicándolo
- Los eventos se guardan en la base de datos con fecha MySQL
- Cada evento tiene un **creador** (el usuario que lo creó)
- Las invitaciones se crean automáticamente para los amigos seleccionados

### Gestión de eventos:
- **Ver eventos creados** en el wall (máximo 3 mostrados)
- **Acceso a "Mis eventos"** para ver todos los eventos creados
- **Editar eventos** desde la lista de eventos creados
- **Ver detalles** de eventos a los que estás invitado
- **Indicadores visuales** para eventos pasados vs activos
- **Contador de invitados** en cada evento
- **Información del organizador** en eventos a los que estás invitado

## Funcionalidades del Usuario

- **Ver su perfil** con avatar y información
- **Ver lista de amigos** con avatares
- **Contador de amigos** en tiempo real
- **Buscar usuarios** por nombre o email (mínimo 3 caracteres)
- **Añadir amigos** directamente desde el wall
- **Ver estado de amistad** en los resultados de búsqueda
- **Crear eventos** y fiestas
- **Invitar amigos** a eventos específicos
- **Ver eventos creados** e invitaciones
- **Editar eventos** existentes
- **Ver detalles** de eventos a los que está invitado

## Seguridad

- **Autenticación requerida** para todas las páginas
- **Verificación de roles** para acceso al panel de administración
- **Protección contra SQL injection** usando prepared statements
- **Validación de datos** en formularios
- **Escape de HTML** para prevenir XSS

## Notas importantes

- Todos los usuarios nuevos tienen la contraseña por defecto: **12345678**
- Las amistades son bidireccionales (si A es amigo de B, B es amigo de A)
- Los avatares deben estar en formato JPG y nombrarse exactamente como se especifica
- El administrador no puede eliminarse a sí mismo
- **Email y nombre son únicos** - no se pueden duplicar en la base de datos
- **Validación automática** de duplicados al crear/editar usuarios

## Personalización

Para personalizar la aplicación:

1. **Cambiar colores:** Modifica las variables CSS en los archivos
2. **Agregar más avatares:** Añade más opciones en los formularios
3. **Modificar campos:** Edita la estructura de la base de datos
4. **Cambiar estilos:** Modifica los archivos CSS inline

## Soporte

Si tienes problemas o preguntas, revisa:
1. La configuración de la base de datos
2. Los permisos de archivos
3. Los logs de errores de PHP
4. La conexión a MySQL 