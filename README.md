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

## Primer ingreso (prueba)
- Entra a `tudominio.cl/admin`
- Usuario: `admin` · Contraseña: `gasjr2026`
- **Cámbiala al tiro** en *Usuarios → Cambiar mi contraseña*.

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
4. Entra a `tudominio.cl/admin`. Si aparece “Falta la carpeta de datos”, crea `gasjr-data` junto a public_html (no adentro) con permisos 755.

Requisitos: PHP 8.1 o superior (Hostinger trae 8.x por defecto).

## Seguridad incluida
Contraseñas cifradas (bcrypt), bloqueo de 15 min tras 5 intentos fallidos, protección CSRF, sesión que expira tras 2 h sin uso, límite de pedidos por dispositivo, datos fuera de la carpeta pública y `inc/` bloqueado.
