FROM php:8.2-apache

# Cài đặt các extension cần thiết (PDO SQLite + PDO MySQL)
RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    default-mysql-client \
    && docker-php-ext-install pdo pdo_sqlite pdo_mysql \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Kích hoạt module rewrite
RUN a2enmod rewrite

# Cấu hình DocumentRoot trỏ vào thư mục public/
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Copy mã nguồn và cấp quyền thư mục data & public
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/data /var/www/html/public

# Script khởi động tại RUNTIME:
# 1. Chuyển tiếp toàn bộ biến môi trường Railway sang Apache (PassEnv & envvars)
# 2. Xóa triệt để mọi file MPM xung đột (mpm_event, mpm_worker) do Railway tự động nạp lúc khởi động container
# 3. Đảm bảo chỉ có duy nhất mpm_prefork cho PHP
# 4. Gán dynamic PORT do Railway chỉ định
# 5. Tự động kích hoạt khởi tạo Database MySQL và nạp bài học
CMD ["sh", "-c", "echo 'PassEnv MYSQL_URL MYSQLHOST MYSQLPORT MYSQLUSER MYSQLPASSWORD MYSQLDATABASE DATABASE_URL JWT_SECRET PORT' > /etc/apache2/conf-available/railway-env.conf && a2enconf railway-env 2>/dev/null || true && rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* && a2enmod mpm_prefork 2>/dev/null || true && sed -i \"s/Listen 80/Listen ${PORT:-80}/g\" /etc/apache2/ports.conf && sed -i \"s/:80/:${PORT:-80}/g\" /etc/apache2/sites-available/*.conf && php -r 'require \"/var/www/html/config/database.php\"; Database::getConnection();' 2>/dev/null || true && apache2-foreground"]
