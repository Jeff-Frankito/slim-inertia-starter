<?php

use Slim\App;

return function (App $app) {
    // Chrome/DevTools well-known probe:
    // Some Chrome builds (and extensions) call paths under
    // /.well-known/* such as
    //   /.well-known/appspecific/com.chrome.devtools.json
    // This is not part of your app. Without a route, Slim logs a 404
    // which can be noisy during development. We return 204 No Content
    // to acknowledge and silence these probes.
    $app->map(['GET', 'HEAD'], '/.well-known/{rest:.+}', function ($request, $response) {
        return $response->withStatus(204);
    });
    // Favicon to avoid noisy 404s in dev
    $app->get('/favicon.ico', function ($request, $response) {
        return $response->withStatus(204)->withHeader('Content-Type', 'image/x-icon');
    });

    // Optional robots.txt to avoid 404 logs in dev
    $app->get('/robots.txt', function ($request, $response) {
        $response->getBody()->write("User-agent: *\nDisallow:\n");
        return $response->withHeader('Content-Type', 'text/plain');
    });

    // Controllers (resolved via container)
    $app->get('/', \App\Controllers\HomeController::class . ':index');

};
