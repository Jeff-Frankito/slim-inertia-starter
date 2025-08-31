# Slim 4 + Inertia (React) Starter

Tiny Slim 4 backend that renders React pages via Inertia, bundled with Vite and Tailwind CSS v4. Uses PHP-DI and a BladeOne HTML shell by default. Frontend is TypeScript-first.

## Features

- TypeScript-first React with Vite 5 and React Refresh
- Inertia server adapter with partial reloads and asset versioning
- BladeOne HTML shell (or optional plain PHP view) for the root page
- Tailwind CSS v4 tokens via CSS variables and @theme
- Session middleware with shared auth and flash props
- Clean dev/prod split and cache-friendly production build

## Requirements

- PHP 8.1+ with ext-json
- Composer
- Node.js 18+ and npm

## Stack

- Slim 4 + PHP-DI container
- Inertia server adapter (custom) with versioning and partial reloads
- BladeOne root view (resources/views/app.blade.php)
- React 18 + Vite 5 (TypeScript)
- Tailwind CSS v4 (via @tailwindcss/postcss and @tailwindcss/vite)

## Project Layout

- public/ — front controller and web server docroot
- app/ — routes, DI wiring, and controllers
- src/Inertia/ — Inertia manager + middleware
- src/Middleware/ — session middleware and other app middlewares
- resources/views/app.blade.php — HTML shell rendered by PHP
- resources/js/ — React entry (app.tsx), pages, components, layout
- resources/css/app.css — Tailwind v4 + design tokens
- storage/cache/blade/ — BladeOne cache

## Quick Start (Dev)

1) Install dependencies
```bash
composer install
npm install
```

2) Copy env (optional for convenience)
```bash
cp .env.example .env      # Windows: copy .env.example .env
```
Note: .env is not auto-loaded by PHP. If you want PHP to read it, install vlucas/phpdotenv and bootstrap it (see Env section below), or export variables in your shell.

3) Run PHP and Vite together (recommended)
```bash
npm run dev
```
This runs:
- PHP: php -S localhost:8080 -t public public/dev-server.php
- Vite: vite on http://localhost:5173

Open http://localhost:8080

Alternative (two terminals):
```bash
npm run dev:php
npm run dev:vite
```

