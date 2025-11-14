# Deployment Guide

This guide covers deploying the CNS Apps application to production environments.

## Pre-Deployment Checklist

- [ ] Environment variables configured
- [ ] Database backups configured
- [ ] SSL certificates configured
- [ ] Monitoring and logging set up
- [ ] CI/CD pipeline configured
- [ ] Load balancer configured (if applicable)
- [ ] Redis persistence configured
- [ ] Database migrations tested

## Production Environment Setup

### 1. Server Requirements

**Minimum Specifications:**
- CPU: 2 cores
- RAM: 4GB
- Storage: 20GB SSD
- OS: Ubuntu 22.04 LTS or similar

**Recommended Specifications:**
- CPU: 4+ cores
- RAM: 8GB+
- Storage: 50GB+ SSD
- OS: Ubuntu 22.04 LTS

### 2. Install Docker

```bash
# Update system
sudo apt-get update
sudo apt-get upgrade -y

# Install Docker
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh

# Install Docker Compose
sudo apt-get install docker-compose-plugin

# Add user to docker group
sudo usermod -aG docker $USER
```

### 3. Application Deployment

```bash
# Clone repository
git clone <repository-url> /var/www/cns-apps
cd /var/www/cns-apps

# Copy and configure environment
cp .env.example .env
nano .env  # Edit with production values

# Build and start services
docker-compose -f docker-compose.production.yml build
docker-compose -f docker-compose.production.yml up -d

# Generate application key
docker-compose -f docker-compose.production.yml exec app php artisan key:generate

# Run migrations
docker-compose -f docker-compose.production.yml exec app php artisan migrate --force

# Optimize application
docker-compose -f docker-compose.production.yml exec app php artisan config:cache
docker-compose -f docker-compose.production.yml exec app php artisan route:cache
docker-compose -f docker-compose.production.yml exec app php artisan view:cache
```

### 4. Database Configuration

#### PostgreSQL Setup

```bash
# Create database
docker-compose -f docker-compose.production.yml exec postgres psql -U postgres
CREATE DATABASE cns_apps;
CREATE USER cns_user WITH ENCRYPTED PASSWORD 'your_password';
GRANT ALL PRIVILEGES ON DATABASE cns_apps TO cns_user;
\q
```

#### MongoDB Setup

```bash
# Create database and user
docker-compose -f docker-compose.production.yml exec mongodb mongosh
use cns_apps
db.createUser({
  user: "cns_user",
  pwd: "your_password",
  roles: [{ role: "readWrite", db: "cns_apps" }]
})
exit
```

### 5. SSL/TLS Configuration

Caddy automatically handles SSL certificates via Let's Encrypt. Update your `Caddyfile`:

```
your-domain.com {
    reverse_proxy app:8000 {
        lb_policy least_conn
        health_uri /api/health
        health_interval 10s
    }

    encode gzip zstd

    # Security headers
    header {
        Strict-Transport-Security "max-age=31536000; includeSubDomains; preload"
        X-Content-Type-Options "nosniff"
        X-Frame-Options "SAMEORIGIN"
    }
}
```

### 6. Monitoring and Logging

#### Application Logs

```bash
# View application logs
docker-compose -f docker-compose.production.yml logs -f app

# View all services logs
docker-compose -f docker-compose.production.yml logs -f
```

#### Health Monitoring

Set up monitoring for the `/api/health` endpoint:

```bash
# Test health endpoint
curl https://your-domain.com/api/health
```

## Scaling Considerations

### Horizontal Scaling

To scale Octane workers:

```yaml
services:
  app:
    deploy:
      replicas: 3  # Run 3 instances
```

### Load Balancing

Configure your load balancer to distribute traffic across multiple app instances. Health check endpoint: `/api/health`

### Database Scaling

- **PostgreSQL**: Consider read replicas for heavy read workloads
- **MongoDB**: Use replica sets for high availability
- **Redis**: Configure Redis Sentinel or Cluster for high availability

## Backup Strategy

### Database Backups

**PostgreSQL:**
```bash
# Automated backup script
#!/bin/bash
docker-compose -f docker-compose.production.yml exec -T postgres \
  pg_dump -U postgres cns_apps | gzip > /backups/cns_apps_$(date +%Y%m%d_%H%M%S).sql.gz
```

