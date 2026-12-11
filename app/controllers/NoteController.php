<?php

namespace app\controllers;

use app\config\Auth;
use app\models\InscriptionModel;
use app\models\JournalModel;
use app\models\NoteModel;
use app\utils\NoteValidation;
use app\utils\View;
use flight\Engine;
use PDO;

final class NoteController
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
        $model = new NoteModel(new PDO($this->dsn));
        $query = $this->app->request()->query;
        $archives = $query->archives === '1';
        $classe = $this->filtreId($query->classe);
        $semestre = $this->filtreId($query->semestre);
        $matiere = $this->filtreId($query->matiere);
        $date = $query->date === '' ? null : $query->date;
        if ($classe === false || $semestre === false || $matiere === false
            || ($date !== null && (!is_string($date) || !NoteValidation::dateValide($date)))) {
            flash('error', 'Les filtres sélectionnés ne sont pas valides.');
            redirect_to($archives ? '/notes?archives=1' : '/notes');
        }

        $parPage = 25;
        $total = $model->compter($classe, $semestre, $matiere, $archives, $date);
        $pages = max(1, (int) ceil($total / $parPage));
        $page = max(1, (int) ($query->page ?? 1));
        $page = min($page, $pages);
        View::page('notes/index', [
            'notes' => $model->lister($classe, $semestre, $matiere, $parPage, ($page - 1) * $parPage, $archives, $date),
            'archives' => $archives,
            'dateSelectionnee' => $date,
            'classes' => $model->classes(),
            'semestres' => $model->semestres(),
            'matieres' => $model->matieres(),
            'classeSelectionnee' => $classe,
            'semestreSelectionne' => $semestre,
            'matiereSelectionnee' => $matiere,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ], $archives ? 'Corbeille des notes' : 'Notes');
    }

    public function formulaire(): void
    {
        if ($this->autoriserAdmin()) {
            $this->afficherFormulaire(new NoteModel(new PDO($this->dsn)));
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
        $model = new NoteModel(new PDO($this->dsn));
        $note = $id === false ? null : $model->trouver($id);
        if ($note === null) {
            $this->app->halt(404, 'Note introuvable.');
            return;
        }

        $this->afficherFormulaire($model, array_map('strval', $note), [], true);
    }

    public function modifier(string $identifiant): void
    {
        $this->enregistrer($identifiant);
    }

    public function confirmerSuppression(string $identifiant): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }

        $id = filter_var($identifiant, FILTER_VALIDATE_INT);
        $model = new NoteModel(new PDO($this->dsn));
        $definitif = $this->app->request()->query->archives === '1';
        $note = $id === false ? null : $model->trouver($id, $definitif);
        if ($note === null) {
            $this->app->halt(404, 'Note introuvable.');
            return;
        }

        $_SESSION['csrf_note'] ??= bin2hex(random_bytes(32));
        View::page('notes/supprimer', [
            'note' => $note,
            'csrf' => $_SESSION['csrf_note'],
            'definitif' => $definitif,
        ], $definitif ? 'Supprimer définitivement la note' : 'Archiver la note');
    }

    public function supprimer(string $identifiant): void
    {
        if (!$this->autoriserAdmin() || !$this->verifierJeton($this->app->request()->data->csrf)) {
            return;
        }

        $id = filter_var($identifiant, FILTER_VALIDATE_INT);
        $db = new PDO($this->dsn);
        $db->exec('PRAGMA foreign_keys = ON');
        $model = new NoteModel($db);
        $definitif = $this->app->request()->query->archives === '1';
        if ($id === false || !(new JournalModel($db))->supprimer(
            fn () => $model->supprimer($id, $definitif), 'note', $id, Auth::id(), !$definitif
        )) {
            $this->app->halt(404, 'Note introuvable.');
            return;
        }

        flash('success', $definitif ? 'Note supprimée définitivement.' : 'Note archivée.');
        $this->app->redirect($definitif ? '/notes?archives=1' : '/notes', 303);
    }

    public function restaurer(string $identifiant): void
    {
        if (!$this->autoriserAdmin() || !csrf_check()) {
            Auth::forbidden();
        }

        $id = filter_var($identifiant, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $this->app->halt(404, 'Note introuvable.');
            return;
        }

        $db = new PDO($this->dsn);
        $db->exec('PRAGMA foreign_keys = ON');
        $model = new NoteModel($db);
        if ((new JournalModel($db))->restaurerNote($model, $id, (int) Auth::id())) {
            flash('success', 'Note restaurée.');
        } elseif ($model->trouver($id, true) === null) {
            $this->app->halt(404, 'Note introuvable dans la corbeille.');
            return;
        } else {
            flash('error', 'Restauration impossible. Vérifiez le statut de l’inscription et son année académique.');
        }

        $this->app->redirect('/notes?archives=1', 303);
    }

    private function verifierJeton(mixed $jetonRecu): bool
    {
        $jeton = $_SESSION['csrf_note'] ?? '';
        if ($jeton === '' || !is_string($jetonRecu) || !hash_equals($jeton, $jetonRecu)) {
            $this->app->halt(403, 'Formulaire expiré. Ouvrez-le à nouveau.');
            return false;
        }
        return true;
    }

    public function saisieEnLot(): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }

        $requete = $this->app->request();
        $envoi = $requete->method === 'POST';
        $source = $envoi ? $requete->data : $requete->query;
        if ($envoi && !$this->verifierJeton($source->csrf)) {
            return;
        }

        $db = new PDO($this->dsn);
        $db->exec('PRAGMA foreign_keys = ON');
        $model = new NoteModel($db);
        $classes = array_column((new InscriptionModel($db))->classes(), null, 'id_classe');
        $matieres = array_column($model->matieresSemestres(), null, 'id_matiere_semestre');
        $classe = filter_var($source->classe, FILTER_VALIDATE_INT);
        $matiere = filter_var($source->matiere_semestre, FILTER_VALIDATE_INT);
        $selectionValide = $classe !== false && $matiere !== false
            && isset($classes[$classe], $matieres[$matiere]);
        $date = is_string($source->date_evaluation) ? trim($source->date_evaluation) : '';
        $type = is_string($source->type_evaluation) ? trim($source->type_evaluation) : '';
        $valeurs = $envoi && is_array($source->notes) ? $source->notes : [];
        $erreurs = [];

        if (!$selectionValide && ($envoi || $source->classe !== null || $source->matiere_semestre !== null)) {
            $erreurs[] = 'Sélectionnez une classe et une matière-semestre existantes.';
        }

        if ($envoi) {
            $db->beginTransaction();
        }
        try {
            $inscriptions = $selectionValide
                ? $model->inscriptions($classe, $matieres[$matiere]['annee'])
                : [];
            if ($envoi && $selectionValide) {
                $erreurs = $this->enregistrerLot($model, $inscriptions, $matiere, $valeurs, $date, $type);
            }
            if ($envoi && $erreurs === []) {
                $db->commit();
                flash('success', 'Notes enregistrées.');
                $this->app->redirect('/notes', 303);
                return;
            }
        } finally {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        }

        if ($erreurs !== []) {
            $this->app->response()->status(422);
        }
        $_SESSION['csrf_note'] ??= bin2hex(random_bytes(32));
        View::page('notes/lot', [
            'classes' => $classes, 'matieres' => $matieres, 'classeChoisie' => $classe,
            'matiereChoisie' => $matiere, 'selectionValide' => $selectionValide,
            'inscriptions' => $inscriptions, 'valeurs' => $valeurs, 'date' => $date,
            'type' => $type, 'erreurs' => $erreurs, 'csrf' => $_SESSION['csrf_note'],
        ], 'Saisie de notes en lot');
    }

    private function enregistrerLot(
        NoteModel $model, array $inscriptions, int $matiere, array $valeurs, string $date, string $type
    ): array {
        $erreurs = $this->validerEvaluation($date, $type);
        $eligibles = array_column($inscriptions, 'matricule', 'id_inscription');
        if (array_diff_key($eligibles, $valeurs) !== []) {
            return ['La liste des inscriptions est incomplète. Rechargez la sélection.'];
        }
        $notes = [];
        foreach ($valeurs as $id => $valeur) {
            if (!isset($eligibles[$id]) || !is_string($valeur)) {
                return ['Une inscription envoyée ne correspond pas à la classe et à l’année choisies.'];
            }
            if (trim($valeur) === '') {
                continue;
            }
            $note = $this->lireNote(trim($valeur));
            if ($note === false) {
                $erreurs[] = $eligibles[$id] . ' — la note doit être comprise entre 0 et 20.';
            } else {
                $notes[$id] = $note;
            }
        }
        if ($notes === [] && $erreurs === []) {
            $erreurs[] = 'Saisissez au moins une note.';
        }
        if ($erreurs !== []) {
            return $erreurs;
        }
        foreach ($notes as $id => $note) {
            if (!$model->creer($id, $matiere, $note, $date, $type)) {
                return ['Une inscription ou la matière-semestre a changé. Rechargez la sélection.'];
            }
        }
        return [];
    }

    private function lireNote(string $valeur): float|false
    {
        return NoteValidation::lireNote($valeur);
    }

    private function validerEvaluation(string $date, string $type): array
    {
        return NoteValidation::validerEvaluation($date, $type);
    }

    private function enregistrer(?string $identifiant): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->verifierJeton($data->csrf)) {
            return;
        }

        $valeurs = [];
        foreach (['inscription', 'matiere_semestre', 'note', 'date_evaluation', 'type_evaluation'] as $champ) {
            $valeurs[$champ] = is_string($data->$champ) ? trim($data->$champ) : '';
        }

        $options = ['options' => ['min_range' => 1]];
        $inscription = filter_var($valeurs['inscription'], FILTER_VALIDATE_INT, $options);
        $matiereSemestre = filter_var($valeurs['matiere_semestre'], FILTER_VALIDATE_INT, $options);
        $note = $this->lireNote($valeurs['note']);
        $date = $valeurs['date_evaluation'];
        $type = $valeurs['type_evaluation'];

        $erreurs = [];
        if ($inscription === false) {
            $erreurs['inscription'] = 'Sélectionnez une inscription.';
        }
        if ($matiereSemestre === false) {
            $erreurs['matiere_semestre'] = 'Sélectionnez une matière-semestre.';
        }
        if ($note === false) {
            $erreurs['note'] = 'La note doit être comprise entre 0 et 20.';
        }
        $erreurs = array_merge($erreurs, $this->validerEvaluation($date, $type));

        $db = new PDO($this->dsn);
        $db->exec('PRAGMA foreign_keys = ON');
        $model = new NoteModel($db);
        $id = $identifiant === null ? null : filter_var($identifiant, FILTER_VALIDATE_INT);
        if ($id === false || ($id !== null && $model->trouver($id) === null)) {
            $this->app->halt(404, 'Note introuvable.');
            return;
        }
        if ($erreurs === []) {
            $enregistree = $id === null
                ? $model->creer($inscription, $matiereSemestre, $note, $date, $type)
                : $model->modifier($id, $inscription, $matiereSemestre, $note, $date, $type);
            if (!$enregistree) {
                if ($id !== null && $model->trouver($id) === null) {
                    $this->app->halt(404, 'Note introuvable.');
                    return;
                }
                $erreurs[] = 'Choisissez une inscription et une matière-semestre existantes de la même année académique.';
            }
        }

        if ($erreurs !== []) {
            $this->app->response()->status(422);
            $this->afficherFormulaire($model, $valeurs, $erreurs, $id !== null);
            return;
        }

        flash('success', $id === null ? 'Note enregistrée.' : 'Note modifiée.');
        $this->app->redirect('/notes', 303);
    }

    private function afficherFormulaire(
        NoteModel $model, array $valeurs = [], array $erreurs = [], bool $modification = false
    ): void
    {
        $_SESSION['csrf_note'] ??= bin2hex(random_bytes(32));
        View::page('notes/creer', [
            'inscriptions' => $model->inscriptions(pourSaisie: !$modification),
            'matieresSemestres' => $model->matieresSemestres(),
            'csrf' => $_SESSION['csrf_note'],
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'titre' => $modification ? 'Modifier la note' : 'Ajouter une note',
        ], $modification ? 'Modifier la note' : 'Ajouter une note');
    }

    private function filtreId(mixed $value): int|null|false
    {
        if ($value === null || $value === '') {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? false : $id;
    }
}
