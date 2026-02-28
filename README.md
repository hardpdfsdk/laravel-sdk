# Hardpdf Laravel SDK

Laravel-ready facade for the Hardpdf HTML-to-PDF API. Handles OAuth client-credentials, caches bearer tokens, and exposes a simple `Hardpdf::render()` entrypoint.

## Install

- Require via Composer (path repo example):  
  ```bash
  composer config repositories.hardpdf path ./sdk/laravel
  composer require hardpdf/laravel-sdk:*
  ```
- Publish config (optional):  
  ```bash
  php artisan vendor:publish --tag=config --provider="Hardpdf\\Laravel\\HardpdfServiceProvider"
  ```

## Configure

Set credentials and base URL (defaults to `https://api.hardpdf.com/v1`):

```env
HARDPDF_CLIENT_ID=your-client-id
HARDPDF_CLIENT_SECRET=your-client-secret
# HARDPDF_BASE_URL=https://api.hardpdf.com/v1
# HARDPDF_CACHE_STORE=redis
```

## Usage

```php
use Hardpdf\Laravel\Facades\Hardpdf;

// Render HTML to a PDF binary
$pdf = Hardpdf::render('<h1>Hello Hardpdf</h1>', [
    'format' => 'A4',
    'print_background' => true,
]);

// Save directly to disk
Hardpdf::renderToFile(storage_path('app/invoice.pdf'), $html);
```

The client issues tokens via `POST /oauth/token` and renders PDFs with `POST /render` using the contract in `swagger.yml`.
