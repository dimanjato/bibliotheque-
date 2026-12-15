<?php

use App\Controller\api\v1\CommandeControllerV1;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

require_once __DIR__ . '/Reponse.php';

$router->group('/api/v1', function (Router $router): void {
    $router->get('/commandes', [CommandeControllerV1::class, 'lister']);
    $router->get('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'lire']);
});

$app->map('notFound', function () use ($app): void {
    $url = (string) $app->request()->url;

    if (str_starts_with($url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
        return;
    } else {
        $app->render('visiteur/404');
    }
});
