# CyberHunter 🛡️

[![PHP Version](https://img.shields.io/badge/PHP-8.1+-blue.svg)](https://php.net)
[![Slim Framework](https://img.shields.io/badge/Slim-4.x-green.svg)](https://slimframework.com)
[![License](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)
[![Status](https://img.shields.io/badge/Status-Active-brightgreen.svg)](https://github.com/username/CyberHunter)

> **Advanced Log Analysis & Cybersecurity Threat Detection Platform**

CyberHunter is a powerful, real-time cybersecurity log analysis platform designed for security professionals and threat hunters. It provides comprehensive log parsing, threat intelligence, geographical analysis, and interactive dashboards for monitoring security events.

## 🚀 Features

### 📊 **Real-Time Dashboard**
- **Live metrics** with animated counters
- **Geographical threat mapping** with interactive world map
- **Time-series analysis** with 24h activity patterns
- **Top threat sources** with actionable intelligence
- **Real-time activity feed** with advanced filtering

### 🔍 **Advanced Log Analysis**
- **Multi-format support**: Suricata JSON, Apache, pfSense, Windows Security
- **Intelligent parsing** with automatic format detection
- **MITRE ATT&CK mapping** for threat categorization
- **Behavioral analysis** and anomaly detection
- **Export capabilities** (CSV, JSON, TXT)

### 🌍 **Threat Intelligence**
- **GeoIP enrichment** for source localization
- **Reputation scoring** for IP addresses
- **Threat actor profiling** with historical data
- **Campaign correlation** across multiple events
- **IOC extraction** and management

### 🎯 **Interactive Visualizations**
- **Heat maps** for temporal analysis
- **Network graphs** for relationship mapping
- **Sankey diagrams** for attack flow visualization
- **Statistical charts** for trend analysis
- **Customizable dashboards** with drag-and-drop

## 🛠️ Quick Start

### Prerequisites
- PHP 8.1 or higher
- Composer
- SQLite or MySQL
- Web server (Apache/Nginx)

### Installation

1. **Clone the repository**
```bash
git clone https://github.com/your-username/CyberHunter.git
cd CyberHunter
```

2. **Install dependencies**
```bash
composer install
```

3. **Setup environment**
```bash
cp .env.example .env
# Edit .env with your configuration
```

4. **Initialize database**
```bash
php setup/install.php
```

5. **Start the application**
```bash
php -S localhost:3000 -t public/
```

6. **Access the dashboard**
```
http://localhost:3000
```

## 📁 Project Structure

```
CyberHunter/
├── 📂 config/           # Configuration files
├── 📂 data/             # Sample log files
├── 📂 logs/             # Application logs
├── 📂 public/           # Web root
├── 📂 src/              # Source code
│   ├── 📂 Controllers/  # HTTP Controllers
│   ├── 📂 Services/     # Business Logic
│   ├── 📂 Core/         # Core Framework
│   └── 📂 Models/       # Data Models
├── 📂 templates/        # Twig templates
├── 📂 vendor/           # Dependencies
└── 📂 setup/           # Installation scripts
```

## 🎮 Usage Examples

### Upload and Analyze Logs
1. Navigate to `/upload`
2. Select your log file (JSON, CSV, or text format)
3. Wait for automatic parsing and enrichment
4. Access your dashboard at `/dashboard/live/{id}`

### Real-Time Monitoring
```php
// Access live metrics API
GET /api/v1/live/metrics/{file_id}

// Get geographical data
GET /api/v1/data/geomap/{file_id}

// Stream real-time events
GET /api/v1/live/stream/{file_id}
```

### Advanced Analysis
- **Detailed Analysis**: `/analysis/detailed/{id}`
- **Visualizations**: `/visualization/dashboard/{id}`
- **Reports**: Export functionality in multiple formats

## 🛡️ Security Features

### 🚨 **Threat Detection**
- **Signature-based detection** with 15+ rule categories
- **Behavioral analysis** for zero-day threats
- **Machine learning models** for anomaly detection
- **Threat scoring** with severity classification

### 📍 **Geographical Intelligence**
- **Real-time GeoIP** lookup with MaxMind integration
- **Country-based threat patterns** analysis
- **ASN and ISP** information enrichment
- **Geopolitical threat** correlation

### 🔗 **Integration Capabilities**
- **SIEM integration** via REST APIs
- **Threat intelligence feeds** (MISP, STIX/TAXII)
- **Webhook notifications** for critical events
- **Custom alert rules** with flexible conditions

## 📊 Dashboard Previews

### Real-Time Security Dashboard
- **39 Events Analyzed** with 35 Critical threats
- **29 Unique Sources** from 8 countries
- **Live geographical map** with threat indicators
- **Interactive time-series** charts

### Detailed Analysis Interface
- **Advanced filtering** by IP, signature, severity
- **Event timeline** with drill-down capabilities
- **Statistical analysis** with recommendations
- **Export and reporting** tools

## 🤝 Contributing

We welcome contributions! Please see our [Contributing Guide](CONTRIBUTING.md) for details.

### Development Setup
```bash
# Fork the repository
git clone https://github.com/your-username/CyberHunter.git

# Create feature branch
git checkout -b feature/amazing-feature

# Make your changes
git commit -m 'Add amazing feature'

# Push to branch
git push origin feature/amazing-feature

# Open a Pull Request
```

## 📝 Documentation

- [**Installation Guide**](docs/installation.md)
- [**Configuration**](docs/configuration.md)
- [**API Reference**](docs/api.md)
- [**User Manual**](docs/user-guide.md)
- [**Developer Guide**](docs/development.md)

## 🏆 Use Cases

### 🔒 **Security Operations Center (SOC)**
- Monitor security events in real-time
- Correlate threats across multiple sources
- Generate executive dashboards and reports
- Automate threat response workflows

### 🕵️ **Threat Hunting**
- Deep dive into suspicious activities
- Behavioral analysis of threat actors
- Campaign tracking and attribution
- IOC extraction and sharing

### 📈 **Compliance & Reporting**
- Generate compliance reports (PCI DSS, GDPR)
- Track security metrics and KPIs
- Historical analysis and trending
- Executive summary dashboards

## 🎯 Roadmap

### Version 2.0 (Q1 2025)
- [ ] Machine Learning threat detection
- [ ] Advanced threat intelligence integration
- [ ] Multi-tenant support
- [ ] Mobile responsive interface

### Version 2.1 (Q2 2025)
- [ ] Real-time collaboration features
- [ ] Advanced visualization engine
- [ ] Automated response capabilities
- [ ] Cloud deployment options

## 📞 Support

- **Issues**: [GitHub Issues](https://github.com/your-username/CyberHunter/issues)
- **Discussions**: [GitHub Discussions](https://github.com/your-username/CyberHunter/discussions)
- **Documentation**: [Wiki](https://github.com/your-username/CyberHunter/wiki)
- **Email**: support@cyberhunter.com

## 🏷️ License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🙏 Acknowledgments

- **Suricata** for providing excellent security event formatting
- **Chart.js** for beautiful and responsive charts
- **Leaflet.js** for interactive geographical mapping
- **Slim Framework** for lightweight PHP routing
- **Bootstrap** for responsive UI components

## 📈 Stats

![GitHub stars](https://img.shields.io/github/stars/username/CyberHunter?style=social)
![GitHub forks](https://img.shields.io/github/forks/username/CyberHunter?style=social)
![GitHub watchers](https://img.shields.io/github/watchers/username/CyberHunter?style=social)

---

**Made with ❤️ by cybersecurity professionals for the security community**

🛡️ **Stay vigilant, hunt threats, protect what matters** 🛡️
