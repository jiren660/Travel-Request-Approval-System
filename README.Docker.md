# Docker Deployment Guide

## Prerequisites
- Docker installed on your system
- Docker Compose installed

## Quick Start

### 1. Build and Start Containers
```bash
docker-compose up -d
```

### 2. Access the Application
- **Web Application**: http://localhost:8080
- **PHPMyAdmin**: http://localhost:8081

### 3. Database Configuration
The application will connect to the MySQL database with these credentials:
- Host: db
- Database: travelrequestapprovalsystem
- User: root
- Password: rootpassword

**Note**: Update `classes/database.php` to use environment variables or Docker service names if needed.

## Container Management

### Stop Containers
```bash
docker-compose down
```

### Stop and Remove Volumes (WARNING: This deletes all database data)
```bash
docker-compose down -v
```

### View Logs
```bash
# All services
docker-compose logs -f

# Specific service
docker-compose logs -f web
docker-compose logs -f db
```

### Rebuild Containers
```bash
docker-compose up -d --build
```

## Database Setup

1. Access PHPMyAdmin at http://localhost:8081
2. Login with:
   - Username: root
   - Password: rootpassword
3. Import your database schema or run your SQL scripts

Alternatively, you can import SQL directly:
```bash
docker exec -i travel-request-db mysql -uroot -prootpassword travelrequestapprovalsystem < your_database.sql
```

## Production Deployment

### Building for Production
For production, you should:

1. Update database credentials in `classes/database.php`
2. Remove development volumes from `docker-compose.yml`
3. Use environment variables for sensitive data
4. Build the image:

```bash
docker build -t travel-request-app:prod .
```

### Running Production Container
```bash
docker run -d \
  -p 80:80 \
  -e DB_HOST=your-db-host \
  -e DB_USER=your-db-user \
  -e DB_PASSWORD=your-db-password \
  -e DB_NAME=travelrequestapprovalsystem \
  --name travel-request-app \
  travel-request-app:prod
```

## Troubleshooting

### Permission Issues
```bash
docker exec travel-request-app chown -R www-data:www-data /var/www/html
```

### Database Connection Issues
Check if the database container is running:
```bash
docker-compose ps
```

Check database logs:
```bash
docker-compose logs db
```

### Apache Issues
Check Apache logs:
```bash
docker exec travel-request-app tail -f /var/log/apache2/error.log
```

## Notes
- The application files are mounted as volumes in development mode for live editing
- Database data persists in Docker volumes even after containers are stopped
- PHPMyAdmin is included for easy database management (remove in production)
