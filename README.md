# IntelliReview

An automated code review platform for SAS programming language that integrates with Git repositories to provide real-time code analysis, quality assurance, and compliance checking.

## 🚀 Features

### Git Integration
- **Multi-Provider Support**: GitHub, GitLab, Bitbucket
- **Real-time Webhooks**: Automatic triggering on PR events
- **OAuth Authentication**: Secure repository access
- **Webhook Management**: Automatic setup and cleanup

### Code Analysis
- **SAS Language Support**: Specialized parser for SAS syntax
- **Rule-Based Engine**: Extensible rule system with categories
- **Multi-Severity Findings**: Error, Warning, and Info levels
- **Customizable Rules**: Repository-specific rule configuration

### Review Process
- **Automated Analysis**: Background processing with Redis queues
- **Pull Request Feedback**: Direct comments and status updates
- **Multiple Report Formats**: HTML, JSON, and PDF reports
- **Retry Mechanism**: Failed review recovery

### Dashboard & Analytics
- **Repository Management**: Connect and configure repositories
- **Review History**: Track all code reviews and findings
- **Analytics Dashboard**: Insights and trends
- **Rule Configuration**: Customize analysis rules

## 🛠️ Technology Stack

### Backend
- **Laravel 12.x**: PHP framework with Eloquent ORM
- **PostgreSQL 16**: Primary database
- **Redis 7**: Queue processing and caching
- **PHP 8.3**: Server-side language

### Frontend
- **React 18**: Component-based UI library
- **TypeScript**: Type-safe JavaScript
- **Inertia.js**: SPA experience with server-side routing
- **Tailwind CSS**: Utility-first CSS framework

### DevOps
- **Docker**: Containerization for consistent deployment
- **Nginx**: Web server and reverse proxy
- **Supervisor**: Process control system
- **Let's Encrypt**: Automatic SSL certificates

## 📁 Project Structure

```
sas-code-review/
├── app/                    # Laravel application code
│   ├── Http/              # Controllers, middleware, requests
│   ├── Models/            # Eloquent models
│   ├── Services/          # Business logic services
│   ├── Jobs/              # Queue jobs
│   └── Policies/          # Authorization policies
├── resources/             # Frontend assets and views
│   └── js/                # React components and pages
├── database/              # Migrations and seeders
├── docker/                # Docker configuration files
├── docs/                  # Documentation
├── tests/                 # Automated tests
└── routes/                # API and web routes
```

## 🚀 Quick Start

### Development Setup
```bash
# Clone the repository
git clone https://github.com/your-username/sas-code-review.git
cd sas-code-review

# Run development setup
./dev-setup.sh
```

### Production Deployment
```bash
# Set up environment variables
cp .env.production .env
# Edit .env with your configuration

# Deploy the application
./deploy.sh
```

## 📖 Documentation

- [Deployment Guide](docs/deployment.md)
- [Architecture Overview](docs/architecture.md)
- [API Documentation](docs/api.md)

## 🔧 Configuration

### Environment Variables
Key configuration variables are documented in `.env.example` and `.env.production`.

### OAuth Setup
Create OAuth applications with your Git providers:
- GitHub: Settings > Developer settings > OAuth Apps
- GitLab: User Settings > Applications
- Bitbucket: Settings > OAuth consumers

## 🧪 Testing

The application includes comprehensive tests:
```bash
# Run all tests
php artisan test

# Run unit tests
php artisan test --testsuite=Unit

# Run feature tests
php artisan test --testsuite=Feature
```

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

For support, please open an issue on the GitHub repository or contact the maintainers.

## 🙏 Acknowledgments

- Laravel community for the excellent framework
- React team for the powerful UI library
- Docker community for containerization tools
- All contributors to the open-source packages used