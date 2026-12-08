<?php

namespace app\controllers;

use app\config\Auth;
use app\models\InscriptionModel;
use app\models\MoyenneModel;
use app\models\NoteModel;
use app\utils\View;
use flight\Engine;
use PDO;

final class ClassementController
{
    public function __construct(private Engine $app, private string $dsn)
    {
    }

    public function index(): void
    {
        Auth::requireRole('ADMIN');
        $db = new PDO($this->dsn);
        $inscriptions = new InscriptionModel($db);
        $classes = array_column($inscriptions->classes(), 'libelle', 'id_classe');
        $periodes = [];
        foreach ($inscriptions->annees() as $annee) {
            $periodes[$annee] = ['annee' => $annee, 'semestre' => null, 'libelle' => 'Année ' . $annee];
        }
        foreach ((new NoteModel($db))->semestres() as $semestre) {
            $annee = $semestre['annee_academique'];
            $periodes['semestre-' . $semestre['id_semestre']] = [
                'annee' => $annee,
                'semestre' => (int) $semestre['id_semestre'],
                'libelle' => $semestre['libelle'] . ' · ' . $annee,
            ];
        }

        $query = $this->app->request()->query;
        $export = $query->format === 'csv';
        $classe = filter_var($query->classe, FILTER_VALIDATE_INT);
        $periode = is_string($query->periode) ? $query->periode : '';
        $selection = isset($classes[$classe], $periodes[$periode]);
        $erreur = !$selection && ($query->classe !== null || $query->periode !== null);
        $resultats = [];
        $decisions = ['Admis' => [], 'Ajournés' => []];
        if ($export && !$selection) {
            $this->app->halt(422, 'Choisissez une classe et une période valides.');
            return;
        }
        if ($selection) {
            $resultats = (new MoyenneModel($db))->classement($classe, $periodes[$periode]['annee'], $periodes[$periode]['semestre']);
            if ($export) {
                $this->exporterCsv($resultats, $classe, $classes[$classe], $periodes[$periode]['libelle']);
                return;
            }
            foreach ($resultats as $ligne) {
                if ($ligne['moyenne'] !== null) {
                    $decisions[$ligne['moyenne'] >= 10 ? 'Admis' : 'Ajournés'][] = $ligne;
                }
            }
        }
        if ($erreur) {
            $this->app->response()->status(422);
        }

        View::page('classement/index', [
            'classes' => $classes,
            'periodes' => $periodes,
            'classeChoisie' => $classe,
            'periodeChoisie' => $periode,
            'selection' => $selection,
            'erreur' => $erreur,
            'resultats' => $resultats,
            'decisions' => $decisions,
        ], 'Classement');
    }

    private function exporterCsv(array $resultats, int $classe, string $libelleClasse, string $periode): void
    {
        $flux = fopen('php://temp', 'w+b');
        fwrite($flux, "\xEF\xBB\xBF");
        fputcsv($flux, ['Rang', 'Matricule', 'Nom', 'Prénom', 'Moyenne sur 20', 'Classe', 'Période'], ';', '"', '');
        foreach ($resultats as $ligne) {
            fputcsv($flux, [
                $ligne['rang'] ?? '',
                $this->texteCsv($ligne['matricule']),
                $this->texteCsv($ligne['nom']),
                $this->texteCsv($ligne['prenom']),
                $ligne['moyenne'] === null ? '' : number_format((float) $ligne['moyenne'], 2, ',', ''),
                $this->texteCsv($libelleClasse),
                $this->texteCsv($periode),
            ], ';', '"', '');
        }
        rewind($flux);
        $csv = stream_get_contents($flux);
        fclose($flux);

        $this->app->response()
            ->header('Content-Type', 'text/csv; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="classement-classe-' . $classe . '.csv"')
            ->header('Cache-Control', 'no-store')
            ->write($csv);
    }

    private function texteCsv(string $texte): string
    {
        // Empêche les valeurs saisies d’être interprétées comme des formules par le tableur.
        return preg_match('/^(?:\s*[=+@-]|[\t\r\n])/u', $texte) ? "'" . $texte : $texte;
    }
}
