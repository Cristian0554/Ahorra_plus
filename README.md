# Ahorra+

Aplicación local de finanzas personales. Permite registrar ingresos y gastos, apartar dinero para una meta y consultar su avance. La entrega usa PHP, JavaScript y MySQL.

## Ejecutar en local

1. Inicia MySQL 8. Crea una base vacía llamada `ahorra_plus` e importa `database/esquema.sql`. El script contiene la estructura y categorías de ejemplo. No incluye cuentas de usuario.
2. Revisa `config/conexion.local.php` y completa los datos de tu instancia de MySQL si son distintos a los valores de la copia de entrega.
3. Desde la raíz del repositorio, ejecuta `php -S 127.0.0.1:8080` con PHP y la extensión `pdo_mysql` disponibles. Con AppServ también puedes usar Apache para servir esta carpeta.
4. Abre `http://127.0.0.1:8080/` y registra una cuenta para la demostración.

Para mostrar las gráficas y los iconos, el navegador carga Chart.js y Lucide desde sus CDN.

## Historias y comprobaciones

| Historia | Módulo | Criterio de aceptación |
| --- | --- | --- |
| HU-01 | Acceso | Crear una cuenta, iniciar sesión y verificar que el área privada vuelve a pedir acceso al cerrar sesión. |
| HU-02 | Dashboard | Consultar el saldo, el ahorro y los movimientos recientes. Mantener al menos una serie visible. |
| HU-03 | Movimientos | Registrar un ingreso o gasto con fecha anterior, editarlo y comprobar el ajuste de saldo. Un importe escrito como 1000000 se muestra como 1.000.000. |
| HU-04 | Mis Metas | Crear una meta, aportar, consultar avance y monto faltante, y retirar al saldo disponible. |
| HU-05 | Estadísticas | Cambiar el período y las series visibles, consultar el progreso y exportar el resumen a CSV. |
| HU-06 | Perfil | Consultar los datos personales y comprobar que los cambios guardados se conservan. |
| HU-07 | Configuración | Cambiar entre tema claro, oscuro y del sistema, y comprobar que la preferencia permanece al recargar. |

## Relación entre diseño y código

La cuenta representa el saldo disponible de un usuario. Los ingresos y gastos se vinculan con su cuenta. El usuario puede crear varias metas, y el historial de ahorro relaciona cada aporte o retiro con su meta y cuenta. El progreso y el faltante se calculan con el monto objetivo y el acumulado. Dashboard y Estadísticas presentan resúmenes de estos datos. Configuración guarda la preferencia de tema en la cuenta del usuario.

Las pantallas PHP presentan cada módulo. Los scripts en `js/` manejan la interacción. El backend sigue este recorrido.

- `api/` recibe las peticiones HTTP, comprueba la sesión y traduce los resultados a respuestas JSON. `login.php` y `registro.php` también son puntos de entrada.
- `backend/servicios/` valida los datos, aplica las reglas de negocio y coordina las transacciones de movimientos y metas.
- `backend/repositorios/` reúne las consultas SQL por módulo. El repositorio de páginas contiene las lecturas que requieren las vistas PHP.
 Las pantallas privadas reutilizan el menú y la validación de sesión de `config/`.

## Lista de chequeo de la entrega

- [x] Las historias de usuario están implementadas según la revisión del responsable del proyecto.
- [x] El estado refleja el diagrama de clases según la revisión del responsable del proyecto.
- [x] La interfaz sigue el prototipo según la revisión del responsable del proyecto.
- [x] Los módulos tienen encabezados con su finalidad e historia de usuario. Las funciones JavaScript principales documentadas incluyen JSDoc.
- [ ] Revisión de convenciones de nombres, indentación y estructura en todo el código.
- [ ] Publicación en GitHub. El historial de commits descriptivos ya existe en Git local.
- [ ] Demostración de la copia de entrega con una base recién inicializada. El arranque acordado es PHP y MySQL.

Las pantallas provisionales de Alertas, Soporte y recuperación de contraseña quedan fuera de la demostración.
