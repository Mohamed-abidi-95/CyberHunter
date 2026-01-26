# 🛡️ CyberHunter - Installation Guide for New PC

## 📋 Requirements

### ✅ **System Requirements**

#### **Operating System**
- ✅ **Windows 10/11** (tested)
- ✅ **Linux** (Ubuntu 20.04+, CentOS 8+, Debian 11+)
- ✅ **macOS** (10.15+)

#### **Software Requirements**
- 🐘 **PHP 8.1 or higher** (REQUIRED)
- 🎼 **Composer** (PHP package manager)
- 🌐 **Web Server** (Apache/Nginx) OR built-in PHP server
- 💾 **Database** (SQLite included, MySQL optional)

### 🔧 **PHP Extensions Required**
```bash
# Core extensions (usually included)
- php-pdo
- php-pdo-sqlite
- php-json
- php-mbstring
- php-curl
- php-openssl
- php-fileinfo
- php-zip

# Optional (for advanced features)
- php-pdo-mysql (if using MySQL)
- php-redis (for caching)
- php-geoip (for enhanced geolocation)
```

---

## 🚀 **Installation Methods**

### **Method 1: Quick Installation (Recommended)**

#### **📁 Step 1: Get the Project**
```bash
# Option A: Clone from GitHub
git clone https://github.com/Mohamed-abidi-95/CyberHunter.git
cd CyberHunter

# Option B: Download ZIP and extract
# Download from: https://github.com/Mohamed-abidi-95/CyberHunter
```

#### **🛠️ Step 2: Run Installation Script**

**Windows:**
```cmd
# Double-click or run in CMD
install.bat
```

**Linux/macOS:**
```bash
# Make executable and run
chmod +x install.sh
./install.sh
```

**Manual PHP Installation:**
```bash
# If scripts don't work, use PHP directly
php setup/install.php
```

---

### **Method 2: Manual Installation**

#### **🐘 Step 1: Install PHP 8.1+**

**Windows:**
1. Download PHP from https://php.net/downloads
2. Extract to `C:\php`
3. Add `C:\php` to PATH environment variable
4. Verify: `php -v`

**Linux (Ubuntu/Debian):**
```bash
sudo apt update
sudo apt install php8.1 php8.1-cli php8.1-common php8.1-curl php8.1-mbstring php8.1-sqlite3 php8.1-zip
```

**Linux (CentOS/RHEL):**
```bash
sudo dnf install php php-cli php-common php-curl php-mbstring php-pdo php-sqlite3 php-zip
```

**macOS (with Homebrew):**
```bash
brew install php@8.1
```

#### **🎼 Step 2: Install Composer**
```bash
# Download and install Composer globally
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Windows: Download from https://getcomposer.org/Composer-Setup.exe
```

#### **📦 Step 3: Install Project Dependencies**
```bash
cd CyberHunter
composer install --no-dev --optimize-autoloader
```

#### **⚙️ Step 4: Configure Environment**
```bash
# Copy environment template
cp .env.example .env

# Edit .env file with your settings
nano .env  # Linux/macOS
notepad .env  # Windows
```

#### **🗄️ Step 5: Setup Database**
```bash
# Create database and tables
php setup/install.php
```

#### **📁 Step 6: Set Permissions (Linux/macOS)**
```bash
# Set proper permissions
chmod -R 755 public/
chmod -R 777 logs/ uploads/ cache/ temp/
```

---

## 🔧 **Configuration (.env file)**

```env
# Application Settings
APP_NAME="CyberHunter"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost:3000

# Database (SQLite by default)
DB_CONNECTION=sqlite
DB_DATABASE=./database.sqlite

# For MySQL (optional):
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=cyberhunter
# DB_USERNAME=root
# DB_PASSWORD=your_password

# Security
APP_KEY=your-secret-key-32-characters-long

# Performance
CACHE_ENABLED=true
LOG_LEVEL=info
```

---

## 🚀 **Running the Application**

### **Method 1: Built-in PHP Server (Quick Start)**
```bash
# Start server on port 3000
php -S localhost:3000 -t public/

# Custom port
php -S localhost:8080 -t public/

# Access in browser: http://localhost:3000
```

