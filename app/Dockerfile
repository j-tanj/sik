# Gunakan image PHP 8.4 Apache sebagai dasar
FROM php:8.4-apache

# Install ekstensi (driver) pdo_mysql yang dibutuhkan
RUN docker-php-ext-install pdo_mysql

# (Opsional tapi bagus untuk nanti) Aktifkan mod_rewrite untuk URL yang cantik
RUN a2enmod rewrite