<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\EtudiantModel;
use app\utils\View;
use PDOException;

/**
 * Référentiel des étudiants (TODO.md 4.1, RG01, RG07).
 */
class EtudiantController extends Controller
{
	public function index(): void
	{
		Auth::requireRole('ADMIN');

		$model = new EtudiantModel();
		$recherche = trim((string) ($_GET['q'] ?? ''));

		$modifie = null;
		if (isset($_GET['modifier']) === true) {
			$modifie = $model->parId((int) $_GET['modifier']);
		}

		View::page('etudiants/index', [
			'etudiants' => $recherche === '' ? $model->tous() : $model->rechercher($recherche),
			'recherche' => $recherche,
			'modifie' => $modifie,
		], 'Étudiants');
	}

	public function enregistrer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$id = (int) ($_POST['id'] ?? 0);
		$matricule = trim((string) ($_POST['matricule'] ?? ''));
		$nom = trim((string) ($_POST['nom'] ?? ''));
		$prenom = trim((string) ($_POST['prenom'] ?? ''));
		$naissance = trim((string) ($_POST['date_naissance'] ?? ''));

		$date = \DateTime::createFromFormat('Y-m-d', $naissance);
		$model = new EtudiantModel();

		$erreur = null;

		if ($matricule === '' || $nom === '' || $prenom === '' || $naissance === '') {
			$erreur = 'Tous les champs sont obligatoires.';
		} elseif ($date === false || $date->format('Y-m-d') !== $naissance) {
			$erreur = 'La date de naissance doit être au format AAAA-MM-JJ.';
		} elseif ($naissance >= date('Y-m-d')) {
			$erreur = 'La date de naissance doit être dans le passé.';
		} elseif ($model->matriculePris($matricule, $id) === true) {
			$erreur = 'Ce matricule est déjà utilisé par un autre étudiant.';
		}

		if ($erreur !== null) {
			flash('error', $erreur);
			redirect_to('/etudiants');
		}

		if ($id > 0) {
			$model->modifier($id, $matricule, $nom, $prenom, $naissance);
			flash('success', 'Étudiant modifié.');
		} else {
			$model->creer($matricule, $nom, $prenom, $naissance);
			flash('success', 'Étudiant ajouté.');
		}

		redirect_to('/etudiants');
	}

	public function supprimer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		try {
			(new EtudiantModel())->supprimer((int) ($_POST['id'] ?? 0));
			flash('success', 'Étudiant supprimé.');
		} catch (PDOException $exception) {
			flash('error', 'Suppression impossible : cet étudiant a des inscriptions ou des notes.');
		}

		redirect_to('/etudiants');
	}
}
