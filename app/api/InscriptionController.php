<?php

declare(strict_types=1);

namespace app\api;

use app\config\Auth;
use app\models\InscriptionModel;
use app\models\JournalModel;
use Flight;
use PDOException;

abstract class InscriptionController
{
    public function lire(string $id): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }

        $inscription = InscriptionModel::trouver((int) $id);

        if ($inscription === null) {
            $this->erreur('Inscription introuvable', 404);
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
            $this->erreur($erreur, 400);
            return;
        }

        if ($id === null) {
            $this->erreur('Cet étudiant est déjà inscrit pour cette année académique.', 400);
            return;
        }

        $inscription = InscriptionModel::trouver($id);
        if ($inscription === null) {
            $this->erreur('Inscription créée, mais impossible de la relire.', 500);
            return;
        }

        Flight::response()->header('Location', $this->chemin() . '/' . $id);
        Flight::json($this->presenter($inscription), 201);
    }

    public function modifier(string $id): void
    {
        if (!$this->autoriserEcriture()) {
            return;
        }

        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($identifiant === false || InscriptionModel::trouver($identifiant) === null) {
            $this->erreur('Inscription introuvable', 404);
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
            $this->erreur($erreur, 400);
            return;
        }

        $inscription = InscriptionModel::trouver($identifiant);
        if ($inscription === null) {
            $this->erreur('Inscription introuvable', 404);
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
            $this->erreur('Inscription introuvable', 404);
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
            $this->erreur('Cette inscription possède des notes et ne peut pas être supprimée.', 409);
            return;
        }

        if (!$supprimee) {
            $this->erreur('Inscription introuvable', 404);
            return;
        }

        Flight::response()->status(204);
    }

    protected function autoriserAdmin(): bool
    {
        if (Auth::role() !== 'ADMIN' || Auth::id() === null) {
            $this->erreur('Accès interdit', 403);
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
            $this->erreur('Jeton CSRF invalide', 403);
            return false;
        }

        return true;
    }

    private function lireDonneesInscription(bool $creation): ?array
    {
        try {
            $objet = json_decode(Flight::request()->getBody(), false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->erreur('Corps JSON invalide', 400);
            return null;
        }

        if (!$objet instanceof \stdClass) {
            $this->erreur('Le corps JSON doit être un objet.', 400);
            return null;
        }

        $donnees = get_object_vars($objet);
        $champsAutorises = ['id_etudiant', 'id_classe', 'annee_academique'];
        if ($creation) {
            $champsAutorises[] = 'brouillon';
        }
        if (array_diff(array_keys($donnees), $champsAutorises) !== []) {
            $this->erreur('Le corps contient des champs non autorisés.', 400);
            return null;
        }

        $erreurs = InscriptionModel::valider($donnees);
        if ($erreurs !== []) {
            $this->erreurValidation($erreurs);
            return null;
        }

        return $donnees + ['brouillon' => false];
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

    abstract protected function presenter(array $inscription): array;

    abstract protected function chemin(): string;

    abstract protected function erreur(string $message, int $statut): void;

    abstract protected function erreurValidation(array $champs): void;
}
