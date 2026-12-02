
# Sistema de Reservación de Asesorías Académicas

Sistema web desarrollado para gestionar y facilitar el proceso de reservación de asesorías académicas. Permite a los alumnos consultar las asesorías disponibles y reservar un espacio, mientras que los asesores y administradores pueden gestionar las actividades relacionadas con el servicio.

## Descripción del proyecto

El Sistema de Reservación de Asesorías Académicas busca organizar y simplificar la administración de asesorías mediante una plataforma web.

El sistema cuenta con diferentes tipos de usuario y funcionalidades de acuerdo con sus permisos, permitiendo administrar materias, horarios, aulas, modalidades, asesores, asesorías y reservaciones.

## Objetivo general

Desarrollar un sistema web que permita gestionar las asesorías académicas y facilitar el proceso de reservación, consulta y administración de espacios disponibles para los alumnos.

## Tecnologías utilizadas

| Tecnología | Uso |
|---|---|
| PHP | Desarrollo de la lógica del sistema |
| MySQL | Gestión de la base de datos |
| MySQLi | Conexión y consultas a la base de datos |
| HTML5 | Estructura de las páginas |
| CSS3 | Estilos y presentación |
| Bootstrap 5.3.3 | Diseño de interfaces responsivas |
| JavaScript | Interactividad en la interfaz |
| XAMPP | Entorno de desarrollo local |
| phpMyAdmin | Administración de la base de datos |
| Git y GitHub | Control de versiones |

## Tipos de usuario

### Alumno

- Consultar asesorías disponibles.
- Filtrar asesorías por carrera, materia, modalidad y fecha.
- Consultar los detalles de una asesoría.
- Reservar un espacio disponible.
- Consultar sus reservaciones.
- Revisar el estado de sus reservaciones.
- Cancelar reservaciones de acuerdo con las condiciones del sistema.

### Asesor

- Consultar sus asesorías programadas.
- Visualizar estadísticas de sus asesorías.
- Consultar los alumnos inscritos.
- Crear nuevas asesorías.
- Editar asesorías propias.
- Cancelar asesorías que no tengan reservaciones registradas.

### Administrador

- Consultar estadísticas generales del sistema.
- Gestionar asesorías.
- Gestionar asesores.
- Gestionar materias.
- Gestionar horarios.
- Gestionar aulas.
- Gestionar modalidades.
- Consultar y administrar reservaciones.

## Módulos principales

- Autenticación y control de acceso.
- Registro de alumnos.
- Gestión de usuarios por roles.
- Consulta y filtrado de asesorías.
- Reservación de asesorías.
- Administración de reservaciones.
- Gestión de asesores.
- Gestión de materias, horarios, aulas y modalidades.
- Panel de administración.
- Panel del asesor.

## Requisitos de instalación

Para ejecutar el proyecto localmente se requiere:

- Windows, Linux o macOS.
- XAMPP o un entorno equivalente.
- PHP.
- MySQL o MariaDB.
- Navegador web moderno.
- Git (opcional, para control de versiones).

## Instalación y configuración

### 1. Clonar el repositorio

```bash
git clone https://github.com/arianaarciniegaadj-sys/sistema-reservacion-asesorias.git
```

### 2. Ubicar el proyecto

Colocar la carpeta del proyecto dentro del directorio `htdocs` de XAMPP.

```text
C:\xampp\htdocs\reservas_asesorias
```

### 3. Iniciar los servicios

Abrir XAMPP y activar:

- Apache
- MySQL

### 4. Crear la base de datos

1. Abrir phpMyAdmin.
2. Crear una base de datos llamada `reservas_asesorias`.
3. Importar el archivo SQL de estructura y datos iniciales del proyecto.

**Nota:** El archivo SQL debe proporcionarse por separado y no debe contener información personal ni credenciales reales.

### 5. Configurar la conexión

Revisar el archivo `conexion.php` y configurar los datos correspondientes al entorno local:

- Servidor de base de datos.
- Usuario.
- Contraseña.
- Nombre de la base de datos.

### 6. Ejecutar el sistema

Abrir el navegador y acceder a:

```text
http://localhost/reservas_asesorias/
```

## Seguridad

El sistema contempla mecanismos como:

- Autenticación de usuarios.
- Control de acceso según el rol.
- Uso de contraseñas con hash.
- Consultas preparadas mediante MySQLi.
- Validación de formularios.
- Protección CSRF en operaciones sensibles.
- Validación de disponibilidad y cupos durante las reservaciones.

## Estado del proyecto

**En desarrollo académico.**

El sistema cuenta con módulos para alumnos, asesores y administradores, enfocados en la gestión de asesorías y reservaciones.

## Autoría

Proyecto académico desarrollado como parte de la formación en Tecnologías de la Información e Innovación Digital.

---

**Sistema de Reservación de Asesorías Académicas**
