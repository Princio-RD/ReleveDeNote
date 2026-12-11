<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\JournalModel;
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
		$page = max(1, (int) ($_GET['page'] ?? 1));
		$parPage = 20;
		$total = $model->compter($recherche === '' ? null : $recherche);
		$pages = max(1, (int) ceil($total / $parPage));
		$page = min($page, $pages);
		$offset = ($page - 1) * $parPage;

		$modifie = null;
		if (isset($_GET['modifier']) === true) {
			$id = filter_var($_GET['modifier'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			$modifie = $id === false ? null : $model->parId($id);
			if ($modifie === null) {
				(new ErrorController($this->app))->introuvable();
			}
		}

		View::page('etudiants/index', [
			'etudiants' => $recherche === '' ? $model->tousPagines($parPage, $offset) : $model->rechercherPagines($recherche, $parPage, $offset),
			'recherche' => $recherche,
			'modifie' => $modifie,
			'page' => $page,
			'pages' => $pages,
			'total' => $total,
		], 'Étudiants');
	}

	public function fiche(string $identifiant): void
	{
		Auth::requireRole('ADMIN');

		$id = filter_var($identifiant, FILTER_VALIDATE_INT);
		$model = new EtudiantModel();
		$etudiant = $id === false ? null : $model->parId((int) $id);
		if ($etudiant === null) {
			(new ErrorController($this->app))->introuvable();
			return;
		}

		View::page('etudiants/fiche', [
			'etudiant' => $etudiant,
			'inscriptions' => $model->inscriptions((int) $etudiant['id_etudiant']),
		], 'Fiche étudiant');
	}

	public function importerFormulaire(): void
	{
		Auth::requireRole('ADMIN');
		View::page('etudiants/importer', ['rapport' => null], 'Importer des étudiants');
	}

	public function importer(): void
	{
		Auth::requireRole('ADMIN');
		if (csrf_check() === false) {
			Auth::forbidden();
		}

		if (!isset($_FILES['fichier']) || ($_FILES['fichier']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
			flash('error', 'Sélectionnez un fichier CSV valide.');
			redirect_to('/etudiants/importer');
		}

		$chemin = (string) $_FILES['fichier']['tmp_name'];
		$handle = fopen($chemin, 'rb');
		if ($handle === false) {
			flash('error', 'Le fichier CSV n’a pas pu être lu.');
			redirect_to('/etudiants/importer');
		}

		$model = new EtudiantModel();
		$rapport = ['importes' => 0, 'rejetees' => []];
		$ligneNumero = 0;
		while (($ligne = fgetcsv($handle, 0, ';', '"', '\\')) !== false) {
			$ligneNumero++;
			if ($ligneNumero === 1 && isset($ligne[0]) && str_starts_with(strtolower(trim((string) $ligne[0])), 'matricule')) {
				continue;
			}
			if (count($ligne) < 4) {
				$rapport['rejetees'][] = ['ligne' => $ligneNumero, 'raison' => '4 colonnes attendues : matricule, nom, prénom, date de naissance.'];
				continue;
			}
			[$matricule, $nom, $prenom, $naissance] = array_map(static fn ($v) => trim((string) $v), $ligne);
			$date = \DateTime::createFromFormat('Y-m-d', $naissance);
			$raison = null;
			if ($matricule === '' || $nom === '' || $prenom === '' || $naissance === '') {
				$raison = 'Tous les champs sont obligatoires.';
			} elseif ($date === false || $date->format('Y-m-d') !== $naissance || $naissance >= date('Y-m-d')) {
				$raison = 'Date de naissance invalide.';
			} elseif ($model->matriculePris($matricule)) {
				$raison = 'Matricule déjà utilisé.';
			}
			if ($raison !== null) {
				$rapport['rejetees'][] = ['ligne' => $ligneNumero, 'raison' => $raison];
				continue;
			}
			try {
				$model->creer($matricule, $nom, $prenom, $naissance);
				$rapport['importes']++;
			} catch (PDOException $exception) {
				$rapport['rejetees'][] = ['ligne' => $ligneNumero, 'raison' => 'Erreur base de données ou matricule dupliqué.'];
			}
		}
		fclose($handle);

		View::page('etudiants/importer', ['rapport' => $rapport], 'Rapport d’import');
	}

	public function confirmerSuppression(string $identifiant): void
	{
		Auth::requireRole('ADMIN');
		$id = filter_var($identifiant, FILTER_VALIDATE_INT);
		$model = new EtudiantModel();
		$etudiant = $id === false ? null : $model->parId((int) $id);
		if ($etudiant === null) {
			(new ErrorController($this->app))->introuvable();
			return;
		}
		View::page('confirm-suppression', [
			'titre' => 'Supprimer l’étudiant',
			'element' => $etudiant['nom'] . ' ' . $etudiant['prenom'] . ' (' . $etudiant['matricule'] . ')',
			'action' => '/etudiants/supprimer',
			'id' => (int) $etudiant['id_etudiant'],
			'champ' => 'id',
		], 'Confirmer la suppression');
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
			flash_input($_POST);
			flash('error', $erreur);
			$parametres = [
				'q' => trim((string) ($_POST['q'] ?? '')),
				'page' => max(1, (int) ($_POST['page'] ?? 1)),
			];
			if ($id > 0) {
				$parametres['modifier'] = $id;
			}
			redirect_to('/etudiants?' . http_build_query($parametres));
		}

		if ($id > 0) {
			if ($model->parId($id) === null) {
				(new ErrorController($this->app))->introuvable();
			}
			$model->modifier($id, $matricule, $nom, $prenom, $naissance);
			flash('success', 'Étudiant modifié.');
		} else {
			$model->creer($matricule, $nom, $prenom, $naissance);
			flash('success', 'Étudiant ajouté.');
		}

		redirect_to('/etudiants?' . http_build_query([
			'q' => trim((string) ($_POST['q'] ?? '')),
			'page' => max(1, (int) ($_POST['page'] ?? 1)),
		]));
	}

	public function supprimer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$model = new EtudiantModel();
		$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		if ($id === false || $model->parId($id) === null) {
			(new ErrorController($this->app))->introuvable();
		}

		try {
			if (!(new JournalModel())->supprimer(fn () => $model->supprimer($id), 'etudiant', $id, Auth::id())) {
				(new ErrorController($this->app))->introuvable();
				return;
			}
			flash('success', 'Étudiant supprimé.');
		} catch (PDOException $exception) {
			flash('error', 'Suppression impossible : cet étudiant a des inscriptions ou des notes.');
		}

		redirect_to('/etudiants');
	}
}
