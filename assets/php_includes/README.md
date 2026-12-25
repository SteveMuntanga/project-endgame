The Launch Manual

# install NGINX

sudo apt update && sudo apt install -y nginx
sudo systemctl enable nginx
sudo systemctl start nginx

# Check if NGINX is running

systemctl status nginx

# Configure NGINX Security Settings: Edit the main configuration file:

sudo nano /etc/nginx/nginx.conf

# Make sure these security-related settings exist inside the http { } block (Deny access to hidden files like .htaccess, .git, etc. & hide server info):

server_tokens off;
server {
listen 80;
location ~ /\.(?!well-known).\* {
deny all;
}
}

# Save and exit the editor (Ctrl+O, Enter, Ctrl+X)

# Reload NGINX:

sudo systemctl reload nginx

# install PHP

sudo apt install -y php php-fpm php-mysql php-mbstring php-xml php-curl php-zip

# Check PHP version

php -v

# Create and configure PHP session directory

sudo mkdir -p /var/lib/php/sessions
sudo chown www-data:www-data /var/lib/php/sessions
sudo chmod 700 /var/lib/php/sessions

# Open ini file

sudo nano /etc/php/8.3/fpm/php.ini

# Set these recommended values:

ignore_user_abort = On
expose_php = Off
display_errors = Off
display_startup_errors = Off
log_errors = On
ignore_repeated_errors = Off
error_log = /var/log/nginx/error.log

post_max_size = 100M
file_uploads = On
upload_max_filesize = 10M
max_file_uploads = 2
post_max_size = 100M
max_file_uploads = 20
memory_limit = 256M
max_execution_time = 120
max_input_time = 120

allow_url_fopen = Off
allow_url_include = Off
auto_detect_line_endings = On

date.timezone = Africa/Lusaka

session.save_path = "/var/lib/php/sessions"
session.use_strict_mode = 1
session.use_cookies = 1

- session.cookie_secure = 1
  session.use_only_cookies = 1
  session.name = w3uf4d_id
  session.cookie_lifetime = 2592000
  session.cookie_domain = 192.168.1.118 ; # Change this to your domain or server IP
  session.cookie_httponly = 1
- session.cookie_samesite = "Strict"
  session.gc_probability = 1
  session.gc_divisor = 1000
  session.gc_maxlifetime = 2592000
  session.sid_length = 32
  session.sid_bits_per_character = 6

# Save and exit the editor (Ctrl+O, Enter, Ctrl+X)

# install mysql

sudo apt install -y mysql-server mysql-client

# Use the following command to secure your MySQL installation

sudo mysql_secure_installation

# Would you like to validate the password strength of new password? (Y/n) [Y]

# Please enter 0 = LOW, 1 = MEDIUM and 2 = STRONG: 2

# Remove anonymous users? (Press y|Y for Yes, any other key for No) [Y]

# Disallow root login remotely? (Press y|Y for Yes, any other key for No) [Y]

# Remove test database and access to it? (Press y|Y for Yes, any other key for No) [Y]

# Reload privilege tables now? (Press y|Y for Yes, any other key for No) [Y]

# Open MySQL shell

sudo mysql

# Create a new database

CREATE DATABASE tunetpro;

# Add user WebApp and user phpmyadmin and grant them necessary privileges only

CREATE USER 'tunethisapp'@'localhost' IDENTIFIED BY 'x$2Lq@vB9#RmX1pZ8%!eW7g3F7x$2Lq';
GRANT SELECT, INSERT, UPDATE, DELETE ON tunetpro.\* TO 'tunethisapp'@'localhost';

CREATE USER 'TuneThisMyAdmin'@'localhost' IDENTIFIED WITH mysql_native_password BY 'F7x$2Lq@vB9#RmX1pZ!eW7g3';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX ON tunetpro.\* TO 'TuneThisMyAdmin'@'localhost';

# Flush privileges

FLUSH PRIVILEGES;

# Select database

USE tunetpro;

# Copy and Paste SQL code from file tunetpro.sql to sql shell, press enter

# Check if all tables were successfully created (Refer to SQL file for total number of tables in db)

