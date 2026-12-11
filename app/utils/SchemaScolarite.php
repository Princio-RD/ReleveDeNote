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

			$db->exec('COMMIT');
		} catch (\Throwable $exception) {
			$db->exec('ROLLBACK');
			throw $exception;
		}
	}
}
