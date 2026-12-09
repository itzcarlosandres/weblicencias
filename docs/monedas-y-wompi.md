# TRM y Wompi

La TRM USD/COP se consulta en Datos Abiertos Colombia, con datos publicados por la Superintendencia Financiera. Para mantenerla actualizada, el programador de Laravel debe ejecutarse continuamente: en desarrollo, `php artisan schedule:work`; en producción, ejecutar `php artisan schedule:run` cada minuto mediante el programador del sistema. La tarea existente consulta la tasa cada seis horas. La actualización manual está en Configuración.

La consulta requiere que PHP confíe en las autoridades certificadoras HTTPS del sistema. No deshabilites la verificación TLS para corregir errores de certificados. Si no se puede consultar la fuente, se conserva la última tasa disponible y se señala en configuración; si no existe ninguna tasa, la tienda muestra USD. Wompi requiere una TRM oficial vigente para iniciar el pago.

En Windows, las consultas de TRM y país pueden usar el almacén de certificados de Git cuando está instalado en su ubicación habitual. Para otra instalación se puede configurar `TRM_CA_BUNDLE` con la ruta a un paquete de certificados confiable; esta opción no sustituye la configuración TLS de las pasarelas de pago.

Al iniciar una sesión de navegación, se consulta ipapi.co con la dirección IP pública para sugerir COP en Colombia, MXN en México, EUR en países compatibles y USD en otros países identificados. La elección manual se conserva en la sesión. Una IP local o un fallo de consulta usa COP como preferencia inicial; si no hay tasa COP disponible, se muestra USD. Las solicitudes sin sesión pueden compartir la IP con el proveedor de geolocalización; revisar la política de privacidad antes de publicar.

Configura por separado las claves pública y privada, el secreto de eventos y el secreto de integridad de Wompi. Las claves deben corresponder al mismo ambiente configurado. Los pagos históricos sin importe fijado no se confirman automáticamente mediante esta integración y requieren revisión. Antes de habilitar producción, prueba la creación y confirmación de pagos en sandbox con las credenciales y el webhook configurados para ese ambiente.
