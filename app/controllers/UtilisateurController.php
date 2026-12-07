<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\UtilisateurModel;
use app\utils\View;

/**
 * Comptes utilisateurs, réservé à l'ADMIN (TODO.md 4.0, RG18-RG20, RG27).
 */
class UtilisateurController extends Controller
{
	public function index(): void
	{
		Auth::requireRole('ADMIN');

		$model = new UtilisateurModel();

		View::page('utilisateurs/index', [
			'utilisateurs' => $model->tous(),
			'etudiants' => $model->etudiantsSansCompte(),
			'roles' => Auth::ROLES,
		], 'Comptes');
	}

	public function creer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$login = trim((string) ($_POST['nom_utilisateur'] ?? ''));
		$role = (string) ($_POST['role'] ?? '');
		$motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
		$idEtudiant = (int) ($_POST['id_etudiant'] ?? 0);

		$model = new UtilisateurModel();
		$erreur = null;

		if ($login === '') {
			$erreur = 'L\'identifiant est obligatoire.';
		} elseif (in_array($role, Auth::ROLES, true) === false) {
			$erreur = 'Le rôle choisi est invalide.';
		} elseif (strlen($motDePasse) < 8) {
			$erreur = 'Le mot de passe doit contenir au moins 8 caractères.';
		} elseif ($role === 'ETUDIANT' && $idEtudiant === 0) {
			$erreur = 'Un compte étudiant doit être lié à un étudiant.';
		} elseif ($model->loginPris($login) === true) {
			$erreur = 'Cet identifiant est déjà utilisé.';
		} elseif ($role === 'ETUDIANT' && $model->etudiantLie($idEtudiant) === true) {
			// RG20 : un étudiant ne peut avoir qu'un seul compte
			$erreur = 'Cet étudiant a déjà un compte.';
		}

		if ($erreur !== null) {
			flash('error', $erreur);
			redirect_to('/utilisateurs');
		}

		$model->creer(
			$login,
			password_hash($motDePasse, PASSWORD_DEFAULT),
			$role,
			$role === 'ETUDIANT' ? $idEtudiant : null
		);

		flash('success', 'Compte créé : ' . $login . '.');
		redirect_to('/utilisateurs');
	}

	public function reinitialiserMotDePasse(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$id = (int) ($_POST['id'] ?? 0);
		$motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

		if ($id === 0 || strlen($motDePasse) < 8) {
			flash('error', 'Le mot de passe doit contenir au moins 8 caractères.');
			redirect_to('/utilisateurs');
		}

		(new UtilisateurModel())->changerMotDePasse($id, password_hash($motDePasse, PASSWORD_DEFAULT));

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
