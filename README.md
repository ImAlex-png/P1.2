# P1.2 — Despliegue securizado y balanceado de una web en tres capas

Práctica de Puesta en Producción Segura (PPS). Es una aplicación web en PHP, «Tienda ElectroLitrona», con un CRUD de clientes, desplegada con Docker Compose en tres capas: NGINX como balanceador, dos réplicas de la aplicación y una base de datos MariaDB.

La idea es que solo NGINX sea accesible desde fuera y que la base de datos quede aislada en una red interna. La página muestra «Servidor activo:» seguido del hostname del contenedor que ha respondido, y también manda la cabecera `X-Node`, para poder comprobar que NGINX reparte las peticiones entre las dos réplicas.

## Estructura del repositorio

En la raíz del repositorio está este `README.md` y la carpeta `crud-php/`, que es donde está todo el despliegue:

```text
P1.2/
├── README.md
└── crud-php/
    ├── .env.example
    ├── .gitignore
    ├── Dockerfile
    ├── docker-compose.yaml
    ├── database/
    │   └── init.sql
    ├── nginx/
    │   └── default.conf
    └── src/
        └── index.php
```

- `Dockerfile`: parte de `php:8.2-apache`, instala la extensión `pdo_mysql`, copia `src/` a `/var/www/html`, expone el puerto `8080` y trabaja con el usuario `www-data` (`USER www-data`).
- `docker-compose.yaml`: define los cuatro servicios y las dos redes.
- `database/init.sql`: script de inicialización de la base de datos.
- `nginx/default.conf`: configuración de NGINX con el upstream `php_backend`.
- `src/index.php`: la aplicación, el CRUD de clientes de «Tienda ElectroLitrona».

## Arquitectura

```text
Cliente / navegador
        |
        |  http://localhost:8080
        v
+---------------------------------------------------+
| Red frontend                                      |
|                                                   |
|   nginx (8080:8080) ----> app1 (puerto 8080)      |
|                  \-----> app2 (puerto 8080)       |
|                             |            |        |
+-----------------------------|------------|--------+
                              |            |
+-----------------------------|------------|--------+
| Red backend (internal: true, sin salida fuera)    |
|                             |            |        |
|                          db: MariaDB 11.4         |
|                          volumen db_data          |
+---------------------------------------------------+
```

Las tres capas son:

1. **NGINX** (`nginx`, imagen `nginxinc/nginx-unprivileged:alpine`): balanceador de carga y único punto de entrada. Es el único servicio que publica un puerto al host, el `8080`, que va al `8080` del contenedor (`8080:8080`). Su configuración, `nginx/default.conf`, se monta en solo lectura y escucha en el puerto `8080` (`listen 8080`). En esa configuración, el upstream `php_backend` apunta a `app1:8080` y `app2:8080` y reparte las peticiones por turnos (round-robin).
2. **Aplicación** (`app1` y `app2`): dos réplicas iguales construidas con el `Dockerfile` (`build: .`), PHP 8.2 con Apache y `pdo_mysql`, trabajando con el usuario `www-data` (`USER www-data`) y escuchando en el puerto `8080`. No publican puertos al host; solo se llega a ellas a través de NGINX. Reciben las variables `DB_*` desde el archivo `.env` para conectarse a la base de datos.
3. **Base de datos** (`db`, imagen `mariadb:11.4`): guarda los clientes del CRUD. No publica ningún puerto. Los datos están en el volumen nombrado `db_data` y el script `database/init.sql` se monta en solo lectura para inicializarla.

### Redes

Hay dos redes de Docker:

- **`frontend`**: están `nginx`, `app1` y `app2`. Es la red por la que NGINX habla con las réplicas.
- **`backend`**: red interna (`internal: true`), sin salida al exterior. Están `app1`, `app2` y `db`.

NGINX no está en la red `backend` y la base de datos no está en la red `frontend`, así que NGINX no puede hablar con MariaDB ni por error. Solo las réplicas están en las dos redes, porque son las que reciben las peticiones y consultan la base de datos.

### Servicios

| Servicio | Imagen / construcción | Puerto | Redes |
|---|---|---|---|
| `nginx` | `nginxinc/nginx-unprivileged:alpine` | Publica `8080:8080`, el único publicado | `frontend` |
| `app1` | `build: .` (`php:8.2-apache`, `USER www-data`) | Interno `8080`, no publicado | `frontend` y `backend` |
| `app2` | `build: .` (`php:8.2-apache`, `USER www-data`) | Interno `8080`, no publicado | `frontend` y `backend` |
| `db` | `mariadb:11.4` | Interno `3306`, no publicado | `backend` |

## Requisitos

- Docker
- Docker Compose (el comando `docker compose`)