### **Method 2: Apache Web Server**
```apache
# Add to Apache virtual host or .htaccess
<VirtualHost *:80>
    ServerName cyberhunter.local
    DocumentRoot /path/to/CyberHunter/public
    
    <Directory "/path/to/CyberHunter/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### **Method 3: Nginx Web Server**
```nginx
server {
    listen 80;
    server_name cyberhunter.local;
    root /path/to/CyberHunter/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

---

## 📊 **Verification & Testing**

### **✅ Check Installation**
```bash
# Test PHP version
php -v

# Test Composer
composer --version

# Check PHP extensions
php -m | grep -E "(pdo|sqlite|curl|mbstring|json)"

# Test application
curl http://localhost:3000
```

### **🧪 Upload Test File**
1. Go to: `http://localhost:3000/upload`
2. Upload sample file: `data/realistic_security_logs.log`
3. Check dashboard: `http://localhost:3000/dashboard/live/1`

---

## 🗂️ **Project Structure**
```
CyberHunter/
├── 📂 public/              # Web root (point Apache/Nginx here)
├── 📂 src/                 # PHP source code
├── 📂 templates/           # Twig templates
├── 📂 config/              # Configuration files
├── 📂 logs/                # Application logs (writable)
├── 📂 uploads/             # Uploaded files (writable)
├── 📂 data/                # Sample data files
├── 📂 vendor/              # Composer dependencies
├── 📄 .env                 # Environment configuration
├── 📄 database.sqlite      # SQLite database file
└── 📄 composer.json        # PHP dependencies
```

---

## 🔍 **Troubleshooting**

### **Common Issues & Solutions**

#### **❌ "PHP command not found"**
```bash
# Add PHP to PATH or use full path
/usr/bin/php -v                    # Linux
C:\php\php.exe -v                  # Windows
/opt/homebrew/bin/php -v           # macOS
```

#### **❌ "Composer command not found"**
```bash
# Install Composer globally or use local
php composer.phar install         # Local composer
```

#### **❌ "Permission denied" errors**
```bash
# Linux/macOS: Fix permissions
sudo chown -R www-data:www-data /path/to/CyberHunter
chmod -R 755 public/
chmod -R 777 logs/ uploads/ cache/ temp/
```

#### **❌ "Database not found" error**
```bash
# Re-run database setup
php setup/install.php
```

#### **❌ Missing PHP extensions**
```bash
# Ubuntu/Debian
sudo apt install php8.1-[extension]

# CentOS/RHEL
sudo dnf install php-[extension]

# Windows: Edit php.ini and uncomment extensions
```

#### **❌ "Port 3000 already in use"**
```bash
# Use different port
php -S localhost:8080 -t public/
```

---

## 🎯 **Quick Start Checklist**

- [ ] ✅ PHP 8.1+ installed and working
- [ ] ✅ Composer installed globally
- [ ] ✅ Project downloaded/cloned
- [ ] ✅ Dependencies installed (`composer install`)
- [ ] ✅ Environment configured (`.env` file)
- [ ] ✅ Database setup (`php setup/install.php`)
- [ ] ✅ Permissions set (Linux/macOS)
- [ ] ✅ Server started (`php -S localhost:3000 -t public/`)
- [ ] ✅ Application accessible (http://localhost:3000)

---

## 🆘 **Support & Resources**

### **📚 Documentation**
- **Installation Guide**: This file
- **User Manual**: `docs/user-guide.md` (if available)
- **API Documentation**: `docs/api.md` (if available)

### **🔗 Links**
- **Repository**: https://github.com/Mohamed-abidi-95/CyberHunter
- **PHP Downloads**: https://php.net/downloads
- **Composer**: https://getcomposer.org/

### **🐛 Issues**
- **Bug Reports**: GitHub Issues
- **Feature Requests**: GitHub Issues
- **Questions**: GitHub Discussions

---

## 📈 **Next Steps After Installation**

1. **🔐 Security**: Change default APP_KEY in .env
2. **📊 Data**: Upload your own log files for analysis
3. **🎨 Customize**: Modify templates and configurations
4. **🔧 Optimize**: Configure web server for production
5. **📈 Monitor**: Check logs/ directory for application logs

---

**🎉 Your CyberHunter installation should now be ready! Access it at http://localhost:3000** 🛡️
