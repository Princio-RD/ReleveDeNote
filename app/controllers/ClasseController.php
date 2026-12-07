<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\ClasseModel;
use app\utils\View;
use PDOException;

/**
 * Référentiel des classes (TODO.md 4.2, RG02, RG07).
 */
class ClasseController extends Controller
{
	public function index(): void
	{
		Auth::requireRole('ADMIN');

		$model = new ClasseModel();

		$modifie = null;
		if (isset($_GET['modifier']) === true) {
			$modifie = $model->parId((int) $_GET['modifier']);
		}

		View::page('classes/index', [
			'classes' => $model->toutes(),
			'modifie' => $modifie,
		], 'Classes');
	}

	public function enregistrer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$id = (int) ($_POST['id'] ?? 0);
		$libelle = trim((string) ($_POST['libelle'] ?? ''));
		$model = new ClasseModel();

		$erreur = null;

		if ($libelle === '') {
			$erreur = 'Le libellé est obligatoire.';
		} elseif ($model->libellePris($libelle, $id) === true) {
			$erreur = 'Cette classe existe déjà.';
		}

		if ($erreur !== null) {
			flash('error', $erreur);
			redirect_to('/classes');
		}

		if ($id > 0) {
			$model->modifier($id, $libelle);
			flash('success', 'Classe modifiée.');
		} else {
			$model->creer($libelle);
			flash('success', 'Classe ajoutée.');
		}

		redirect_to('/classes');
	}

	public function supprimer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		try {
			(new ClasseModel())->supprimer((int) ($_POST['id'] ?? 0));
			flash('success', 'Classe supprimée.');
		} catch (PDOException $exception) {
			flash('error', 'Suppression impossible : cette classe a des inscriptions.');
		}

		redirect_to('/classes');
	}
}
