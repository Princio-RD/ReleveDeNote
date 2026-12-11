<?php

namespace app\controllers;

use app\config\Auth;
use app\models\InscriptionModel;
use app\models\JournalModel;
use app\utils\View;
use flight\Engine;
use PDO;
use PDOException;

final class InscriptionController
{
    public function __construct(private Engine $app, private string $dsn)
    {
    }

    private function autoriserAdmin(): bool
    {
        Auth::requireRole('ADMIN');
        return true;
    }

    public function index(): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }

        $query = $this->app->request()->query;
        $classe = $query->classe === null || $query->classe === ''
            ? null
            : filter_var($query->classe, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $annee = $query->annee === '' ? null : $query->annee;
        $tri = $query->tri;
        $tri = is_string($tri) && isset(InscriptionModel::TRIS[$tri]) ? $tri : 'recentes';
        $retardParametre = $query->retard;
        $retard = $retardParametre === '1';
        $statut = $query->statut;
        $statut = is_string($statut) && isset(InscriptionModel::STATUTS[$statut]) ? $statut : null;
        if ($retard) {
            $statut = 'brouillon';
        }
        if ($classe === false
            || ($retardParametre !== null && $retardParametre !== '' && $retardParametre !== '1')
            || ($annee !== null && (!is_string($annee) || !preg_match('/^\d{4}-\d{4}$/D', $annee)))) {
            $this->app->halt(400, 'Filtres d’inscription invalides.');
            return;
        }

        $model = new InscriptionModel(new PDO($this->dsn));
        $parPage = 25;
        $total = $model->compter($classe, $annee, $statut, $retard);
        $pages = max(1, (int) ceil($total / $parPage));
        $page = max(1, (int) ($query->page ?? 1));
        $page = min($page, $pages);
        View::page('inscriptions/index', [
			'inscriptions' => $model->lister(
				$classe,
				$annee,
				$parPage,
				($page - 1) * $parPage,
				$tri,
				$statut,
				$retard
			),
            'statuts' => InscriptionModel::STATUTS,
            'transitions' => InscriptionModel::TRANSITIONS,
            'statutSelectionne' => $statut,
            'retard' => $retard,
            'tri' => $tri,
            'classes' => $model->classes(),
            'annees' => $model->annees(),
            'classeSelectionnee' => $classe,
            'anneeSelectionnee' => $annee,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ], 'Inscriptions');
    }

    public function detail(string $identifiant): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }

        $id = filter_var($identifiant, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $this->app->halt(404, 'Inscription introuvable.');
            return;
        }

        $model = new InscriptionModel(new PDO($this->dsn));
        $inscription = $model->trouver($id);
        if ($inscription === null) {
            $this->app->halt(404, 'Inscription introuvable.');
            return;
        }

        View::page('inscriptions/detail', [
            'inscription' => $inscription,
            'historique' => $model->historique($id),
            'statuts' => InscriptionModel::STATUTS,
        ], 'Historique de l’inscription');
    }

    public function changerStatut(string $identifiant): void
    {
        if (!$this->autoriserAdmin() || !csrf_check()) {
            Auth::forbidden();
        }

        $actuel = $_POST['actuel'] ?? '';
        $suivant = $_POST['suivant'] ?? '';
        $db = new PDO($this->dsn);
        $db->exec('PRAGMA foreign_keys = ON');
        $model = new InscriptionModel($db);
        if (is_string($actuel) && is_string($suivant)
            && $model->changerStatut((int) $identifiant, $actuel, $suivant, (int) Auth::id())) {
            flash('success', 'Statut de l’inscription mis à jour.');
        } else {
            flash('error', 'Ce changement est impossible. Actualisez la liste. Une inscription avec des notes ne peut pas être annulée.');
        }

        $query = array_intersect_key($_GET, array_flip(['classe', 'annee', 'tri', 'statut', 'page']));
        $this->app->redirect('/inscriptions' . ($query === [] ? '' : '?' . http_build_query($query)), 303);
    }

    public function formulaire(): void
    {
        if ($this->autoriserAdmin()) {
            $this->afficherFormulaire(new InscriptionModel(new PDO($this->dsn)));
        }
    }

    public function creer(): void
    {
        $this->enregistrer(null);
    }

    public function formulaireModification(string $identifiant): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }

        $id = filter_var($identifiant, FILTER_VALIDATE_INT);
        if ($id === false) {
            $this->app->halt(404, 'Inscription introuvable.');
            return;
        }
        $model = new InscriptionModel(new PDO($this->dsn));
        $inscription = $model->trouver($id);
        if ($inscription === null) {
            $this->app->halt(404, 'Inscription introuvable.');
            return;
        }

        $this->afficherFormulaire(
            $model, null, (int) $inscription['id_etudiant'], (int) $inscription['id_classe'],
            $inscription['anne_academique'], $id
        );
    }

    public function modifier(string $identifiant): void
    {
        $id = filter_var($identifiant, FILTER_VALIDATE_INT);
        if ($id === false) {
            $this->app->halt(404, 'Inscription introuvable.');
            return;
        }
        $this->enregistrer($id);
    }

    public function confirmerSuppression(string $identifiant): void
    {
        if ($this->autoriserAdmin()) {
            $this->afficherConfirmationSuppression($identifiant);
        }
    }

    public function supprimer(string $identifiant): void
    {
        if (!$this->autoriserAdmin() || !$this->verifierJeton($this->app->request()->data->csrf)) {
            return;
        }

        $id = filter_var($identifiant, FILTER_VALIDATE_INT);
        if ($id === false) {
            $this->app->halt(404, 'Inscription introuvable.');
            return;
        }

        $db = new PDO($this->dsn);
        $db->exec('PRAGMA foreign_keys = ON');
        $model = new InscriptionModel($db);
        try {
            $supprimee = (new JournalModel($db))->supprimer(
                fn () => $model->supprimer($id), 'inscription', $id, Auth::id()
            );
        } catch (PDOException $exception) {
            if (($exception->errorInfo[2] ?? '') !== 'FOREIGN KEY constraint failed') {
                throw $exception;
            }
            $this->app->response()->status(409);
            $this->afficherConfirmationSuppression($identifiant, 'Cette inscription possède des notes. Sa suppression est bloquée.');
            return;
        }

        if (!$supprimee) {
            $this->app->halt(404, 'Inscription introuvable.');
            return;
        }
        flash('success', 'Inscription supprimée.');
        $this->app->redirect('/inscriptions', 303);
    }

    private function afficherConfirmationSuppression(string $identifiant, ?string $erreur = null): void
    {
        $id = filter_var($identifiant, FILTER_VALIDATE_INT);
        $model = new InscriptionModel(new PDO($this->dsn));
        $inscription = $id === false ? null : $model->trouver($id);
        if ($inscription === null) {
            $this->app->halt(404, 'Inscription introuvable.');
            return;
        }

        $_SESSION['csrf_inscription'] ??= bin2hex(random_bytes(32));
        View::page('inscriptions/supprimer', [
            'inscription' => $inscription,
            'csrf' => $_SESSION['csrf_inscription'],
            'erreur' => $erreur,
        ], 'Supprimer l’inscription');
    }

    private function verifierJeton(mixed $jetonRecu): bool
    {
        $jeton = $_SESSION['csrf_inscription'] ?? '';
        if ($jeton === '' || !is_string($jetonRecu) || !hash_equals($jeton, $jetonRecu)) {
            $this->app->halt(403, 'Formulaire expiré. Ouvrez-le à nouveau.');
            return false;
        }
        return true;
    }

    private function enregistrer(?int $id): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->verifierJeton($data->csrf)) {
            return;
        }

        $options = ['options' => ['min_range' => 1]];
        $etudiant = filter_var($data->etudiant, FILTER_VALIDATE_INT, $options);
        $classe = filter_var($data->classe, FILTER_VALIDATE_INT, $options);
        $annee = is_string($data->annee) ? trim($data->annee) : '';

        $db = new PDO($this->dsn);
        $db->exec('PRAGMA foreign_keys = ON');
        $model = new InscriptionModel($db);
        if ($id !== null && $model->trouver($id) === null) {
            $this->app->halt(404, 'Inscription introuvable.');
            return;
        }

        $erreur = null;
        if ($etudiant === false || $classe === false || !preg_match('/^\d{4}-\d{4}$/D', $annee)
            || (int) substr($annee, 5) !== (int) substr($annee, 0, 4) + 1) {
            $erreur = 'Sélectionnez un étudiant, une classe et deux années consécutives au format AAAA-AAAA.';
        } else {
            try {
                if ($id === null && !$model->creer(
                    $etudiant,
                    $classe,
                    $annee,
                    (int) Auth::id(),
                    $data->brouillon === '1'
                )) {
                    $erreur = 'Cet étudiant est déjà inscrit pour cette année académique.';
                } elseif ($id !== null && !$model->modifier($id, $etudiant, $classe, $annee)) {
                    $this->app->halt(404, 'Inscription introuvable.');
                    return;
                }
            } catch (PDOException $exception) {
                $erreur = match ($exception->errorInfo[2] ?? '') {
                    'UNIQUE constraint failed: inscription.id_etudiant, inscription.anne_academique'
                        => 'Cet étudiant est déjà inscrit pour cette année académique.',
                    'FOREIGN KEY constraint failed' => 'L’étudiant ou la classe sélectionnée n’existe plus.',
                    default => throw $exception,
                };
            }
        }

        if ($erreur !== null) {
            $this->app->response()->status(422);
            $this->afficherFormulaire($model, $erreur, $etudiant ?: null, $classe ?: null, $annee, $id);
            return;
        }

        flash('success', $id === null ? 'Inscription créée.' : 'Inscription modifiée.');
        $this->app->redirect('/inscriptions', 303);
    }

    private function afficherFormulaire(
        InscriptionModel $model,
        ?string $erreur = null,
        ?int $etudiantSelectionne = null,
        ?int $classeSelectionnee = null,
        string $annee = '',
        ?int $id = null
    ): void {
        $_SESSION['csrf_inscription'] ??= bin2hex(random_bytes(32));
        View::page('inscriptions/creer', [
            'etudiants' => $model->etudiants(),
            'classes' => $model->classes(),
            'csrf' => $_SESSION['csrf_inscription'],
            'erreur' => $erreur,
            'etudiantSelectionne' => $etudiantSelectionne,
            'classeSelectionnee' => $classeSelectionnee,
            'annee' => $annee,
            'titre' => $id === null ? 'Nouvelle inscription' : 'Modifier l’inscription',
            'libelleBouton' => $id === null ? 'Créer l’inscription' : 'Enregistrer les modifications',
        ], $id === null ? 'Nouvelle inscription' : 'Modifier l’inscription');
    }
}
