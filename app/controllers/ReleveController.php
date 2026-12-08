<?php

namespace app\controllers;

use app\config\Auth;
use app\models\EtudiantModel;
use app\models\InscriptionModel;
use app\models\MoyenneModel;
use app\models\NoteModel;
use app\utils\View;
use flight\Engine;
use PDO;

final class ReleveController
{
    public function __construct(private Engine $app, private string $dsn)
    {
    }

    public function index(): void
    {
        Auth::requireRole('ADMIN');
        $this->app->redirect('/inscriptions');
    }

    public function semestre(string $identifiant): void
    {
        Auth::requireRole('ADMIN');
        $id = filter_var($identifiant, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $db = new PDO($this->dsn);
        $inscription = $id === false ? null : (new InscriptionModel($db))->trouver($id);
        if ($inscription === null || !in_array($inscription['statut'], ['validee', 'cloturee'], true)) {
            $this->app->notFound();
            return;
        }

        $this->afficherSemestre($db, $id, $inscription);
    }

    public function personnel(): void
    {
        Auth::requireRole('ETUDIANT');
        $idEtudiant = Auth::idEtudiant();
        if ($idEtudiant === null || $idEtudiant < 1) {
            Auth::forbidden();
            return;
        }

        $inscriptions = array_column((new EtudiantModel())->inscriptions($idEtudiant, true), null, 'anne_academique');
        if ($inscriptions === []) {
            View::page('releves/sans-inscription', [], 'Mon relevé');
            return;
        }

        $annee = $this->app->request()->query->annee ?? array_key_first($inscriptions);
        if (!is_string($annee) || !isset($inscriptions[$annee])) {
            $this->app->notFound();
            return;
        }

        $id = (int) $inscriptions[$annee]['id_inscription'];
        $db = new PDO($this->dsn);
        $inscription = (new InscriptionModel($db))->trouver($id);
        if ($inscription === null || (int) $inscription['id_etudiant'] !== $idEtudiant) {
            $this->app->notFound();
            return;
        }

        $this->afficherSemestre($db, $id, $inscription, array_keys($inscriptions));
    }

    private function afficherSemestre(PDO $db, int $id, array $inscription, array $anneesPersonnelles = []): void
    {
        $moyennes = new MoyenneModel($db);
        $semestres = array_column($moyennes->parSemestre($id), null, 'id_semestre');
        $choix = $this->app->request()->query->semestre;
        $idSemestre = $choix === null ? array_key_first($semestres) : filter_var($choix, FILTER_VALIDATE_INT);
        if ($choix !== null && ($idSemestre === false || !isset($semestres[$idSemestre]))) {
            $this->app->notFound();
            return;
        }

        $matieres = [];
        if ($idSemestre !== null) {
            foreach ($moyennes->parMatiere($id) as $matiere) {
                if ((int) $matiere['id_semestre'] === $idSemestre) {
                    $matieres[$matiere['id_matiere_semestre']] = $matiere + ['notes' => []];
                }
            }
            foreach ((new NoteModel($db))->parInscriptionEtSemestre($id, $idSemestre) as $note) {
                $matieres[$note['id_matiere_semestre']]['notes'][] = $note;
            }
        }

        $moyenneSemestre = $idSemestre === null ? null : $semestres[$idSemestre]['moyenne'];
        $decision = $moyenneSemestre === null ? 'En attente' : ($moyenneSemestre >= 10 ? 'Admis' : 'Ajourné');

        View::page('releves/semestre', [
            'inscription' => $inscription,
            'semestres' => $semestres,
            'idSemestre' => $idSemestre,
            'matieres' => $matieres,
            'decision' => $decision,
            'idInscription' => $id,
            'anneesPersonnelles' => $anneesPersonnelles,
        ], $anneesPersonnelles === [] ? 'Relevé semestriel' : 'Mon relevé');
    }

    public function annuel(string $identifiant): void
    {
        Auth::requireRole('ADMIN');
        $id = filter_var($identifiant, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $db = new PDO($this->dsn);
        $inscription = $id === false ? null : (new InscriptionModel($db))->trouver($id);
        if ($inscription === null || !in_array($inscription['statut'], ['validee', 'cloturee'], true)) {
            $this->app->notFound();
            return;
        }

        $moyennes = new MoyenneModel($db);
        View::page('releves/annuel', [
            'idInscription' => $id,
            'inscription' => $inscription,
            'semestres' => $moyennes->parSemestre($id),
            'moyenneAnnuelle' => $moyennes->annuelle($id),
        ], 'Relevé annuel');
    }
}
