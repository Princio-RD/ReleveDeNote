<?php
/**
 * Formulaire de connexion.
 *
 * Variables attendues :
 * - $error : message d'erreur à afficher, ou null
 * - $login : identifiant déjà saisi, pour le pré-remplissage
 */
$error = $error ?? null;
$login = $login ?? '';
?>
<div class="auth">
	<h1>Connexion</h1>
	<p class="lead">Accédez à votre espace de gestion des notes.</p>

	<?php if ($error !== null): ?>
		<div class="alert alert--error" role="alert">
			<?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
		</div>
	<?php endif; ?>

	<form class="card" method="post" action="/login">
		<?= csrf_field() ?>
		<div class="field">
			<label for="nom_utilisateur">Identifiant</label>
			<input
				type="text"
				id="nom_utilisateur"
				name="nom_utilisateur"
				value="<?= htmlspecialchars((string) $login, ENT_QUOTES, 'UTF-8') ?>"
				autocomplete="username"
				autocapitalize="none"
				spellcheck="false"
				required
				autofocus>
		</div>

		<div class="field">
			<label for="mot_de_passe">Mot de passe</label>
			<input
				type="password"
				id="mot_de_passe"
				name="mot_de_passe"
				autocomplete="current-password"
				required>
		</div>

		<div class="form-actions">
			<button class="btn btn--block" type="submit">Se connecter</button>
		</div>
	</form>

	<p class="auth__help">
		Votre compte est créé par l'administration. En cas d'oubli, demandez la
		réinitialisation de votre mot de passe au service de scolarité.
	</p>
</div>
