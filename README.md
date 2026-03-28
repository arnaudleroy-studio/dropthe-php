# DropThe PHP Client

PHP client for the [DropThe](https://dropthe.org) open data API. Access datasets for movies, series, crypto, and companies.

## Installation

```bash
composer require arnaudleroy-studio/dropthe
```

## Usage

```php
<?php
require 'vendor/autoload.php';

$client = new DropThe\Client();
echo $client->getVersion(); // "0.1.0"
echo $client->getBaseUrl(); // "https://dropthe.org"
```

## Links

- [Homepage](https://dropthe.org)
- [Documentation](https://dropthe.org/data/)
- [GitHub](https://github.com/arnaudleroy-studio/dropthe-php)

## License

MIT License. See [LICENSE](LICENSE) for details.
