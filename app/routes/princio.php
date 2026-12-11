<?php

use app\config\Auth;
use app\controllers\AuthController;
use app\controllers\ClasseController;
use app\controllers\DashboardController;
use app\controllers\EmailVerificationController;
use app\controllers\EnseignantNoteController;
use app\controllers\ErrorController;
use app\controllers\EtudiantController;
use app\controllers\JournalController;
use app\controllers\EspaceEtudiantController;
use app\controllers\MatiereController;
use app\controllers\MatiereSemestreController;
use app\controllers\ProfilController;
use app\controllers\PreferenceController;
use app\controllers\ResultatsController;
use app\controllers\SemestreController;
use app\controllers\UtilisateurController;
use app\middlewares\SecurityHeadersMiddleware;
use app\models\EmailVerificationModel;
use flight\Engine;
use flight\net\Router;

/**
 * Routes de Princio (TODO.md section 4).
 *
 * Ce fichier ne contient que la table de routage : chaque URL appelle une
 * méthode de contrôleur. Aucune requête SQL ici.
 *
 * @var Router $router
 * @var Engine $app
 */

/*
 * L’accueil, /login et /logout sont accessibles sans session.
 * Le filtre s'exécute avant le routage : un visiteur est renvoyé vers /login
 * sans que le contrôleur de la page ne soit appelé.
 */
$app->before('start', function (): void {
	Auth::actualiserSession();
	$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
	$path = rtrim($path, '/') ?: '/';

	if (in_array($path, ['/login', '/logout', '/activer', '/verifier-email', '/mot-de-passe-oublie', '/reinitialiser-mot-de-passe'], true) === true
		|| ($path === '/' && !Auth::check())) {
		return;
	}

	Auth::requireLogin();
	if (!(new EmailVerificationModel())->estVerifie((int) Auth::id())
		&& !in_array($path, ['/verification', '/verification/demander'], true)) {
		Auth::redirect('/verification');
	}
});

