<?php

declare(strict_types=1);

namespace app\api\v1;

use app\config\Auth;
use app\models\InscriptionModel;
use app\models\JournalModel;
use Flight;
use PDOException;

final class InscriptionControllerV1
{
    public function lister(): void
    {
        if (Auth::role() !== 'ADMIN') {
            Flight::json(['erreur' => 'Accès interdit'], 403);
            return;
        }

        $inscriptions = InscriptionModel::lister(null, null, PHP_INT_MAX);
        Flight::json(array_map([$this, 'presenter'], $inscriptions));
    }

    public function lire(string $id): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }

        $inscription = InscriptionModel::trouver((int) $id);

        if ($inscription === null) {
            Flight::json(['erreur' => 'Inscription introuvable'], 404);
            return;
        }

        Flight::json($this->presenter($inscription));
    }

    public function creer(): void
    {
        if (!$this->autoriserEcriture()) {
            return;
        }

        $donnees = $this->lireDonneesInscription(true);
        if ($donnees === null) {
            return;
        }

        try {
            $id = InscriptionModel::creer(
                $donnees['id_etudiant'],
                $donnees['id_classe'],
                $donnees['annee_academique'],
                (int) Auth::id(),
                $donnees['brouillon']
            );
        } catch (PDOException $exception) {
            $erreur = $this->erreurContrainte($exception);
            if ($erreur === null) {
                throw $exception;
            }
            Flight::json(['erreur' => $erreur], 400);
            return;
        }

        if ($id === null) {
            Flight::json(['erreur' => 'Cet étudiant est déjà inscrit pour cette année académique.'], 400);
            return;
        }

        $inscription = InscriptionModel::trouver($id);
        if ($inscription === null) {
            Flight::json(['erreur' => 'Inscription créée, mais impossible de la relire.'], 500);
            return;
        }

        Flight::response()->header('Location', '/api/v1/inscriptions/' . $id);
        Flight::json($this->presenter($inscription), 201);
    }

    public function modifier(string $id): void
    {
        if (!$this->autoriserEcriture()) {
            return;
        }

        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($identifiant === false || InscriptionModel::trouver($identifiant) === null) {
            Flight::json(['erreur' => 'Inscription introuvable'], 404);
            return;
        }

        $donnees = $this->lireDonneesInscription(false);
        if ($donnees === null) {
            return;
        }

        try {
            InscriptionModel::modifier(
                $identifiant,
                $donnees['id_etudiant'],
                $donnees['id_classe'],
                $donnees['annee_academique']
            );
        } catch (PDOException $exception) {
            $erreur = $this->erreurContrainte($exception);
            if ($erreur === null) {
                throw $exception;
            }
            Flight::json(['erreur' => $erreur], 400);
            return;
        }

        $inscription = InscriptionModel::trouver($identifiant);
        if ($inscription === null) {
            Flight::json(['erreur' => 'Inscription introuvable'], 404);
            return;
        }

        Flight::json($this->presenter($inscription), 200);
    }

    public function supprimer(string $id): void
    {
        if (!$this->autoriserEcriture()) {
            return;
        }

        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($identifiant === false || InscriptionModel::trouver($identifiant) === null) {
            Flight::json(['erreur' => 'Inscription introuvable'], 404);
            return;
        }

        try {
            $supprimee = (new JournalModel(\db()))->supprimer(
                static fn (): bool => InscriptionModel::supprimer($identifiant),
                'inscription',
                $identifiant,
                Auth::id()
            );
        } catch (PDOException $exception) {
            if (($exception->errorInfo[2] ?? '') !== 'FOREIGN KEY constraint failed') {
                throw $exception;
            }
            Flight::json(['erreur' => 'Cette inscription possède des notes et ne peut pas être supprimée.'], 409);
            return;
        }

        if (!$supprimee) {
            Flight::json(['erreur' => 'Inscription introuvable'], 404);
            return;
        }

        Flight::response()->status(204);
    }

    private function autoriserAdmin(): bool
    {
        if (Auth::role() !== 'ADMIN' || Auth::id() === null) {
            Flight::json(['erreur' => 'Accès interdit'], 403);
            return false;
        }

        return true;
    }

    private function autoriserEcriture(): bool
    {
        if (!$this->autoriserAdmin()) {
            return false;
        }

        $jetonRecu = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!is_string($jetonRecu) || !hash_equals(csrf_token(), $jetonRecu)) {
            Flight::json(['erreur' => 'Jeton CSRF invalide'], 403);
            return false;
        }

        return true;
    }

    private function lireDonneesInscription(bool $creation): ?array
    {
        try {
            $objet = json_decode(Flight::request()->getBody(), false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            Flight::json(['erreur' => 'Corps JSON invalide'], 400);
            return null;
        }

        if (!$objet instanceof \stdClass) {
            Flight::json(['erreur' => 'Le corps JSON doit être un objet.'], 400);
            return null;
        }

        $donnees = get_object_vars($objet);
        $champsAutorises = ['id_etudiant', 'id_classe', 'annee_academique'];
        if ($creation) {
            $champsAutorises[] = 'brouillon';
        }
        if (array_diff(array_keys($donnees), $champsAutorises) !== []) {
            Flight::json(['erreur' => 'Le corps contient des champs non autorisés.'], 400);
            return null;
        }

        $etudiant = $donnees['id_etudiant'] ?? null;
        $classe = $donnees['id_classe'] ?? null;
        $annee = $donnees['annee_academique'] ?? null;
        $brouillon = $donnees['brouillon'] ?? false;
        if (!is_int($etudiant) || $etudiant < 1
            || !is_int($classe) || $classe < 1
            || !is_string($annee) || !preg_match('/^\d{4}-\d{4}$/D', $annee)
            || (int) substr($annee, 5) !== (int) substr($annee, 0, 4) + 1
            || !is_bool($brouillon)) {
            Flight::json(['erreur' => 'Les identifiants, l’année académique ou le statut de brouillon sont invalides.'], 400);
            return null;
        }

        return [
            'id_etudiant' => $etudiant,
            'id_classe' => $classe,
            'annee_academique' => $annee,
            'brouillon' => $brouillon,
        ];
    }

    private function erreurContrainte(PDOException $exception): ?string
    {
        return match ($exception->errorInfo[2] ?? '') {
            'UNIQUE constraint failed: inscription.id_etudiant, inscription.anne_academique'
                => 'Cet étudiant est déjà inscrit pour cette année académique.',
            'FOREIGN KEY constraint failed' => 'L’étudiant ou la classe sélectionnée n’existe pas.',
            default => null,
        };
    }

    private function presenter(array $inscription): array
    {
        return [
            'id' => (int) $inscription['id_inscription'],
            'classe' => $inscription['libelle'],
            'annee_academique' => $inscription['annee_academique'] ?? $inscription['anne_academique'],
            'statut' => $inscription['statut'],
        ];
    }
}
