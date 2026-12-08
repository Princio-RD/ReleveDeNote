<?php
/**
 * Profil personnel.
 *
 * @var string $login
 */
?>
<h1>Mon profil</h1>

<p class="lead">
	Modifiez vos coordonnées et votre identifiant de connexion. Pour changer de mot de passe,
	saisissez-en un nouveau : le mot de passe actuel est toujours demandé.
</p>

<section class="card">
	<form method="post" action="/profil">
		<?= csrf_field() ?>

		<div class="field">
			<label for="nom_utilisateur">Identifiant</label>
			<input id="nom_utilisateur" name="nom_utilisateur" value="<?= e(old_input('nom_utilisateur', $login)) ?>" autocomplete="username" required>
		</div>

		<div class="grid">
			<div class="field">
				<label for="nom_affiche">Nom affiché</label>
				<input id="nom_affiche" name="nom_affiche" value="<?= e(old_input('nom_affiche', $nom_affiche)) ?>" maxlength="120" autocomplete="name">
			</div>
			<div class="field">
				<label for="email">Adresse e-mail</label>
				<input id="email" name="email" type="email" value="<?= e(old_input('email', $email)) ?>" maxlength="254" autocomplete="email">
			</div>
		</div>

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
