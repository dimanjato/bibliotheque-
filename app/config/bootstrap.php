<?php

$ds = DIRECTORY_SEPARATOR;
require(__DIR__ . $ds . '..' . $ds . '..' . $ds . 'vendor' . $ds . 'autoload.php');

// Autoload PSR-4 minimal pour les classes App\ (le squelette ne declare pas
// encore ce mapping dans composer.json).
spl_autoload_register(function (string $nomClasse) use ($ds): void {
	$prefixeNamespace = 'App\\';

	if (strncmp($nomClasse, $prefixeNamespace, strlen($prefixeNamespace)) !== 0) {
		return;
	}

	$cheminRelatif = substr($nomClasse, strlen($prefixeNamespace));
	$cheminFichier = __DIR__ . $ds . '..' . $ds . str_replace('\\', $ds, $cheminRelatif) . '.php';

	if (is_file($cheminFichier)) {
		require $cheminFichier;
	}
});

if (file_exists(__DIR__ . $ds . 'config.php') === false) {
	Flight::halt(500, 'Config file not found. Please create a config.php file in the app/ directory to get started.');
}

$app = Flight::app();
$config = require(__DIR__ . $ds . 'config.php');
$app->set('flight.base_url', $config['app']['base_url'] ?? '/');
$app->set('flight.views.path', __DIR__ . $ds . '..' . $ds . 'views');
$app->set('flight.views.extension', '.php');
$app->set('csp_nonce', bin2hex(random_bytes(16)));

require(__DIR__ . $ds . 'services.php');

$router = $app->router();

require(__DIR__ . $ds . 'routes.php');
require(__DIR__ . $ds . '..' . $ds . 'api' . $ds . 'routes.php');

$app->start();
