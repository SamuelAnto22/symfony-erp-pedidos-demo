# CLAUDE.md

## Contexto y Arquitectura
Mini-ERP de Gestión de Pedidos y Facturación en **PHP 8.4 + Symfony 8.1** + Doctrine ORM 3.8 + Twig.
- **Entidades:** `Cliente` (1:N) `Pedido` (`src/Entity/`).
- **Lógica de negocio:** `PedidoManager` (`src/Service/`). Controladores delgados (`src/Controller/`).
- **Eventos:** `PedidoSubscriber` (`postPersist` stock, `postUpdate` cuando `estado === 'facturado'`).
- **Consola:** `php bin/console app:facturar-pendientes` (CRON).

## Reglas Estrictas de Desarrollo (Symfony 8.1)
1. **Atributos PHP 8:** Usa siempre `#[Route]`, `#[AsCommand]`, `#[AsEntityListener]`, `#[MapRequestPayload]` y `#[Assert\...]`. Prohibido definir rutas o servicios en YAML salvo configuración de paquetes.
2. **Base de datos:** Todo cambio en entidades requiere `php bin/console make:migration` seguido de `php bin/console doctrine:migrations:migrate`. Nunca uses `doctrine:schema:update`.
3. **Consultas:** Evita problemas N+1 usando métodos dedicados en los repositorios (como `findAllConCliente()`).
4. **Seguridad:** Nunca escribas secretos en `.env` ni expongas claves en Twig/JS. Usa `.env.local`.

## Reglas de Interfaz y Diseño Moderno (UI/UX)
- **Estética:** Diseño limpio tipo SaaS B2B moderno (alto contraste, tipografía clara, jerarquía visual estricta, estados vacíos útiles y feedback inmediato en acciones AJAX). Prohibido usar plantillas genéricas con degradados morados o tablas sin paginación/filtros.
- **Stack Frontend:** Twig + Tailwind CSS (vía AssetMapper o CDN en desarrollo) + Stimulus / JavaScript modular limpio para las llamadas `fetch()` a `/api/pedidos` y `/api/pedidos/facturar`.
- **Verificación obligatoria:** Tras modificar cualquier plantilla Twig o estilo, levanta el servidor local (`php -S 127.0.0.1:8000 -t public`) y comprueba visualmente la interfaz con Playwright antes de dar la tarea por terminada.

## Comandos de Verificación
- Tests: `php bin/phpunit`
- Linters: `php bin/console lint:container && php bin/console lint:twig templates/ && php bin/console lint:yaml config/`