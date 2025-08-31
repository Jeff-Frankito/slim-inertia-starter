<?php
use DI\ContainerBuilder;
use Psr\Http\Message\ResponseFactoryInterface;
use Slim\Psr7\Factory\ResponseFactory;
use App\Inertia\InertiaManager;

return function (ContainerBuilder $builder) {
    $builder->addDefinitions([
        ResponseFactoryInterface::class => function () {
            return new ResponseFactory();
        },

        InertiaManager::class => function ($c) {
            $responseFactory = $c->get(ResponseFactoryInterface::class);

            // Auto-switching root view renderer: uses Vite dev server in dev, manifest in prod
            // Delegates HTML to resources/views/app.php for easier maintenance.
            $rootViewRenderer = function (string $pageJson): string {
                $projectRoot = realpath(__DIR__ . '/..');
                $manifestPath = $projectRoot . '/public/build/.vite/manifest.json';
                $hasManifest = is_file($manifestPath);
                $pageAttr = htmlspecialchars($pageJson, ENT_QUOTES, 'UTF-8');

                $vars = [
                    'pageJson' => $pageJson,
                    'pageAttr' => $pageAttr,
                    'isProd' => $hasManifest,
                    'vite' => null,
                    'js' => null,
                    'css' => [],
                ];

                if ($hasManifest) {
                    $manifest = json_decode(file_get_contents($manifestPath), true);
                    $entry = $manifest['resources/js/app.tsx'] ?? null;
                    if (!$entry) {
                        throw new RuntimeException('Vite manifest missing entry for resources/js/app.tsx');
                    }
                    $vars['js'] = '/build/' . $entry['file'];
                    $vars['css'] = $entry['css'] ?? [];
                } else {
                    $vars['vite'] = getenv('VITE_DEV_SERVER_URL') ?: 'http://localhost:5173';
                }

                // Require BladeOne and render Blade view only (no PHP view fallback)
                if (!class_exists('eftec\\bladeone\\BladeOne')) {
                    throw new RuntimeException('BladeOne not installed. Run: composer require eftec/bladeone');
                }
                $views = $projectRoot . '/resources/views';
                $cache = $projectRoot . '/storage/cache/blade';
                $mode = getenv('APP_ENV') === 'production'
                    ? \eftec\bladeone\BladeOne::MODE_AUTO
                    : \eftec\bladeone\BladeOne::MODE_DEBUG;
                $blade = new \eftec\bladeone\BladeOne($views, $cache, $mode);
                return $blade->run('app', $vars);
            };

            $manager = new InertiaManager($responseFactory, $rootViewRenderer);

            // Version for asset cache-busting (dev = 'dev', prod = manifest hash)
            $manifest = __DIR__ . '/../public/build/.vite/manifest.json';
            if (is_file($manifest)) {
                $manager->setVersion(md5_file($manifest));
            } else {
                $manager->setVersion('dev');
            }

            // Shared props available on every page
            $manager->share([
                'appName' => 'Slim + Inertia',
                // Flash messages stored server-side in $_SESSION['flash'] (one-time)
                'flash' => function () {
                    $flash = $_SESSION['flash'] ?? null;
                    if (isset($_SESSION['flash'])) {
                        unset($_SESSION['flash']);
                    }
                    return $flash;
                },
                // Example auth/user info (set $_SESSION['user'] in your auth flow)
                'auth' => function () {
                    return $_SESSION['user'] ?? null;
                },
            ]);

            return $manager;
        },
    ]);
};
