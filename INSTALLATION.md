# Installation Guide - Event Booking System

## Table of Contents
1. [System Requirements](#system-requirements)
2. [Pre-Installation Checklist](#pre-installation-checklist)
3. [Installation Steps](#installation-steps)
4. [Database Setup](#database-setup)
5. [Environment Configuration](#environment-configuration)
6. [Running the Application](#running-the-application)
7. [Testing the Installation](#testing-the-installation)
8. [Common Issues & Solutions](#common-issues--solutions)
9. [Post-Installation Steps](#post-installation-steps)

---

## System Requirements

### Minimum Requirements
- **PHP**: 8.1 or higher
- **Composer**: 2.0 or higher
- **MySQL**: 8.0 or higher (or MariaDB 10.3+)
- **Node.js**: 16.x or higher (for frontend assets)
- **NPM**: 8.x or higher

### Recommended PHP Extensions
- OpenSSL PHP Extension
- PDO PHP Extension
- Mbstring PHP Extension
- Tokenizer PHP Extension
- XML PHP Extension
- Ctype PHP Extension
- JSON PHP Extension
- BCMath PHP Extension
- Redis PHP Extension (optional, for caching)

### Development Environment Options
- Laravel Homestead
- Laravel Valet (macOS)
- Docker with Laravel Sail
- XAMPP/WAMP/MAMP
- Native PHP installation

---

## Pre-Installation Checklist

Before you begin, ensure you have:

- [ ] PHP 8.1+ installed and configured
- [ ] Composer installed globally
- [ ] MySQL/MariaDB server installed and running
- [ ] A text editor or IDE (VS Code, PhpStorm recommended)
- [ ] Terminal/Command prompt access
- [ ] Git installed (for cloning the repository)
- [ ] Basic understanding of Laravel

---

## Installation Steps

### Step 1: Clone the Repository

```bash
# Navigate to your web server directory
cd /path/to/your/webserver

# Clone the repository
git clone https://github.com/yourusername/event-booking-system.git

# Navigate into the project directory
cd event-booking-system
```

**Alternative: Download ZIP**
- Download the project ZIP file
- Extract it to your web server directory
- Navigate to the extracted folder

### Step 2: Install PHP Dependencies

```bash
# Install Composer dependencies
composer install

# For production environments
composer install --optimize-autoloader --no-dev
```

**Expected Output:**
```
Installing dependencies from lock file
...
Package operations: X installs, 0 updates, 0 removals
...
Generating optimized autoload files
```

### Step 3: Install Node Dependencies (Optional)

```bash
# Install NPM packages
npm install

# Or using Yarn
yarn install
```

### Step 4: Environment Configuration

```bash
# Copy the example environment file
cp .env.example .env

# For Windows
copy .env.example .env
```

**Edit the `.env` file with your configurations:**

```env
# Application Settings
APP_NAME="Event Booking System"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database Configuration
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=event_booking_system
DB_USERNAME=root
DB_PASSWORD=your_password

# Queue Configuration
QUEUE_CONNECTION=database

# Cache Configuration
CACHE_DRIVER=file
SESSION_DRIVER=file

# Mail Configuration (for notifications)
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@eventbooking.com
MAIL_FROM_NAME="${APP_NAME}"

# Redis Configuration (optional)
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# API Rate Limiting
API_RATE_LIMIT=60
```

### Step 5: Generate Application Key

```bash
# Generate application encryption key
php artisan key:generate
```

**Expected Output:**
```
Application key set successfully.
```

---

## Database Setup

### Step 1: Create Database

**Using MySQL Command Line:**
```sql
mysql -u root -p

CREATE DATABASE event_booking_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

**Using phpMyAdmin:**
1. Open phpMyAdmin in your browser
2. Click "New" in the left sidebar
3. Enter database name: `event_booking_system`
4. Select collation: `utf8mb4_unicode_ci`
5. Click "Create"

### Step 2: Run Migrations

```bash
# Run all database migrations
php artisan migrate

# With seeding (recommended for development)
php artisan migrate --seed
```

**Expected Output:**
```
Migration table created successfully.
Migrating: 2014_10_12_000000_create_users_table
Migrated:  2014_10_12_000000_create_users_table (XX.XXms)
Migrating: 2024_01_01_000000_create_events_table
Migrated:  2024_01_01_000000_create_events_table (XX.XXms)
...
Database seeding completed successfully.
```

### Step 3: Seed Database (Optional)

If you didn't seed during migration:

```bash
# Seed the database with sample data
php artisan db:seed
```

**This will create:**
- 1 Admin user
- 3 Organizer users
- 5 Customer users
- 5 Events with tickets
- Sample bookings and payments

---

## Environment Configuration

### Laravel Sanctum Configuration

```bash
# Publish Sanctum configuration
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"

# Run Sanctum migrations (if not already done)
php artisan migrate
```

### Queue Worker Setup

```bash
# Create jobs table
php artisan queue:table
php artisan migrate
```

### Storage Link (for file uploads)

```bash
# Create symbolic link for storage
php artisan storage:link
```

### Cache Configuration

```bash
# Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Optimize for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## Running the Application

### Development Server

```bash
# Start Laravel development server
php artisan serve

# On specific host and port
php artisan serve --host=0.0.0.0 --port=8000
```

**Access the application:**
- API Base URL: `http://localhost:8000/api`
- Health Check: `http://localhost:8000/api/health`

### Queue Worker (for background jobs)

Open a new terminal window:

```bash
# Start queue worker
php artisan queue:work

# With specific options
php artisan queue:work --tries=3 --timeout=60

# For development (auto-reload on code changes)
php artisan queue:listen
```

### Schedule Runner (for scheduled tasks)

```bash
# For development, run in separate terminal
php artisan schedule:work

# For production, add to cron
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

---

## Testing the Installation

### Manual Testing

1. **Check Application Status:**
```bash
curl http://localhost:8000/api/health
```

Expected Response:
```json
{
    "status": "ok",
    "timestamp": "2024-01-01T12:00:00.000000Z"
}
```

2. **Test Registration:**
```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "test@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "1234567890",
    "role": "customer"
  }'
```

### Automated Testing

```bash
# Run all tests
php artisan test

# Run specific test suite
php artisan test --testsuite=Feature

# Run with coverage
php artisan test --coverage

# Run specific test file
php artisan test tests/Feature/AuthenticationTest.php
```

### Default Seeded Users

After seeding, you can login with these credentials:

**Admin:**
- Email: `admin@example.com`
- Password: `password`

**Organizers:**
- Email: `organizer1@example.com` | Password: `password`
- Email: `organizer2@example.com` | Password: `password`
- Email: `organizer3@example.com` | Password: `password`

**Customers:**
- Email: `customer1@example.com` | Password: `password`
- Email: `customer2@example.com` | Password: `password`
- Email: `customer3@example.com` | Password: `password`

---

## Common Issues & Solutions

### Issue 1: "Class 'PDO' not found"

**Solution:**
```bash
# Enable PDO MySQL extension in php.ini
# Uncomment or add:
extension=pdo_mysql
extension=pdo

# Restart web server
```

### Issue 2: "SQLSTATE[HY000] [1045] Access denied"

**Solution:**
- Check database credentials in `.env`
- Verify MySQL user has correct permissions
- Test database connection:
```bash
php artisan tinker
DB::connection()->getPdo();
```

### Issue 3: "Route [login] not defined"

**Solution:**
```bash
# Clear route cache
php artisan route:clear
php artisan cache:clear

# Re-cache routes
php artisan route:cache
```

### Issue 4: "419 Page Expired" or CSRF Token Mismatch

**Solution:**
```bash
# Regenerate application key
php artisan key:generate

# Clear config cache
php artisan config:clear
```

### Issue 5: Storage Permission Errors

**Solution:**
```bash
# Linux/Mac
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Or
chmod -R 777 storage bootstrap/cache  # Less secure, for development only
```

### Issue 6: Composer Install Fails

**Solution:**
```bash
# Update Composer
composer self-update

# Clear Composer cache
composer clear-cache

# Install with verbose output
composer install -vvv
```

### Issue 7: Migration Fails

**Solution:**
```bash
# Drop all tables and re-migrate
php artisan migrate:fresh

# With seeding
php artisan migrate:fresh --seed

# Rollback and re-migrate
php artisan migrate:rollback
php artisan migrate
```

### Issue 8: Queue Jobs Not Processing

**Solution:**
```bash
# Restart queue worker
php artisan queue:restart

# Clear failed jobs
php artisan queue:flush

# Check queue connection in .env
QUEUE_CONNECTION=database
```

---

## Post-Installation Steps

### 1. Security Configuration

```bash
# Generate new application key (if not done)
php artisan key:generate

# Set proper file permissions
chmod -R 755 storage bootstrap/cache
```

### 2. Configure Mail Settings

Update `.env` with your mail provider:

```env
# Gmail Example
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls

# Mailtrap (for testing)
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your-mailtrap-username
MAIL_PASSWORD=your-mailtrap-password
```

### 3. Set Up Scheduler (Production)

Add to crontab:
```bash
crontab -e

# Add this line
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

### 4. Configure Supervisor (Production)

Create supervisor config `/etc/supervisor/conf.d/event-booking-worker.conf`:

```ini
[program:event-booking-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path-to-project/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path-to-project/storage/logs/worker.log
```

Then:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start event-booking-worker:*
```

### 5. Import Postman Collection

1. Open Postman
2. Click "Import" button
3. Select `Event_Booking_System_API.postman_collection.json`
4. Update `base_url` variable if needed
5. Start testing APIs

### 6. Configure Rate Limiting (Optional)

Update `.env`:
```env
API_RATE_LIMIT=60  # Requests per minute
```

### 7. Enable Redis Cache (Optional)

```env
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
```

Then:
```bash
# Install Redis PHP extension
pecl install redis

# Start Redis server
redis-server

# Test connection
php artisan tinker
Redis::connection()->ping();
```

---

## Verification Checklist

After installation, verify:

- [ ] Application is accessible at `http://localhost:8000`
- [ ] Database connection is working
- [ ] Migrations completed successfully
- [ ] Seeder created sample data
- [ ] User registration works
- [ ] User login returns a token
- [ ] Protected routes require authentication
- [ ] Events can be created and retrieved
- [ ] Tickets can be created
- [ ] Bookings can be made
- [ ] Payment processing works (mocked)
- [ ] Queue worker is running
- [ ] Email notifications are configured
- [ ] Tests pass successfully

---

## Next Steps

Once installation is complete:

1. Read the [QUICKSTART.md](QUICKSTART.md) for a 5-minute tutorial
2. Review [README.md](README.md) for full API documentation
3. Check [ARCHITECTURE.md](ARCHITECTURE.md) to understand system design
4. Import Postman collection to test all endpoints
5. Configure production environment settings
6. Set up monitoring and logging
7. Configure backup strategy

---

## Support & Resources

- **Documentation**: See README.md
- **API Reference**: Check Postman collection
- **Laravel Docs**: https://laravel.com/docs
- **Sanctum Docs**: https://laravel.com/docs/sanctum
- **Issue Tracker**: GitHub Issues

---

## Production Deployment

For production deployment:

1. Set `APP_ENV=production` in `.env`
2. Set `APP_DEBUG=false`
3. Run `composer install --optimize-autoloader --no-dev`
4. Run `php artisan config:cache`
5. Run `php artisan route:cache`
6. Run `php artisan view:cache`
7. Set up proper SSL certificates
8. Configure proper backup strategy
9. Set up monitoring (New Relic, Sentry, etc.)
10. Use a process manager (Supervisor) for queue workers

---

**Installation Complete! 🎉**

Your Event Booking System is now ready to use. Proceed to the Quick Start guide for a hands-on tutorial.
