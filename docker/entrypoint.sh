#!/bin/bash
set -e

# Function to check if database is ready
wait_for_database() {
    echo "Waiting for database connection..."
    local max_attempts=60  # Increased from 30
    local attempt=1
    
    while [ $attempt -le $max_attempts ]; do
        echo "Attempt $attempt/$max_attempts: Testing database connection..."
        
        # Test database connection using Laravel's database configuration
        if php -r "
            try {
                \$pdo = new PDO('mysql:host=${DB_HOST};port=${DB_PORT};dbname=${DB_DATABASE}', '${DB_USERNAME}', '${DB_PASSWORD}');
                \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                \$pdo->query('SELECT 1');
                echo 'Database connection successful!';
                exit(0);
            } catch (Exception \$e) {
                echo 'Database connection failed: ' . \$e->getMessage();
                exit(1);
            }
        " 2>/dev/null; then
            echo "Database connection established!"
            return 0
        fi
        
        echo "Database not ready (attempt $attempt/$max_attempts)..."
        sleep 5  # Increased sleep time
        ((attempt++))
    done
    
    echo "Failed to connect to database after $max_attempts attempts"
    echo "Database connection details:"
    echo "  Host: ${DB_HOST:-localhost}"
    echo "  Port: ${DB_PORT:-3306}"
    echo "  Database: ${DB_DATABASE:-laravel}"
    echo "  Username: ${DB_USERNAME:-root}"
    
    # Try to get more diagnostic info
    echo "Attempting to ping database host..."
    ping -c 3 ${DB_HOST:-localhost} || echo "Cannot ping database host"
    
    return 1
}

# Function to check if this instance should be the leader
check_leader_election() {
    local leader_type="$1"
    local ttl="${2:-${LEADER_ELECTION_TTL:-600}}"
    
    # Check if leader election is enabled
    if [ "$LEADER_ELECTION_ENABLED" != "true" ]; then
        echo "Leader election disabled - running as single instance"
        return 0
    fi
    
    echo "Checking leader election for $leader_type (TTL: ${ttl}s)..."
    
    # First, create the leader election table if it doesn't exist
    php artisan migrate --path=database/migrations/2024_01_01_000005_create_instance_leaders_table.php --force 2>/dev/null || true
    
    # Try to become leader
    if php leader_election.php "$leader_type" "$ttl"; then
        echo "✓ This instance is the leader for $leader_type"
        return 0
    else
        echo "✗ This instance is not the leader for $leader_type"
        return 1
    fi
}

# Function to run database migrations (only on leader)
run_migrations() {
    echo "Checking if this instance should run migrations..."
    
    # Check if this instance is the migration leader
    if check_leader_election "migration" 600; then
        echo "✓ Running database migrations as leader..."
        php artisan migrate --force
        
        # Check if seeders should be run (only if SEED_DATABASE env var is set)
        if [ "$SEED_DATABASE" = "true" ]; then
            echo "Running database seeders as leader..."
            php artisan db:seed --force
        fi
        
        echo "✓ Migration leadership completed"
    else
        echo "⏳ Skipping migrations - another instance is the leader"
        echo "Waiting for leader to complete migrations..."
        
        # Wait for migrations to complete by checking migration status
        local max_wait=300  # 5 minutes
        local waited=0
        
        while [ $waited -lt $max_wait ]; do
            if php artisan migrate:status --quiet 2>/dev/null; then
                echo "✓ Migrations completed by leader"
                break
            fi
            echo "Still waiting for migrations to complete... ($waited/$max_wait seconds)"
            sleep 10
            waited=$((waited + 10))
        done
        
        if [ $waited -ge $max_wait ]; then
            echo "⚠️  Warning: Timed out waiting for migrations to complete"
        fi
    fi
}

# Function to optimize Laravel application
optimize_application() {
    echo "Optimizing Laravel application..."
    
    # Always clear caches first to ensure fresh start
    echo "Clearing caches..."
    php artisan config:clear
    php artisan route:clear
    php artisan view:clear
    php artisan cache:clear
    
    # Only cache in production for better performance
    if [ "$APP_ENV" = "production" ]; then
        echo "Caching for production..."
        php artisan config:cache
        php artisan route:cache
        php artisan view:cache
    else
        echo "Skipping cache in non-production environment for better debugging"
    fi
    
    # Create storage link if it doesn't exist
    if [ ! -L "/var/www/html/public/storage" ]; then
        echo "Creating storage symlink..."
        php artisan storage:link
    fi
    
    # Ensure frontend assets are available
    if [ ! -d "/var/www/html/public/build" ] && [ "$APP_ENV" = "production" ]; then
        echo "Warning: Frontend assets not found. Run 'npm run build' if needed."
    fi
}

