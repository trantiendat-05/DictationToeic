FROM php:8.2-apache

# Cài đặt các extension cần thiết (PDO SQLite)
RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    && docker-php-ext-install pdo pdo_sqlite \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Khắc phục lỗi "More than one MPM loaded" và kích hoạt rewrite
RUN a2dismod mpm_event mpm_worker 2>/dev/null || true \
    && a2enmod mpm_prefork rewrite

# Cấu hình DocumentRoot trỏ vào thư mục public/
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Copy mã nguồn và cấp quyền thư mục data & public
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/data /var/www/html/public

# Hỗ trợ dynamic PORT của Railway và Render (mặc định 80)
CMD sh -c "sed -i \"s/Listen 80/Listen \${PORT:-80}/g\" /etc/apache2/ports.conf && sed -i \"s/:80/:\${PORT:-80}/g\" /etc/apache2/sites-available/*.conf && apache2-foreground"
