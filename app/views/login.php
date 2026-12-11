<?php
$error = $error ?? null;
$login = $login ?? '';
?>
<div class="auth">
	<div class="auth__identity">
		<div class="brand__mark brand__mark--large" aria-hidden="true">
			<svg viewBox="0 0 24 24" focusable="false"><path d="m2 9 10-5 10 5-10 5z"/><path d="M6 11v5c3.5 2.5 8.5 2.5 12 0v-5m4-2v7"/></svg>
		</div>
		<h1>Scolaris</h1>
		<p>IT-University · Portail de scolarité</p>
	</div>

	<section class="card auth__card" aria-label="Formulaire de connexion">
		<div class="auth__heading">
			<h2>Connexion</h2>
			<p>Accédez à votre espace Admin, Enseignant ou Étudiant.</p>
		</div>

		<?php if ($error !== null): ?>
			<div class="alert alert--error" role="alert">
				<?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
			</div>
		<?php endif; ?>

		<form method="post" action="/login">
			<?= csrf_field() ?>
			<div class="field">
				<label for="nom_utilisateur">Adresse e-mail / identifiant</label>
				<label for="nom_utilisateur">Adresse e-mail ou identifiant</label>
				<input type="text" id="nom_utilisateur" name="nom_utilisateur"
					value="<?= htmlspecialchars((string) $login, ENT_QUOTES, 'UTF-8') ?>"
					autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
			</div>

			<div class="field">
				<label for="mot_de_passe">Mot de passe</label>
				<input type="password" id="mot_de_passe" name="mot_de_passe"
					autocomplete="current-password" required>
			</div>

			<div class="form-actions">
				<button class="btn btn--block" type="submit">Se connecter</button>
			</div>
		</form>
		<p><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></p>
	</section>

	<p class="auth__help">
		Votre compte est créé par l’administration. En cas d’oubli, demandez sa réinitialisation au service de scolarité.
		<a href="/activer">Activer un compte étudiant</a>
	</p>
</div>
