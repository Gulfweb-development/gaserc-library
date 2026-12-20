## Setup Steps

- Configure env file. `.env.example` has production defaults; for local development over HTTP set
  `APP_ENV=local`, `APP_DEBUG=true`, `LOG_LEVEL=debug` and `SESSION_SECURE_COOKIE=false`.

## Production checklist

- `APP_URL` must be the real domain: requests for any other host (subdomains excepted) are refused, including health checks by IP.
- Behind a load balancer, set `TRUSTED_PROXIES`.
- Set `ADMIN_MFA_REQUIRED=true` to force two-factor login. Back up `APP_KEY`: MFA secrets are encrypted with it.
- After upgrading, run `php artisan migrate` and `php artisan shield:generate --all --panel=admin`, then give roles the new
  `DeleteAny:*`, `View:General` and `View:Contact` permissions where needed. Admins without any role cannot log in.
- Nginx ignores `storage/app/public/.htaccess`; add:

```
location ~* ^/storage/.*\.(php\d?|phtml|phar|x?html?|xht|shtml|xml|xsl|m?js)$ { deny all; }
location /storage/ {
    add_header X-Content-Type-Options nosniff;
    add_header Content-Security-Policy "default-src 'none'; style-src 'unsafe-inline'; sandbox";
}
```

## Commands

- run the following commands

```
composer install
```

```
php artisan migrate
```

```
php artisan key:generate
```

- Now you need to create a super admin. Run this command to create a super admin

```
php artisan shield:install
php artisan shield:super-admin
php artisan shield:generate --all --panel=admin
```

- Now run this command to add all countries and cities

```
php -d memory_limit=512M -d max_execution_time=300 artisan db:seed --class=WorldSeeder
```
