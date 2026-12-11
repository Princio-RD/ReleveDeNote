<?php
/**
 * Profil personnel.
 *
 * @var string $login
 * @var string|null $adresse_en_attente
 */
?>
<h1>Mon profil</h1>

<p class="lead">
Modifiez vos coordonnées et votre adresse e-mail d’identification. Pour changer de mot de passe,
	saisissez-en un nouveau : le mot de passe actuel est toujours demandé.
</p>

<section class="card">
	<form method="post" action="/profil">
		<?= csrf_field() ?>

		<div class="field">
			<label for="nom_utilisateur">Adresse e-mail (identifiant actuel)</label>
			<input id="nom_utilisateur" name="nom_utilisateur" type="email" value="<?= e(old_input('nom_utilisateur', $login)) ?>" maxlength="254" autocomplete="email" required>
		</div>

		<div class="field">
			<label for="nom_affiche">Nom affiché</label>
			<input id="nom_affiche" name="nom_affiche" value="<?= e(old_input('nom_affiche', $nom_affiche)) ?>" maxlength="120" autocomplete="name">
		</div>
		<?php if ($adresse_en_attente !== null): ?>
			<p role="status">Nouvelle adresse en attente de confirmation : <?= e($adresse_en_attente) ?>. L’adresse actuelle reste active.</p>
		<?php endif; ?>
		<p class="muted">Un changement d’adresse est appliqué après confirmation. Pour demander ou renvoyer un lien, utilisez la page <a href="/verification">Vérification de l’adresse e-mail</a>.</p>

		<div class="field">
			<label for="mot_de_passe_actuel">Mot de passe actuel</label>
			<input id="mot_de_passe_actuel" type="password" name="mot_de_passe_actuel" autocomplete="current-password" required>
		</div>

		<div class="grid">
			<div class="field">
				<label for="nouveau_mot_de_passe">Nouveau mot de passe (facultatif)</label>
				<input id="nouveau_mot_de_passe" type="password" name="nouveau_mot_de_passe" autocomplete="new-password" minlength="8">
			</div>
			<div class="field">
				<label for="confirmation">Confirmation du nouveau mot de passe</label>
				<input id="confirmation" type="password" name="confirmation" autocomplete="new-password" minlength="8">
			</div>
		</div>

		<div class="form-actions">
			<button class="btn" type="submit">Enregistrer</button>
		</div>
	</form>
</section>
