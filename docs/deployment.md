# Deployment Guide
This guide provides detailed instructions for deploying the advertising system to production environments.

## Prerequisites
- Server with Ubuntu 20.04 LTS or higher
- PHP 8.1 or higher
- MySQL 8.0 or higher
- Nginx or Apache web server
- SSL certificate
- Git
- Composer
- Node.js and npm (for asset compilation)

## Server Setup

### 1. System Updates
```bash
sudo apt update
sudo apt upgrade -y
```

### 2. Install Required Software
```bash
# Install PHP and extensions
sudo apt install -y php8.1-fpm php8.1-mysql php8.1-xml php8.1-curl php8.1-mbstring php8.1-zip php8.1-bcmath php8.1-gd

# Install MySQL
sudo apt install -y mysql-server

# Install Nginx
sudo apt install -y nginx

# Install Git and Composer
sudo apt install -y git
curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer

# Install Node.js and npm
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt install -y nodejs
```

### 3. Configure MySQL
```bash
sudo mysql_secure_installation
```

Create database and user:
```sql
CREATE DATABASE advertising_db;
CREATE USER 'advertising_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON advertising_db.* TO 'advertising_user'@'localhost';
FLUSH PRIVILEGES;
```

### 4. Configure PHP
Edit `/etc/php/8.1/fpm/php.ini`:
```ini
memory_limit = 256M
upload_max_filesize = 64M
post_max_size = 64M
max_execution_time = 60
max_input_time = 60
```

### 5. Configure Nginx
Create `/etc/nginx/sites-available/advertising`:
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/advertising/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable the site:
```bash
sudo ln -s /etc/nginx/sites-available/advertising /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

## Application Deployment

### 1. Clone Repository
```bash
sudo mkdir -p /var/www/advertising
sudo chown -R $USER:$USER /var/www/advertising
cd /var/www/advertising
git clone <repository-url> .
```

### 2. Install Dependencies
```bash
composer install --no-dev --optimize-autoloader
npm install
npm run production
```

### 3. Environment Setup
```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env`:
```env
APP_NAME=Advertising
APP_ENV=production
APP_KEY=your-key
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=advertising_db
DB_USERNAME=advertising_user
DB_PASSWORD=your_secure_password

CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
```

### 4. Run Migrations
```bash
php artisan migrate --force
```

### 5. Set Permissions
```bash
sudo chown -R www-data:www-data /var/www/advertising
sudo chmod -R 755 /var/www/advertising
sudo chmod -R 775 /var/www/advertising/storage
sudo chmod -R 775 /var/www/advertising/bootstrap/cache
```

### 6. Configure SSL
Install Certbot:
```bash
sudo apt install -y certbot python3-certbot-nginx
```

Get SSL certificate:
```bash
sudo certbot --nginx -d your-domain.com
```

## Performance Optimization

### 1. Configure Redis
```bash
sudo apt install -y redis-server
```

Edit `.env`:
```env
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### 2. Configure Queue Worker
Create supervisor config `/etc/supervisor/conf.d/advertising-worker.conf`:
```ini
[program:advertising-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/advertising/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/advertising/storage/logs/worker.log
stopwaitsecs=3600
```

Start supervisor:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start advertising-worker:*
```

### 3. Configure Cache
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 4. Configure Scheduler
Add to crontab:
```bash
* * * * * cd /var/www/advertising && php artisan schedule:run >> /dev/null 2>&1
```

## Monitoring

### 1. Install Monitoring Tools
```bash
# Install Prometheus
sudo apt install -y prometheus

# Install Grafana
sudo apt install -y grafana
```

### 2. Configure Logging
Edit `.env`:
```env
LOG_CHANNEL=daily
LOG_LEVEL=error
```

### 3. Set Up Backup System
Create backup script `/var/www/advertising/backup.sh`:
```bash
#!/bin/bash
BACKUP_DIR="/var/backups/advertising"
DATE=$(date +%Y%m%d_%H%M%S)

# Create backup directory
mkdir -p $BACKUP_DIR

# Backup database
mysqldump -u advertising_user -p'your_secure_password' advertising_db > $BACKUP_DIR/db_$DATE.sql

# Backup files
tar -czf $BACKUP_DIR/files_$DATE.tar.gz /var/www/advertising

# Clean old backups (keep last 7 days)
find $BACKUP_DIR -type f -mtime +7 -delete
```

Make script executable:
```bash
chmod +x /var/www/advertising/backup.sh
```

Add to crontab:
```bash
0 2 * * * /var/www/advertising/backup.sh
```

## Security

### 1. Configure Firewall
```bash
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw allow 22/tcp
sudo ufw enable
```

### 2. Set Up Fail2ban
```bash
sudo apt install -y fail2ban
sudo systemctl enable fail2ban
sudo systemctl start fail2ban
```

### 3. Regular Security Updates
```bash
sudo apt update
sudo apt upgrade -y
```

## Maintenance

### 1. Update Application
```bash
cd /var/www/advertising
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 2. Clear Cache
```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

### 3. Check Logs
```bash
tail -f /var/www/advertising/storage/logs/laravel.log
```

## Troubleshooting

### Common Issues
1. Permission issues
   ```bash
   sudo chown -R www-data:www-data /var/www/advertising
   sudo chmod -R 755 /var/www/advertising
   ```

2. Queue worker issues
   ```bash
   sudo supervisorctl restart advertising-worker:*
   ```

3. Cache issues
   ```bash
   php artisan cache:clear
   php artisan config:clear
   ```

4. Database connection issues
   ```bash
   php artisan migrate:status
   ```

### Monitoring Commands
```bash
# Check PHP-FPM status
sudo systemctl status php8.1-fpm

# Check Nginx status
sudo systemctl status nginx

# Check MySQL status
sudo systemctl status mysql

# Check Redis status
sudo systemctl status redis-server
``` 