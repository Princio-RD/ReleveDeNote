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
		View::page('profil', $coordonnees, 'Mon profil');
	}

	public function enregistrer(): void
	{
		Auth::requireRole('ADMIN', 'ETUDIANT');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$actuel = (string) ($_POST['mot_de_passe_actuel'] ?? '');
		$nouveau = (string) ($_POST['nouveau_mot_de_passe'] ?? '');
		$confirmation = (string) ($_POST['confirmation'] ?? '');

		$model = new UtilisateurModel();
		$id = (int) Auth::id();
		$utilisateur = $model->parId($id);
		$coordonnees = $model->coordonnees($id);
		$emailActuel = strtolower($coordonnees['email']);
		$email = strtolower(trim((string) ($_POST['email'] ?? $emailActuel)));
		$nom = trim((string) ($_POST['nom_affiche'] ?? $coordonnees['nom_affiche']));

		$erreur = null;

		if ($actuel === '') {
			$erreur = 'Le mot de passe actuel est obligatoire.';
		} elseif ($utilisateur === null || password_verify($actuel, (string) $utilisateur['mdp']) === false) {
			$erreur = 'Le mot de passe actuel est incorrect.';
		} elseif ($nouveau !== '' && strlen($nouveau) < 8) {
			$erreur = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
		} elseif ($nouveau !== $confirmation) {
			$erreur = 'Les deux nouveaux mots de passe ne correspondent pas.';
		} elseif (mb_strlen($nom) > 120) {
			$erreur = 'Le nom affiché doit comporter au maximum 120 caractères.';
		} elseif ($email !== $emailActuel
			&& (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
			$erreur = 'Saisissez une adresse e-mail valide.';
		}

		if ($erreur !== null) {
			flash_input(['email' => $email, 'nom_affiche' => $nom]);
			flash('error', $erreur);
			redirect_to('/profil');
		}

		$hache = $nouveau === '' ? null : password_hash($nouveau, PASSWORD_DEFAULT);
		$model->enregistrerProfil($id, $hache, $nom);

		$_SESSION['user']['nom_affiche'] = $nom;

		flash('success', 'Votre profil a été mis à jour.');
		if ($email !== $emailActuel) {
			$resultatEmail = (new EmailVerificationModel())->demander($id, $email);
			$this->messageVerification($resultatEmail);
		}
		redirect_to('/profil');
	}

	private function messageVerification(array $resultat): void
	{
		if ($resultat['status'] === 'sent') {
			flash('success', 'Confirmez la nouvelle adresse avec le lien simulé dans app/log/email-verification.log.');
		} elseif ($resultat['status'] === 'wait') {
			flash('error', 'Une demande vient d’être envoyée. Réessayez dans ' . $resultat['wait'] . ' secondes.');
		} elseif ($resultat['status'] === 'address_taken') {
			flash('error', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
		}
	}
}
