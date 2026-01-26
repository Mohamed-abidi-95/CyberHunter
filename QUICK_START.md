# Quick Setup Checklist for CyberHunter

## ✅ What You Need (Requirements)

### 🐘 **PHP 8.1 or Higher**
- Download from: https://php.net/downloads
- **Windows**: Download ZIP, extract to C:\php, add to PATH
- **Linux**: `sudo apt install php8.1` (Ubuntu) or `sudo dnf install php` (CentOS)
- **macOS**: `brew install php@8.1`

### 🎼 **Composer (PHP Package Manager)**
- Download from: https://getcomposer.org/
- **Windows**: Download Composer-Setup.exe
- **Linux/macOS**: `curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer`

### 💾 **Database** (Included)
- SQLite (included, no setup needed)
- OR MySQL (optional, for advanced use)

---

## 🚀 **Super Quick Installation (3 Commands)**

```bash
# 1. Get the project
git clone https://github.com/Mohamed-abidi-95/CyberHunter.git
cd CyberHunter

# 2. Install dependencies
composer install --no-dev

# 3. Setup database and start
php setup/install.php
php -S localhost:3000 -t public/
```

**Open browser: http://localhost:3000** 🎉

---

## 🛠️ **Alternative: Use Installation Scripts**

### **Windows**
```cmd
# Double-click or run in Command Prompt
install.bat
```

### **Linux/macOS**
```bash
chmod +x install.sh
./install.sh
```

---

## 📁 **What's in the Package**

```
CyberHunter/
├── install.bat          # Windows auto-installer
├── install.sh           # Linux/macOS auto-installer
├── setup/install.php    # Database setup
├── composer.json        # PHP dependencies list
├── .env.example         # Configuration template
├── public/              # Web files (start here)
├── src/                 # Application code
├── data/                # Sample log files for testing
└── README.md            # Full documentation
```

---

## ⚙️ **Configuration (Optional)**

### Create `.env` file:
```bash
cp .env.example .env
```

### Edit key settings:
```env
APP_URL=http://localhost:3000
DB_CONNECTION=sqlite
DB_DATABASE=./database.sqlite
```

---

## 🧪 **Test the Installation**

1. **Start server**: `php -S localhost:3000 -t public/`
2. **Open browser**: http://localhost:3000
3. **Upload test file**: Use `data/realistic_security_logs.log`
4. **View dashboard**: Click "Dashboard Live" after upload

---

## 🔍 **Troubleshooting**

### ❌ **"PHP command not found"**
- Install PHP 8.1+ and add to system PATH
- Test: `php -v` (should show version 8.1+)

### ❌ **"Composer command not found"**
- Install Composer globally
- Test: `composer --version`

### ❌ **"Permission denied" (Linux/macOS)**
```bash
chmod -R 755 public/
chmod -R 777 logs/ uploads/
```

### ❌ **"Port 3000 in use"**
```bash
# Use different port
php -S localhost:8080 -t public/
```

---

## 🎯 **What You Get**

- 🛡️ **Real-time Security Dashboard**
- 🌍 **Interactive World Map** of threats
- 📊 **Log Analysis** for multiple formats
- 📈 **Time-series Charts** and statistics
- 🔍 **Threat Intelligence** with MITRE ATT&CK
- 📄 **Export Reports** (CSV, JSON, TXT)

---

## 📞 **Need Help?**

- 📖 **Full Guide**: Read `INSTALLATION_GUIDE.md`
- 🐛 **Issues**: https://github.com/Mohamed-abidi-95/CyberHunter/issues
- 💬 **Questions**: GitHub Discussions

---

**🎉 That's it! Your cybersecurity log analysis platform is ready to use!** 🛡️