## Despliegue

1. Clonar el repositorio y entrar en la carpeta del despliegue:

   ```bash
   git clone https://github.com/ImAlex-png/P1.2.git
   cd P1.2/crud-php
   ```

2. Copiar `.env.example` a `.env` y cambiar los valores por los propios:

   ```env
   DB_NAME=<nombre_de_la_base_de_datos>
   DB_USER=<usuario_de_la_aplicacion>
   DB_PASSWORD=<contraseña_del_usuario>
   MARIADB_ROOT_PASSWORD=<contraseña_de_root_de_mariadb>
   ```

   Las variables `DB_*` son las que usan `app1` y `app2` para conectarse a MariaDB, y `MARIADB_ROOT_PASSWORD` es la contraseña de root de la base de datos. Las contraseñas reales no se escriben en este README.

3. Construir las imágenes y levantar todo en segundo plano:

   ```bash
   docker compose up --build -d
   ```

4. Abrir la web en el navegador:

   ```text
   http://localhost:8080
   ```

   Se ve «Tienda ElectroLitrona», el CRUD de clientes y el texto «Servidor activo:» con el hostname de la réplica que ha respondido.

## Comandos de verificación

Todos los comandos se ejecutan desde la carpeta `crud-php/`, donde está el `docker-compose.yaml`.

### 1. Solo NGINX publica puertos

```bash
docker compose ps
```

Se comprueba que los cuatro contenedores están levantados y que solo `nginx` publica un puerto al host, el `8080` hacia su `8080` (`8080:8080`). `app1`, `app2` y `db` no publican ningún puerto fuera.

### 2. Balanceo entre las dos réplicas

```bash
for i in 1 2 3 4 5 6; do curl -s http://localhost:8080 | grep "Servidor activo"; done
```

Al hacer varias peticiones seguidas, el hostname que aparece tras «Servidor activo:» va alternando entre las dos réplicas. Eso demuestra que NGINX está balanceando con el upstream `php_backend`.

La cabecera `X-Node` dice lo mismo:

```bash
curl -s -i http://localhost:8080 | grep -i "X-Node"
```

### 3. Alta disponibilidad si cae una réplica

```bash
docker compose stop app1
curl -s http://localhost:8080 | grep "Servidor activo"
docker compose start app1
```

Con `app1` parada, la web sigue respondiendo porque NGINX manda las peticiones a `app2`, y el hostname que se ve es el de `app2`. Después se vuelve a arrancar `app1`.

### 4. Usuario de cada contenedor

```bash
#!/bin/bash

for servicio in nginx app1 app2 db; do
  echo "===== $servicio ====="

  if [ "$servicio" = "nginx" ]; then
    docker compose exec -T "$servicio" sh -c 'ps -o user,comm | grep nginx | head -n 1'
  else
    docker compose exec -T "$servicio" ps -o user,pid,comm -p 1
  fi
done
```

Con esto se comprueba con qué usuario trabaja cada uno de los cuatro servicios.

### 5. Persistencia de los datos

Primero se inserta un cliente desde la web (`http://localhost:8080`) con el CRUD. Después se elimina el contenedor de la base de datos y se vuelve a crear:

```bash
docker compose rm -sf db
docker compose up -d db
```

Cuando `db` esté otra vez levantada, se recarga la web y el cliente insertado sigue ahí, porque los datos están en el volumen `db_data` y no dentro del contenedor.

Ojo: para esta prueba no hay que usar `docker compose down -v`, porque el `-v` borra también el volumen y con él los clientes guardados.

## Parada y limpieza

Para parar y eliminar los contenedores sin perder los datos:

```bash
docker compose down
```

Solo para la limpieza final, si se quiere borrar también el volumen con los datos de la base de datos:

```bash
docker compose down -v
```

## Seguridad

Resumen de las medidas aplicadas:

- Solo NGINX publica un puerto (`8080:8080`); las réplicas y la base de datos no son accesibles desde fuera.
- La base de datos está solo en la red `backend`, que es interna (`internal: true`) y no tiene salida al exterior. NGINX no está en esa red, así que solo hablan con MariaDB las dos réplicas.
- La configuración de NGINX (`nginx/default.conf`) y el script de inicialización (`database/init.sql`) se montan en solo lectura.
- Las contraseñas van en el archivo `.env` local, no escritas en el código ni en este README. La aplicación se conecta con su propio usuario (`DB_USER`), no con el root de MariaDB.
- Imágenes oficiales con etiqueta concreta (`nginxinc/nginx-unprivileged:alpine`, `php:8.2-apache` y `mariadb:11.4`), nada de `latest`. NGINX usa la imagen *unprivileged* y las réplicas trabajan con `USER www-data`, sin root.
