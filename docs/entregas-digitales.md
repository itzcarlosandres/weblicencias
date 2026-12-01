# Licencias y cuentas digitales

- Cada producto admite inventario de un solo tipo: licencias o cuentas. Esto evita entregar un tipo diferente al anunciado; usa productos separados cuando sea necesario.
- Las cuentas se importan como CSV sin cabecera: `usuario,contraseña`, una cuenta por línea. Si un campo contiene comas, se escribe entre comillas dobles. Se rechaza el lote completo si alguna fila está incompleta.
- Las credenciales se cifran con `APP_KEY`. El respaldo de la base de datos y el respaldo seguro de esa clave deben conservarse por separado; cambiar o perder la clave impide descifrar las cuentas existentes.
- El correo de entrega de cuentas no incluye credenciales; el comprador debe autenticarse y revelarlas en «Mis licencias». La exportación tampoco las incluye.
- Una línea histórica con cantidad superior a uno y un único enlace antiguo aparece marcada para revisión. No se agregan entregas automáticamente a esa línea, para evitar duplicarlas.
- Por seguridad, no se pueden borrar pedidos ni retirar líneas con entregas digitales del nuevo sistema sin revisión manual; una cuenta ya entregada no debe devolverse automáticamente al inventario.
