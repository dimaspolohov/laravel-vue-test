# Yandex Maps Integration - Laravel + Vue

A Laravel and Vue.js application for integrating with Yandex Maps to display organization reviews and ratings.

## Features

- ✅ **Authentication** - Login/logout functionality with Laravel Sanctum
- ✅ **Settings Page** - Configure your Yandex Maps organization URL
- ✅ **Reviews Display** - View the latest reviews from your Yandex Maps business card
- ✅ **Rating Dashboard** - Display company rating and total number of reviews
- ✅ **HTML Parser** - Direct scraping of Yandex Maps pages for latest reviews
- ✅ **Modern UI** - Beautiful interface built with Vue 3 and Tailwind CSS
- ✅ **Inertia.js** - Seamless integration between Laravel and Vue
- ✅ **Docker** - Ready-to-use Docker environment with PHP 8.1, MySQL, Node.js, and Adminer

## Tech Stack

- **Backend:** Laravel 10 with PHP 8.1
- **Frontend:** Vue 3 + Inertia.js
- **Styling:** Tailwind CSS
- **Database:** MySQL 8.0
- **Authentication:** Laravel Sanctum
- **Testing:** PHPUnit + Mockery
- **Code Quality:** Strict types, full type hints
- **Deployment:** Docker & Docker Compose

### Prerequisites

- Docker Desktop
- Git

### Installation Steps

#### Option 1: Automated Setup (Recommended)

**For Windows:**
```bash
docker-setup.bat
```

**For Linux/Mac:**
```bash
chmod +x docker-setup.sh
./docker-setup.sh
```

The script will automatically:
- Copy `.env.example` to `.env`
- Build custom PHP 8.1 Docker image
- Start all containers (app, MySQL, Adminer)
- Install PHP dependencies
- Generate application key
- Run migrations and seed database
- Install npm dependencies and build assets

#### Option 2: Manual Setup

1. **Clone the repository**

```bash
git clone <repository-url>
cd laravel-vue-test
```

2. **Copy environment file**

```bash
# Windows
copy .env.example .env

# Linux/Mac
cp .env.example .env
```

3. **Build and start Docker containers**

```bash
docker-compose up -d --build
```

4. **Install dependencies and setup application**

```bash
# Install PHP dependencies
docker-compose exec app composer install

# Generate application key
docker-compose exec app php artisan key:generate

# Run migrations
docker-compose exec app php artisan migrate

# Seed database with test user
docker-compose exec app php artisan db:seed

# Install npm dependencies and build assets
docker-compose exec app npm install
docker-compose exec app npm run build
```

5. **Access the application**

- **Application:** http://localhost
- **Adminer (DB admin):** http://localhost:8080

### Default Login Credentials

```
Email: test@example.com
Password: password
```

### Useful Docker Commands

```bash
# Start containers
docker-compose up -d

# Stop containers
docker-compose down

# View logs (all services)
docker-compose logs -f

# View logs (specific service)
docker-compose logs -f app
docker-compose logs -f mysql

# Access container shell
docker-compose exec app bash

# Run artisan commands
docker-compose exec app php artisan <command>

# Examples:
docker-compose exec app php artisan migrate
docker-compose exec app php artisan db:seed
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan test

# Run npm commands
docker-compose exec app npm install
docker-compose exec app npm run dev
docker-compose exec app npm run build

# Run composer commands
docker-compose exec app composer install
docker-compose exec app composer update

# Restart containers
docker-compose restart

# Rebuild containers
docker-compose up -d --build

# Remove all containers and volumes (clean start)
docker-compose down -v
```

### Development with Hot Reload

For frontend development with Vite hot reload:

```bash
# Start Vite dev server
docker-compose exec app npm run dev
```

Then access the application at http://localhost (Vite will proxy through port 5173).

### Accessing Adminer

Adminer is a lightweight database management tool included in the setup.

- **URL:** http://localhost:8080
- **System:** MySQL
- **Server:** mysql
- **Username:** sail
- **Password:** password
- **Database:** laravel

### Troubleshooting

**Port conflicts:**

If ports 80 or 8080 are already in use, change them in `.env` file:
```env
APP_PORT=8000
FORWARD_ADMINER_PORT=8081
```

Then restart:
```bash
docker-compose down
docker-compose up -d
```

**Database connection errors:**

