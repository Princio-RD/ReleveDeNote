<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\EmailVerificationModel;
use app\models\UtilisateurModel;
use app\utils\View;

/**
 * Profil personnel : identifiant et mot de passe de son propre compte.
 * Réservé à ADMIN et ETUDIANT (TODO.md 4.0).
 */
class ProfilController extends Controller
{
	public function afficher(): void
	{
		Auth::requireRole('ADMIN', 'ETUDIANT');

		$coordonnees = (new UtilisateurModel())->coordonnees((int) Auth::id());
		$coordonnees['adresse_en_attente'] = $coordonnees['pending_email'];
		View::page('profil', ['login' => Auth::user()['login']] + $coordonnees, 'Mon profil');
	}

	public function enregistrer(): void
	{
		Auth::requireRole('ADMIN', 'ETUDIANT');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$login = trim((string) ($_POST['nom_utilisateur'] ?? ''));
		if (filter_var($login, FILTER_VALIDATE_EMAIL) !== false) {
			$login = strtolower($login);
		}
		$actuel = (string) ($_POST['mot_de_passe_actuel'] ?? '');
		$nouveau = (string) ($_POST['nouveau_mot_de_passe'] ?? '');
		$confirmation = (string) ($_POST['confirmation'] ?? '');

		$model = new UtilisateurModel();
		$id = (int) Auth::id();
		$utilisateur = $model->parId($id);
		$coordonnees = $model->coordonnees($id);
		$loginActuel = (string) ($utilisateur['nom_utilisateur'] ?? '');
		$nom = trim((string) ($_POST['nom_affiche'] ?? $coordonnees['nom_affiche']));

		$erreur = null;

		if ($login === '' || $actuel === '') {
			$erreur = 'L\'identifiant et le mot de passe actuel sont obligatoires.';
		} elseif ($utilisateur === null || password_verify($actuel, (string) $utilisateur['mdp']) === false) {
			$erreur = 'Le mot de passe actuel est incorrect.';
		} elseif ($nouveau !== '' && strlen($nouveau) < 8) {
			$erreur = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
		} elseif ($nouveau !== $confirmation) {
			$erreur = 'Les deux nouveaux mots de passe ne correspondent pas.';
		} elseif ($model->loginPris($login, (int) Auth::id()) === true) {
			$erreur = 'Cet identifiant est déjà utilisé par un autre compte.';
		} elseif (mb_strlen($nom) > 120) {
			$erreur = 'Le nom affiché doit comporter au maximum 120 caractères.';
		} elseif ($login !== $loginActuel
			&& ($login === '' || strlen($login) > 254 || filter_var($login, FILTER_VALIDATE_EMAIL) === false)) {
			$erreur = 'Saisissez une adresse e-mail valide pour changer votre identifiant.';
		}

		if ($erreur !== null) {
			flash_input(['nom_utilisateur' => $login, 'nom_affiche' => $nom]);
			flash('error', $erreur);
			redirect_to('/profil');
		}

		$hache = $nouveau === '' ? null : password_hash($nouveau, PASSWORD_DEFAULT);
		$model->enregistrerProfil($id, $loginActuel, $hache, $nom, $loginActuel);

		// La session garde le login affiché dans le menu
		$_SESSION['user']['login'] = $loginActuel;
		$_SESSION['user']['nom_affiche'] = $nom;

		flash('success', 'Votre profil a été mis à jour.');
		if ($login !== $loginActuel) {
			$resultatEmail = (new EmailVerificationModel())->demander($id, $login);
			$this->messageVerification($resultatEmail);
		}
		redirect_to('/profil');
	}

	private function messageVerification(array $resultat): void
	{
		if ($resultat['status'] === 'sent') {
			flash('success', 'Confirmez le nouvel identifiant avec le lien simulé dans app/log/email-verification.log. L’identifiant actuel reste actif jusque-là.');
		} elseif ($resultat['status'] === 'wait') {
			flash('error', 'Une demande vient d’être envoyée. Réessayez dans ' . $resultat['wait'] . ' secondes.');
		} elseif ($resultat['status'] === 'address_taken') {
			flash('error', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
		}
	}
}
