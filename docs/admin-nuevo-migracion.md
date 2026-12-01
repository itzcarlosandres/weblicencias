# Migración del panel administrativo

Filament es ahora el panel de administración en `/admin`. Los enlaces GET guardados bajo `/admin-nuevo` redirigen a la ruta equivalente. La interfaz anterior ya no tiene rutas públicas; sus archivos y controladores se conservan para evitar perder trabajo y mantener la lógica compartida. No se han aplicado migraciones destructivas ni se han sustituido los datos locales.

## Estado

| Área | Estado y comprobación disponible |
| --- | --- |
| Escritorio | Métricas, ingresos, pedidos recientes y productos más vendidos; carga probada. |
| Productos | CRUD, promociones, IA e importación; se probaron alta, edición, aviso por precio, importación e IA simulada. |
| Categorías, marcas, insignias, cupones | Pantallas nativas; pruebas de creación y edición representativas. |
| Atributos y lista negra | Pantallas nativas; pruebas de incorporación y caché. |
| Licencias | Importación, asignación, exportación y eliminación de disponibles; comprobadas con correo simulado. |
| Pedidos | Detalle, estado, artículo y recordatorio; comprobaciones con servicios y correo simulados. |
| Usuarios | Detalle y ajustes de puntos y monedero; comprobaciones con datos temporales. |
| Referidos, reseñas y tickets | Pantallas nativas; consultas y moderación o respuestas comprobadas en pruebas representativas. |
| Blog y marketing | Pantallas nativas; creación y publicación del blog y envío a destinatario seleccionado probados sin correo real. |
| Configuración | Pantalla nativa, protección de credenciales vacías, correo simulado, vistas previas ficticias y editores visuales de preguntas frecuentes y ayuda. |

## Pendiente antes de declarar equivalencia completa

- Comparar y probar exhaustivamente cada campo y flujo de configuración. Verificar cargas y sustitución de logo y favicon y la actualización de la tasa COP.
- Completar pruebas de eliminación, validaciones, filtros, errores, imágenes e IA para todos los módulos; ampliar la verificación de pedidos, licencias, pagos, notificaciones y estados de carrera con servicios simulados.
- Revisar todas las pantallas y diálogos en móvil y con teclado, incluidos estados de error, carga y recuperación. La revisión visual realizada cubre el escritorio, configuración y un formulario de producto; no constituye una auditoría completa de accesibilidad.
- Verificar en el entorno definitivo que PHP carga `intl` también después de reiniciar el servidor.

Las pruebas de integración usan SQLite en memoria y simulan los correos e IA; no equivalen a una prueba de pasarelas, correo o IA reales.
