<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\EtudiantModel;
use app\models\MoyenneModel;
use app\models\NoteModel;
use app\utils\View;
use flight\Engine;
use PDO;

final class EspaceEtudiantController
{
    public function __construct(private Engine $app, private string $dsn)
    {
    }

    public function index(): void
    {
        $idEtudiant = $this->idEtudiant();
        $dossier = new EtudiantModel();
        $etudiant = $dossier->parId($idEtudiant);
        if ($etudiant === null) {
            (new ErrorController($this->app))->introuvable();
            return;
        }

        $model = $this->model();
        $inscriptions = $dossier->inscriptions($idEtudiant, true);
        $derniereInscription = $inscriptions[0] ?? null;
        View::page('espace-etudiant/index', [
            'etudiant' => $etudiant,
            'inscriptions' => $inscriptions,
            'derniereAnnee' => $derniereInscription['anne_academique'] ?? null,
            'derniereMoyenne' => $derniereInscription === null ? null
                : (new MoyenneModel(new PDO($this->dsn)))->annuelle((int) $derniereInscription['id_inscription']),
            'dernieresNotes' => $model->notesEtudiant($idEtudiant, null, null, 5, 0),
            'nombreNotes' => $model->compterNotesEtudiant($idEtudiant),
        ], 'Mon espace');
    }

    public function notes(): void
    {
        $idEtudiant = $this->idEtudiant();
        $model = $this->model();
        $query = $this->app->request()->query;
        $semestres = $model->semestresEtudiant($idEtudiant);
        $idSemestre = $this->filtreId($query->semestre);

        if ($idSemestre === false || ($idSemestre !== null && !$this->contientId($semestres, 'id_semestre', $idSemestre))) {
            flash('error', 'Le semestre sélectionné ne correspond pas à vos notes.');
            $this->app->redirect('/mon-espace/notes', 303);
            return;
        }

        $matieres = $model->matieresEtudiant($idEtudiant, $idSemestre);
        $idMatiere = $this->filtreId($query->matiere);
        if ($idMatiere === false || ($idMatiere !== null && !$this->contientId($matieres, 'id_matiere', $idMatiere))) {
            flash('error', 'La matière sélectionnée ne correspond pas à vos notes pour ce semestre.');
            $this->app->redirect('/mon-espace/notes' . ($idSemestre === null ? '' : '?semestre=' . $idSemestre), 303);
            return;
        }

        $parPage = 25;
        $total = $model->compterNotesEtudiant($idEtudiant, $idSemestre, $idMatiere);
        $pages = max(1, (int) ceil($total / $parPage));
        $pageDemandee = filter_var($query->page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $page = min($pageDemandee === false ? 1 : $pageDemandee, $pages);

        View::page('espace-etudiant/notes', [
            'notes' => $model->notesEtudiant($idEtudiant, $idSemestre, $idMatiere, $parPage, ($page - 1) * $parPage),
            'semestres' => $semestres,
            'matieres' => $matieres,
            'semestreSelectionne' => $idSemestre,
            'matiereSelectionnee' => $idMatiere,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ], 'Mes notes');
    }

    public function rang(): void
    {
        $idEtudiant = $this->idEtudiant();
        $inscriptions = array_column((new EtudiantModel())->inscriptions($idEtudiant, true), null, 'anne_academique');
        $query = $this->app->request()->query;
        $annee = $query->annee ?? array_key_first($inscriptions);
        $semestre = $this->filtreId($query->semestre);
        $semestres = [];
        $resultat = null;
        $classe = null;

        if ($inscriptions !== []) {
            if (!is_string($annee) || !isset($inscriptions[$annee]) || $semestre === false) {
                $this->app->notFound();
                return;
            }
            $inscription = $inscriptions[$annee];
            $classe = $inscription['classe'];
            $model = new MoyenneModel(new PDO($this->dsn));
            $semestres = $model->parSemestre((int) $inscription['id_inscription']);
            if ($semestre !== null && !$this->contientId($semestres, 'id_semestre', $semestre)) {
                $this->app->notFound();
                return;
            }
            $resultat = $model->rangPersonnel($idEtudiant, (int) $inscription['id_classe'], $annee, $semestre);
        }

        View::page('espace-etudiant/rang', [
            'annees' => array_keys($inscriptions), 'annee' => $annee, 'semestres' => $semestres,
            'semestreChoisi' => $semestre, 'classe' => $classe, 'resultat' => $resultat,
        ], 'Mon rang');
    }

    private function idEtudiant(): int
    {
        Auth::requireRole('ETUDIANT');
        $idEtudiant = Auth::idEtudiant();
        if ($idEtudiant === null || $idEtudiant < 1) {
            Auth::forbidden();
        }

        return $idEtudiant;
    }

    private function model(): NoteModel
    {
        $db = new PDO($this->dsn, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

        return new NoteModel($db);
    }

    private function filtreId(mixed $value): int|null|false
    {
        if ($value === null || $value === '') {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? false : $id;
    }

    private function contientId(array $rows, string $key, int $id): bool
    {
        foreach ($rows as $row) {
            if ((int) $row[$key] === $id) {
                return true;
            }
        }

        return false;
    }
}
