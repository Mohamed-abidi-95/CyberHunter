# 🛡️ CyberHunter - Deployment Package

## 📦 **Complete Package for New PC Installation**

This package contains everything needed to run CyberHunter on a new computer.

### 📋 **What's Included**

#### **📄 Core Files**
- ✅ All source code (src/, templates/, config/)
- ✅ Web assets (public/ directory)
- ✅ Sample data files
- ✅ Configuration templates
- ✅ Installation scripts

#### **🛠️ Installation Scripts**
- ✅ `install.bat` - Windows automatic installation
- ✅ `install.sh` - Linux/macOS automatic installation  
- ✅ `setup/install.php` - Database setup script
- ✅ Manual installation guide

#### **📚 Documentation**
- ✅ `INSTALLATION_GUIDE.md` - Complete setup instructions
- ✅ `README.md` - Project overview and features
- ✅ `CONTRIBUTING.md` - Development guidelines

---

## 🚀 **Quick Installation (3 Steps)**

### **Step 1: Install Requirements**
```bash
# You need:
- PHP 8.1+ (with extensions: pdo, sqlite, curl, mbstring, json)
- Composer (PHP package manager)
- Web browser
```

### **Step 2: Run Installation Script**
```bash
# Windows: Double-click
install.bat

# Linux/macOS: Terminal
./install.sh

# Manual: Use PHP directly
php setup/install.php
```

### **Step 3: Start Application**
```bash
# Start built-in server
php -S localhost:3000 -t public/

# Open browser
http://localhost:3000
```

---

## 🗂️ **File Structure**

```
CyberHunter/
├── 📁 config/                 # App configuration
├── 📁 data/                   # Sample log files
├── 📁 logs/                   # Application logs (writable)
├── 📁 public/                 # Web root directory
├── 📁 setup/                  # Installation scripts
├── 📁 src/                    # PHP source code
├── 📁 templates/              # Twig view templates
├── 📁 uploads/                # File uploads (writable)
├── 📁 vendor/                 # Dependencies (after composer install)
├── 📄 .env.example            # Environment template
├── 📄 .gitignore             # Git ignore rules
├── 📄 composer.json          # PHP dependencies
├── 📄 database.sqlite        # SQLite database (created during setup)
├── 📄 install.bat            # Windows installation
├── 📄 install.sh             # Linux/macOS installation
├── 📄 INSTALLATION_GUIDE.md  # Detailed setup guide
└── 📄 README.md              # Project documentation
```

---

## ⚙️ **System Requirements**

### **Minimum Requirements**
- **OS**: Windows 10+, Linux (Ubuntu 18+), macOS 10.15+
- **PHP**: 8.1 or higher
- **Memory**: 512MB RAM
- **Storage**: 100MB free space
- **Network**: Internet connection for initial setup

### **Recommended Requirements**  
- **OS**: Windows 11, Ubuntu 22+, macOS 12+
- **PHP**: 8.2 or higher
- **Memory**: 1GB RAM
- **Storage**: 500MB free space
- **Web Server**: Apache 2.4+ or Nginx 1.18+

---

## 🔧 **Installation Options**

### **Option 1: Automatic Installation**
- Use provided scripts (`install.bat` or `install.sh`)
- All dependencies installed automatically
- Database setup included
- Ready to use in minutes

### **Option 2: Manual Installation**
1. Install PHP 8.1+ with required extensions
2. Install Composer
3. Run `composer install --no-dev`
4. Copy `.env.example` to `.env`
5. Run `php setup/install.php`
6. Start with `php -S localhost:3000 -t public/`

### **Option 3: Web Server Deployment**
- Configure Apache/Nginx virtual host
- Point document root to `public/` directory
- Set proper file permissions
- Configure SSL if needed

---

## 🛡️ **Security Considerations**

### **🔐 Before Production Use**
```bash
# 1. Change default APP_KEY in .env
APP_KEY=your-unique-32-character-secret-key

# 2. Disable debug mode
APP_DEBUG=false

# 3. Set proper file permissions (Linux/macOS)
chmod 755 public/
chmod 777 logs/ uploads/ cache/

# 4. Configure web server security headers
# 5. Enable HTTPS/SSL
# 6. Regular security updates
```

---

## 📊 **Features Included**

### **🎯 Core Features**
- ✅ **Real-time Security Dashboard** with live metrics
- ✅ **Multi-format Log Parser** (Suricata, Apache, pfSense, Windows)
- ✅ **Interactive Geographical Map** with threat visualization
- ✅ **Time-series Analysis** with 24-hour activity patterns
- ✅ **Threat Intelligence** with MITRE ATT&CK mapping
- ✅ **Export Capabilities** (CSV, JSON, TXT)

### **📈 Advanced Features**
- ✅ **Behavioral Analysis** and anomaly detection
- ✅ **GeoIP Enrichment** for source localization
- ✅ **Real-time Activity Feed** with filtering
- ✅ **Top Threat Sources** with actionable intelligence
- ✅ **REST API** for external integrations
- ✅ **Responsive Web Interface** with Bootstrap 5

---

## 🧪 **Testing the Installation**

### **✅ Verification Steps**
1. **Access homepage**: `http://localhost:3000`
2. **Upload test file**: Use `data/realistic_security_logs.log`
3. **View dashboard**: `http://localhost:3000/dashboard/live/1`
4. **Test analysis**: `http://localhost:3000/analysis/detailed/1`
5. **Check logs**: Review `logs/` directory for errors

### **🔍 Sample Data Included**
- **realistic_security_logs.log** - 39 security events
- **Sample Suricata JSON** logs
- **Test Apache access** logs
- **Windows Security** event samples

---

## 🆘 **Troubleshooting**

### **Common Issues**
1. **"PHP not found"** → Install PHP 8.1+ and add to PATH
2. **"Composer not found"** → Install Composer globally
3. **"Permission denied"** → Set file permissions (Linux/macOS)
4. **"Database error"** → Run `php setup/install.php`
5. **"Port in use"** → Use different port: `php -S localhost:8080 -t public/`

### **Getting Help**
- 📚 Read `INSTALLATION_GUIDE.md` for detailed instructions
- 🐛 Check GitHub Issues for known problems
- 💬 Use GitHub Discussions for questions

---

## 🎯 **Next Steps After Installation**

1. **🔐 Secure the application** (change APP_KEY, disable debug)
2. **📊 Upload your log files** for analysis
3. **🎨 Explore the dashboard** and visualization features
4. **🔧 Customize settings** in `.env` file
5. **📈 Monitor performance** via application logs

---

## 📞 **Support & Resources**

- **📖 Documentation**: Complete guides in `/docs/` (if available)
- **🐛 Issues**: Report bugs on GitHub Issues
- **💬 Community**: Join GitHub Discussions  
- **🔗 Repository**: https://github.com/Mohamed-abidi-95/CyberHunter

---

**🎉 Everything is ready for installation! Follow the INSTALLATION_GUIDE.md for step-by-step instructions.** 🛡️
