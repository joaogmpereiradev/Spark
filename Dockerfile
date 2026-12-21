FROM php:8.4-apache

# Extensão do banco e módulos do Apache usados pelo projeto (.htaccess e cabeçalhos).
RUN docker-php-ext-install mysqli \
    && a2enmod headers rewrite

COPY docker/apache.conf /etc/apache2/conf-available/spark.conf
RUN a2enconf spark

WORKDIR /var/www/html
COPY . /var/www/html

# Diretórios de escrita (uploads e e-mails de desenvolvimento).
RUN mkdir -p uploads/avatars uploads/avaliacoes storage/mail storage/logs \
    && chown -R www-data:www-data uploads storage

EXPOSE 80
