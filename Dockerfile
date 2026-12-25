FROM php:8.4-apache

# Install mysqli
RUN docker-php-ext-install mysqli

# Production PHP hardening
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo "expose_php = Off" >> "$PHP_INI_DIR/php.ini" \
    && echo "session.cookie_httponly = 1" >> "$PHP_INI_DIR/php.ini" \
    && echo "session.cookie_samesite = Lax" >> "$PHP_INI_DIR/php.ini" \
    && echo "session.use_strict_mode = 1" >> "$PHP_INI_DIR/php.ini"

# Set Apache to use Render PORT
RUN sed -i 's/80/${PORT}/g' /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf

# Hide Apache version info
RUN printf "\nServerTokens Prod\nServerSignature Off\n" >> /etc/apache2/apache2.conf

# Copy project files
COPY . /var/www/html/

# Enable rewrite
RUN a2enmod rewrite

# Fix ServerName warning
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf
