# Contributing to CyberHunter

We love your input! We want to make contributing to CyberHunter as easy and transparent as possible, whether it's:

- Reporting a bug
- Discussing the current state of the code
- Submitting a fix
- Proposing new features
- Becoming a maintainer

## Development Process

We use GitHub to host code, to track issues and feature requests, as well as accept pull requests.

## Pull Requests

Pull requests are the best way to propose changes to the codebase. We actively welcome your pull requests:

1. Fork the repo and create your branch from `main`.
2. If you've added code that should be tested, add tests.
3. If you've changed APIs, update the documentation.
4. Ensure the test suite passes.
5. Make sure your code lints.
6. Issue that pull request!

## Any contributions you make will be under the MIT Software License

In short, when you submit code changes, your submissions are understood to be under the same [MIT License](LICENSE) that covers the project. Feel free to contact the maintainers if that's a concern.

## Report bugs using GitHub's [issue tracker](https://github.com/your-username/CyberHunter/issues)

We use GitHub issues to track public bugs. Report a bug by [opening a new issue](https://github.com/your-username/CyberHunter/issues/new); it's that easy!

## Write bug reports with detail, background, and sample code

**Great Bug Reports** tend to have:

- A quick summary and/or background
- Steps to reproduce
  - Be specific!
  - Give sample code if you can
- What you expected would happen
- What actually happens
- Notes (possibly including why you think this might be happening, or stuff you tried that didn't work)

## Development Setup

### Prerequisites

- PHP 8.1+
- Composer
- SQLite or MySQL
- Node.js (for frontend assets)

### Setup Steps

1. **Clone your fork**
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
```

4. **Run tests**
```bash
composer test
```

5. **Start development server**
```bash
php -S localhost:3000 -t public/
```

## Coding Style

### PHP Code Style

We follow PSR-12 coding standards. Use PHP CS Fixer to ensure compliance:

```bash
composer cs-fix
```

### JavaScript Code Style

We use ESLint with standard configuration:

```bash
npm run lint
```

### Commit Message Format

We follow conventional commits:

```
type(scope): description

[optional body]

[optional footer]
```

Types:
- `feat`: New feature
- `fix`: Bug fix
- `docs`: Documentation changes
- `style`: Code style changes
- `refactor`: Code refactoring
- `test`: Adding tests
- `chore`: Maintenance tasks

Examples:
```
feat(dashboard): add real-time threat map
fix(parser): handle malformed JSON logs
docs(api): update endpoint documentation
```

## Testing

### Running Tests

```bash
# Run all tests
composer test

# Run specific test suite
composer test:unit
composer test:integration

# Run with coverage
composer test:coverage
```

### Writing Tests

- Write unit tests for new functionality
- Follow existing test patterns
- Use meaningful test names
- Include edge cases

## Documentation

### Code Documentation

- Document all public methods with PHPDoc
- Include parameter and return type information
- Add usage examples for complex functions

### User Documentation

- Update README.md for new features
- Add/update relevant documentation in `/docs`
- Include screenshots for UI changes

## Feature Requests

We welcome feature requests! Please:

1. Check existing issues first
2. Provide detailed description
3. Explain the use case
4. Consider implementation complexity

## Security

If you find a security vulnerability, please **DO NOT** open a public issue. Instead, email us at security@cyberhunter.com.

## License

By contributing, you agree that your contributions will be licensed under the MIT License.

## Recognition

Contributors will be recognized in our README.md and changelog.

## Questions?

Don't hesitate to reach out via:
- [GitHub Discussions](https://github.com/your-username/CyberHunter/discussions)
- Email: contrib@cyberhunter.com

Thank you for contributing to CyberHunter! 🛡️
