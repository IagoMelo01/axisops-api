# Dockerfile
FROM php:8.2-apache

# Instala extensões necessárias
RUN apt-get update \
 && apt-get install -y \
    curl \
    libonig-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    zip \
    unzip \
    git \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install pdo_mysql mbstring zip gd \
 && rm -rf /var/lib/apt/lists/*

# permitir safe directory para o Git no container
RUN git config --global --add safe.directory /var/www/html

# Instala Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Ativa mod_rewrite
RUN a2enmod rewrite

# Ajusta o VirtualHost para apontar para /public
RUN sed -i 's#/var/www/html#/var/www/html/public#g' \
    /etc/apache2/sites-available/000-default.conf
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' \
    /etc/apache2/apache2.conf

WORKDIR /var/www/html

# Copia código e instala dependências
COPY . .
#RUN composer install --prefer-dist --no-dev --optimize-autoloader
RUN composer install --prefer-dist --no-dev --optimize-autoloader

# Ajusta permissões
RUN chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

CMD ["apache2-foreground"]
