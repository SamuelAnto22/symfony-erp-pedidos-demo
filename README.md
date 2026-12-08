# Nexus ERP Demo — Enterprise Mini-ERP & B2B E-Commerce Operations

![Symfony](https://img.shields.io/badge/Symfony-8.1-black?style=flat-square&logo=symfony)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php)
![Doctrine](https://img.shields.io/badge/Doctrine-ORM-CC0000?style=flat-square&logo=doctrine)
![TailwindCSS](https://img.shields.io/badge/TailwindCSS-v3-38B2AC?style=flat-square&logo=tailwind-css)

Sistema **Mini-ERP** de gestión operativa integral diseñado para simular el flujo completo de un e-commerce de muebles multicanal (Web propia, Amazon, Miravia, PC Componentes), desarrollado bajo estrictos estándares de arquitectura moderna (PHP 8.4, Symfony 8.1, Doctrine ORM 3.8, Twig y Tailwind CSS con estética B2B SaaS estilo Linear/Stripe).

---

## 🚀 Funcionalidades Avanzadas (Bloque V3 Completo)
- **Control de Acceso (RBAC)**: Roles diferenciados (`ROLE_ADMIN`, `ROLE_ALMACEN`, `ROLE_POSTVENTA`) con conmutador rápido de perfil en la barra superior.
- **Modo Oscuro (Dark Mode)**: Soporte completo para modo claro y oscuro con persistencia y diseño refinado estilo Linear.
- **Búsqueda en Vivo (Live Search)**: Búsqueda instantánea con *debounce* de 300ms en la barra de navegación principal.
- **Fichas de Detalle Operativas**: Vistas dedicadas de alta profundidad para Pedidos, Productos y Clientes con métricas e historiales.
- **Borrado Seguro (*Soft Delete*)**: Archivado contable automático para preservar la integridad financiera en clientes y productos con operaciones asociadas (exclusivo para `ROLE_ADMIN`).
- **Gestión de Imágenes de Producto**: Asignación y visualización de miniaturas de muebles mediante `imagenUrl`.
- **Conmutador de Vista (Lista / Kanban)**: Alternancia fluida entre tabla convencional y tablero Kanban interactivo en Pedidos e Incidencias.
- **Simulador de Compra Web / Marketplace en Vivo**: Botón en el Dashboard para inyectar compras aleatorias en tiempo real vía webhook a `/api/webhooks/marketplace`.

El proyecto sigue una arquitectura desacoplada y modular orientada al rendimiento y mantenibilidad:

```
miroytengo-erp-demo/
├── src/
│   ├── Command/           # Comandos CLI (Seed demo, Cron facturación)
│   ├── Controller/        # Controladores delgados (Pedidos, Productos, Clientes, Incidencias, Webhooks)
│   ├── Entity/            # Entidades Doctrine ORM (Cliente, Pedido, LineaPedido, Factura, Incidencia, Notificacion, Producto)
│   ├── Repository/        # Repositorios optimizados (Evitando problemas N+1 mediante JOIN FETCH y QueryBuilder)
│   ├── Service/           # Lógica de negocio transaccional (PedidoManager, NotificacionService)
│   └── EventSubscriber/   # Listeners de eventos de ciclo de vida del pedido
├── templates/             # Plantillas Twig con diseño responsive B2B SaaS (Linear/Stripe UI)
├── migrations/            # Migraciones versionadas de Doctrine
└── tests/                 # Suite de pruebas automatizadas PHPUnit
```

---

##  Módulos Principales y Flujo Operativo

### 1. Catálogo y Control de Stock (`/productos`)
- **Gestión Asíncrona (AJAX)**: Modales interactivos para crear y editar productos sin recargar la página.
- **Control de Inventario**: Gestión de SKU, nombre del mueble, precio unitario, stock actual y umbrales de stock mínimo con alertas visuales de stock crítico.
- **Ajustes Rápidos**: Botones de modificación rápida de stock (`-1`, `+10`).

### 2. Directorio de Clientes B2B (`/clientes`)
- **Ficha Comercial**: Nombre comercial / Razón social, correo electrónico, teléfono de contacto y NIF/CIF fiscal.
- **Modales CRUD AJAX**: Alta y edición instantánea mediante `fetch()`.
- **Métricas Asociadas**: Volumen de pedidos y facturación acumulada por cuenta comercial.

### 3. Gestión de Pedidos Multicanal (`/pedidos`)
- **Canales Soportados**: Web propia (`web`), Amazon (`amazon`), Miravia (`miravia`) y PC Componentes (`pccomponentes`).
- **Webhook de Marketplaces (`/api/webhooks/marketplace`)**: Recepción automática de pedidos externos con validación de disponibilidad y descuento de stock transaccional en Doctrine.
- **Logística y Transportistas**: Asignación de transportista (`SEUR`, `DHL`, `XPO Muebles`, `Envialia`) y código de seguimiento (tracking).
- **Ciclo Operativo**: Avance de estados (*Pendiente → Preparando → Enviado → Entregado → Facturado*).
- **Facturación Masiva**: Generación automática de facturas oficiales con desglose de Base Imponible e IVA (21%).

### 4. Notificaciones Automáticas (`NotificacionService`)
- **Avisos de Envio**: Al pasar un pedido a `Enviado`, se registran automáticamente notificaciones simuladas de **WhatsApp** y **Email** con el enlace de tracking del transportista.
- **Reseñas Trustpilot**: Al completarse la entrega o facturarse el pedido, se dispara la invitación simulada de reseña en **Trustpilot**.

### 5. Postventa, Incidencias y Devoluciones (`/incidencias`)
- **Tipología de Incidencias**: Rotura de transporte, pieza faltante, devolución de cliente y reembolso económico.
- **Gestión de Resolución**: Cambio de estados (*Abierta → En gestión → Resuelta*) con **reposición automática de stock** en almacén al resolver devoluciones o roturas.

---

##  Estética y Diseño B2B SaaS (Linear / Stripe Style)
- **Tipografía Jerárquica**: *Space Grotesk* para títulos y display, *Inter* para cuerpo de texto y *JetBrains Mono* para datos tabulares, referencias, SKUs y precios.
- **Tokens Semánticos**: Uso estricto de paletas neutrales de alta definición (Slate) y tokens de estado semánticos (ámbar para pendientes/alertas, esmeralda para facturados/completados, rojo para cancelaciones/incidencias).
- **Experiencia de Usuario**: Modales con fondo `backdrop-blur`, transiciones suaves, tablas con scroll horizontal responsivo y estados vacíos informativos.

---

##  Comandos de Consola Disponibles

```bash
# Poblar la base de datos con el catálogo real de muebles y clientes demo
php bin/console app:seed-demo

# Ejecutar migraciones de base de datos
php bin/console doctrine:migrations:migrate --no-interaction

# Facturar pedidos pendientes mediante tarea CRON / comando CLI
php bin/console app:facturar-pendientes

# Ejecutar linters de verificación
php bin/console lint:container
php bin/console lint:twig templates/
php bin/console lint:yaml config/
```

---

##  Requisitos e Instalación

- **PHP 8.4+** con extensiones PDO, BCMath y SQLite/MySQL.
- **Composer 2.x**.

```bash
# Clonar repositorio e instalar dependencias
git clone <url-repositorio> miroytengo-erp-demo
cd miroytengo-erp-demo
composer install

# Configurar entorno y arrancar servidor local de desarrollo
php -S 127.0.0.1:8000 -t public
```