$router->group('', function (Router $router) use ($app, $dsn): void {

	/* Authentification */
	$router->get('/login', [AuthController::class, 'formulaire']);
	$router->post('/login', [AuthController::class, 'connexion']);
	$router->get('/mot-de-passe-oublie', [AuthController::class, 'formulaireOubli']);
	$router->post('/mot-de-passe-oublie', [AuthController::class, 'demanderReinitialisation']);
	$router->get('/reinitialiser-mot-de-passe', [AuthController::class, 'formulaireReinitialisation']);
	$router->post('/reinitialiser-mot-de-passe', [AuthController::class, 'reinitialiserMotDePasse']);
	$router->post('/logout', [AuthController::class, 'deconnexion']);
	$router->get('/activer', [AuthController::class, 'formulaireActivation']);
	$router->post('/activer', [AuthController::class, 'activer']);
	$emailVerification = new EmailVerificationController();
	$router->get('/verification', [$emailVerification, 'attente']);
	$router->post('/verification/demander', [$emailVerification, 'demander']);
	$router->get('/verifier-email', [$emailVerification, 'formulaireLien']);
	$router->post('/verifier-email', [$emailVerification, 'confirmer']);

	/* Tableau de bord et profil */
	$router->get('/', [DashboardController::class, 'index']);
	$router->get('/profil', [ProfilController::class, 'afficher']);
	$router->post('/profil', [ProfilController::class, 'enregistrer']);
	$router->get('/preferences', [PreferenceController::class, 'formulaire']);
	$router->post('/preferences', [PreferenceController::class, 'enregistrer']);

	/* Espace étudiant : les données proviennent toujours du compte connecté */
	$espaceEtudiant = new EspaceEtudiantController($app, $dsn);
	$router->get('/mon-espace', [$espaceEtudiant, 'index']);
	$router->get('/mon-espace/notes', [$espaceEtudiant, 'notes']);

	/* Saisie enseignant : contrôlée par affectation à chaque requête */
	$enseignantNote = new EnseignantNoteController($app, $dsn);
	$router->get('/enseignant/notes/ajouter', [$enseignantNote, 'formulaire']);
	$router->post('/enseignant/notes/ajouter', [$enseignantNote, 'enregistrer']);

	/* Pages de résultats en attente de règles de calcul validées */
	$resultats = new ResultatsController();
	$router->get('/moyennes', [$resultats, 'moyennes']);
	$router->get('/mon-espace/rang', [$espaceEtudiant, 'rang']);

	/* Comptes utilisateurs */
	$router->get('/utilisateurs', [UtilisateurController::class, 'index']);
	$router->get('/admin/journal', [JournalController::class, 'index']);
	$router->get('/utilisateurs/@id:[1-9][0-9]*/role', [UtilisateurController::class, 'formulaireRole']);
	$router->post('/utilisateurs/@id:[1-9][0-9]*/role', [UtilisateurController::class, 'changerRole']);
	$router->get('/utilisateurs/@id:[1-9][0-9]*/supprimer', [UtilisateurController::class, 'confirmerSuppression']);
	$router->post('/utilisateurs', [UtilisateurController::class, 'creer']);
	$router->post('/utilisateurs/inviter', [UtilisateurController::class, 'inviter']);
	$router->post('/utilisateurs/mot-de-passe', [UtilisateurController::class, 'reinitialiserMotDePasse']);
	$router->post('/utilisateurs/supprimer', [UtilisateurController::class, 'supprimer']);

	/* Étudiants */
	$router->get('/etudiants', [EtudiantController::class, 'index']);
	$router->get('/etudiants/importer', [EtudiantController::class, 'importerFormulaire']);
	$router->post('/etudiants/importer', [EtudiantController::class, 'importer']);
	$router->get('/etudiants/@id:[1-9][0-9]*', [EtudiantController::class, 'fiche']);
	$router->get('/etudiants/@id:[1-9][0-9]*/supprimer', [EtudiantController::class, 'confirmerSuppression']);
	$router->post('/etudiants/enregistrer', [EtudiantController::class, 'enregistrer']);
	$router->post('/etudiants/supprimer', [EtudiantController::class, 'supprimer']);

	/* Classes */
	$router->get('/classes', [ClasseController::class, 'index']);
	$router->get('/classes/@id:[1-9][0-9]*/supprimer', [ClasseController::class, 'confirmerSuppression']);
	$router->post('/classes/enregistrer', [ClasseController::class, 'enregistrer']);
	$router->post('/classes/supprimer', [ClasseController::class, 'supprimer']);

	/* Matières */
	$router->get('/matieres', [MatiereController::class, 'index']);
	$router->get('/matieres/@id:[1-9][0-9]*', [MatiereController::class, 'fiche']);
	$router->get('/matieres/@id:[1-9][0-9]*/supprimer', [MatiereController::class, 'confirmerSuppression']);
	$router->post('/matieres/enregistrer', [MatiereController::class, 'enregistrer']);
	$router->post('/matieres/supprimer', [MatiereController::class, 'supprimer']);

	/* Semestres */
	$router->get('/semestres', [SemestreController::class, 'index']);
	$router->get('/semestres/@id:[1-9][0-9]*/supprimer', [SemestreController::class, 'confirmerSuppression']);
	$router->post('/semestres/enregistrer', [SemestreController::class, 'enregistrer']);
	$router->post('/semestres/supprimer', [SemestreController::class, 'supprimer']);

	/* Matières par semestre */
	$router->get('/matieres-semestres', [MatiereSemestreController::class, 'index']);
	$router->get('/matieres-semestres/@id:[1-9][0-9]*/supprimer', [MatiereSemestreController::class, 'confirmerSuppression']);
	$router->post('/matieres-semestres/enregistrer', [MatiereSemestreController::class, 'enregistrer']);
	$router->post('/matieres-semestres/supprimer', [MatiereSemestreController::class, 'supprimer']);

	/* Pages d'erreur accessibles directement (test et retour utilisateur) */
	$router->get('/403', [ErrorController::class, 'interdit']);
	$router->get('/404', [ErrorController::class, 'introuvable']);

}, [ SecurityHeadersMiddleware::class ]);

// Route inexistante : page 404 dans le layout commun (RG25)
$app->map('notFound', function () use ($app): void {
	(new ErrorController($app))->introuvable();
});
