<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\DashboardController;
use App\Controller\EmpruntController;
use App\Controller\AdminController;
use App\Controller\AjouterObjetController;
use App\Controller\InscriptionController;
use App\Controller\LoginController;
use App\Controller\LogoutController;
use App\Controller\NotificationController;
use App\Controller\MotDePasseOublieController;
use App\Controller\PostController;
use App\Controller\CorbeilleController;
use App\Controller\PreferencesController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {

    // Member dashboard and database-backed routes require SimplePdo.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/', [DashboardController::class, 'index']);
        $router->post('/', [LoginController::class, 'login']);
        $router->post('/deconnexion', [LogoutController::class, 'logout']);
        $router->get('/ajouterobjet', [AjouterObjetController::class, 'form']);
        $router->post('/ajouterobjet', [AjouterObjetController::class, 'form']);
        $router->get('/emprunt', [EmpruntController::class, 'index']);
        $router->post('/emprunt', [EmpruntController::class, 'index']);
        $router->get('/notifications', [NotificationController::class, 'index']);
        $router->get('/corbeille', [CorbeilleController::class, 'index']);
        $router->get('/preferences', [PreferencesController::class, 'index']);
        $router->post('/preferences', [PreferencesController::class, 'index']);
        $router->post('/objets/@id:[0-9]+/supprimer', [CorbeilleController::class, 'supprimer']);
        $router->post('/corbeille/@id:[0-9]+/restaurer', [CorbeilleController::class, 'restaurer']);
        $router->post('/corbeille/@id:[0-9]+/supprimer-definitivement', [CorbeilleController::class, 'supprimerDefinitivement']);
        $router->post('/notifications/@id:[0-9]+', [NotificationController::class, 'traiter']);
        $router->get('/admin.php', [AdminController::class, 'index']);
        $router->get('/historique.php', [AdminController::class, 'historique']);
        $router->get('/journal.php', [AdminController::class, 'journal']);
        $router->get('/liste.php', [AdminController::class, 'liste']);
        $router->get('/filtre.php', [AdminController::class, 'filtre']);
        $router->get('/emprunte.php', [AdminController::class, 'emprunte']);
        $router->get('/inscription', [InscriptionController::class, 'inscription']);
        $router->post('/inscription', [InscriptionController::class, 'inscription']);
        $router->get('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'demander']);
        $router->post('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'demander']);
        $router->get('/reinitialiser-mot-de-passe', [MotDePasseOublieController::class, 'reinitialiser']);
        $router->post('/reinitialiser-mot-de-passe', [MotDePasseOublieController::class, 'reinitialiser']);
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }
}, [SecurityHeadersMiddleware::class]);