Dev vs prod assets:
- If public/build/.vite/manifest.json is missing, the HTML shell injects scripts/styles from VITE_DEV_SERVER_URL (default http://localhost:5173).
- If manifest exists (after build), it injects hashed assets from /build/*.

## Routing and Pages

- Define routes in app/Routes.php.
- Create controllers under app/Controllers. Extend BaseController and call render('Component', $props).
- Create React pages in resources/js/Pages/*.tsx named to match your controller’s component.

Example controller:
```php
// app/Controllers/DashboardController.php
namespace App\Controllers;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

class DashboardController extends BaseController
{
    public function index(Request $request, ResponseInterface $response, array $args): ResponseInterface
    {
        return $this->render('Dashboard', ['user' => ['name' => 'Ada']]);
    }
}
```

Path aliases (JS):
- @ → resources/js
- @Components → resources/js/Components
- @Pages → resources/js/Pages
- @Layout → resources/js/Layouts

## Root View (HTML Shell)

- File: resources/views/app.blade.php
- Dev: injects React Refresh preamble, @vite/client, resources/js/app.tsx, and resources/css/app.css from the Vite server.
- Prod: reads public/build/.vite/manifest.json to include hashed JS/CSS.
- Initial page JSON is available as data-page on #app and on window.__INERTIA_PAGE__.

BladeOne is required (declared in composer.json). Cache path is storage/cache/blade. Modes: DEBUG in dev, AUTO in prod.

### No Blade Renderer (Plain PHP)

If you prefer not to use Blade at all, you can render the HTML shell using a plain PHP template.

1) Add a plain PHP view at resources/views/app.php (example)
```php
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= $isProd ? 'Inertia App' : 'Inertia App (Dev)' ?></title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <script>
      (function(){try{var t=localStorage.getItem('theme');var d=t? t==='dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;document.documentElement.classList.toggle('dark', d);}catch(e){}})();
    </script>
    <script>window.__INERTIA_PAGE__ = <?= $pageJson ?>;</script>
    <link rel="icon" href="data:," />
    <?php if ($isProd): ?>
      <?php foreach (($css ?? []) as $href): ?>
        <link rel="stylesheet" href="/build/<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" />
      <?php endforeach; ?>
    <?php else: ?>
      <script type="module">
        window.$RefreshReg$ = () => {}; window.$RefreshSig$ = () => (t) => t; window.__vite_plugin_react_preamble_installed__ = true;
        try { (await import("<?= $vite ?>/@react-refresh")).default.injectIntoGlobalHook(window); } catch (e) { console.warn('React refresh runtime load failed:', e); }
      </script>
      <script type="module" src="<?= $vite ?>/@vite/client"></script>
      <script type="module" src="<?= $vite ?>/resources/js/app.tsx"></script>
      <link rel="stylesheet" href="<?= $vite ?>/resources/css/app.css" />
    <?php endif; ?>
  </head>
  <body class="min-h-screen">
    <div id="app" data-page='<?= $pageAttr ?>'></div>
    <?php if ($isProd): ?>
      <script type="module" src="<?= $js ?>"></script>
    <?php endif; ?>
  </body>
  </html>
```

2) Update the root view renderer in app/Dependencies.php

Replace the Blade-only block with a PHP view renderer (or make it conditional). Example that prefers Blade unless VIEW_ENGINE=php:

```php
$rootViewRenderer = function (string $pageJson): string {
    $projectRoot = realpath(__DIR__ . '/..');
    $manifestPath = $projectRoot . '/public/build/.vite/manifest.json';
    $hasManifest = is_file($manifestPath);
    $pageAttr = htmlspecialchars($pageJson, ENT_QUOTES, 'UTF-8');

    $vars = [
        'pageJson' => $pageJson,
        'pageAttr' => $pageAttr,
        'isProd' => $hasManifest,
        'vite' => $hasManifest ? null : (getenv('VITE_DEV_SERVER_URL') ?: 'http://localhost:5173'),
        'js' => null,
        'css' => [],
    ];

    if ($hasManifest) {
        $manifest = json_decode(file_get_contents($manifestPath), true);
        $entry = $manifest['resources/js/app.tsx'] ?? null;
        if (!$entry) { throw new RuntimeException('Vite manifest missing entry for resources/js/app.tsx'); }
        $vars['js'] = '/build/' . $entry['file'];
        $vars['css'] = $entry['css'] ?? [];
    }

    $engine = getenv('VIEW_ENGINE') ?: 'blade';
    if ($engine !== 'php' && class_exists('eftec\\bladeone\\BladeOne')) {
        $views = $projectRoot . '/resources/views';
        $cache = $projectRoot . '/storage/cache/blade';
        $mode = getenv('APP_ENV') === 'production' ? \eftec\bladeone\BladeOne::MODE_AUTO : \eftec\bladeone\BladeOne::MODE_DEBUG;
        $blade = new \eftec\bladeone\BladeOne($views, $cache, $mode);
        return $blade->run('app', $vars);
    }

    // Plain PHP view fallback
    extract($vars, EXTR_SKIP);
    ob_start();
    require $projectRoot . '/resources/views/app.php';
    return ob_get_clean();
};
```

3) (Optional) Remove BladeOne from Composer if you won’t use it
```bash
composer remove eftec/bladeone
```
No other code changes are required if you keep the conditional renderer above.

## Environment

Key variables (see .env.example):
- APP_ENV: local | staging | production (controls error details)
- APP_BASE_PATH: set if deploying under a subdirectory (e.g. /myapp)
- VITE_DEV_SERVER_URL: dev server origin for asset injection

Auto-loading .env (optional):
```bash
composer require vlucas/phpdotenv
```
```php
// public/index.php
if (file_exists(__DIR__ . '/../.env') && class_exists(Dotenv\Dotenv::class)) {
    Dotenv\Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
}
```

## Frontend

- Entry: resources/js/app.tsx boots Inertia and sets up a global ThemeProvider.
- Layout: resources/js/Layouts/Layout.tsx with a simple header and theme toggle.
- Tailwind CSS v4: configured via @tailwindcss/postcss and @tailwindcss/vite. Tokens live in resources/css/app.css using @theme and CSS variables.
  - Customize by editing resources/css/app.css or adding a tailwind.config file if you need plugins or extended scanning.

## Build and Deploy

Build assets:
```bash
npm run build
```

Optimize PHP deps (CI/production):
```bash
composer install --no-dev --optimize-autoloader
```

One-liner for CI: npm run build:prod (runs Vite build then Composer optimize).

Web server:
- Point docroot to public/
- Serve /build/* as static with long-term caching (immutable)

Apache (VirtualHost):
```apache
DocumentRoot /var/www/myapp/public
<Directory /var/www/myapp/public>
    AllowOverride All
    Require all granted
    Options FollowSymLinks
</Directory>
```

Nginx (PHP-FPM):
```nginx
server {
  listen 80;
  server_name example.test;
  root /var/www/myapp/public;

  location ^~ /build/ {
    try_files $uri =404;
    access_log off;
    add_header Cache-Control "public, max-age=31536000, immutable";
  }

  location / {
    try_files $uri /index.php?$query_string;
  }

  location ~ \.php$ {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_pass unix:/run/php/php8.2-fpm.sock; # adjust
  }
}
```

Subdirectory installs:
- Set APP_BASE_PATH=/your-subdir in env; public/index.php reads it and calls $app->setBasePath(...).

## Sessions and Middleware

- src/Middleware/SessionMiddleware.php starts $_SESSION per request using cookie options from env (SESSION_*).
- src/Inertia/InertiaMiddleware.php normalizes redirects for non-GET Inertia requests and forces a full reload when asset versions change (409 + X-Inertia-Location).

Shared session props (configured in app/Dependencies.php):
- flash: one-time messages stored in $_SESSION['flash'] and cleared after read.
- auth: minimal user info from $_SESSION['user'] (set after login).

Example (PHP):
```php
// Set a flash message then redirect
$_SESSION['flash'] = ['success' => 'Saved'];
return $response->withHeader('Location', '/')->withStatus(302);

// Mark user as logged in (keep it minimal)
$_SESSION['user'] = ['id' => 1, 'name' => 'Ada'];
```

Example (React):
```jsx
import { usePage } from '@inertiajs/react';

export default function Alert() {
  const { flash } = usePage().props;
  if (!flash?.success) return null;
  return <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">{flash.success}</div>;
}
```

## Troubleshooting

- White page in dev: ensure Vite is running on the origin in VITE_DEV_SERVER_URL (default http://localhost:5173).
- 404 for /build/* in prod: run npm run build and confirm public/build/.vite/manifest.json exists; ensure your web server docroot is public/.
- Class not found under App\...: run composer dump-autoload after adding/moving PHP files.
- Subpath deploy: set APP_BASE_PATH; clear caches and restart PHP-FPM.


## dev-server.php — Do you need it?

- Yes, if you use the PHP built-in server via npm run dev (php -S ... public/dev-server.php). It ensures static files are served directly and everything else falls back to index.php.
- No, if you use Apache/Nginx locally or another server that already routes to public/index.php. In that case you can adjust or remove the dev script.

## License

MIT (or your preferred license) — this is a starter skeleton.
