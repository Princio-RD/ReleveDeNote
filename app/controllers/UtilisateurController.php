<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\EmailVerificationModel;
use app\models\JournalModel;
use app\models\UtilisateurModel;
use app\models\InvitationModel;
use app\utils\View;

/**
 * Comptes utilisateurs, réservé à l'ADMIN (TODO.md 4.0, RG18-RG20, RG27).
 */
class UtilisateurController extends Controller
{
	public function formulaireRole(string $identifiant): void
	{
		Auth::requireRole('ADMIN');
		$id = (int) $identifiant;
		$model = new UtilisateurModel();
		$compte = $model->parId($id);
		if ($compte === null) {
			(new ErrorController($this->app))->introuvable();
			return;
		}
		if ($id === Auth::id()) {
			Auth::forbidden();
		}

		View::page('utilisateurs/role', [
			'compte' => $compte,
			'roles' => array_diff(Auth::ROLES, [$compte['role']]),
			'etudiants' => $model->etudiantsSansCompte(),
			'enseignants' => $model->enseignants(),
		], 'Changer le rôle');
	}

	public function changerRole(string $identifiant): void
	{
		Auth::requireRole('ADMIN');
		$id = (int) $identifiant;
		$acteur = (int) Auth::id();
		if ($id === $acteur || !csrf_check()) {
			Auth::forbidden();
		}
		$role = $_POST['role'] ?? '';
		$options = ['options' => ['min_range' => 1]];
		$etudiant = filter_var($_POST['id_etudiant'] ?? null, FILTER_VALIDATE_INT, $options);
		$enseignant = filter_var($_POST['id_enseignant'] ?? null, FILTER_VALIDATE_INT, $options);
		$model = new UtilisateurModel();
		$journal = new JournalModel();
		$erreur = $journal->transaction(function () use ($id, $acteur, $role, $etudiant, $enseignant, $model, $journal): ?string {
			if (($model->parId($acteur)['role'] ?? null) !== 'ADMIN') {
				return 'Votre compte ne dispose plus des droits d’administration.';
			}
			$compte = $model->parId($id);
			if ($compte === null || !in_array($role, Auth::ROLES, true) || $role === $compte['role']) {
				return 'Sélectionnez un nouveau rôle pour un compte existant.';
			}
			if ($compte['role'] === 'ADMIN' && $model->nombreAdmins() <= 1) {
				return 'Il doit rester au moins un administrateur.';
			}
			if ($role === 'ETUDIANT' && ($etudiant === false || !$model->etudiantExiste($etudiant) || $model->etudiantLie($etudiant))) {
				return 'Sélectionnez un dossier étudiant sans compte.';
			}
			if ($role === 'ENSEIGNANT' && ($enseignant === false || !$model->enseignantExiste($enseignant) || $model->enseignantLie($enseignant))) {
				return 'Sélectionnez un dossier enseignant sans compte.';
			}
			$model->changerRole($id, $role, $role === 'ETUDIANT' ? $etudiant : null, $role === 'ENSEIGNANT' ? $enseignant : null);
			$journal->changementRole($acteur, $id, $compte['role'], $role);
			return null;
		});

		if ($erreur !== null) {
			flash('error', $erreur);
			redirect_to('/utilisateurs/' . $id . '/role');
		}
		flash('success', 'Rôle du compte modifié.');
		redirect_to('/utilisateurs');
	}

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

		$acteur = (int) Auth::id();
		$erreur = "Ce compte n'existe pas.";
		$supprime = (new JournalModel())->supprimer(function () use ($model, $id, $acteur, &$erreur): bool {
			if (($model->parId($acteur)['role'] ?? null) !== 'ADMIN') {
				$erreur = 'Votre compte ne dispose plus des droits d’administration.';
				return false;
			}
			$compte = $model->parId($id);
			if ($compte === null) {
				return false;
			}
			if ($compte['role'] === 'ADMIN' && $model->nombreAdmins() <= 1) {
				$erreur = 'Il doit rester au moins un administrateur.';
				return false;
			}
			return $model->supprimer($id);
		}, 'utilisateur', $id, $acteur);
		if (!$supprime) {
			flash('error', $erreur);
			redirect_to('/utilisateurs');
		}

		flash('success', 'Compte supprimé.');
		redirect_to('/utilisateurs');
	}
}
