<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\EmailVerificationModel;
use app\models\UtilisateurModel;
use app\models\InvitationModel;
use app\utils\View;

/**
 * Comptes utilisateurs, réservé à l'ADMIN (TODO.md 4.0, RG18-RG20, RG27).
 */
class UtilisateurController extends Controller
{
	public function inviter(): void
	{
		Auth::requireRole('ADMIN');
		if (!csrf_check()) {
			Auth::forbidden();
		}
		$id = filter_var($_POST['id_etudiant'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$code = $id === false ? null : (new InvitationModel())->creer($id);
		if ($code === null) {
			flash('error', 'Sélectionnez un étudiant sans compte.');
		} else {
			$_SESSION['invitation_compte'] = $code;
		}
		redirect_to('/utilisateurs');
	}

	public function confirmerSuppression(string $identifiant): void
	{
		Auth::requireRole('ADMIN');
		$id = filter_var($identifiant, FILTER_VALIDATE_INT);
		$model = new UtilisateurModel();
		$utilisateur = $id === false ? null : $model->parId((int) $id);
		if ($utilisateur === null) {
			(new ErrorController($this->app))->introuvable();
			return;
		}
		View::page('confirm-suppression', [
			'titre' => 'Supprimer le compte',
			'element' => $utilisateur['nom_utilisateur'] . ' (' . $utilisateur['role'] . ')',
			'action' => '/utilisateurs/supprimer',
			'id' => (int) $utilisateur['id_utilisateur'],
			'champ' => 'id',
		], 'Confirmer la suppression');
	}
	public function index(): void
	{
		Auth::requireRole('ADMIN');

		$model = new UtilisateurModel();
		$invitation = $_SESSION['invitation_compte'] ?? null;
		unset($_SESSION['invitation_compte']);
		\Flight::response()->header('Cache-Control', 'no-store');

		View::page('utilisateurs/index', [
			'utilisateurs' => $model->tous(),
			'etudiants' => $model->etudiantsSansCompte(),
			'enseignants' => $model->enseignants(),
			'roles' => Auth::ROLES,
			'invitation' => $invitation,
		], 'Comptes');
	}

	public function creer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$login = trim((string) ($_POST['nom_utilisateur'] ?? ''));
		if (filter_var($login, FILTER_VALIDATE_EMAIL) !== false) {
			$login = strtolower($login);
		}
		$role = (string) ($_POST['role'] ?? '');
		$motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
		$idEtudiant = (int) ($_POST['id_etudiant'] ?? 0);
		$idEnseignant = (int) ($_POST['id_enseignant'] ?? 0);

		$model = new UtilisateurModel();
		$erreur = null;

		if ($login === '') {
			$erreur = 'L\'identifiant est obligatoire.';
		} elseif (in_array($role, Auth::ROLES, true) === false) {
			$erreur = 'Le rôle choisi est invalide.';
		} elseif (strlen($motDePasse) < 8) {
			$erreur = 'Le mot de passe doit contenir au moins 8 caractères.';
		} elseif (strlen($login) > 254 || filter_var($login, FILTER_VALIDATE_EMAIL) === false) {
			$erreur = 'L’identifiant du compte doit être une adresse e-mail valide.';
		} elseif ($role === 'ETUDIANT' && ($idEtudiant < 1 || $model->etudiantExiste($idEtudiant) === false)) {
			$erreur = 'Un compte étudiant doit être lié à un étudiant.';
		} elseif ($role === 'ENSEIGNANT' && ($idEnseignant < 1 || $model->enseignantExiste($idEnseignant) === false)) {
			$erreur = 'Un compte enseignant doit être lié à un enseignant.';
		} elseif ($model->loginPris($login) === true) {
			$erreur = 'Cet identifiant est déjà utilisé.';
		} elseif ($role === 'ETUDIANT' && $model->etudiantLie($idEtudiant) === true) {
			// RG20 : un étudiant ne peut avoir qu'un seul compte
			$erreur = 'Cet étudiant a déjà un compte.';
		} elseif ($role === 'ENSEIGNANT' && $model->enseignantLie($idEnseignant) === true) {
			$erreur = 'Cet enseignant a déjà un compte.';
		}

		if ($erreur !== null) {
			flash_input($_POST);
			flash('error', $erreur);
			redirect_to('/utilisateurs');
		}

		$idUtilisateur = $model->creer(
			$login,
			password_hash($motDePasse, PASSWORD_DEFAULT),
			$role,
			$role === 'ETUDIANT' ? $idEtudiant : null,
			$role === 'ENSEIGNANT' ? $idEnseignant : null
		);
		(new EmailVerificationModel())->demander($idUtilisateur, $login);

		flash('success', 'Compte créé : ' . $login . '. Le lien de vérification simulé est dans app/log/email-verification.log.');
		redirect_to('/utilisateurs');
	}

	public function reinitialiserMotDePasse(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
		$model = new UtilisateurModel();

		if ($id === false) {
			flash('error', 'Le compte sélectionné est invalide.');
			redirect_to('/utilisateurs');
		}

		if (strlen($motDePasse) < 8) {
			flash('error', 'Le mot de passe doit contenir au moins 8 caractères.');
			redirect_to('/utilisateurs');
		}

		if ($model->parId($id) === null) {
			flash('error', 'Ce compte n\'existe pas.');
			redirect_to('/utilisateurs');
		}

		$model->changerMotDePasse($id, password_hash($motDePasse, PASSWORD_DEFAULT));

		flash('success', 'Mot de passe réinitialisé.');
		redirect_to('/utilisateurs');
	}

	public function supprimer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$id = (int) ($_POST['id'] ?? 0);
		$model = new UtilisateurModel();

		if ($id === (int) Auth::id()) {
			flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
			redirect_to('/utilisateurs');
		}

		$utilisateur = $model->parId($id);

		if ($utilisateur === null) {
			flash('error', 'Ce compte n\'existe pas.');
			redirect_to('/utilisateurs');
		}

		// RG27 : garder au moins un administrateur
		if ($utilisateur['role'] === 'ADMIN' && $model->nombreAdmins() <= 1) {
			flash('error', 'Suppression impossible : il doit rester au moins un administrateur.');
			redirect_to('/utilisateurs');
		}

		$model->supprimer($id);

		flash('success', 'Compte supprimé.');
		redirect_to('/utilisateurs');
	}
}
