# Gas JR – Página web + Panel del personal

## Qué hay aquí
```
public_html/            ← esto va en GitHub y en public_html de Hostinger
├─ index.php            ← la página (toma precios, horarios y links del panel)
├─ admin/               ← Área del personal (panel)  →  tudominio.cl/admin
├─ api/pedido.php       ← guarda los pedidos del asistente
├─ inc/                 ← código del sistema (bloqueado para visitas)
└─ .htaccess
```
La configuración **NO** se guarda en public_html. El panel crea sola una carpeta hermana:
```
/home/uXXXX/domains/tudominio.cl/
├─ public_html/         ← se puede borrar o re-deployar sin perder nada
└─ gasjr-data/          ← config.php, usuarios.php, pedidos.json, respaldos/, actividad.log
```
Así un deploy desde GitHub nunca borra precios, usuarios ni pedidos.

## Crear el administrador (una sola vez)
En este repositorio **no hay usuarios ni contraseñas**. El administrador se crea en Hostinger con `instalar.php`, que **no se sube a GitHub**:
1. Sube `instalar.php` a `public_html` con el Administrador de archivos de Hostinger.
2. Abre `tudominio.cl/instalar.php`, revisa que todo esté en verde y crea tu usuario y contraseña.
3. El instalador se borra solo. Si ya existe un administrador, no hace nada.

El usuario queda guardado (cifrado) en `gasjr-data/usuarios.php`, fuera de public_html y fuera de GitHub.
Para agregar más personas o cambiar contraseñas usa *Usuarios* dentro del panel.

## Qué se puede editar en el panel
- **Pedidos**: los que hacen los clientes con el asistente. Estados (nuevo, confirmado, en camino, entregado, cancelado), notas internas, búsqueda y descarga a Excel (CSV).
- **Precios**: domicilio y local de 5, 11, 15 y 45 kg (vacío = “Consultar”), cilindro destacado y nota.
- **Contacto**: teléfono, WhatsApp y fono de emergencia.
- **Locales y horario**: dirección y comuna (mapa y “Cómo llegar”), horarios, segundo local (o “Próximamente”).
- **Reparto**: textos y comunas del asistente.
- **Medios de pago** y **datos de transferencia** (se muestran al cliente si elige Transferencia).
- **Redes sociales**: Facebook, Instagram, TikTok (solo aparecen las que tengan link).
- **Aviso** en la parte superior (feriados, promociones) en azul, verde o rojo.
- **Google (SEO)**: título y descripción.
- **Usuarios**: crear/eliminar usuarios (Administrador o Personal) y cambiar contraseña.
- **Respaldos**: cada cambio guarda una copia; se puede restaurar. Registro de actividad.

## Subir a Hostinger
1. Sube el contenido de esta carpeta a GitHub (o directo a `public_html`).
2. Hostinger → Avanzado → Git → repositorio, rama `main`, carpeta vacía (public_html) → Deploy.
3. **Borra el `index.html` antiguo** de public_html si existe.
4. Sube `instalar.php` y crea el administrador (ver arriba).
5. Entra a `tudominio.cl/admin`. Si aparece “Falta la carpeta de datos”, crea `gasjr-data` junto a public_html (no adentro) con permisos 755.

Requisitos: PHP 8.1 o superior (Hostinger trae 8.x por defecto).

## Seguridad incluida
Sin credenciales en el código, contraseñas cifradas (bcrypt), bloqueo de 15 min tras 5 intentos fallidos, protección CSRF, sesión que expira tras 2 h sin uso, límite de pedidos por dispositivo, datos fuera de la carpeta pública y `inc/` bloqueado.
