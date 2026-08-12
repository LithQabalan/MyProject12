# استخدم نسخة PHP 8.2 (يمكنك تغييرها حسب إصدار مشروعك)
FROM php:8.2-fpm

# تثبيت المكتبات الأساسية التي يحتاجها Laravel
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    && docker-php-ext-install pdo_mysql gd zip

# تثبيت Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# إعداد مجلد العمل
WORKDIR /var/www

# نسخ ملفات المشروع إلى المجلد
COPY . .

# تثبيت مكتبات المشروع
RUN composer install --no-dev --optimize-autoloader

# ضبط الصلاحيات للمجلدات التي يحتاجها Laravel
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

# تشغيل السيرفر
EXPOSE 8080
CMD php artisan serve --host=0.0.0.0 --port=8080