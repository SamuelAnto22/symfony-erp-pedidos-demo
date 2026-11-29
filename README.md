# Mini-ERP de Gestión de Pedidos y Facturación (Symfony)

Prototipo funcional de back-office ERP desarrollado en **PHP 8 + Symfony** para gestionar pedidos procedentes de múltiples canales (web propia y marketplaces), automatizar procesos de facturación por lotes y exponer endpoints REST para integraciones externas.

## Arquitectura y funcionalidades

* **Modelado de datos (Doctrine ORM + Migraciones):** Entidades `Cliente` y `Pedido` con relación `ManyToOne` / `OneToMany` y migraciones versionadas. Compatible con MySQL/MariaDB y SQLite.
* **Lógica de negocio desacoplada (`PedidoManager`):** Servicio con inyección de dependencias (*autowiring*) encargado de la creación de pedidos y el cambio masivo de estados mediante transacciones (`persist` / `flush`).
* **Automatización nocturna (`app:facturar-pendientes`):** Comando de consola de Symfony preparado para ejecutarse mediante **CRON** en servidor Linux y facturar todos los pedidos pendientes.
* **API REST JSON:**
  * `GET /api/pedidos` — Listado de pedidos en JSON (consumible por apps móviles externas o sistemas de almacén).
  * `POST /api/pedidos` — Recepción e importación de pedidos externos (simulando webhooks de marketplaces).
* **Panel interno (Twig + JavaScript `fetch`):** Interfaz web para gestión operativa y ejecución de facturación mediante peticiones AJAX sin recargar la página.

## Instalación y ejecución local

```bash
# 1. Instalar dependencias
composer install

# 2. Crear base de datos y ejecutar migraciones
php bin/console doctrine:migrations:migrate

# 3. Arrancar servidor de desarrollo
php -S 127.0.0.1:8000 -t public
