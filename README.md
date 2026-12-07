# Tienda Microservicios

Plataforma de comercio electrónico (BikeStore) basada en una arquitectura de microservicios multi-stack. Cada servicio está construido con una tecnología distinta, se ejecuta en su propio contenedor y se comunica con los demás mediante APIs REST dentro de la red interna de Docker `red-tienda`.

## Arquitectura

```
                         Navegador (localhost:4200)
                                   |
                     frontend-tienda (Angular + Nginx)
                     Nginx enruta /api/* a cada servicio
                                   |
  +--------+---------+--------+-----------+---------+---------+---------+---------+
  |        |         |        |           |         |         |         |
usuarios productos  envios  inventario  carrito  pedidos    pagos    resenas
  PHP      PHP      Python     Go        Node      PHP       Java     Python
 SQLite   SQLite   memoria   memoria   memoria      |         |         |
                                                PostgreSQL PostgreSQL MongoDB

Flujo de pago:  pagos -> pedidos (estado pagado) -> inventario (descuenta)
                                                 -> carrito (vacía)
                                                 -> envios (genera guía)
```

## Tecnologías

| Servicio | Tecnología | Almacenamiento | Puerto |
|---|---|---|---|
| api-usuarios | PHP 8.3 | SQLite | 8001 |
| api-productos | PHP 8.3 | SQLite | 8002 |
| api-envios | Python 3.12 + FastAPI | Memoria | 8003 |
| api-inventario | Go 1.23 + Gin | Memoria | 8004 |
| api-carrito | Node.js 20 + Express | Memoria | 8005 |
| api-pedidos | PHP 8.3 | PostgreSQL 16 | 8006 |
| api-pagos | Java 21 + Spring Boot 3 | PostgreSQL 16 | 8007 |
| api-resenas | Python 3.12 + FastAPI | MongoDB 7 | 8008 |
| frontend-tienda | Angular 19 + Nginx | - | 4200 |

## Funcionalidades

- Registro e inicio de sesión con token JWT.
- Catálogo con buscador, filtro por categoría y calificación promedio.
- Detalle de producto con disponibilidad en tiempo real y reseñas.
- Carrito de compras por usuario.
- Cotización de envío por código postal.
- Creación de pedido y simulación de pago (se rechazan pagos mayores a $400,000).
- Al aprobarse el pago se descuenta el inventario, se vacía el carrito, el pedido cambia a `pagado` y se genera la guía de rastreo.
- Historial de pedidos con estado del pago, guía y estado del envío.

## Endpoints

| Servicio | Método | Ruta | Descripción |
|---|---|---|---|
| Usuarios | POST | /api/usuarios/registro | Registra un usuario |
| Usuarios | POST | /api/usuarios/login | Valida credenciales y devuelve token |
| Usuarios | GET | /api/usuarios/{id} | Perfil del usuario |
| Productos | GET | /api/productos | Lista de productos |
| Productos | GET | /api/productos/{id} | Detalle de un producto |
| Productos | POST | /api/productos | Crea un producto |
| Envíos | POST | /api/envios/cotizar | Costo y días estimados |
| Envíos | POST | /api/envios/generar | Genera guía para un pedido |
| Envíos | GET | /api/envios/rastreo/{guia} | Estado del paquete |
| Inventario | GET | /api/inventario/{producto_id} | Unidades disponibles |
| Inventario | POST | /api/inventario/reservar | Descuenta unidades |
| Inventario | POST | /api/inventario/reabastecer | Incrementa unidades |
| Carrito | GET | /api/carrito/{usuario_id} | Artículos del carrito |
| Carrito | POST | /api/carrito/{usuario_id}/agregar | Agrega un producto |
| Carrito | DELETE | /api/carrito/{usuario_id}/vaciar | Vacía el carrito |
| Pedidos | POST | /api/pedidos | Crea un pedido |
| Pedidos | GET | /api/pedidos/usuario/{usuario_id} | Historial del usuario |
| Pedidos | PATCH | /api/pedidos/{id}/estado | Actualiza el estado |
| Pagos | POST | /api/pagos/procesar | Simula el pago |
| Pagos | GET | /api/pagos/pedido/{pedido_id} | Comprobante del pedido |
| Reseñas | GET | /api/resenas/producto/{producto_id} | Reseñas y promedio |
| Reseñas | POST | /api/resenas | Guarda una reseña |

## Instalación local

### Opción 1: Docker Compose

Requisitos: Docker (Docker Desktop u OrbStack).

```bash
git clone <url-del-repositorio>
cd tienda-microservicios
docker compose up --build
```

Abrir http://localhost:4200

Para detener los servicios:

```bash
docker compose down
```

### Opción 2: Kubernetes

Requisitos: un clúster de Kubernetes local con `kubectl` (por ejemplo, el de OrbStack) que comparta las imágenes de Docker del equipo.

```bash
docker compose build
kubectl apply -f k8s/
kubectl get pods -n tienda
```

Abrir http://localhost:30080

Comandos útiles:

```bash
kubectl get services -n tienda
kubectl logs deployment/api-pedidos -n tienda
kubectl scale deployment frontend-tienda --replicas=3 -n tienda
kubectl rollout restart deployment api-pedidos -n tienda
kubectl delete namespace tienda
```

#### Recursos en `k8s/`

| Archivo | Recurso |
|---|---|
| 00-namespace.yaml | Namespace `tienda` |
| 01-configmap.yaml | ConfigMap con URLs entre servicios y nombres de bases de datos |
| 02-secret.yaml | Secret con la contraseña de la base de datos y la clave JWT |
| 03-db-pedidos.yaml, 04-db-pagos.yaml | PostgreSQL con PersistentVolumeClaim, Deployment y Service |
| 05-db-resenas.yaml | MongoDB con PersistentVolumeClaim, Deployment y Service |
| 10 a 17 | Deployment y Service de cada microservicio |
| 20-frontend-tienda.yaml | Frontend con 2 réplicas y Service NodePort en el puerto 30080 |

## Variables de entorno

Definidas en `docker-compose.yml`. En Kubernetes se toman del ConfigMap `tienda-config` y del Secret `tienda-secret`.

| Servicio | Variable | Uso |
|---|---|---|
| api-usuarios | JWT_SECRET | Clave para firmar los tokens |
| api-pedidos | DB_HOST, DB_NAME, DB_USER, DB_PASS | Conexión a PostgreSQL |
| api-pedidos | INVENTARIO_URL, CARRITO_URL, ENVIOS_URL | URLs de los servicios que se llaman al pagar |
| api-pagos | DB_URL, DB_USER, DB_PASS | Conexión a PostgreSQL |
| api-pagos | PEDIDOS_URL | URL del servicio de pedidos |
| api-resenas | MONGO_URL | Conexión a MongoDB |

## Capturas

### Catálogo
![Catálogo](docs/capturas/catalogo.png)

### Detalle de producto
![Detalle de producto](docs/capturas/detalle-producto.png)

### Carrito y pago
![Carrito y pago](docs/capturas/carrito.png)

### Mis pedidos
![Mis pedidos](docs/capturas/mis-pedidos.png)

### Contenedores en ejecución
![Contenedores en ejecución](docs/capturas/contenedores.png)
