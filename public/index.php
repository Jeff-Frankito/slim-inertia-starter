<?php
use DI\ContainerBuilder;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

$containerBuilder = new ContainerBuilder();
$dependencies = require __DIR__ . '/../app/Dependencies.php';
$dependencies($containerBuilder);
$container = $containerBuilder->build();

AppFactory::setContainer($container);
$app = AppFactory::create();

// Routing middleware should be added before error middleware
$app->addRoutingMiddleware();

// If you deploy under a subdirectory, set the base path via env
// Example: APP_BASE_PATH=/myapp
$basePath = getenv('APP_BASE_PATH') ?: '';
if ($basePath !== '') {
    $app->setBasePath($basePath);
}

// Inertia middleware
$app->add(App\Inertia\InertiaMiddleware::class);

// Sessions (reads/writes $_SESSION for flash/auth, etc.)
$app->add(App\Middleware\SessionMiddleware::class);

// Developer-friendly error handling (outermost: add after other middleware)
$displayErrorDetails = getenv('APP_ENV') === 'production' ? false : true;
$logErrors = getenv('APP_ENV') === 'production'; // don't spam console in dev
$logErrorDetails = true;
$app->addErrorMiddleware($displayErrorDetails, $logErrors, $logErrorDetails);

// Routes
(require __DIR__ . '/../app/Routes.php')($app);

$app->run();
