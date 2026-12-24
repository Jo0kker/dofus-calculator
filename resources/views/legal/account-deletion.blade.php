<p>Vous pouvez supprimer votre compte depuis le site, même si vous avez déjà désinstallé l’application mobile.</p>

<h2>Procédure</h2>
<ol>
    <li>Connectez-vous avec le compte à supprimer.</li>
    <li>Ouvrez la section de suppression en bas de votre profil.</li>
    <li>Confirmez avec votre mot de passe.</li>
</ol>
<div class="not-prose">
    <a class="button" href="{{ route('account-deletion.start') }}">Continuer vers la suppression</a>
</div>

<h2>Données supprimées</h2>
<p>Le compte, le profil, les favoris associés, les données personnelles, les sessions, les jetons API et les jetons OAuth sont supprimés des systèmes actifs. Les données locales de l’application doivent être effacées en supprimant l’application ou ses données.</p>
<p><strong>Cette opération est définitive.</strong> Les copies résiduelles présentes dans les sauvegardes disparaissent lors de leur rotation.</p>
<p><a href="{{ route('support') }}">Assistance</a></p>