SHOW TABLES;

# Exit MySQL shell

exit;

# Install PhpMyAdmin

sudo apt install -y phpmyadmin

# Please choose the web server that should be automatically configured to run phpMyAdmin. Press tab [None]

# Configure database for phpmyadmin with dbconfig-common? [No]

# Configure NGINX for Your Project (Create a server block):

sudo nano /etc/nginx/sites-available/default

# Paste this configuration:

#----------------------------------------------------------------------------------------------

##

# You should look at the following URL's in order to grasp a solid understanding

# of Nginx configuration files in order to fully unleash the power of Nginx.

# https://www.nginx.com/resources/wiki/start/

# https://www.nginx.com/resources/wiki/start/topics/tutorials/config_pitfalls/

# https://wiki.debian.org/Nginx/DirectoryStructure

##

server {
listen 80 default_server;
listen [::]:80 default_server;

    server_name 192.168.43.45;

    client_max_body_size 30M;

    root /var/www/html;
    index index.php;

    access_log /var/log/nginx/access.log;
    error_log /var/log/nginx/error.log;

    ##################################################
    # Default index handling
    ##################################################
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    ##################################################
    # PHP handling
    ##################################################
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;

        # FastCGI buffering for performance
        fastcgi_buffer_size 64k;
        fastcgi_buffers 32 64k;
        fastcgi_busy_buffers_size 128k;
        fastcgi_max_temp_file_size 100M;
    }

    ##################################################
    # Block access to hidden files like .git, .env
    ##################################################
    location ~ /\.(?!well-known).* {
        deny all;
    }

    ##################################################
    # 1. /assets/css/ Security
    ##################################################
    location ^~ /assets/css/ {
        autoindex off;

        location ~ ^/assets/css/.*\.(css|ttf|woff|woff2)$ {
            allow all;
        }

        location ~ ^/assets/css/ {
            deny all;
            return 403;
        }
    }

    ##################################################
    # 2. /assets/images/, /cover_images/, /profile_pictures/
    ##################################################
    location ^~ /assets/images/ {
        autoindex off;

        location ~ ^/assets/images/.*\.(jpg|jpeg|png)$ {
            allow all;
        }

        location ~ ^/assets/images/ {
            deny all;
            return 403;
        }
    }

    ##################################################
    # 3. /assets/javascript/
    ##################################################
    location /assets/javascript/ {
        autoindex off;

        # Deny files with extensions other than .js or .php
        location ~ ^/assets/javascript/.*\.(?!js$|php$)[a-z0-9]+$ {
            deny all;
            return 403;
        }
    }

    ##################################################
    # 4. /assets/php_includes/ - BLOCK COMPLETELY
    ##################################################
    location ^~ /assets/php_includes/ {
        deny all;
        return 403;
    }

    ##################################################
    # 5. /api/ - HLS Rewrite & MIME Handling
    ##################################################

    # Rewrite playlist.m3u8 to handler
    location = /api/playlist.m3u8 {
        rewrite ^/api/playlist\.m3u8$ /api/handler325.php last;
    }

    # Correct MIME type for .m3u8 files
    location ~ \.m3u8$ {
        add_header Content-Type application/vnd.apple.mpegurl;
        add_header Cache-Control no-cache;
    }

    # Restrict .ts MIME block to only /api/ paths
    location ~ ^/api/.*\.ts$ {
        add_header Content-Type video/mp2t;
        add_header Cache-Control "public, max-age=30";
    }

    ##################################################
    # Protected files served internally only
    # Critical Fix: Use ^~ to prevent regex override
    ##################################################
    location ^~ /protected/ {
        internal;
        alias /mnt/;
    }

    ##################################################
    # phpMyAdmin configuration
    ##################################################
    location /phpmyadmin {
        root /usr/share/;
        index index.php index.html index.htm;

        location ~ ^/phpmyadmin/(.+\.php)$ {
            try_files $uri =404;
            root /usr/share/;
            fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
            fastcgi_index index.php;
            fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
            include fastcgi_params;
        }

        location ~* ^/phpmyadmin/(.+\.(jpg|jpeg|gif|css|png|js|ico|html|xml|txt))$ {
            root /usr/share/;
        }
    }

}

