<p>Besoin d’aide avec le site, l’application mobile, une connexion OAuth ou vos données ? Vous pouvez accéder à ces ressources sans installer l’application.</p>

<h2>Compte et connexion</h2>
<p>Depuis votre profil, vous pouvez changer votre mot de passe, fermer vos autres sessions ou supprimer votre compte.</p>
<div class="not-prose flex flex-wrap items-center gap-5">
    <a class="button" href="{{ route('profile.show') }}">Gérer mon compte</a>
    <a class="text-link" href="{{ route('account-deletion') }}">Supprimer mon compte</a>
</div>

<h2>Signaler un problème</h2>
<p>Précisez le modèle de l’appareil, la version du système, l’écran concerné et les étapes pour reproduire le problème. Ne publiez jamais de mot de passe, de jeton OAuth ou d’information privée.</p>
<p><a href="https://github.com/Jo0kker/dofus-calculator/issues" rel="noopener noreferrer">Ouvrir une demande d’assistance sur GitHub</a></p>

<h2>Confidentialité</h2>
<p>Pour demander l’accès à vos données, leur rectification ou leur suppression, précisez que votre demande concerne la confidentialité. Une vérification d’identité pourra être demandée avant toute communication de données.</p>
<p><a href="{{ route('policy.show') }}">Politique de confidentialité</a></p>
