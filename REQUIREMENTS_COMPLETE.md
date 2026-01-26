# 🎯 CYBERHUNTER - EVERYTHING YOU NEED FOR NEW PC

## 🚀 **SUPER QUICK SUMMARY**

Pour faire tourner CyberHunter sur un autre PC, vous avez besoin de :

### **⚡ REQUIREMENTS (3 things only)**
1. **PHP 8.1+** (with extensions: pdo, sqlite, curl, mbstring, json)
2. **Composer** (PHP package manager)
3. **Web browser**

### **📦 INSTALLATION (3 steps)**
```bash
# 1. Download/clone the project
git clone https://github.com/Mohamed-abidi-95/CyberHunter.git

# 2. Run auto-installer
install.bat    # Windows
./install.sh   # Linux/macOS

# 3. Start server
php -S localhost:3000 -t public/
```

**Open browser: http://localhost:3000** ✅

---

## 📋 **DETAILED REQUIREMENTS**

### **💻 Operating System**
- ✅ **Windows 10/11** (recommended)
- ✅ **Linux** (Ubuntu 20.04+, CentOS 8+)
- ✅ **macOS** (10.15+)

### **🐘 PHP 8.1 or Higher**
- **Download**: https://php.net/downloads
- **Required extensions** (usually included):
  - `php-pdo` (database)
  - `php-pdo-sqlite` (SQLite support)
  - `php-curl` (HTTP requests)
  - `php-mbstring` (string handling)
  - `php-json` (JSON support)
  - `php-fileinfo` (file type detection)
  - `php-openssl` (security)

### **🎼 Composer**
- **Download**: https://getcomposer.org/
- **Windows**: Composer-Setup.exe
- **Linux/macOS**: Command line installation

### **💾 Database**
- **SQLite** (included, no setup needed)
- **OR MySQL** (optional, for advanced use)

---

## 🛠️ **INSTALLATION METHODS**

### **Method 1: Automatic (Easiest)**

**Windows:**
1. Download project ZIP or clone repository
2. Double-click `install.bat`
3. Follow prompts
4. Start with `php -S localhost:3000 -t public/`

**Linux/macOS:**
1. Download/clone project
2. Run `chmod +x install.sh && ./install.sh`
3. Start with `php -S localhost:3000 -t public/`

### **Method 2: Manual Installation**

```bash
# 1. Get project
git clone https://github.com/Mohamed-abidi-95/CyberHunter.git
cd CyberHunter

# 2. Install PHP dependencies
composer install --no-dev --optimize-autoloader

# 3. Setup environment
cp .env.example .env

# 4. Initialize database
php setup/install.php

# 5. Start server
php -S localhost:3000 -t public/
```

### **Method 3: Web Server Deployment**

For production use with Apache/Nginx:
1. Point document root to `public/` directory
2. Configure virtual host
3. Set file permissions (Linux/macOS)
4. Enable SSL/HTTPS

---

## 📁 **WHAT'S INCLUDED**

### **🎯 Core Application**
```
CyberHunter/
├── 🛠️ install.bat/.sh     # Auto-installation scripts
├── 📄 composer.json        # PHP dependencies list
├── ⚙️ .env.example        # Configuration template
├── 🗄️ setup/install.php   # Database setup script
├── 🌐 public/             # Web root (start here)
├── 💾 src/                # Application source code
├── 🎨 templates/          # User interface files
├── 📊 data/               # Sample log files
└── 📚 docs/               # Documentation
```

### **🎮 Features Ready to Use**
- ✅ **Real-time Security Dashboard** with animated metrics
- ✅ **Interactive World Map** showing attack sources
- ✅ **Multi-format Log Parser** (Suricata, Apache, pfSense, Windows)
- ✅ **Time-series Analysis** with 24-hour patterns
- ✅ **Threat Intelligence** with MITRE ATT&CK mapping
- ✅ **Export Reports** (CSV, JSON, TXT formats)
- ✅ **REST APIs** for integrations
- ✅ **Responsive Interface** works on desktop/tablet/mobile

---

## 🧪 **TESTING YOUR INSTALLATION**

### **✅ Verification Checklist**
1. ✅ **PHP version check**: `php -v` (should be 8.1+)
2. ✅ **Composer check**: `composer --version`
3. ✅ **Start application**: `php -S localhost:3000 -t public/`
4. ✅ **Open browser**: http://localhost:3000
5. ✅ **Upload test file**: Use `data/realistic_security_logs.log`
6. ✅ **View dashboard**: Should show metrics and charts

