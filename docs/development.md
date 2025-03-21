# Development Guide

## Overview
This guide provides information for developers working on the advertising system. It covers setup, architecture, coding standards, and best practices.

## Prerequisites
- PHP 8.1 or higher
- MySQL 8.0 or higher
- Composer
- Node.js and npm (for frontend development)
- Git

## Setup

### 1. Clone the Repository
```bash
git clone <repository-url>
cd <project-directory>
```

### 2. Install Dependencies
```bash
composer install
npm install
```

### 3. Environment Setup
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Configure Database
Edit `.env` file with your database credentials:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### 5. Run Migrations
```bash
php artisan migrate
```

### 6. Seed Database (Optional)
```bash
php artisan db:seed
```

## Project Structure

### Key Directories
```
app/
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       └── AdvertisingController.php
│   └── Requests/
├── Models/
│   ├── Advertiser.php
│   ├── AdCampaign.php
│   ├── AdSpace.php
│   └── AdPlacement.php
├── Services/
│   └── AdvertisingService.php
└── Policies/
    └── AdvertisingPolicy.php
```

## Architecture

### Models
The advertising system consists of four main models:

1. **Advertiser**
   - Represents an advertising company or individual
   - Manages balance and campaign ownership
   - Has many campaigns

2. **AdCampaign**
   - Represents an advertising campaign
   - Contains budget, targeting, and creative assets
   - Belongs to an advertiser
   - Has many placements

3. **AdSpace**
   - Represents available advertising spaces
   - Defines specifications and pricing
   - Has many placements

4. **AdPlacement**
   - Represents a bid/placement for an ad space
   - Links campaign to space
   - Tracks performance metrics
   - Belongs to campaign and space

### Services
The `AdvertisingService` handles all business logic for:
- Creating and managing advertisers
- Creating and managing campaigns
- Placing bids on ad spaces
- Updating placement statuses
- Processing placement completion
- Retrieving metrics and analytics

### Policies
The `AdvertisingPolicy` defines authorization rules for:
- Creating, viewing, updating, and deleting advertisers
- Managing campaigns
- Managing ad spaces
- Placing bids
- Managing placements
- Viewing metrics

## Coding Standards

### PHP Standards
- Follow PSR-12 coding style
- Use type hints and return types
- Document all public methods with PHPDoc
- Use dependency injection
- Follow SOLID principles

### Database Standards
- Use migrations for all database changes
- Include foreign key constraints
- Use soft deletes where appropriate
- Index frequently queried columns
- Use appropriate column types and lengths

### API Standards
- Use RESTful conventions
- Return consistent response formats
- Include proper HTTP status codes
- Validate all input data
- Handle errors gracefully

## Testing

### Unit Tests
```bash
php artisan test --filter=AdvertisingServiceTest
```

### Feature Tests
```bash
php artisan test --filter=AdvertisingControllerTest
```

### Test Coverage
```bash
php artisan test --coverage-html coverage
```

## Deployment

### Production Checklist
1. Update environment variables
2. Run migrations
3. Clear cache and config
4. Optimize autoloader
5. Set proper permissions
6. Configure web server
7. Set up SSL certificate
8. Configure backup system

### Performance Optimization
1. Enable query caching
2. Configure Redis for session storage
3. Set up CDN for static assets
4. Enable compression
5. Configure proper indexes

## Monitoring

### Logging
- Use Laravel's logging system
- Log all important events
- Monitor error rates
- Track performance metrics

### Metrics
- Monitor API response times
- Track database query performance
- Monitor memory usage
- Track error rates

## Security

### Best Practices
1. Validate all input data
2. Use prepared statements
3. Implement rate limiting
4. Use proper authentication
5. Follow OWASP guidelines
6. Regular security audits

### Authentication
- Use JWT tokens
- Implement refresh tokens
- Set proper token expiration
- Use secure password hashing

## Troubleshooting

### Common Issues
1. Database connection issues
2. Cache problems
3. Permission issues
4. API rate limiting
5. Performance bottlenecks

### Debug Tools
- Laravel Telescope
- Laravel Debugbar
- Database query logging
- Error tracking services

## Contributing

### Workflow
1. Create feature branch
2. Make changes
3. Write tests
4. Update documentation
5. Submit pull request

### Code Review
- Follow coding standards
- Include tests
- Update documentation
- Check for security issues
- Review performance impact

## Support

### Getting Help
- Check documentation
- Review existing issues
- Contact team lead
- Submit bug report

### Resources
- Laravel documentation
- PHP documentation
- MySQL documentation
- API documentation 