<?php

namespace app\controllers;

use app\models\NoteModel;
use app\models\InscriptionModel;
use flight\Engine;
use PDO;

final class NoteController
{
    public function __construct(private Engine $app, private string $dsn)
    {
    }

    private function autoriserAdmin(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (($_SESSION['user']['role'] ?? null) !== 'ADMIN') {
            $this->app->halt(403, 'Accès réservé à l’administration.');
            return false;
        }
        return true;
    }

    public function index(): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }
        $model = new NoteModel(new PDO($this->dsn));
        $this->app->render('notes/index', ['notes' => $model->lister()]);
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

    public function formulaireEnseignant(): void
    {
        $compte = $this->compteEnseignant();
        if ($compte !== null) {
            $this->afficherFormulaire(new NoteModel(new PDO($this->dsn)), compte: $compte);
        }
    }

    public function creerEnseignant(): void
    {
        $compte = $this->compteEnseignant();
        if ($compte !== null) {
            $this->enregistrer(null, $compte);
        }
    }

    private function compteEnseignant(): ?int
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $compte = filter_var($_SESSION['user']['id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if (($_SESSION['user']['role'] ?? null) !== 'ENSEIGNANT' || $compte === false) {
            $this->app->halt(403, 'Accès réservé aux enseignants.');
            return null;
        }
        return $compte;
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
        $note = $id === false ? null : $model->trouver($id);
        if ($note === null) {
            $this->app->halt(404, 'Note introuvable.');
            return;
        }

        $_SESSION['csrf_note'] ??= bin2hex(random_bytes(32));
        $this->app->render('notes/supprimer', [
            'note' => $note,
            'csrf' => $_SESSION['csrf_note'],
        ]);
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
        if ($id === false || !$model->supprimer($id)) {
            $this->app->halt(404, 'Note introuvable.');
            return;
        }

        $this->app->redirect('/notes', 303);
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
        $this->app->render('notes/lot', [
            'classes' => $classes, 'matieres' => $matieres, 'classeChoisie' => $classe,
            'matiereChoisie' => $matiere, 'selectionValide' => $selectionValide,
            'inscriptions' => $inscriptions, 'valeurs' => $valeurs, 'date' => $date,
            'type' => $type, 'erreurs' => $erreurs, 'csrf' => $_SESSION['csrf_note'],
        ]);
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
        $note = filter_var(str_replace(',', '.', $valeur), FILTER_VALIDATE_FLOAT);
        return $note !== false && is_finite($note) && $note >= 0 && $note <= 20 ? $note : false;
    }

    private function validerEvaluation(string $date, string $type): array
    {
        $erreurs = [];
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parties)
            || !checkdate((int) $parties[2], (int) $parties[3], (int) $parties[1])) {
            $erreurs[] = 'Saisissez une date d’évaluation valide.';
        }
        if ($type === '') {
            $erreurs[] = 'Saisissez un type d’évaluation.';
        }
        return $erreurs;
    }

    private function enregistrer(?string $identifiant, ?int $compte = null): void
    {
        if ($compte === null && !$this->autoriserAdmin()) {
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
        if ($inscription === false || $matiereSemestre === false) {
            $erreurs[] = 'Sélectionnez une inscription et une matière-semestre.';
        }
        if ($note === false) {
            $erreurs[] = 'La note doit être comprise entre 0 et 20.';
        }
        $erreurs = array_merge($erreurs, $this->validerEvaluation($date, $type));

        $db = new PDO($this->dsn);
        $db->exec('PRAGMA foreign_keys = ON');
        $model = new NoteModel($db);
        if ($compte !== null && $matiereSemestre !== false
            && !in_array($matiereSemestre, array_map('intval', array_column(
                $model->matieresSemestres($compte), 'id_matiere_semestre'
            )), true)) {
            $this->app->halt(403, 'Cette matière-semestre ne vous est pas attribuée.');
            return;
        }
        $id = $identifiant === null ? null : filter_var($identifiant, FILTER_VALIDATE_INT);
        if ($id === false || ($id !== null && $model->trouver($id) === null)) {
            $this->app->halt(404, 'Note introuvable.');
            return;
        }
        if ($erreurs === []) {
            $enregistree = $id === null
                ? $model->creer($inscription, $matiereSemestre, $note, $date, $type, $compte)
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
            $this->afficherFormulaire($model, $valeurs, $erreurs, $id !== null, $compte);
            return;
        }

        if ($compte !== null) {
            $_SESSION['note_enseignant_ajoutee'] = $compte;
        }
        $this->app->redirect($compte === null ? '/notes' : '/enseignant/notes/ajouter', 303);
    }

    private function afficherFormulaire(
        NoteModel $model, array $valeurs = [], array $erreurs = [], bool $modification = false, ?int $compte = null
    ): void
    {
        $_SESSION['csrf_note'] ??= bin2hex(random_bytes(32));
        $matieres = $model->matieresSemestres($compte);
        $inscriptions = $model->inscriptions();
        $succes = $compte !== null && ($_SESSION['note_enseignant_ajoutee'] ?? null) === $compte;
        if ($compte !== null) {
            $annees = array_column($matieres, 'annee');
            $inscriptions = array_filter($inscriptions, static fn (array $i): bool => in_array($i['annee'], $annees, true));
            unset($_SESSION['note_enseignant_ajoutee']);
        }
        $this->app->render('notes/creer', [
            'inscriptions' => $inscriptions,
            'matieresSemestres' => $matieres,
            'enseignant' => $compte !== null,
            'succes' => $succes,
            'csrf' => $_SESSION['csrf_note'],
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'titre' => $modification ? 'Modifier la note' : 'Ajouter une note',
        ]);
    }
}
