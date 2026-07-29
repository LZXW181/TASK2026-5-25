# Deployment Documentation

## Prerequisites

- Docker and Docker Compose installed
- Git (for cloning the repository)
- Sufficient system resources (recommend 4GB RAM, 2 CPU cores)
- Network access for pulling Docker images

## Docker Installation

Install Docker and Docker Compose following the official documentation:
- [Docker Engine](https://docs.docker.com/engine/install/)
- [Docker Compose](https://docs.docker.com/compose/install/)

## Environment Configuration

1. Clone the ThermoSentry repository.
2. Copy the example environment file:
   ```
   cp .env.example .env
   ```
3. Edit the `.env` file to configure:
   - Database credentials
   - Application secrets
   - External service integrations
   - Backup storage locations

## Starting the Application

1. Navigate to the project root directory.
2. Build and start the containers:
   ```
   docker-compose up -d --build
   ```
3. Verify all services are running:
   ```
   docker-compose ps
   ```
4. Access the application at `http://localhost:8000` (default port).

## Stopping the Application

To stop the application:
```
docker-compose down
```

To stop and remove volumes (caution: deletes data):
```
docker-compose down -v
```

## Updating the Application

1. Pull the latest changes:
   ```
   git pull origin main
   ```
2. Rebuild and restart the containers:
   ```
   docker-compose up -d --build
   ```
3. Run database migrations if required:
   ```
   docker-compose exec backend python manage.py migrate
   ```
4. Clear cache if necessary:
   ```
   docker-compose exec backend python manage.py clear_cache
   ```