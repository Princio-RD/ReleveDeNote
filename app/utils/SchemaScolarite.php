<?php

declare(strict_types=1);

namespace app\utils;

use PDO;

final class SchemaScolarite
{
	public static function actualiser(PDO $db): void
	{
		$colonnes = $db->query('PRAGMA table_info(note)')->fetchAll(PDO::FETCH_COLUMN, 1);
		$colonnesInscription = $db->query('PRAGMA table_info(inscription)')->fetchAll(PDO::FETCH_COLUMN, 1);
		if ($colonnes === []) {
			return;
		}
		$colonnesUtilisateur = $db->query('PRAGMA table_info(utilisateur)')->fetchAll(PDO::FETCH_COLUMN, 1);
		$colonnesVerification = [
			'email_verified_at',
			'pending_email',
			'email_verification_token_hash',
			'email_verification_expires_at',
			'email_verification_last_sent_at',
		];
		$verificationAJour = count(array_intersect($colonnesVerification, $colonnesUtilisateur)) === count($colonnesVerification);
		if (in_array('deleted_at', $colonnes, true) && in_array('coefficient_saisi', $colonnes, true)
			&& in_array('statut', $colonnesInscription, true) && $verificationAJour) {
		$colonnesUtilisateur = $db->query('PRAGMA table_info(utilisateur)')->fetchAll(PDO::FETCH_COLUMN, 1);
		$ancienProfil = $db->query("SELECT 1 FROM sqlite_schema WHERE type = 'table' AND name = 'profil_utilisateur'")->fetchColumn();
		if ($colonnes === [] || (in_array('deleted_at', $colonnes, true) && in_array('coefficient_saisi', $colonnes, true)
			&& in_array('statut', $colonnesInscription, true) && in_array('email', $colonnesUtilisateur, true)
			&& in_array('nom_affiche', $colonnesUtilisateur, true) && $ancienProfil === false)) {
			return;
		}

		$db->exec('PRAGMA busy_timeout = 3000');
		$db->exec('BEGIN IMMEDIATE');
		try {
			$colonnes = $db->query('PRAGMA table_info(note)')->fetchAll(PDO::FETCH_COLUMN, 1);
			if (!in_array('deleted_at', $colonnes, true)) {
				$db->exec('ALTER TABLE note ADD COLUMN deleted_at TEXT');
			}
			if (!in_array('coefficient_saisi', $colonnes, true)) {
				$db->exec('ALTER TABLE note ADD COLUMN coefficient_saisi REAL CHECK (coefficient_saisi > 0)');
				$db->exec('UPDATE note SET coefficient_saisi = (
					SELECT coefficient FROM matiere_semestre WHERE id_matiere_semestre = note.id_matiere_semestre
				)');
			}
			$colonnesInscription = $db->query('PRAGMA table_info(inscription)')->fetchAll(PDO::FETCH_COLUMN, 1);
			if (!in_array('statut', $colonnesInscription, true)) {
				$db->exec("ALTER TABLE inscription ADD COLUMN statut TEXT NOT NULL DEFAULT 'validee'
					CHECK (statut IN ('brouillon', 'validee', 'cloturee', 'annulee'))");
			}
			$colonnesUtilisateur = $db->query('PRAGMA table_info(utilisateur)')->fetchAll(PDO::FETCH_COLUMN, 1);
			$ajoutsUtilisateur = [
				'email_verified_at' => 'TEXT',
				'pending_email' => 'TEXT',
				'email_verification_token_hash' => 'TEXT',
				'email_verification_expires_at' => 'INTEGER',
				'email_verification_last_sent_at' => 'INTEGER',
			];
			foreach ($ajoutsUtilisateur as $nom => $definition) {
				if (!in_array($nom, $colonnesUtilisateur, true)) {
					$db->exec('ALTER TABLE utilisateur ADD COLUMN ' . $nom . ' ' . $definition);
				}
			}

			if (!in_array('email', $colonnesUtilisateur, true)) {
				$db->exec("ALTER TABLE utilisateur ADD COLUMN email TEXT NOT NULL DEFAULT ''");
			}
			if (!in_array('nom_affiche', $colonnesUtilisateur, true)) {
				$db->exec("ALTER TABLE utilisateur ADD COLUMN nom_affiche TEXT NOT NULL DEFAULT ''");
			}
			if ($db->query("SELECT 1 FROM sqlite_schema WHERE type = 'table' AND name = 'profil_utilisateur'")->fetchColumn() !== false) {
				$db->exec("UPDATE utilisateur AS u
					SET email = COALESCE(NULLIF(u.email, ''), p.email),
					    nom_affiche = COALESCE(NULLIF(u.nom_affiche, ''), p.nom_affiche)
					FROM profil_utilisateur p WHERE p.id_utilisateur = u.id_utilisateur");
				$db->exec('DROP TABLE profil_utilisateur');
			}
			$db->exec('COMMIT');
		} catch (\Throwable $exception) {
			$db->exec('ROLLBACK');
			throw $exception;
		}
	}
}
