# Gas JR – Página web + Panel del personal

## Qué hay aquí
```
public_html/            ← esto va en GitHub y en public_html de Hostinger
├─ index.php            ← la página (toma precios, horarios y links del panel)
├─ admin/               ← Área del personal (panel)  →  tudominio.cl/admin
├─ api/pedido.php       ← guarda los pedidos del asistente
├─ foto.php             ← muestra las fotos subidas desde el panel
├─ privacidad.php       ← política de privacidad (datos tomados del panel)
├─ img/                 ← imágenes por defecto de los cilindros (WebP livianas)
├─ inc/                 ← código del sistema (bloqueado para visitas)
└─ .htaccess
```
La configuración **NO** se guarda en public_html. El panel crea sola una carpeta hermana:
```
/home/uXXXX/domains/tudominio.cl/
├─ public_html/         ← se puede borrar o re-deployar sin perder nada
└─ gasjr-data/          ← config.php, usuarios.php, pedidos.json, fotos/, respaldos/, actividad.log
```
Así un deploy desde GitHub nunca borra precios, usuarios ni pedidos.

## Crear el administrador (una sola vez)
En este repositorio **no hay usuarios ni contraseñas**. El administrador se crea en Hostinger con `instalar.php`, que **no se sube a GitHub**:
1. Sube `instalar.php` a `public_html` con el Administrador de archivos de Hostinger.
2. Abre `tudominio.cl/instalar.php`, revisa que todo esté en verde y crea tu usuario y contraseña.
3. El instalador se borra solo. Si ya existe un administrador, no hace nada.

El usuario queda guardado (cifrado) en `gasjr-data/usuarios.php`, fuera de public_html y fuera de GitHub.
Para agregar más personas o cambiar contraseñas usa *Usuarios* dentro del panel.

## Qué se puede hacer en el panel
- **Resumen** y **Pedidos**: pedidos del asistente, estados, notas, búsqueda y descarga a Excel (CSV).
- **Reportes**: venta estimada, pedidos, cilindros y ticket promedio por periodo (7 días, 30 días, mes, mes pasado, año); gráficos por día, cilindros vendidos, comunas, medios de pago, domicilio/local y horas con más pedidos.
- **Precios**: domicilio y local de 5, 11, 15 y 45 kg, cilindro destacado e interruptor de descuentos.
- **Contacto**: teléfono, WhatsApp y fono de emergencia.
- **Locales y horario**: dirección, horarios y **feriados**. Con el horario escrito como “9:00 a 19:30” la página muestra sola “Abierto ahora” o “Cerrado · abrimos mañana a las 9:00” y el asistente avisa si piden fuera de horario.
- **Fotos**: subir fotos propias de los cilindros y de la fachada de los locales. Se achican y convierten solas a WebP y se guardan en `gasjr-data/fotos`.
- **Reparto**, **Medios de pago** (con datos de transferencia), **Redes sociales**, **Aviso**, **Google (SEO)** y plazo de borrado de pedidos (3, 6, 12 o 24 meses).
- **Usuarios** y **Respaldos** (restaurar configuración y registro de actividad).

## En la página
- **Repetir mi último pedido**: el asistente recuerda el último pedido en el teléfono del cliente y lo repite con un toque (con los precios del día).
- **Política de privacidad** en `privacidad.php`, enlazada en el pie de página y en el asistente.
- Página liviana (~80 KB) con imágenes WebP aparte, compresión y caché en `.htaccess`.

## Subir a Hostinger
1. Sube el contenido de esta carpeta a GitHub (o directo a `public_html`).
2. Hostinger → Avanzado → Git → repositorio, rama `main`, carpeta vacía (public_html) → Deploy.
3. **Borra el `index.html` antiguo** de public_html si existe.
4. Sube `instalar.php` y crea el administrador (ver arriba).
5. Entra a `tudominio.cl/admin`. Si aparece “Falta la carpeta de datos”, crea `gasjr-data` junto a public_html (no adentro) con permisos 755.

Requisitos: PHP 8.1 o superior (Hostinger trae 8.x por defecto).

## Seguridad incluida
Sin credenciales en el código, contraseñas cifradas (bcrypt), bloqueo de 15 min tras 5 intentos fallidos, protección CSRF, sesión que expira tras 2 h sin uso, límite de pedidos por dispositivo, datos fuera de la carpeta pública y `inc/` bloqueado.
