# Acuario Booking — Plugin WordPress

Sistema de reservas para acuario con soporte de bloques horarios consecutivos para grupos grandes.

---

## Instalación

1. Copia la carpeta `acuario-booking/` dentro de `wp-content/plugins/`
2. Ve al panel de WordPress → **Plugins → Plugins instalados**
3. Activa **Acuario Booking**
4. El plugin crea automáticamente las tablas en la base de datos al activarse

---

## Uso del shortcode

En cualquier página o entrada de WordPress, inserta:

```
[acuario_booking]
```

Esto renderizará el formulario público de reservas en 4 pasos.

---

## Configuración del horario

Si necesitas cambiar los horarios o días de operación, edita las constantes en:

`includes/class-availability.php`

```php
const MAX_PER_BLOCK  = 100;   // Personas máximas por bloque
const BLOCK_DURATION = 60;    // Duración en minutos de cada bloque
const OPEN_HOUR      = 9;     // Hora de apertura (9 = 9:00 AM)
const CLOSE_HOUR     = 17;    // Hora de cierre (17 = 5:00 PM)
const OPEN_DAYS      = [1,2,3,4,5]; // 1=Lunes ... 7=Domingo
```

---

## Lógica de grupos grandes

- Si el grupo tiene **≤ 100 personas** → ocupa 1 bloque
- Si tiene **101–200** → ocupa 2 bloques consecutivos automáticamente
- Si tiene **201–300** → ocupa 3 bloques, y así sucesivamente
- Si no hay bloques consecutivos disponibles desde la hora elegida, el sistema **rechaza la reserva** y sugiere fechas alternativas

---

## Panel de administración

Ve a **WordPress Admin → Acuario Booking** para:
- Ver todas las reservas con filtros por estado, fecha y búsqueda
- Ver el detalle de cada reserva con sus bloques asignados
- Cancelar reservas con un clic

---

## Emails automáticos

Al confirmar una reserva se envían dos emails:
- **Al cliente**: confirmación con referencia, fecha, horarios y personas por bloque
- **Al admin del sitio**: notificación completa con datos de contacto

Los emails usan `wp_mail()` por lo que respetan el servidor SMTP configurado en WordPress.

---

## Tablas en la base de datos

| Tabla | Descripción |
|-------|-------------|
| `wp_acuario_bookings` | Reservas principales |
| `wp_acuario_blocks`   | Bloques horarios de cada reserva |

---

## Archivos del plugin

```
acuario-booking/
├── acuario-booking.php          ← Archivo principal
├── uninstall.php                ← Limpieza al eliminar
├── includes/
│   ├── class-database.php       ← Creación de tablas
│   ├── class-booking.php        ← CRUD de reservas
│   ├── class-availability.php   ← Lógica de disponibilidad y bloques
│   └── class-mailer.php         ← Envío de emails
├── admin/
│   ├── class-admin.php          ← Panel de administración
│   └── admin.css
├── public/
│   ├── class-public.php         ← Shortcode y endpoints AJAX
│   ├── css/public.css
│   └── js/public.js
└── templates/
    └── booking-form.php         ← HTML del formulario
```
