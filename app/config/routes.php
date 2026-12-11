<?php

use App\Controller\AccueilController;
use App\Controller\AdminCatalogueController;
use App\Controller\AdminCompteController;
use App\Controller\AdminController;
use App\Controller\AdminReglesController;
use App\Controller\AvisController;
use App\Controller\AuteurController;
use App\Controller\BibliothecaireController;
use App\Controller\CatalogueController;
use App\Controller\CategorieController;
use App\Controller\ConnexionController;
use App\Controller\CouvertureController;
use App\Controller\EditeurController;
use App\Controller\EmpruntGestionController;
use App\Controller\EmpruntUtilisateurController;
use App\Controller\ExemplaireController;
use App\Controller\FavoriController;
use App\Controller\GenreController;
use App\Controller\InformationController;
use App\Controller\InscriptionController;
use App\Controller\LivreGestionController;
use App\Controller\MembreGestionController;
use App\Controller\MotDePasseController;
use App\Controller\ProfilController;
use App\Controller\RayonController;
use App\Controller\UtilisateurController;
use App\Middleware\RoleFilter;
use App\Middleware\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$filtreUtilisateur = new RoleFilter($app, ['Utilisateur']);
$filtreBibliothecaire = new RoleFilter($app, ['Bibliothecaire']);
$filtreGestionCatalogue = new RoleFilter($app, ['Bibliothecaire', 'Administrateur']);
$filtreAdministrateur = new RoleFilter($app, ['Administrateur']);

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function (Router $router) use ($filtreUtilisateur, $filtreBibliothecaire, $filtreAdministrateur, $filtreGestionCatalogue) {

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

    // Espace membre: tableau de bord, emprunts, favoris, avis et profil.
    $router->group('/utilisateur', function (Router $router) {
        $router->get('', [UtilisateurController::class, 'index']);

        $router->get('/emprunts', [EmpruntUtilisateurController::class, 'index']);
        $router->post('/emprunts', [EmpruntUtilisateurController::class, 'create']);
        $router->get('/panier', [EmpruntUtilisateurController::class, 'panier']);
        $router->post('/panier/ajouter', [EmpruntUtilisateurController::class, 'ajouterAuPanier']);
        $router->post('/panier/retirer', [EmpruntUtilisateurController::class, 'retirerDuPanier']);
        $router->post('/emprunts/@idEmprunt:[0-9]+/prolonger', [EmpruntUtilisateurController::class, 'renew']);
        $router->post('/emprunts/@idEmprunt:[0-9]+/annuler', [EmpruntUtilisateurController::class, 'cancel']);

        $router->get('/favoris', [FavoriController::class, 'index']);
        $router->post('/favoris', [FavoriController::class, 'add']);
        $router->post('/favoris/supprimer/@idLivre:[0-9]+', [FavoriController::class, 'remove']);

        $router->post('/avis', [AvisController::class, 'create']);

        $router->get('/profil', [ProfilController::class, 'show']);
        $router->post('/profil', [ProfilController::class, 'update']);
        $router->post('/profil/mot-de-passe', [ProfilController::class, 'updatePassword']);
    }, [$filtreUtilisateur]);

    // Espace bibliothecaire: livres, exemplaires, emprunts et membres.
    $router->group('/bibliothecaire', function (Router $router) {
        $router->get('', [BibliothecaireController::class, 'index']);
        $router->get('/auteurs/nouveau', [AuteurController::class, 'createForm']);
        $router->post('/auteurs', [AuteurController::class, 'create']);
        $router->get('/editeurs/nouveau', [EditeurController::class, 'createForm']);
        $router->post('/editeurs', [EditeurController::class, 'create']);

        $router->get('/emprunts', [EmpruntGestionController::class, 'index']);
        $router->get('/emprunts/@idEmprunt:[0-9]+', [EmpruntGestionController::class, 'show']);
        $router->post('/emprunts/@idEmprunt:[0-9]+/valider', [EmpruntGestionController::class, 'validate']);
        $router->post('/emprunts/@idEmprunt:[0-9]+/livres/@idEmpruntLivre:[0-9]+/retour', [EmpruntGestionController::class, 'returnBook']);
        $router->post('/emprunts/@idEmprunt:[0-9]+/annuler', [EmpruntGestionController::class, 'cancel']);

        $router->get('/membres', [MembreGestionController::class, 'index']);
        $router->get('/membres/@idUtilisateur:[0-9]+', [MembreGestionController::class, 'show']);
        $router->post('/membres/@idUtilisateur:[0-9]+/valider', [MembreGestionController::class, 'validateAccount']);
        $router->post('/membres/@idUtilisateur:[0-9]+/bloquer', [MembreGestionController::class, 'block']);
        $router->post('/membres/@idUtilisateur:[0-9]+/debloquer', [MembreGestionController::class, 'unblock']);
    }, [$filtreBibliothecaire]);

    // L'administrateur peut gerer le catalogue, mais pas les operations de pret.
    $router->group('/bibliothecaire', function (Router $router) {
        $router->get('/livres', [LivreGestionController::class, 'index']);
        $router->get('/livres/corbeille', [LivreGestionController::class, 'corbeille']);
        $router->post('/livres/@idLivre:[0-9]+/restaurer', [LivreGestionController::class, 'restaurer']);
        $router->get('/livres/nouveau', [LivreGestionController::class, 'createForm']);
        $router->post('/livres', [LivreGestionController::class, 'create']);
        $router->get('/livres/@idLivre:[0-9]+/modifier', [LivreGestionController::class, 'editForm']);
        $router->post('/livres/@idLivre:[0-9]+', [LivreGestionController::class, 'update']);
        $router->post('/livres/@idLivre:[0-9]+/supprimer', [LivreGestionController::class, 'delete']);
        $router->post('/livres/@idLivre:[0-9]+/exemplaires', [ExemplaireController::class, 'create']);
        $router->post('/livres/@idLivre:[0-9]+/exemplaires/@idExemplaire:[0-9]+', [ExemplaireController::class, 'update']);
        $router->post('/livres/@idLivre:[0-9]+/exemplaires/@idExemplaire:[0-9]+/supprimer', [ExemplaireController::class, 'delete']);
    }, [$filtreGestionCatalogue]);

    // Espace administrateur: comptes staff, regles et referentiels.
    $router->group('/admin', function (Router $router) {
        $router->get('', [AdminController::class, 'index']);
        $router->get('/livres/corbeille', [AdminController::class, 'corbeilleLivres']);
        $router->post('/livres/@idLivre:[0-9]+/supprimer-definitivement', [AdminController::class, 'supprimerDefinitivementLivre']);

        $router->get('/comptes', [AdminCompteController::class, 'index']);
        $router->post('/comptes', [AdminCompteController::class, 'create']);
        $router->post('/comptes/@idUtilisateur:[0-9]+/supprimer', [AdminCompteController::class, 'delete']);

        $router->get('/regles', [AdminReglesController::class, 'index']);
        $router->post('/regles', [AdminReglesController::class, 'update']);

        $router->get('/catalogue', [AdminCatalogueController::class, 'index']);
        $router->post('/catalogue/categories', [CategorieController::class, 'create']);
        $router->post('/catalogue/categories/@idCategorie:[0-9]+', [CategorieController::class, 'update']);
        $router->post('/catalogue/categories/@idCategorie:[0-9]+/supprimer', [CategorieController::class, 'delete']);
        $router->post('/catalogue/genres', [GenreController::class, 'create']);
        $router->post('/catalogue/genres/@idGenre:[0-9]+', [GenreController::class, 'update']);
        $router->post('/catalogue/genres/@idGenre:[0-9]+/supprimer', [GenreController::class, 'delete']);
        $router->post('/catalogue/rayons', [RayonController::class, 'create']);
        $router->post('/catalogue/rayons/@idRayon:[0-9]+', [RayonController::class, 'update']);
        $router->post('/catalogue/rayons/@idRayon:[0-9]+/supprimer', [RayonController::class, 'delete']);
    }, [$filtreAdministrateur]);

}, [SecurityHeadersMiddleware::class]);
