FROM php:8.2-apache

# Cài đặt các extension cần thiết (PDO SQLite)
RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    && docker-php-ext-install pdo pdo_sqlite

# Kích hoạt Apache mod_rewrite
RUN a2enmod rewrite

# Cấu hình DocumentRoot trỏ vào thư mục public/
ENV APACHE_DOCUMENT_ROOT /var/www/html/public

RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Cho phép đọc file và cấp quyền
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/data /var/www/html/public

EXPOSE 80

CMD ["apache2-foreground"]

