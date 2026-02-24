Laravel Project Setup Guide
This guide provides step-by-step instructions to set up and run a Laravel project on your local device.
Prerequisites
Before you begin, ensure you have the following software installed on your system:

PHP (version 8.1 or higher)
Laravel requires PHP 8.1 or above. Download and install from php.net.


Composer
Composer is a dependency manager for PHP. Install it from getcomposer.org.


Node.js and NPM
Required for managing frontend dependencies. Download from nodejs.org.


Database
Options include MySQL, PostgreSQL, SQLite, or SQL Server. Install one:
MySQL: Download from mysql.com.
PostgreSQL: Download from postgresql.org.
SQLite: Usually included with PHP, or download from sqlite.org.




Git
For cloning the repository. Install from git-scm.com.


Code Editor
Recommended: Visual Studio Code, PHPStorm, or any editor of your choice.



Installation Steps
Follow these steps to set up and run the Laravel project:

Clone the Repository

Clone the project repository to your local machine using Git:git clone <repository-url>


Replace <repository-url> with the actual repository URL (e.g., https://github.com/username/project.git).
Navigate to the project directory:cd <project-directory>




Install PHP Dependencies

Run the following command to install Laravel's PHP dependencies via Composer:composer install




Install Frontend Dependencies

Install Node.js dependencies using NPM:npm install




Set Up Environment File

Copy the .env.example file to create a .env file:cp .env.example .env


Open the .env file in a text editor and configure the following settings:
Database Configuration: Update the database connection details (e.g., DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD).Example for MySQL:DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password


Application Key: Generate a new application key:php artisan key:generate






Set Up the Database

Create a database in your database management system (e.g., MySQL, PostgreSQL).
Run migrations to set up the database schema:php artisan migrate


(Optional) Seed the database with sample data if applicable:php artisan db:seed




Build Frontend Assets

Compile frontend assets (CSS, JavaScript) using Laravel Vite:npm run dev


For production, use:npm run build




Run the Laravel Development Server

Start the Laravel development server:php artisan serve


By default, the application will be available at http://localhost:8000.



Additional Commands

Clear Cache (if you encounter issues):
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear


Run Tests (if the project includes tests):
php artisan test


Queue Processing (if the project uses queues):
php artisan queue:work



Troubleshooting

Composer issues: Ensure Composer is updated:composer self-update


Permission issues: Set appropriate permissions for storage and cache directories:chmod -R 775 storage bootstrap/cache


Database connection errors: Verify your .env database credentials and ensure the database server is running.
Node.js issues: Ensure Node.js and NPM versions are compatible. Update NPM if needed:npm install -g npm



AWS Deployment Configuration

This project is configured for deployment on Amazon AWS with the following proxy and security settings:

### Proxy Configuration
- **TrustProxies Middleware**: Configured to trust all proxies (`*`) for AWS load balancers
- **Header Handling**: Supports AWS ELB headers including `X-Forwarded-For`, `X-Forwarded-Host`, `X-Forwarded-Port`, `X-Forwarded-Proto`, and `X-Forwarded-AWS-ELB`
- **HTTPS Enforcement**: Automatic HTTPS redirection in production environment

### Security Settings
- **Secure Cookies**: Session cookies are automatically secured in production (`SESSION_SECURE_COOKIE=true`)
- **HTTPS Only**: Production environment enforces HTTPS connections
- **Proxy Trust**: All AWS load balancer proxies are trusted for proper header forwarding

### Deployment Files
- `deploy-infra.sh`: Infrastructure deployment script
- `terraform/`: Infrastructure as Code configuration for AWS resources
- `docker/`: Container configuration for AWS deployment

### Environment Variables for AWS
The following environment variables are automatically configured for AWS deployment:
- `APP_ENV=production`
- `SESSION_SECURE_COOKIE=true`
- `APP_URL`: Automatically set to HTTPS URL when domain is configured

Development Notes

PHP Version: Ensure your PHP version matches the project's requirements (check composer.json for specifics).
Laravel Version: Check the Laravel version in composer.json to ensure compatibility with your PHP version.
Environment: Use a local development environment like Laravel Valet, Homestead, or Docker for advanced setups.

Contributing
To contribute to this project:

Fork the repository.
Create a new branch (git checkout -b feature/your-feature).
Commit your changes (git commit -m 'Add your feature').
Push to the branch (git push origin feature/your-feature).
Open a pull request.

License
This project is licensed under the MIT License. See the LICENSE file for details.