### **🔍 Sample Data Included**
- **realistic_security_logs.log** - 39 security events for testing
- **Sample Suricata JSON** logs
- **Apache access logs** examples
- **Windows Security** event samples

---

## 🔧 **CONFIGURATION OPTIONS**

### **📝 Environment File (.env)**
```env
# Basic configuration
APP_NAME="CyberHunter"
APP_URL=http://localhost:3000
APP_DEBUG=false

# Database (SQLite by default)
DB_CONNECTION=sqlite
DB_DATABASE=./database.sqlite

# Security
APP_KEY=your-secret-key-32-chars

# Performance
CACHE_ENABLED=true
LOG_LEVEL=info
```

### **🔒 Security Settings**
- Change `APP_KEY` for production
- Set `APP_DEBUG=false` for production
- Configure proper file permissions
- Enable HTTPS/SSL for production

---

## 🆘 **TROUBLESHOOTING**

### **❌ Common Issues & Solutions**

**"PHP command not found"**
```bash
# Install PHP and add to PATH
# Windows: Add C:\php to PATH environment variable
# Linux: sudo apt install php8.1
# macOS: brew install php@8.1
```

**"Composer command not found"**
```bash
# Install Composer globally
# Windows: Download Composer-Setup.exe
# Linux/macOS: curl -sS https://getcomposer.org/installer | php
```

**"Permission denied" (Linux/macOS)**
```bash
# Fix file permissions
chmod -R 755 public/
chmod -R 777 logs/ uploads/ cache/
```

**"Database not found"**
```bash
# Re-run database setup
php setup/install.php
```

**"Port already in use"**
```bash
# Use different port
php -S localhost:8080 -t public/
```

---

## 🎯 **NEXT STEPS AFTER INSTALLATION**

### **🔐 Security (Production)**
1. Edit `.env` file - change APP_KEY
2. Set `APP_DEBUG=false`
3. Configure web server (Apache/Nginx)
4. Enable SSL/HTTPS
5. Set proper file permissions

### **📊 Usage**
1. **Upload logs**: Go to `/upload` page
2. **View dashboard**: Access `/dashboard/live/{id}`
3. **Analyze data**: Use `/analysis/detailed/{id}`
4. **Export reports**: Multiple formats available
5. **Monitor**: Check `/logs/` for application logs

### **🎨 Customization**
1. **Templates**: Edit files in `/templates/`
2. **Configuration**: Modify `.env` settings
3. **Database**: Use MySQL for larger datasets
4. **Integrations**: Use REST APIs for external tools

---

## 📞 **SUPPORT & RESOURCES**

### **📚 Documentation**
- **INSTALLATION_GUIDE.md** - Detailed setup instructions
- **QUICK_START.md** - Minimal setup guide
- **README.md** - Full project documentation

### **🔗 Links**
- **Repository**: https://github.com/Mohamed-abidi-95/CyberHunter
- **PHP Downloads**: https://php.net/downloads
- **Composer**: https://getcomposer.org/
- **Issues**: GitHub Issues for bug reports

### **💬 Community**
- **GitHub Discussions** - Questions and help
- **Issues** - Bug reports and feature requests

---

## 🏆 **SYSTEM RECOMMENDATIONS**

### **Minimum System**
- **OS**: Windows 10, Ubuntu 18.04, macOS 10.15
- **PHP**: 8.1+
- **RAM**: 512MB
- **Storage**: 100MB
- **Network**: Internet for setup

### **Recommended System**
- **OS**: Windows 11, Ubuntu 22.04, macOS 12+
- **PHP**: 8.2+
- **RAM**: 1GB+
- **Storage**: 500MB+
- **Server**: Apache 2.4+ or Nginx 1.18+

---

## 🎉 **READY TO GO!**

With these requirements and installation steps, you can run CyberHunter on any compatible PC. The application provides:

- 🛡️ **Professional cybersecurity analysis** tools
- 📊 **Real-time threat monitoring** dashboards  
- 🌍 **Interactive geographical** threat mapping
- 📈 **Advanced log analysis** with multiple formats
- 🔍 **Threat intelligence** with MITRE ATT&CK framework
- 📄 **Comprehensive reporting** capabilities

**Your cybersecurity log analysis platform is ready for deployment!** 🚀