# Function to set proper permissions
set_permissions() {
    echo "Setting proper permissions..."
    
    # Only change ownership of files we need, excluding .git and other VCS files
    find /var/www/html -type f -name "*.php" -exec chown www-data:www-data {} \; 2>/dev/null || true
    find /var/www/html -type d -not -path "*/.git*" -not -path "*/node_modules*" -exec chown www-data:www-data {} \; 2>/dev/null || true
    
    # Set directory permissions
    find /var/www/html -type d -not -path "*/.git*" -not -path "*/node_modules*" -exec chmod 755 {} \; 2>/dev/null || true
    
    # Create required directories if they don't exist first
    echo "Creating storage directory structure..."
    mkdir -p /var/www/html/storage/logs 2>/dev/null || true
    mkdir -p /var/www/html/storage/framework/cache/data 2>/dev/null || true
    mkdir -p /var/www/html/storage/framework/sessions 2>/dev/null || true
    mkdir -p /var/www/html/storage/framework/views 2>/dev/null || true
    mkdir -p /var/www/html/storage/app/public 2>/dev/null || true
    mkdir -p /var/www/html/storage/debugbar 2>/dev/null || true
    mkdir -p /var/www/html/bootstrap/cache 2>/dev/null || true
    
    # Check if storage is mounted (Elastic Beanstalk scenario)
    if mountpoint -q /var/www/html/storage 2>/dev/null; then
        echo "✓ Storage directory is mounted from host - applying permissions to mounted volume"
        IS_MOUNTED=true
    else
        echo "✓ Storage directory is NOT mounted - using container storage"
        IS_MOUNTED=false
    fi
    
    # Ensure storage and cache directories have proper permissions
    # This works for both mounted and non-mounted scenarios
    if [ -d "/var/www/html/storage" ]; then
        echo "Setting ownership on storage directory (running as $(whoami))..."
        
        # Try to change ownership - this is critical
        if chown -R www-data:www-data /var/www/html/storage 2>/dev/null; then
            echo "✓ Successfully changed ownership of storage directory"
        else
            echo "⚠️  Failed to change ownership - trying alternative method"
            # If we can't chown, at least try to make it world-writable
            chmod -R 777 /var/www/html/storage 2>/dev/null || {
                echo "❌ CRITICAL: Cannot set permissions on storage directory!"
                echo "This will likely cause errors. Check volume mount permissions."
            }
        fi
        
        # Set very permissive permissions to ensure writes work
        echo "Setting permissions on storage directory..."
        if chmod -R 777 /var/www/html/storage 2>/dev/null; then
            echo "✓ Successfully set 777 permissions on storage"
        else
            echo "❌ Failed to set permissions on storage directory"
        fi
        
        # Extra step: ensure all subdirectories are writable
        find /var/www/html/storage -type d -exec chmod 777 {} \; 2>/dev/null || true
        find /var/www/html/storage -type f -exec chmod 666 {} \; 2>/dev/null || true
    else
        echo "❌ CRITICAL: /var/www/html/storage directory does not exist!"
        exit 1
    fi
    
    if [ -d "/var/www/html/bootstrap/cache" ]; then
        chown -R www-data:www-data /var/www/html/bootstrap/cache 2>/dev/null || true
        chmod -R 777 /var/www/html/bootstrap/cache 2>/dev/null || true
    fi
    
    # Ensure log file can be created
    echo "Creating and configuring log file..."
    if touch /var/www/html/storage/logs/laravel.log 2>/dev/null; then
        echo "✓ Successfully created laravel.log"
        chown www-data:www-data /var/www/html/storage/logs/laravel.log 2>/dev/null || true
        chmod 666 /var/www/html/storage/logs/laravel.log 2>/dev/null || true
    else
        echo "⚠️  Could not create laravel.log - will try to create on first write"
    fi
    
    # Show final permissions for debugging
    echo ""
    echo "=== Final Permission Check ==="
    echo "Storage directory:"
    ls -lah /var/www/html/storage/ 2>/dev/null || echo "Could not list storage directory"
    echo ""
    echo "Logs directory:"
    ls -lah /var/www/html/storage/logs/ 2>/dev/null || echo "Could not list logs directory"
    echo ""
    echo "Framework directory:"
    ls -lah /var/www/html/storage/framework/ 2>/dev/null || echo "Could not list framework directory"
    echo ""
    
    # Test write permissions
    echo "Testing write permissions..."
    TEST_FILE="/var/www/html/storage/logs/permission-test-$(date +%s).txt"
    if echo "test" > "$TEST_FILE" 2>/dev/null; then
        echo "✓ Write test successful!"
        rm "$TEST_FILE" 2>/dev/null || true
    else
        echo "❌ CRITICAL: Cannot write to storage/logs directory!"
        echo "Permissions test failed. Laravel will not be able to write logs."
    fi
    
    echo "=== Permission Setup Completed ==="
    echo ""
}