- Ensure containers are running: `docker-compose ps`
- Check database logs: `docker-compose logs mysql`
- Verify `.env` has `DB_HOST=mysql` (not localhost or 127.0.0.1)

**Permission errors (Linux/Mac):**

```bash
docker-compose exec app chown -R sail:sail /var/www/html/storage
docker-compose exec app chmod -R 755 /var/www/html/storage
```

**Clear Laravel cache:**

```bash
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan config:clear
docker-compose exec app php artisan view:clear
docker-compose exec app php artisan route:clear
```

**Rebuild containers:**

```bash
docker-compose down
docker-compose build --no-cache
docker-compose up -d
```

**Node modules issues:**

```bash
docker-compose exec app rm -rf node_modules
docker-compose exec app npm install
```

---

## Manual Installation (Without Docker)

### Prerequisites

- PHP >= 8.1
- Composer
- Node.js & NPM
- MySQL or other database

### Step 1: Install Dependencies

```bash
# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install
```

### Step 2: Environment Setup

```bash
# Copy the environment file
copy .env.example .env

# Generate application key
php artisan key:generate
```

### Step 3: Configure Database

Edit `.env` file and set your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_vue_test
DB_USERNAME=root
DB_PASSWORD=your_password
```

### Step 4: Run Migrations

```bash
# Create database tables
php artisan migrate

# Seed database with test user
php artisan db:seed
```

### Step 5: Build Assets

```bash
# For development
npm run dev

# For production
npm run build
```

### Step 6: Start Development Server

```bash
# Start Laravel development server
php artisan serve
```

The application will be available at `http://localhost:8000`

## Usage

### 1. Login

Navigate to the application and log in with your credentials.

### 2. Configure Yandex Maps

1. Go to **Settings** page
2. Find your organization on Yandex Maps
3. Click on the "Reviews" tab
4. Copy the full URL (e.g., `https://yandex.ru/maps/org/your_organization/123456789/reviews/`)
5. Paste the URL in the settings form
6. Click "Save Settings"

### 3. View Reviews

Go to the **Dashboard** to see:
- Your organization's rating
- Total number of reviews
- List of recent reviews with author names, ratings, dates, and review text

## Docker Architecture

The project uses a custom Docker setup based on Alpine Linux for optimal performance:

### Services

1. **app** - PHP 8.1-FPM with Laravel application
   - Includes: Composer, Node.js, npm, yarn
   - PHP Extensions: pdo_mysql, gd, bcmath, soap, intl, mbstring, exif, pcntl, redis, xdebug, imagick
   - Runs on port 80 (configurable via `APP_PORT`)

2. **mysql** - MySQL 8.0 Server
   - Runs on port 3306 (configurable via `FORWARD_DB_PORT`)
   - Data persists in Docker volume

3. **adminer** - Database management interface
   - Runs on port 8080 (configurable via `FORWARD_ADMINER_PORT`)
   - Web-based MySQL client

## Development

### Running Tests

```bash
# With Docker
docker-compose exec app php artisan test

# Run specific test
docker-compose exec app php artisan test --filter=YandexMapsServiceTest

# With coverage
docker-compose exec app php artisan test --coverage

# Without Docker
php artisan test
```

### Code Style

```bash
# Format code with Laravel Pint
docker-compose exec app ./vendor/bin/pint

# Or without Docker
./vendor/bin/pint

# Check code style without fixing
docker-compose exec app ./vendor/bin/pint --test
```

### Watch Assets

```bash
# With Docker (enables Vite hot reload)
docker-compose exec app npm run dev

# Build for production
docker-compose exec app npm run build
```

## Important Notes

### Yandex Maps API

The current implementation uses HTML parsing for demonstration purposes. For production use, you should:

1. **Option A:** Use official Yandex Maps API
   - Register for API access at [Yandex Developer Console](https://developer.tech.yandex.ru/)
   - Get your API key
   - Update `YandexMapsService.php` to use the official API

2. **Option B:** Implement web scraping properly
   - Use proper rate limiting
   - Implement caching to reduce requests
   - Respect Yandex's terms of service

### URL Format

The application expects Yandex Maps URLs in this format:
```
https://yandex.ru/maps/org/organization_name/[ORGANIZATION_ID]/reviews/
```

The `ORGANIZATION_ID` is automatically extracted from the URL.