#!/bin/bash

# CyberHunter Installation Script
# This script helps you set up CyberHunter quickly

set -e

echo "🛡️  CyberHunter Installation Script"
echo "=================================="
echo ""

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Functions
print_success() {
    echo -e "${GREEN}✅ $1${NC}"
}

print_error() {
    echo -e "${RED}❌ $1${NC}"
}

print_warning() {
    echo -e "${YELLOW}⚠️  $1${NC}"
}

print_info() {
    echo -e "${BLUE}ℹ️  $1${NC}"
}

# Check PHP version
check_php() {
    print_info "Checking PHP version..."
    if command -v php &> /dev/null; then
        PHP_VERSION=$(php -r "echo PHP_VERSION;")
        PHP_MAJOR=$(echo $PHP_VERSION | cut -d. -f1)
        PHP_MINOR=$(echo $PHP_VERSION | cut -d. -f2)

        if [[ $PHP_MAJOR -ge 8 ]] && [[ $PHP_MINOR -ge 1 ]]; then
            print_success "PHP $PHP_VERSION detected"
        else
            print_error "PHP 8.1+ required, found $PHP_VERSION"
            exit 1
        fi
    else
        print_error "PHP not found. Please install PHP 8.1+"
        exit 1
    fi
}

# Check Composer
check_composer() {
    print_info "Checking Composer..."
    if command -v composer &> /dev/null; then
        COMPOSER_VERSION=$(composer --version | cut -d' ' -f3)
        print_success "Composer $COMPOSER_VERSION detected"
    else
        print_warning "Composer not found. Installing Composer..."
        curl -sS https://getcomposer.org/installer | php
        mv composer.phar /usr/local/bin/composer
        print_success "Composer installed"
    fi
}

# Install dependencies
install_dependencies() {
    print_info "Installing dependencies..."
    composer install --no-dev --optimize-autoloader
    print_success "Dependencies installed"
}

# Setup environment
setup_environment() {
    print_info "Setting up environment..."
    if [ ! -f ".env" ]; then
        cp .env.example .env
        print_success "Environment file created"
        print_warning "Please edit .env file with your configuration"
    else
        print_warning ".env file already exists"
    fi
}

# Create directories
create_directories() {
    print_info "Creating directories..."
    mkdir -p logs uploads cache temp data/geoip reports exports
    touch logs/.gitkeep uploads/.gitkeep
    print_success "Directories created"
}

# Setup database
setup_database() {
    print_info "Setting up database..."
    php setup/install.php
    print_success "Database initialized"
}

# Set permissions
set_permissions() {
    print_info "Setting permissions..."
    chmod 755 public/
    chmod -R 777 logs/ uploads/ cache/ temp/
    print_success "Permissions set"
}

# Download sample data
download_sample_data() {
    print_info "Setting up sample data..."
    if [ ! -f "data/sample_security_logs.log" ]; then
        php setup/generate-sample-data.php
        print_success "Sample data generated"
    else
        print_warning "Sample data already exists"
    fi
}

# Main installation process
main() {
    echo "Starting CyberHunter installation..."
    echo ""

    check_php
    check_composer
    install_dependencies
    setup_environment
    create_directories
    setup_database
    set_permissions
    download_sample_data

    echo ""
    echo "🎉 Installation completed successfully!"
    echo ""
    echo "Next steps:"
    echo "1. Edit .env file with your configuration"
    echo "2. Start the server: php -S localhost:3000 -t public/"
    echo "3. Open http://localhost:3000 in your browser"
    echo ""
    echo "For more information, see README.md"
}

# Run main function
main "$@"
