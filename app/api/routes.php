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
    $router->post('/commandes', [CommandeControllerV1::class, 'creer']);
    $router->put('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'modifier']);
    $router->delete('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'supprimer']);
});

$app->map('notFound', function () use ($app): void {
    $url = (string) $app->request()->url;

    if (str_starts_with($url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
        return;
    }

    $app->response()->status(404);
    $baseUrl = rtrim((string) $app->get('flight.base_url'), '/') . '/';
    $app->render('visiteur/404', [
        'titrePage' => 'Page introuvable',
        'baseUrl' => $baseUrl,
        'cspNonce' => (string) $app->get('csp_nonce'),
        'estConnecte' => false,
        'nomUtilisateur' => '',
        'roleUtilisateur' => '',
        'csrfToken' => '',
        'navActive' => '',
        'flashMessages' => [],
    ]);
});
