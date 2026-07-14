<div class="documentation-content" style="max-width: 960px; margin: 0 auto; line-height: 1.8;">

    @php
        $docImg = fn (string $file) => !empty($isPdfExport)
            ? public_path('assets/images/documentation/' . $file)
            : asset('assets/images/documentation/' . $file);
    @endphp

    <div class="doc-legend">
        <div class="doc-legend-demo">
            <span class="doc-legend-badge">1</span>
            <span class="doc-legend-arrow"></span>
            <span class="doc-legend-box">Bouton</span>
        </div>
        <div class="doc-legend-text">
            <strong>Comment lire ce guide :</strong> sur chaque image, un <strong>rond orange numéroté</strong> et
            une <strong>flèche rouge</strong> montrent exactement où toucher, et dans quel ordre (1, puis 2, puis 3...).
            Le <strong>cadre rouge</strong> entoure le bouton ou le champ concerné. Vous n'avez pas besoin de tout
            lire : regardez simplement les images et suivez les numéros.
        </div>
    </div>

    <div class="doc-toc">
        <p class="doc-toc-title">Aller directement à...</p>
        <div class="doc-module-nav">
            <a href="#doc-1"><i class="bx bx-log-in-circle"></i><span>Connexion</span></a>
            <a href="#doc-2"><i class="bx bx-home-circle"></i><span>Tableau de bord</span></a>
            <a href="#doc-3"><i class="bx bx-user-plus"></i><span>Ajouter un client</span></a>
            <a href="#doc-4"><i class="bx bx-user"></i><span>Liste des clients</span></a>
            <a href="#doc-5"><i class="bx bx-wallet"></i><span>Paiement d'un client</span></a>
            <a href="#doc-6"><i class="bx bx-photo-album"></i><span>Albums</span></a>
            <a href="#doc-7"><i class="bx bx-user-check"></i><span>Affectations</span></a>
            <a href="#doc-8"><i class="bx bx-calendar"></i><span>Rendez-vous</span></a>
            <a href="#doc-9"><i class="bx bx-wallet"></i><span>Paiements</span></a>
            <a href="#doc-10"><i class="bx bx-cog"></i><span>Utilisateurs</span></a>
            <a href="#doc-11"><i class="bx bx-badge-check"></i><span>Abonnement</span></a>
            <a href="#doc-12"><i class="bx bx-list-ul"></i><span>Tout en un tableau</span></a>
        </div>
    </div>

    <h4 id="doc-1" class="doc-h"><i class="bx bx-log-in-circle"></i> 1. Se connecter</h4>
    <div class="doc-steps">
        <div class="doc-step"><span class="doc-step-num n1">1</span> Écrivez votre <strong>numéro de téléphone</strong></div>
        <div class="doc-step"><span class="doc-step-num n2">2</span> Écrivez votre <strong>mot de passe</strong></div>
        <div class="doc-step"><span class="doc-step-num n3">3</span> Touchez le bouton bleu <strong>Se connecter</strong></div>
    </div>
    <figure class="doc-shot">
        <img src="{{ $docImg('doc-connexion.jpg') }}" alt="Page de connexion ATELIKO avec les champs téléphone, mot de passe et le bouton Se connecter numérotés">
    </figure>

    <h4 id="doc-2" class="doc-h"><i class="bx bx-home-circle"></i> 2. Le tableau de bord et le menu</h4>
    <p class="doc-p">C'est la première page après la connexion. Sur le côté gauche, le <strong>menu</strong> donne accès
    à tout : clients, albums, affectations, rendez-vous, paiements... Chaque icône a toujours le même sens partout
    dans l'application.</p>
    <div class="doc-steps">
        <div class="doc-step"><span class="doc-step-num n1">1</span> Le menu de gauche : touchez une icône pour ouvrir cette partie</div>
    </div>
    <figure class="doc-shot">
        <img src="{{ $docImg('doc-dashboard.jpg') }}" alt="Tableau de bord ATELIKO avec le menu de gauche entouré">
    </figure>

    <h4 id="doc-3" class="doc-h"><i class="bx bx-user-plus"></i> 3. Ajouter un nouveau client</h4>
    <p class="doc-p">Menu : <strong>Ajouter un client</strong>. Remplissez le nom, le prénom et le sexe du client.</p>
    <div class="doc-steps">
        <div class="doc-step"><span class="doc-step-num n1">1</span> Touchez <strong>Étape suivante</strong> pour continuer vers la photo et les mesures</div>
    </div>
    <figure class="doc-shot">
        <img src="{{ $docImg('doc-ajout-client.jpg') }}" alt="Formulaire d'ajout de client avec le bouton Étape suivante entouré">
    </figure>

    <h4 id="doc-4" class="doc-h"><i class="bx bx-user"></i> 4. Retrouver un client</h4>
    <p class="doc-p">Menu : <strong>Liste des clients</strong>. Tous vos clients sont ici, avec une recherche en haut.</p>
    <div class="doc-steps">
        <div class="doc-step"><span class="doc-step-num n1">1</span> Touchez ici pour ajouter un client</div>
        <div class="doc-step"><span class="doc-step-num n2">2</span> Touchez l'œil bleu pour voir la fiche complète (crayon jaune = modifier, poubelle rouge = supprimer)</div>
    </div>
    <figure class="doc-shot">
        <img src="{{ $docImg('doc-liste-clients.jpg') }}" alt="Liste des clients avec le bouton Ajouter un client et les icônes d'action entourés">
    </figure>

    <h4 id="doc-5" class="doc-h"><i class="bx bx-wallet"></i> 5. La fiche d'un client</h4>
    <p class="doc-p">Touchez un client dans la liste pour ouvrir sa fiche : ses mesures, ses affectations, ses paiements.</p>
    <div class="doc-steps">
        <div class="doc-step"><span class="doc-step-num n1">1</span> Touchez ici pour <strong>enregistrer un paiement</strong></div>
        <div class="doc-step"><span class="doc-step-num n2">2</span> Touchez ici pour <strong>ajouter une mesure</strong></div>
    </div>
    <figure class="doc-shot">
        <img src="{{ $docImg('doc-fiche-client.jpg') }}" alt="Fiche client avec les boutons Enregistrer un paiement et Ajouter une mesure entourés">
    </figure>

    <h4 id="doc-6" class="doc-h"><i class="bx bx-photo-album"></i> 6. Albums (modèles et photos)</h4>
    <p class="doc-p">Menu : <strong>Albums</strong>. Gardez ici les photos des habits déjà cousus, pour montrer votre travail
    et donner des idées aux clients.</p>
    <div class="doc-steps">
        <div class="doc-step"><span class="doc-step-num n1">1</span> Touchez la case <strong>Photos</strong> (ou glissez une photo dessus) pour l'ajouter</div>
    </div>
    <figure class="doc-shot">
        <img src="{{ $docImg('doc-albums.jpg') }}" alt="Page Albums avec la case d'ajout de photos entourée">
    </figure>

    <h4 id="doc-7" class="doc-h"><i class="bx bx-user-check"></i> 7. Donner le travail à un tailleur (Affectations)</h4>
    <p class="doc-p">Menu : <strong>Affectations</strong>. C'est ici que vous confiez un habit à coudre à un tailleur.</p>
    <div class="doc-steps">
        <div class="doc-step"><span class="doc-step-num n1">1</span> Touchez <strong>Nouvelle affectation</strong></div>
    </div>
    <figure class="doc-shot">
        <img src="{{ $docImg('doc-affectations.jpg') }}" alt="Page Affectations avec le bouton Nouvelle affectation entouré">
    </figure>
    <div class="doc-steps">
        <div class="doc-step"><span class="doc-step-num n1">1</span> Touchez le nom d'un client : ses modèles sont automatiquement cochés</div>
    </div>
    <figure class="doc-shot">
        <img src="{{ $docImg('doc-nouvelle-affectation.jpg') }}" alt="Formulaire de nouvelle affectation avec une carte client entourée">
    </figure>

    <h4 id="doc-8" class="doc-h"><i class="bx bx-calendar"></i> 8. Rendez-vous</h4>
    <p class="doc-p">Menu : <strong>Rendez-vous</strong>. Prévoyez la date où le client viendra récupérer son habit.</p>
    <div class="doc-steps">
        <div class="doc-step"><span class="doc-step-num n1">1</span> Touchez <strong>Nouveau RDV</strong> pour en créer un</div>
    </div>
    <figure class="doc-shot">
        <img src="{{ $docImg('doc-rendezvous.jpg') }}" alt="Page Rendez-vous avec le bouton Nouveau RDV entouré">
    </figure>

    <h4 id="doc-9" class="doc-h"><i class="bx bx-wallet"></i> 9. Paiements</h4>
    <p class="doc-p">Menu : <strong>Paiements</strong>. Suivez qui a payé, qui doit encore payer, et payez vos tailleurs.</p>
    <div class="doc-steps">
        <div class="doc-step"><span class="doc-step-num n1">1</span> Touchez ici pour <strong>enregistrer un paiement</strong></div>
        <div class="doc-step"><span class="doc-step-num n2">2</span> Touchez ici pour voir seulement les clients qui doivent encore payer</div>
    </div>
    <figure class="doc-shot">
        <img src="{{ $docImg('doc-paiements.jpg') }}" alt="Page Paiements avec le bouton Paiement et le filtre À régler entourés">
    </figure>

    <h4 id="doc-10" class="doc-h"><i class="bx bx-cog"></i> 10. Utilisateurs et permissions</h4>
    <p class="doc-p">Menu : <strong>Paramètres</strong>. Créez un compte pour chaque personne qui travaille avec vous, et
    choisissez ce qu'elle a le droit de faire.</p>
    <div class="doc-steps">
        <div class="doc-step"><span class="doc-step-num n1">1</span> Touchez <strong>Utilisateurs</strong></div>
        <div class="doc-step"><span class="doc-step-num n2">2</span> Touchez ici pour ajouter une personne</div>
    </div>
    <figure class="doc-shot">
        <img src="{{ $docImg('doc-utilisateurs.jpg') }}" alt="Page Paramètres, onglet Utilisateurs, avec l'onglet et le bouton Ajouter entourés">
    </figure>
    <div class="doc-steps">
        <div class="doc-step"><span class="doc-step-num n1">1</span> Touchez <strong>Assigner Permission</strong> pour choisir ce qu'une personne peut voir ou modifier</div>
    </div>
    <figure class="doc-shot">
        <img src="{{ $docImg('doc-permissions.jpg') }}" alt="Onglet Assigner Permission entouré">
    </figure>

    <h4 id="doc-11" class="doc-h"><i class="bx bx-badge-check"></i> 11. Abonnement de l'atelier</h4>
    <p class="doc-p">Menu : <strong>Abonnement</strong>. Sans un abonnement actif, l'accès à l'application est bloqué.
    Remplissez le formulaire et joignez une photo de votre preuve de paiement (Orange Money, Wave...).</p>
    <div class="doc-steps">
        <div class="doc-step"><span class="doc-step-num n1">1</span> Touchez <strong>Soumettre le paiement</strong> une fois le formulaire rempli</div>
    </div>
    <figure class="doc-shot">
        <img src="{{ $docImg('doc-abonnement.jpg') }}" alt="Page Abonnement avec le bouton Soumettre le paiement entouré">
    </figure>

    <h4 id="doc-12" class="doc-h"><i class="bx bx-list-ul"></i> 12. Tout en un tableau : « je veux... »</h4>
    <p class="doc-p">Pour retrouver vite une action, sans relire tout le guide.</p>
    <table class="doc-catalogue">
        <thead>
            <tr><th></th><th>Je veux...</th><th>Menu à toucher</th></tr>
        </thead>
        <tbody>
            <tr><td><i class="bx bx-user-plus"></i></td><td>Ajouter un nouveau client</td><td>Ajouter un client</td></tr>
            <tr><td><i class="bx bx-user"></i></td><td>Voir ou modifier un client</td><td>Liste des clients</td></tr>
            <tr><td><i class="bx bx-wallet"></i></td><td>Enregistrer un paiement reçu d'un client</td><td>Fiche du client -> Enregistrer un paiement</td></tr>
            <tr><td><i class="bx bx-photo-album"></i></td><td>Ajouter une photo de modèle</td><td>Albums</td></tr>
            <tr><td><i class="bx bx-user-check"></i></td><td>Donner un habit à coudre à un tailleur</td><td>Affectations -> Nouvelle affectation</td></tr>
            <tr><td><i class="bx bx-calendar"></i></td><td>Planifier un rendez-vous</td><td>Rendez-vous -> Nouveau RDV</td></tr>
            <tr><td><i class="bx bx-wallet"></i></td><td>Payer un tailleur</td><td>Paiements -> onglet Tailleurs</td></tr>
            <tr><td><i class="bx bx-cog"></i></td><td>Créer un compte pour un employé</td><td>Paramètres -> Utilisateurs</td></tr>
            <tr><td><i class="bx bx-cog"></i></td><td>Choisir ce qu'un employé a le droit de faire</td><td>Paramètres -> Assigner Permission</td></tr>
            <tr><td><i class="bx bx-badge-check"></i></td><td>Renouveler l'abonnement de l'atelier</td><td>Abonnement</td></tr>
            <tr><td><i class="bx bx-user"></i></td><td>Changer mes informations ou ma photo</td><td>Mon Profil (en haut à droite)</td></tr>
        </tbody>
    </table>

</div>