# Function to setup environment file
setup_environment() {
    echo "Setting up environment file..."
    
    # Check if .env file exists
    if [ ! -f "/var/www/html/.env" ]; then
        if [ -f "/var/www/html/.env.docker" ]; then
            echo "Copying .env.docker to .env..."
            cp /var/www/html/.env.docker /var/www/html/.env
        elif [ -f "/var/www/html/.env.example" ]; then
            echo "Copying .env.example to .env..."
            cp /var/www/html/.env.example /var/www/html/.env
        else
            echo "No .env template found, creating basic .env..."
            cat > /var/www/html/.env << EOF
APP_NAME=Cashtics
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=\${DB_HOST:-localhost}
DB_PORT=\${DB_PORT:-3306}
DB_DATABASE=\${DB_DATABASE:-cashtics}
DB_USERNAME=\${DB_USERNAME:-root}
DB_PASSWORD=\${DB_PASSWORD:-}

CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=sqs
REDIS_HOST=\${REDIS_HOST:-localhost}
REDIS_PORT=\${REDIS_PORT:-6379}
EOF
        fi
    fi
    
    # Generate APP_KEY if it's empty or contains the command template
    if ! grep -q "^APP_KEY=base64:" /var/www/html/.env 2>/dev/null || grep -q "base64:\$(openssl" /var/www/html/.env 2>/dev/null; then
        echo "Generating new APP_KEY..."
        APP_KEY="base64:$(openssl rand -base64 32)"
        
        # Use a safer method to update the .env file
        if [ -f "/var/www/html/.env" ]; then
            # Create a temporary file and replace atomically
            TEMP_FILE=$(mktemp /tmp/env.XXXXXX)
            if grep -q "^APP_KEY=" /var/www/html/.env; then
                # Replace existing APP_KEY line
                sed "s|^APP_KEY=.*|APP_KEY=${APP_KEY}|" /var/www/html/.env > "$TEMP_FILE"
            else
                # Add APP_KEY line
                cp /var/www/html/.env "$TEMP_FILE"
                echo "APP_KEY=${APP_KEY}" >> "$TEMP_FILE"
            fi
            
            # Atomic replace using cp instead of mv to avoid "device busy" errors
            cp "$TEMP_FILE" /var/www/html/.env
            rm "$TEMP_FILE"
        else
            echo "APP_KEY=${APP_KEY}" >> /var/www/html/.env
        fi
    fi
    
    # Set proper permissions for .env file
    chown www-data:www-data /var/www/html/.env 2>/dev/null || true
    chmod 644 /var/www/html/.env 2>/dev/null || true
}

# Function to setup required files for seeders
setup_seeder_files() {
    echo "Setting up files required for seeders..."
    
    # Create storage/app/public directory if it doesn't exist
    mkdir -p /var/www/html/storage/app/public 2>/dev/null || true
    
    # Copy image.png from public directory to storage for seeder
    if [ -f "/var/www/html/public/images/components/images/image.png" ]; then
        echo "Copying image.png to storage directory for seeder..."
        cp /var/www/html/public/images/components/images/image.png /var/www/html/storage/app/public/image.png
        chown www-data:www-data /var/www/html/storage/app/public/image.png 2>/dev/null || true
        chmod 644 /var/www/html/storage/app/public/image.png 2>/dev/null || true
    else
        echo "Warning: image.png not found in public directory. Seeder may fail."
    fi
}

# Main execution
main() {
    echo "Starting Laravel application initialization..."
    
    # Setup environment file
    setup_environment
    
    # Setup required files for seeders
    setup_seeder_files
    
    # Set permissions
    set_permissions
    
    # Wait for database
    wait_for_database
    
    # Run migrations
    run_migrations
    
    # Optimize application
    optimize_application
    
    echo "Laravel application initialized successfully!"
    echo "Starting supervisor..."
    
    # Start supervisor
    exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
}

# Run main function
main "$@"