**MongoDB:**
```bash
# Automated backup script
#!/bin/bash
docker-compose -f docker-compose.production.yml exec -T mongodb \
  mongodump --db=cns_apps --archive | gzip > /backups/mongodb_$(date +%Y%m%d_%H%M%S).archive.gz
```

### Application Backups

```bash
# Backup application files
tar -czf /backups/app_$(date +%Y%m%d_%H%M%S).tar.gz \
  --exclude='vendor' \
  --exclude='node_modules' \
  --exclude='storage/logs/*' \
  /var/www/cns-apps
```

## Updates and Maintenance

### Application Updates

```bash
# Pull latest changes
cd /var/www/cns-apps
git pull origin main

# Rebuild containers
docker-compose -f docker-compose.production.yml build

# Run migrations
docker-compose -f docker-compose.production.yml exec app php artisan migrate --force

# Clear and rebuild caches
docker-compose -f docker-compose.production.yml exec app php artisan optimize:clear
docker-compose -f docker-compose.production.yml exec app php artisan optimize

# Restart services
docker-compose -f docker-compose.production.yml up -d
```

### Zero-Downtime Deployments

For zero-downtime deployments, use a blue-green or rolling deployment strategy:

1. Deploy new version to standby servers
2. Run health checks
3. Switch load balancer to new servers
4. Keep old version running until verified
5. Decommission old version

## FrankenPHP Migration

### Why Migrate to FrankenPHP?

- **Simplified Architecture**: Combines Caddy + PHP runtime in one process
- **Better Performance**: Lower memory footprint and faster response times
- **Reduced Complexity**: Fewer containers to manage
- **Modern Features**: Built-in HTTP/2, HTTP/3, and automatic HTTPS

### Migration Steps

1. **Update Dockerfile**:
```dockerfile
FROM dunglas/frankenphp:latest-php8.3

# Copy application
COPY . /app

# Install dependencies
RUN install-php-extensions pdo_pgsql pgsql mongodb redis

# Configure FrankenPHP
COPY Caddyfile /etc/caddy/Caddyfile

EXPOSE 80 443

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
```

2. **Update Caddyfile** for FrankenPHP:
```
{
    frankenphp
}

your-domain.com {
    root * /app/public
    encode zstd br gzip
    php_server
}
```

3. **Update docker-compose.yml**:
```yaml
services:
  app:
    build:
      context: .
      dockerfile: Dockerfile.frankenphp
    ports:
      - "80:80"
      - "443:443"
```

4. **Test and Deploy**:
```bash
# Test locally
docker-compose -f docker-compose.frankenphp.yml up

# Deploy to production
docker-compose -f docker-compose.frankenphp.yml up -d
```

## Troubleshooting

### Container Issues

```bash
# Check container status
docker-compose -f docker-compose.production.yml ps

# Restart specific service
docker-compose -f docker-compose.production.yml restart app

# View logs
docker-compose -f docker-compose.production.yml logs app
```

### Performance Issues

```bash
# Check resource usage
docker stats

# Increase Octane workers
# Edit config/octane.php and restart
docker-compose -f docker-compose.production.yml restart app
```

### Database Connection Issues

```bash
# Test PostgreSQL connection
docker-compose -f docker-compose.production.yml exec app php artisan tinker
>>> DB::connection('pgsql')->getPdo();

# Test MongoDB connection
>>> DB::connection('mongodb')->getMongoDB();
```

## Security Best Practices

1. **Use Strong Passwords**: For all database users and Redis
2. **Keep Software Updated**: Regularly update Docker images and dependencies
3. **Use Firewall**: Configure UFW or similar
4. **Enable HTTPS Only**: Force HTTPS for all connections
5. **Regular Backups**: Automated daily backups with offsite storage
6. **Monitor Logs**: Set up log aggregation and alerting
7. **Limit Access**: Use VPN or IP whitelist for admin panel
8. **Regular Security Audits**: Review configurations and access logs

## Support

For deployment issues, contact the development team or refer to:
- Laravel Documentation: https://laravel.com/docs
- Docker Documentation: https://docs.docker.com
- Caddy Documentation: https://caddyserver.com/docs