# Virtual Host configuration for example.com

#

# You can move that to a different file under sites-available/ and symlink that

# to sites-enabled/ to enable it.

#

#server {

# listen 80;

# listen [::]:80;

#

# server_name example.com;

#

# root /var/www/example.com;

# index index.html;

#

# location / {

# try_files $uri $uri/ =404;

# }

#}
#------------------------------------------------------------------------------------------------

# Reload NGINX:

sudo systemctl reload nginx

# Open phpmyadmin (http://server-ip/phpmyadmin/), replace 'server-ip' with actual ip

# Login using the credentials for 'TunethisMyAdmin'. Database tunetpro should show

# Clear default files:

sudo rm -rf /var/www/html/\*

# Add your user to the www-data group (⚠️ Log out, then back in!):

sudo usermod -a -G www-data $USER

# Set proper permissions for server and upload folders: ⚠️ Make sure number of disks match!

sudo chown -R www-data:www-data /var/www/html
sudo chmod -R g+rw /var/www/html

sudo find /var/www/html -type d -exec chmod 775 {} \;
sudo find /var/www/html -type f -exec chmod 664 {} \;
sudo find /var/www/html -type d -exec chmod g+s {} \;

sudo chmod -R 775 /var/www/html/assets/images/profile_pictures \
 /var/www/html/assets/images/cover_photos

sudo chown -R www-data:www-data /mnt/disk0/tunethis_media
sudo chown -R www-data:www-data /mnt/disk1/tunethis_media
sudo chown -R www-data:www-data /mnt/disk2/tunethis_media

# Clone your GitHub repository (⚠️ Dont forget the dot at the end!):

cd /var/www/html
git clone git@github.com:SteveMuntanga/tunethispro.git .

# Make sure upload folders are writable:

# Create Symlinks for External Storage

sudo mkdir -p /var/www/html/assets/images/cover_arts
sudo ln -s /mnt/disk0/tunethis_media/cover_arts /var/www/html/assets/images/cover_arts/0
sudo ln -s /mnt/disk1/tunethis_media/cover_arts /var/www/html/assets/images/cover_arts/1
sudo ln -s /mnt/disk2/tunethis_media/cover_arts /var/www/html/assets/images/cover_arts/2

# (Optional) Enable HTTPS with Let's Encrypt (If you have a domain name):

sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d yourdomain.com

1️⃣ Install required tools (if not already)
sudo apt update
sudo apt install fail2ban
2️⃣ Create a Fail2Ban filter for Nginx bad requests

Create a new filter file:

sudo nano /etc/fail2ban/filter.d/nginx-phpunit.conf

Paste:

[Definition]
failregex = <HOST> -._"(GET|POST)._/(vendor|phpunit|hello\.world|index\.php\?s=/index/)._HTTP/._"
ignoreregex =

This will match requests like your log:

/vendor/phpunit/...

/hello.world?...

/index.php?s=/index/...

<HOST> automatically captures the attacker’s IP.

Save and exit (Ctrl+O, Enter, Ctrl+X).

3️⃣ Create a Fail2Ban jail for Nginx

Edit the jail local file:

sudo nano /etc/fail2ban/jail.local

Add:

[nginx-phpunit]
enabled = true
filter = nginx-phpunit
action = iptables[name=NGINX-PHPUNIT, port=http, protocol=tcp]
logpath = /var/log/nginx/error.log
maxretry = 5
findtime = 600
bantime = 86400

Explanation:

maxretry = 5 → 5 bad requests in findtime seconds triggers ban

findtime = 600 → 10 minutes

bantime = 86400 → ban for 1 day (24h)

logpath → Nginx error log

4️⃣ Restart Fail2Ban
sudo systemctl restart fail2ban
sudo systemctl status fail2ban

# Check logs if issues occur:

sudo tail -f /var/log/nginx/error.log
sudo tail -f /var/log/php8.3-fpm.log
sudo tail -f /var/log/mysql/error.log

Complete!
