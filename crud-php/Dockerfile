
FROM php:8.2-apache

# Instalar la extensión PDO para MariaDB
RUN docker-php-ext-install pdo pdo_mysql

# Configurar Apache para escuchar en el puerto 8080
RUN sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:8080>/' /etc/apache2/sites-available/000-default.conf

# Preparar el directorio de la aplicación
WORKDIR /var/www/html

# Copiar los archivos PHP
COPY --chown=www-data:www-data src/ /var/www/html/

# Preparar directorios de ejecución de Apache
RUN mkdir -p /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && chown -R www-data:www-data /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && chown -R www-data:www-data /var/www/html

# Configurar Apache para ejecutarse sin root
ENV APACHE_RUN_USER=www-data
ENV APACHE_RUN_GROUP=www-data
ENV APACHE_PID_FILE=/tmp/apache2.pid
ENV APACHE_RUN_DIR=/tmp
ENV APACHE_LOCK_DIR=/tmp
ENV APACHE_LOG_DIR=/tmp

USER www-data

EXPOSE 8080

CMD ["apache2-foreground"]
