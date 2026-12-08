<?php

use App\Controller\AccueilController;
use App\Controller\CatalogueController;
use App\Controller\ConnexionController;
use App\Controller\CouvertureController;
use App\Controller\InformationController;
use App\Controller\InscriptionController;
use App\Controller\MotDePasseController;
use App\Middleware\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) {

	// Pages visiteur publiques.
	$router->get('/', [AccueilController::class, 'index']);
	$router->get('/catalogue', [CatalogueController::class, 'index']);
	$router->get('/catalogue/@idLivre:[0-9]+', [CatalogueController::class, 'show']);
	$router->get('/informations', [InformationController::class, 'informations']);
	$router->get('/couverture/@idLivre:[0-9]+', [CouvertureController::class, 'show']);

	// Module inscription: nom, email, mot de passe.
	$router->get('/inscription', [InscriptionController::class, 'showForm']);
	$router->post('/inscription', [InscriptionController::class, 'register']);

	// Module connexion: email, mot de passe.
	$router->get('/connexion', [ConnexionController::class, 'showForm']);
	$router->post('/connexion', [ConnexionController::class, 'login']);
	$router->post('/deconnexion', [ConnexionController::class, 'logout']);

	// Module reinitialisation du mot de passe (jeton aleatoire, duree 3 minutes).
	$router->get('/mot-de-passe-oublie', [MotDePasseController::class, 'showForgotForm']);
	$router->post('/mot-de-passe-oublie', [MotDePasseController::class, 'requestReset']);
	$router->post('/reinitialiser-mot-de-passe', [MotDePasseController::class, 'resetPassword']);

}, [ SecurityHeadersMiddleware::class ]);
