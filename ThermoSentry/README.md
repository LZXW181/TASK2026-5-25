# ThermoSentry DC Monitor

Real-time environmental monitoring system for data center facility teams.

## Quick Start

1. Clone the repository
2. Run `docker compose up`
3. Access the application at http://localhost:3000

## Default Credentials

- Username: admin
- Password: Admin12345

## Features

- Real-time thermal monitoring with color-coded heatmaps
- Predictive alerting (30-minute temperature projections)
- Cooling Efficiency Index (CEI) calculations
- PUE calculator for facility engineers
- Compliance report generation
- Role-based access control (Admin, Facility Engineer, Viewer)

## Architecture

- Frontend: React + Vite
- Backend: Symfony 6.4 (PHP 8.1+)
- Database: MySQL 8.0
- Real-time: Mercure (WebSocket)

## Testing

```bash
# Run unit tests
./unit_tests/run_tests.sh

# Run API tests
./API_tests/run_api_tests.sh
```

## Documentation

- [Backup & Restore](docs/backup-restore.md)
- [Deployment Guide](docs/deployment.md)
- [WebSocket Integration](docs/websocket-integration.md)