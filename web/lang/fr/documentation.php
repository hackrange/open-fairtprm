
                <!-- Print-only: Cover Page -->
                <div class="print-cover">
                    <img class="cover-logo" src="<?php echo e($logoUrl); ?>" alt="Logo">
                    <div class="cover-rule"></div>
                    <h1>Documentation de la plateforme</h1>
                    <div class="cover-edition">Gouvernance, Risque &amp; Conformité &bull; Gestion des risques tiers</div>
                    <div class="cover-version">Version 3.1.0</div>
                    <div class="cover-rule-bottom"></div>
                    <div class="cover-meta">
                        <strong>Date :</strong> <?php echo date('F j, Y'); ?><br>
                        <strong>Classification :</strong> Usage interne uniquement<br>
                        <strong>Préparé par :</strong> Équipe d'administration GRC
                    </div>
                </div>

                <!-- Print-only: Introduction & Purpose -->
                <div class="print-intro">
                    <h2>Introduction</h2>

                    <h3>Objectif</h3>
                    <p>Ce document fournit une documentation complète pour la plateforme Fair TPRM &amp; GRC. Il sert à la fois de guide utilisateur et de manuel de référence pour l'ensemble du personnel impliqué dans la gestion des risques tiers, la gouvernance, l'évaluation des risques et les opérations de conformité.</p>
                    <p>Le public visé comprend les analystes GRC, les responsables de la conformité, les auditeurs, le personnel de sécurité informatique, les équipes d'approvisionnement et les administrateurs système. Que vous réalisiez votre première évaluation de conformité ou que vous gériez un programme d'audit en cours, ce guide fournit les instructions étape par étape dont vous avez besoin.</p>

                    <h3>Périmètre</h3>
                    <p>Cette documentation couvre les modules et capacités suivants de la plateforme :</p>
                    <ul>
                        <li><strong>Module TPRM</strong> : intégration des fournisseurs tiers, classement par niveau de risque, évaluations de sécurité, analyse quantitative des risques (FAIR), notation de sécurité externe, alertes de violation, risque de quatrième partie et découverte du Shadow SaaS</li>
                        <li><strong>Juridique</strong> : détermination du périmètre des fournisseurs au titre de la confidentialité en Californie (CCPA) et gestion du cycle de vie des contrats (CLM), du premier brouillon à la signature, au renouvellement et à la résiliation</li>
                        <li><strong>Module GRC</strong> : évaluations de conformité unifiées couvrant plusieurs référentiels (SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls, NIST 800-171), contrôles internes, preuves, politiques, audits, registre des risques, surveillance continue et notation de maturité</li>
                        <li><strong>Portail d'administration</strong> : configuration du système, utilisateurs et groupes, image de marque, messagerie, authentification unique, intégrations et IA</li>
                    </ul>

                    <h3>Comment utiliser ce guide</h3>
                    <p>Ce guide suit la table des matières. <strong>Démarrage</strong> couvre la navigation, les rôles utilisateurs et votre première connexion. <strong>GRC</strong> présente une évaluation de conformité, de sa création jusqu'au rapport. <strong>Module TPRM</strong> et <strong>Intégration &amp; achats</strong> couvrent la gestion des risques fournisseurs. <strong>Juridique</strong> couvre la CCPA et les contrats (CLM). <strong>Portail d'administration</strong> couvre l'administration du système.</p>
                    <p>Si vous êtes nouveau sur la plateforme, commencez par la section <em>Démarrage</em>, puis suivez le guide de démarrage rapide GRC en cinq étapes. Chaque étape comprend des instructions précises, clic par clic.</p>

                    <h3>Conventions du document</h3>
                    <p>Tout au long de ce document, les conventions suivantes sont utilisées :</p>
                    <ul>
                        <li><strong>Le texte en gras</strong> indique des concepts importants ou une mise en évidence</li>
                        <li><code>La mise en forme de code</code> indique des valeurs que vous saisissez ou des références générées par le système</li>
                        <li>Les listes d'étapes numérotées indiquent des procédures séquentielles à suivre dans l'ordre</li>
                        <li>Les encadrés fournissent des conseils, des avertissements et des informations contextuelles importantes</li>
                    </ul>
                </div>

                <!-- Print-only: Table of Contents (populated by JS) -->
                <div class="print-toc">
                    <h2>Table des matières</h2>
                    <div id="tocBody"></div>
                </div>

                <!-- Main content body -->
                <div class="doc-body">

                <h1>Documentation de la plateforme</h1>
                <p class="doc-subtitle">Fair TPRM &amp; GRC Platform &mdash; Version 3.1.0 &mdash; Dernière mise à jour : <?php echo date('F j, Y'); ?></p>

                <div style="margin-bottom:20px;">
                    <button class="btn-doc" id="printBtn">Télécharger le PDF</button>
                </div>

<!-- old doc-toc removed — print-toc above now serves as the on-screen TOC -->


<!-- ================================================================
     GETTING STARTED
     ================================================================ -->
<div class="doc-section" id="overview">
    <h2>Présentation de la plateforme</h2>
    <p>Cette plateforme réunit en un seul endroit les risques fournisseurs, les contrats et la conformité :</p>
    <ul>
        <li><strong>TPRM (Gestion des risques tiers)</strong> &mdash; Suivez, évaluez et notez vos fournisseurs et prestataires. Comprenez le risque de sécurité que chaque fournisseur représente pour votre organisation.</li>
        <li><strong>GRC (Gouvernance, Risque &amp; Conformité)</strong> &mdash; Gérez les référentiels de conformité (SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls, et plus encore), répondez à un questionnaire unifié unique couvrant simultanément tous les référentiels, suivez les contrôles internes, importez des preuves, gérez les politiques et réalisez des audits.</li>
        <li><strong>Juridique (CCPA et CLM)</strong> : deux modules facultatifs à l'intérieur de TPRM. Le module CCPA repère les fournisseurs qui traitent des informations personnelles de résidents de Californie et suit leurs écarts en matière de confidentialité. La gestion du cycle de vie des contrats (CLM) conserve les contrats, les versions, les approbations, les signatures et les renouvellements. Un administrateur les active sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Fonctionnalités</span>. Voir <a href="#legal-overview">La section Juridique</a>.</li>
    </ul>
    <p>Les administrateurs ont également accès au <strong>Portail d'administration</strong> pour la configuration du système, la gestion des utilisateurs, les intégrations et la maintenance.</p>

    <div class="callout callout-success">
        <strong>Concept clé &mdash; Une seule évaluation, plusieurs référentiels :</strong> Le module GRC utilise un <em>questionnaire d'évaluation unifié</em> comportant 173 questions réparties sur 15 domaines de sécurité. Lorsque vous répondez à ces questions une seule fois, la plateforme calcule automatiquement votre pourcentage de conformité pour chaque référentiel pris en charge (SOC 2, ISO 27001, PCI DSS, etc.) &mdash; aucune duplication de travail n'est nécessaire.
    </div>
</div>

<div class="doc-section" id="navigation">
    <h2>Navigation dans la barre latérale</h2>
    <p>La barre latérale gauche est votre principal outil de navigation. Elle est organisée en modules et sections réductibles :</p>
    <ol class="steps">
        <li>En haut se trouvent le logo de votre entreprise et un bouton <span class="btn-label">Rechercher</span>. Il ouvre la zone <strong>Aller à</strong>, qui trouve n'importe quelle page ou n'importe quel paramètre par son nom. Vous pouvez aussi appuyer sur <code>/</code> ou <code>Ctrl+K</code> depuis n'importe où.</li>
        <li>Si vous signez des contrats pour votre entreprise, <span class="menu-label">Signatures en attente</span> vient ensuite, avec le nombre de contrats qui vous attendent.</li>
        <li>En dessous se trouvent deux en-têtes de module repliables : <span class="menu-label">Module TPRM</span> et <span class="menu-label">Module GRC</span>. Cliquez sur un en-tête pour le développer ou le replier. Votre navigateur mémorise les modules ouverts.</li>
        <li>Chaque module contient des <strong>sections</strong> repliables (par exemple « Parties Prenantes », « Juridique » ou « Conformité »). Cliquez sur le titre d'une section pour voir les liens qu'elle contient. Les administrateurs voient une roue dentée sur certains titres de section ; elle ouvre les paramètres de ce domaine.</li>
        <li>En bas se trouvent <span class="menu-label">Tableau de bord</span>, <span class="menu-label">Profil</span>, <span class="menu-label">Documentation</span> (cette page, administrateurs uniquement) et <span class="menu-label">Administration</span> (administrateurs uniquement).</li>
    </ol>
    <p>Vous ne voyez que les pages autorisées par vos groupes ; votre barre latérale peut donc être plus courte que les tableaux ci-dessous.</p>

    <h3>Structure de la barre latérale du Module TPRM</h3>
    <table class="doc-table">
        <tr><th>Section</th><th>Pages incluses</th><th>Contenu</th></tr>
        <tr><td><strong>Violations / Alertes Cyber</strong></td><td>Alertes de Violation</td><td>Signaux de violation et de menace concernant vos fournisseurs</td></tr>
        <tr><td><strong>Parties Prenantes</strong></td><td>Intégration des Fournisseurs, Nouvelle demande</td><td>La liste des fournisseurs et le formulaire d'ajout d'un nouveau fournisseur</td></tr>
        <tr><td><strong>Revues Annuelles</strong></td><td>Revues des Fournisseurs</td><td>Les fournisseurs dont la revue annuelle est à faire, en retard ou terminée</td></tr>
        <tr><td><strong>Gestion des Dossiers</strong></td><td>Dossiers Ouverts, Attribués à Moi, Dossiers Clôturés, Contrats Arrivant à Échéance, Tâches Cyber</td><td>Le suivi des actions sur les fournisseurs, les contrats sur le point d'expirer et la liste des tâches de l'équipe cyber</td></tr>
        <tr><td><strong>Achats</strong></td><td>Contrats, Statut Cyber</td><td>Les documents contractuels classés avec les fournisseurs et l'avancement de chaque revue cyber</td></tr>
        <tr><td><strong>Juridique</strong></td><td>Contrats (CLM), Tableau de bord des contrats, Fournisseurs CCPA</td><td>Affichée uniquement lorsqu'un administrateur a activé les modules. Voir <a href="#legal-overview">La section Juridique</a></td></tr>
        <tr><td><strong>Modules</strong></td><td>Analyse FAIR, Notation SRS, Risque de Quatrième Partie, Recherche CVE, Sous-traitants Ultérieurs, Shadow SaaS</td><td>Analyse des risques, notations de sécurité, risque lié à la chaîne d'approvisionnement et applications SaaS découvertes. D'autres pages Shadow SaaS apparaissent lorsque Grip est connecté</td></tr>
        <tr><td><strong>Évaluations des Fournisseurs</strong></td><td>Toutes les Évaluations, En attente, En cours</td><td>Les questionnaires envoyés aux fournisseurs</td></tr>
    </table>
    <p>Un utilisateur dont le seul groupe est Partie prenante voit un menu plus court : Tableau de bord, Mes Fournisseurs, Tâches Fournisseurs, Revue Annuelle Requise et Nouvelle demande.</p>

    <h3>Structure de la barre latérale du Module GRC</h3>
    <p>Lorsque vous développez <span class="menu-label">Module GRC</span>, vous voyez les sections suivantes :</p>
    <table class="doc-table">
        <tr><th>Section</th><th>Pages incluses</th><th>Contenu</th></tr>
        <tr><td><strong>Conformité</strong></td><td>Tableau de Bord GRC, Référentiels, Contrôles Internes, Correspondance des Référentiels</td><td>La vue d'ensemble de votre posture de conformité, la gestion des référentiels, la bibliothèque de contrôles et le mappage entre référentiels</td></tr>
        <tr><td><strong>Preuves &amp; Surveillance</strong></td><td>Bibliothèque de Preuves, Surveillance Continue</td><td>Téléversez et gérez les preuves de conformité ; configurez des vérifications de conformité automatisées</td></tr>
        <tr><td><strong>Gestion des Politiques</strong></td><td>Politiques</td><td>Créez, versionnez, approuvez et publiez les politiques de l'organisation</td></tr>
        <tr><td><strong>Évaluation &amp; Audit</strong></td><td>Score de Maturité CSF, Questionnaire d'Évaluation, Boîte de Tâches, Audits, Registre des Risques, Écarts</td><td>Le questionnaire d'évaluation unifié, les tableaux de bord de maturité, les audits avec leurs constats, les risques et les écarts</td></tr>
    </table>
    <p>Pour les pages du Portail d'administration, voir <a href="#admin-pages">Se repérer dans le Portail d'administration</a>.</p>
</div>

<div class="doc-section" id="roles">
    <h2>Rôles utilisateurs &amp; Permissions</h2>
    <p>Les utilisateurs sont affectés à un ou plusieurs <strong>Groupes ACL</strong> qui déterminent ce qu'ils peuvent voir et faire. Un administrateur affecte les groupes via <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utilisateurs</span> &rarr; bouton <span class="btn-label">Groupes</span>.</p>
    <table class="doc-table">
        <tr><th>Groupe</th><th>Ce que vous pouvez faire</th></tr>
        <tr><td><strong>Administrateur</strong></td><td>Tous les modules, les paramètres d'administration et la gestion des utilisateurs. Quelques pages sont réservées aux super administrateurs, voir <a href="#admin-super-admin">Niveau de compte Super administrateur</a></td></tr>
        <tr><td><strong>Cyber TPRM</strong></td><td>Accès complet aux risques fournisseurs : créer et modifier des fournisseurs, lancer des évaluations, analyse FAIR, notation. Lit et commente les contrats. Dans le Portail d'administration : Règles de flux de travail, Générateur de modèles et Référence des champs</td></tr>
        <tr><td><strong>Cyber GRC</strong></td><td>Accès complet au module GRC &mdash; gérer les référentiels, réaliser des évaluations, importer des preuves, gérer les politiques, réaliser des audits, gérer les risques</td></tr>
        <tr><td><strong>Contributeurs GRC</strong></td><td>Accès GRC limité &mdash; accomplir les tâches assignées, fournir des preuves, répondre aux questions d'évaluation assignées, et voir les plans de remédiation et les risques qui vous sont assignés</td></tr>
        <tr><td><strong>Auditeur</strong></td><td><strong>Accès en lecture seule</strong> aux modules TPRM et GRC &mdash; peut tout voir, télécharger des preuves et générer des rapports, mais ne peut pas créer, modifier ou supprimer. Sur la page d'un fournisseur, cela comprend les documents, les évaluations et la gestion des cas ; chaque téléchargement est journalisé.</td></tr>
        <tr><td><strong>Achats</strong></td><td>Créer et gérer les demandes d'intégration des fournisseurs, téléverser des documents fournisseurs, suivre la revue cyber et déposer des demandes de contrat pour le service juridique</td></tr>
        <tr><td><strong>Juridique</strong></td><td>L'accès des Achats aux fournisseurs, plus les fournisseurs CCPA, l'envoi des évaluations juridiques et l'examen de leurs écarts, la gestion des contrats (CLM) la lecture des détails FAIR et SRS d'un fournisseur pour les négociations et la réalisation d'analyses FAIR de fournisseurs (chacun ne modifie que les siennes)</td></tr>
        <tr><td><strong>Signataires autorisés</strong></td><td>Uniquement lorsque CLM est activé : signer des contrats pour l'entreprise dans l'application lorsque le service juridique les leur attribue. Voir <a href="#legal-clm-signing-authorities">Signataires autorisés</a></td></tr>
        <tr><td><strong>Partie prenante</strong></td><td>Consulter leurs propres demandes fournisseurs et répondre aux tâches qui leur sont assignées. Sur la page d'un fournisseur, elles n'ont pas les onglets Évaluations, Risques, Documents ni Sous-traitants.</td></tr>
        <tr><td><strong>Gestion de la posture</strong></td><td>Uniquement lorsque Grip est connecté : consulter la <strong>Gestion de la posture</strong> et l'<strong>ITDR</strong> de Shadow SaaS pour les tenants SaaS connectés qu'un administrateur leur attribue, et <strong>demander</strong> des dérogations pour leurs constats. Voir <a href="#posture-management-role">Rôle Gestion de la posture</a>.</td></tr>
    </table>

    <div class="callout callout-info">
        <strong>Pour voir le module GRC dans la barre latérale :</strong> Vous devez appartenir au groupe <strong>Administrateur</strong>, <strong>Cyber GRC</strong> ou <strong>Auditeur</strong>. Si vous ne voyez pas le module GRC dans la barre latérale, demandez à votre administrateur de vous ajouter à l'un de ces groupes. Les contributeurs GRC voient un menu GRC réduit : boîte de réception des tâches, questionnaire d'évaluation et registre des risques.
    </div>
</div>

<div class="doc-section" id="first-login">
    <h2>Votre première connexion</h2>
    <ol class="steps">
        <li>Ouvrez votre navigateur web et accédez à l'URL de votre plateforme (par ex. <code>https://tprm.yourcompany.com</code>).</li>
        <li>Saisissez votre <span class="field-label">Nom d'utilisateur</span> et votre <span class="field-label">Mot de passe</span> fournis par votre administrateur.</li>
        <li>Si l'authentification à deux facteurs (TOTP) est activée pour votre compte, ouvrez votre application d'authentification (Google Authenticator, Microsoft Authenticator, etc.) et saisissez le code à 6 chiffres lorsqu'il vous est demandé.</li>
        <li>Vous arriverez sur le <strong>Tableau de bord</strong>. La barre supérieure affiche « Bienvenue, [Votre nom] » avec des liens vers Admin (si vous êtes administrateur), Profil et Déconnexion.</li>
        <li>Regardez la barre latérale gauche. Si vous êtes dans le groupe <strong>Administrateur</strong>, <strong>Cyber GRC</strong> ou <strong>Auditeur</strong>, vous verrez <span class="menu-label">Module GRC</span> dans la barre latérale. Cliquez dessus pour développer la navigation GRC. Les contributeurs GRC le voient aussi, avec une liste de pages plus courte.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/dashboard.png" alt="The platform dashboard after logging in" loading="lazy">
        <figcaption><strong>Le tableau de bord.</strong> Après votre connexion, vous arrivez ici. La barre supérieure (en haut à droite) contient <strong>Profil</strong> et <strong>Déconnexion</strong>, ainsi que <strong>Admin</strong> si vous êtes administrateur. La barre latérale gauche est votre menu principal, et les cartes montrent les modules que vos groupes peuvent ouvrir.</figcaption>
    </figure>
</div>


<!-- ================================================================
     NOUVEAUTÉS DE LA VERSION 3.1.0
     ================================================================ -->
<div class="doc-section" id="whats-new">
    <h2>Nouveautés de la version 3.1.0</h2>
    <p>La version 3.1.0 fait passer la plateforme à un nouveau système d'exploitation et à un nouveau serveur de base de données, et étend la <strong>gestion des contrats (CLM)</strong>. Chaque élément renvoie à sa présentation complète dans ce guide.</p>
    <table class="doc-table">
        <tr><th>Nouvelle fonctionnalité</th><th>Ce qu'elle fait</th><th>À qui elle s'adresse</th></tr>
        <tr><td><strong><a href="#admin-updates">Ubuntu 26.04 LTS et MariaDB 11.8</a></strong></td><td>Un nouveau système d'exploitation et un nouveau serveur de base de données. Effectuez la mise à niveau sur l'hôte et sauvegardez d'abord : la mise à niveau de la base de données est irréversible.</td><td>Administrateurs</td></tr>
        <tr><td><strong><a href="#legal-clm-account-changes">Tâches liées aux contrats lorsqu'un compte change</a></strong></td><td>Lorsqu'une personne est désactivée, supprimée ou perd un rôle, ses approbations, ses responsabilités et ses signatures vont dans une file d'attente pour le Juridique ; rien n'est réattribué automatiquement.</td><td>Juridique, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-approval-rules">Règles et étapes d'approbation</a></strong></td><td>Des règles par type et valeur de contrat nomment qui doit approuver, en cinq étapes ordonnées au plus, avant qu'une version soit verrouillée ou envoyée pour signature.</td><td>Juridique</td></tr>
        <tr><td><strong><a href="#legal-clm-execution-evidence">Preuves de signature et corrections</a></strong></td><td>Enregistrez un exemplaire signé retrouvé plus tard, corrigez les informations de signature avec un motif, ou annulez un enregistrement erroné avec la confirmation d'une deuxième personne.</td><td>Juridique</td></tr>
        <tr><td><strong><a href="#legal-clm-docusign">Connecteur DocuSign</a></strong></td><td>Envoyez la version verrouillée par votre propre compte DocuSign ; le PDF terminé est récupéré, vérifié et classé, et le contrat passe au statut Signé.</td><td>Juridique, Admins</td></tr>
        <tr><td><strong><a href="#admin-super-admin">Niveau super-administrateur</a></strong></td><td>Deux niveaux de comptes administrateur : seuls les super-administrateurs peuvent créer, modifier ou supprimer d'autres comptes administrateur, empêchant ainsi l'escalade des privilèges.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-acrobat-sign">Connecteur Adobe Acrobat Sign</a></strong></td><td>Envoyez la version verrouillée via votre propre compte Acrobat Sign ; l'exemplaire signé et son rapport d'audit reviennent dans le contrat.</td><td>Juridique, Administrateurs</td></tr>
        <tr><td><strong><a href="#legal-clm-import">Importer des contrats signés</a></strong></td><td>Reprenez les contrats signés d'un autre système à l'aide d'un fichier ZIP ou CSV, vérifiez un aperçu, puis activez-les.</td><td>Juridique, Administrateurs</td></tr>
        <tr><td><strong><a href="#legal-clm-terms">Conditions en vigueur</a></strong></td><td>Voyez quelle stipulation de quel accord régit un contrat à une date choisie, avec le passage cité.</td><td>Juridique, Achats</td></tr>
        <tr><td><strong><a href="#legal-clm-access">Accès temporaire en lecture</a></strong></td><td>Permettez à une personne de lire un seul contrat jusqu'à une date située au plus 30 jours plus tard.</td><td>Juridique, Achats, Administrateurs</td></tr>
        <tr><td><strong><a href="#legal-clm-delete">Suppression d'un contrat</a></strong></td><td>Deux personnes doivent être d'accord, et une trace de la suppression est conservée.</td><td>Juridique, Administrateurs</td></tr>
        <tr><td><strong><a href="#admin-users">Utilisateurs partis</a></strong></td><td>Lorsqu'une personne est supprimée, tout ce dont elle était responsable est répertorié et peut être confié à quelqu'un d'autre.</td><td>Administrateurs</td></tr>
    </table>

    <h3>Ajouts des versions 2.6.2 et 3.0.1</h3>
    <table class="doc-table">
        <tr><th>Nouvelle fonctionnalité</th><th>Ce qu'elle fait</th><th>À qui elle s'adresse</th></tr>
        <tr><td><strong><a href="#legal-ccpa">Fournisseurs CCPA</a></strong></td><td>Repérez les fournisseurs entrant dans le périmètre du California Consumer Privacy Act, envoyez le questionnaire CCPA et suivez les écarts.</td><td>Juridique, Cyber TPRM, Administrateurs</td></tr>
        <tr><td><strong><a href="#legal-contract-portal">Lien sécurisé pour le cocontractant</a></strong></td><td>Partagez une version du contrat par un lien à durée limitée protégé par un code envoyé par e-mail ; le cocontractant télécharge, dépose sa réponse, vous écrit ou confirme son accord.</td><td>Juridique</td></tr>
        <tr><td><strong><a href="#legal-contract-signature">Signature électronique</a></strong></td><td>Envoyez la version verrouillée pour signature : code envoyé par e-mail, consentement, ouverture du PDF, saisie du nom ; un certificat d'achèvement est ajouté et le PDF est scellé, avec un horodatage de confiance facultatif.</td><td>Juridique</td></tr>
        <tr><td><strong><a href="#legal-clm-access">Politique d'accès aux contrats</a></strong></td><td>Une seule politique décide qui lit, examine et gère les contrats : Small team ou Enterprise, contrats restreints avec une liste d'accès nominative, et accès exceptionnel avec un motif et une revue par une deuxième personne.</td><td>Juridique, Admins</td></tr>
        <tr><td><strong><a href="#admin-ai-costs">Utilisation et coûts IA</a></strong></td><td>Suivez l'utilisation des jetons IA par plateforme, configurez les taux de coût et définissez une limite budgétaire mensuelle pour mettre automatiquement en pause les fonctionnalités IA en cas de dépassement.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-renewals">Renouvellements et préavis</a></strong></td><td>Dates limites de préavis, décisions de renouvellement, alertes par e-mail, lettres de notification et preuve qu'une notification a été envoyée.</td><td>Juridique, Achats</td></tr>
        <tr><td><strong><a href="#legal-clm-ai">Playbook, analyse IA et runbooks</a></strong></td><td>Vérifiez un contrat par rapport aux positions propres du service juridique, posez des questions à son sujet et ajoutez les protections manquantes sous forme de modifications suivies.</td><td>Juridique</td></tr>
        <tr><td><strong><a href="#legal-clm-insurance">Attestations d'assurance</a></strong></td><td>Demandez aux fournisseurs leur attestation et comparez-la avec la couverture exigée par le contrat.</td><td>Juridique</td></tr>
        <tr><td><strong><a href="#tprm-srs">Davantage de sources de notation de sécurité</a></strong></td><td>Bitsight, SecurityScorecard et Black Kite peuvent fournir les scores des fournisseurs.</td><td>Administrateurs</td></tr>
        <tr><td><strong><a href="#navigation">Zone de recherche et accueil des paramètres</a></strong></td><td>Appuyez sur <code>/</code> ou <code>Ctrl+K</code> pour trouver n'importe quelle page. Les paramètres d'administration sont regroupés par domaine.</td><td>Tout le monde</td></tr>
        <tr><td><strong><a href="#dashboard-modules">Mode sombre</a></strong></td><td>Clair, sombre ou comme votre appareil.</td><td>Tout le monde</td></tr>
        <tr><td><strong><a href="#language">Paramètres de langue</a></strong></td><td>Utilisez la plateforme dans 8 langues. Chaque personne choisit sa propre langue ; les administrateurs choisissent quelles langues sont disponibles.</td><td>Tout le monde</td></tr>
        <tr><td><strong><a href="#onboarding-workflow">Intégration par l'approvisionnement &amp; ID fournisseur</a></strong></td><td>Le bouton Soumettre pour examen d'un fournisseur exige l'intégration par l'approvisionnement à Oui et un ID fournisseur (VID) valide. Une demande envoyée avec le formulaire d'intégration n'exige ni l'un ni l'autre.</td><td>Approvisionnement, Parties prenantes</td></tr>
        <tr><td><strong><a href="#ai-review">Examen IA pour les fournisseurs</a></strong></td><td>Un statut de révision dédié pour les fournisseurs dont les services utilisent l'IA, plus une action « Forcer l'examen IA ».</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#procurement-cyber-status">Statut cyber de l'approvisionnement</a></strong></td><td>Une page en direct affichant les fournisseurs en cours d'examen, avec un historique des mises à jour que l'équipe cyber partage avec l'approvisionnement, ainsi qu'un résumé hebdomadaire par e-mail.</td><td>Approvisionnement, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#shadow-saas-grip">Intégration Grip Shadow SaaS</a></strong></td><td>Découvrez automatiquement les applications SaaS utilisées dans votre organisation et intégrez-les dans la liste Shadow SaaS.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#posture-management-role">Rôle Gestion de la posture (Grip)</a></strong></td><td>Donnez à un utilisateur la gestion de la posture Shadow SaaS et l'ITDR pour les seuls tenants SaaS connectés choisis, avec des demandes de dérogation qu'un administrateur approuve.</td><td>Administrateurs</td></tr>
        <tr><td><strong><a href="#shadow-saas-hero">Intégration Hero Shadow SaaS</a></strong></td><td>Un fournisseur alternatif de Shadow SaaS : découvrez les fournisseurs et les problèmes de sécurité depuis HERO Security et alimentez-les dans la même liste Shadow SaaS. Grip et Hero sont mutuellement exclusifs &mdash; utilisez l'un ou l'autre.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#zscaler">Blocage Zscaler</a></strong></td><td>Bloquez le domaine web d'une application non autorisée directement dans Zscaler en un seul clic.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#admin-updates">Mises à jour dans l'application</a></strong></td><td>Recherchez dans votre registre une version plus récente depuis le Portail d'administration et consultez les étapes de mise à niveau.</td><td>Administrateurs</td></tr>
        <tr><td><strong><a href="#question-types">Types de questions Téléphone &amp; TVA</a></strong></td><td>Nouveaux types de champs pour les évaluations/intégrations : un numéro de téléphone avec sélecteur d'indicatif pays &amp; drapeau (formaté automatiquement), et un numéro de TVA UE avec double saisie et validation en direct gratuite via le service officiel EU VIES.</td><td>Tout le monde</td></tr>
        <tr><td><strong><a href="#question-types">Données fournisseurs &amp; améliorations de la recherche</a></strong></td><td>Enregistrez un numéro de TVA pour chaque fournisseur (affiché sur la page du fournisseur avec un raccourci « Ajouter TVA »), trouvez des fournisseurs par numéro de TVA dans la recherche rapide, et une bannière de score d'intégration par approvisionnement plus claire.</td><td>Approvisionnement, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-backup">Sauvegardes de grandes bases de données</a></strong></td><td>La sauvegarde et la restauration prennent désormais en charge les bases de données de plusieurs gigaoctets et les enregistrements très volumineux sans expiration du délai.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#assessment-forms">Formulaires d'évaluation &amp; Remplissage automatique par IA</a></strong></td><td>Téléchargez une évaluation sous forme de PDF à remplir ou de classeur Excel, réimportez un fichier complété, et &mdash; avec un fournisseur IA &mdash; remplissez automatiquement les réponses à partir des certificats actuels du fournisseur.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#tprm-action-plan">Plan d'action fournisseur</a></strong></td><td>Planifiez des actions de suivi pour un fournisseur (contacter, envoyer une évaluation, forcer une révision annuelle) avec des dates d'échéance, des responsables, des alertes par e-mail et des notes de statut.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#custom-onboarding">Champs d'intégration personnalisés &amp; Données personnalisées</a></strong></td><td>Capturez des champs supplémentaires propres à votre organisation sur un fournisseur avec une visibilité par rôle, modifiez-les dans l'onglet Données personnalisées, et lisez-les dans l'export CSV et l'API.</td><td>Admins, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#breach-alerts">Alertes de violation / cyber</a></strong></td><td>Un flux de violations de la chaîne d'approvisionnement (y compris les incidents Grip) avec une analyse détaillée des utilisateurs affectés et des actions groupées d'accusé de réception / faux positif / suppression.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#admin-acl-groups">Groupes de contrôle d'accès personnalisés</a></strong></td><td>Créez vos propres groupes ACL, clonez les permissions d'un groupe existant et définissez Lecture ou Lecture/Écriture par module. Les groupes fournis sont protégés.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#admin-templates">Générateur de modèles d'évaluation</a></strong></td><td>Nouveaux types de questions (choix multiple, téléphone, TVA), instructions de certificat pilotées par modèle, restriction des champs par rôle, et modèles désactivés masqués par défaut.</td><td>Admins, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">Notation des risques personnalisable</a></strong></td><td>Renommez les bandes de risque, ajustez les seuils de score, choisissez des couleurs personnalisées, et réétiquetez les cinq niveaux de vraisemblance, les cinq niveaux d'impact et les sept catégories de risque pour correspondre à votre matrice de risques approuvée.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">Modèles de maturité configurables (SSE-CMM / CMMI)</a></strong></td><td>Choisissez une échelle de maturité à 4 ou 5 niveaux, renommez chaque niveau et appliquez un preset SSE-CMM en un clic. L'échelle par défaut à 4 niveaux reste totalement inchangée lorsque la fonctionnalité est désactivée.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#workflow-rules">Règles de flux de travail</a></strong></td><td>Créez automatiquement des évaluations de suivi lorsqu'un fournisseur est approuvé ou termine une évaluation, systématiquement ou uniquement pour une réponse donnée.</td><td>Administrateurs, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#alternate-stakeholders">Parties prenantes alternatives</a></strong></td><td>Assignez une partie prenante de secours à un fournisseur. L'alternative dispose du même accès en visualisation et aux tâches que la principale, mais ne peut pas réassigner les parties prenantes, transférer le fournisseur ou gérer d'autres alternatives.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#assessment-respondent">Répondant à l'évaluation</a></strong></td><td>Désignez un contact spécifique qui reçoit les évaluations de sécurité pour un fournisseur, indépendamment du contact principal du fournisseur.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#shadow-saas-requests">Demandes Shadow SaaS</a></strong></td><td>Envoyez un e-mail aux personnes qui utilisent une application non approuvée et laissez-les expliquer leur usage, puis approuvez-la, intégrez-la ou refusez-la.</td><td>Administrateurs, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#shadow-saas-requests">Demandes Shadow SaaS</a></strong></td><td>Activez la méthode de demande FairTPRM pour gérer les justifications de rejet d'applications Shadow SaaS directement dans la plateforme, avec un flux d'approbation/rejet/refus synchronisé avec Grip.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#assessment-stakeholder-copy">Envoi de l'évaluation à la partie prenante</a></strong></td><td>Envoyez, si vous le souhaitez, à la partie prenante et aux suppléants une copie de l'e-mail d'évaluation.</td><td>Cyber TPRM, Administrateurs</td></tr>
        <tr><td><strong><a href="#dashboard-modules">Modules du tableau de bord</a></strong></td><td>Chaque utilisateur peut choisir jusqu'à 10 tuiles à afficher sur son tableau de bord et les réorganiser par glisser-déposer.</td><td>Tout le monde</td></tr>
        <tr><td><strong><a href="#legal-ccpa">Fournisseurs CCPA</a></strong></td><td>Identifiez les fournisseurs concernés par le California Consumer Privacy Act, envoyez un e-mail au groupe Juridique, envoyez le questionnaire CCPA et suivez les écarts.</td><td>Juridique, Cyber TPRM, Admins</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>Comment savoir quelle version j'utilise ?</strong> Les administrateurs peuvent aller dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Version</span> pour voir la version installée. Ce guide décrit la version <strong>v3.1.0</strong>. Voir <a href="#admin-updates">Mise à jour de la plateforme</a>.
    </div>
</div>

<div class="doc-section" id="language">
    <h2>Changer votre langue</h2>
    <p>L'interface de la plateforme peut être affichée dans <strong>8 langues</strong>. Chaque personne choisit sa propre langue &mdash; le modifier n'affecte que <em>votre</em> écran, pas celui des autres. Votre choix est mémorisé à chaque connexion.</p>

    <h3>Langues disponibles</h3>
    <table class="doc-table">
        <tr><th>Langue</th><th>Affichée dans le menu comme</th></tr>
        <tr><td>Anglais</td><td>English</td></tr>
        <tr><td>Espagnol</td><td>Espa&ntilde;ol (Spanish)</td></tr>
        <tr><td>Italien</td><td>Italiano (Italian)</td></tr>
        <tr><td>Ukrainien</td><td>&#1059;&#1082;&#1088;&#1072;&#1111;&#1085;&#1089;&#1100;&#1082;&#1072; (Ukrainian)</td></tr>
        <tr><td>Chinois (simplifié)</td><td>&#20013;&#25991; (&#31616;&#20307;), Chinese (Simplified)</td></tr>
        <tr><td>Hindi</td><td>&#2361;&#2367;&#2344;&#2381;&#2342;&#2368; (Hindi)</td></tr>
        <tr><td>Français</td><td>Fran&ccedil;ais (French)</td></tr>
        <tr><td>Portugais</td><td>Portugu&ecirc;s (Portuguese)</td></tr>
    </table>
    <p class="callout callout-info" style="margin-top:0;"><strong>Seules les langues que votre administrateur a activées apparaîtront dans votre liste.</strong> L'anglais est toujours disponible et ne peut pas être désactivé.</p>

    <h3>Comment changer votre langue (étape par étape)</h3>
    <ol class="steps">
        <li>Cliquez sur <span class="menu-label">Profil</span> dans le coin supérieur droit de n'importe quelle page.</li>
        <li>Sur la page Profil, faites défiler vers le bas jusqu'à la carte <span class="field-label">Préférence de langue</span>.</li>
        <li>Cliquez sur le menu déroulant <span class="field-label">Langue</span> et choisissez votre langue. Pour revenir à la langue définie par votre administrateur pour tout le monde, choisissez <strong>Langue par défaut du système</strong>.</li>
        <li>Cliquez sur <span class="btn-label">Mettre à jour la langue</span>. La page se recharge et les menus, boutons et étiquettes s'affichent désormais dans la langue choisie.</li>
    </ol>
    <figure class="doc-figure narrow">
        <img src="app/docs/profile-language-card.png" alt="Language Preference card on the Profile page" loading="lazy">
        <figcaption><strong>Profil &rarr; Préférence de langue.</strong> Choisissez une langue et cliquez sur <strong>Mettre à jour la langue</strong>. Choisir <em>Langue par défaut du système</em> supprime votre préférence personnelle.</figcaption>
    </figure>

    <h3>Pour les administrateurs : choisir les langues disponibles</h3>
    <p>Les administrateurs définissent la <strong>langue par défaut</strong> (utilisée pour les nouveaux utilisateurs et pour la page de connexion avant toute connexion) et les langues que tout le monde est autorisé à choisir.</p>
    <ol class="steps">
        <li>Allez dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Général</span>.</li>
        <li>Trouvez le menu déroulant <span class="field-label">Langue par défaut</span> et choisissez la langue par défaut de l'organisation.</li>
        <li>Sous <span class="field-label">Langues activées</span>, cochez les langues que vous souhaitez rendre disponibles. (L'anglais est toujours coché et ne peut pas être désactivé.)</li>
        <li>Cliquez sur <span class="btn-label">Enregistrer la configuration</span>.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-general-language.png" alt="Default Language and Enabled Languages settings in Admin General" loading="lazy">
        <figcaption><strong>Admin &rarr; Général.</strong> Définissez la <strong>Langue par défaut</strong> et cochez les <strong>Langues activées</strong> parmi lesquelles les utilisateurs peuvent choisir.</figcaption>
    </figure>

    <div class="callout callout-warning">
        <strong>Bon à savoir :</strong> L'interface est traduite partout où une traduction existe pour votre langue ; une chaîne qui n'a pas encore été traduite revient à l'anglais, vous pouvez donc encore voir occasionnellement une étiquette en anglais. Le contenu que vous ou vos fournisseurs saisissez (noms de fournisseurs, notes, noms de fichiers importés, réponses en texte libre) est toujours affiché exactement tel qu'il a été saisi. Les <em>questions</em> d'évaluation des fournisseurs peuvent être traduites automatiquement pour l'affichage lorsqu'un fournisseur IA est configuré (voir <a href="#admin-ai">Intégration IA</a>) ; sans cela, elles restent dans la langue dans laquelle elles ont été rédigées. Les valeurs des réponses enregistrées restent toujours en anglais afin que la notation et les rapports restent cohérents entre les langues.
    </div>
</div>

<div class="doc-section" id="dashboard-modules">
    <h2>Votre profil : modules du tableau de bord et apparence</h2>
    <p>Ouvrez <span class="menu-label">Profil</span> au bas de la barre latérale ou dans la barre supérieure. Ce que vous y modifiez ne concerne que votre propre compte.</p>
    <h3>Modules du tableau de bord</h3>
    <p>Sur la carte <span class="field-label">Modules du tableau de bord</span>, cochez jusqu'à 10 modules pour votre tableau de bord et cliquez sur <span class="btn-label">Enregistrer les modules</span>. Seuls les modules auxquels vous avez accès sont proposés :</p>
    <ul>
        <li>Analyse des risques FAIR, Notation SRS</li>
        <li>Intégration des Fournisseurs, Évaluations des Fournisseurs, Revues Annuelles, Contrats, Tâches Cyber</li>
        <li>Conformité GRC</li>
        <li>Gestion de la posture (uniquement lorsque Grip est connecté)</li>
        <li>Administration du système (administrateurs)</li>
    </ul>
    <h3>Clair ou sombre</h3>
    <p>Sur la carte <span class="field-label">Apparence</span>, choisissez <span class="field-label">Comme le système</span> (option par défaut, suit votre appareil), <span class="field-label">Clair</span> ou <span class="field-label">Sombre</span>, puis cliquez sur <span class="btn-label">Enregistrer l'apparence</span>.</p>
    <h3>Photo de profil</h3>
    <p>Sur la carte <span class="field-label">Photo de profil</span>, vous pouvez ajouter une image JPEG, PNG ou WebP de 10 Mo au maximum. Elle est recadrée en un petit carré, les données cachées de la photo, comme le lieu, sont supprimées, et les personnes connectées la voient sous forme de cercle à côté de votre nom. Vous pouvez la supprimer à tout moment.</p>
</div>


<!-- ================================================================
     PHONE & VAT QUESTION TYPES + VENDOR DATA IMPROVEMENTS
     ================================================================ -->
<div class="doc-section" id="question-types">
    <h2>Types de questions Téléphone &amp; TVA</h2>
    <p>Le <strong>Générateur de modèles</strong> (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Générateur de modèles</span>) propose deux types de questions qui recueillent les coordonnées et les informations fiscales dans un format propre et cohérent. Ils peuvent être utilisés dans n'importe quel modèle d'évaluation ou d'intégration et, comme les autres questions, être mappés à un champ fournisseur afin que la réponse soit reportée sur la fiche du fournisseur.</p>

    <h3>Téléphone</h3>
    <p>Le type <strong>Téléphone</strong> affiche un sélecteur de pays avec un drapeau et un indicatif téléphonique à côté de la zone de numéro. Les États-Unis sont listés en premier ; tous les autres pays suivent par ordre alphabétique. Quel que soit le format saisi &mdash; <code>314-444-5544</code>, <code>(314)&nbsp;444-5544</code> ou <code>3144445544</code> &mdash; le numéro est enregistré dans un format international uniforme (par exemple, en choisissant le drapeau américain et en tapant <code>3144445544</code>, on enregistre <code>+13144445544</code>). Le formulaire de demande d'intégration fournisseur par défaut utilise désormais ce type pour le numéro de téléphone du contact principal, et le champ téléphone de l'<strong>attestation</strong> d'évaluation l'utilise également.</p>

    <h3>TVA (numéro de TVA UE)</h3>
    <p>Le type <strong>TVA</strong> est destiné aux numéros de TVA européens. Pour se prémunir contre les fautes de frappe, il doit être <strong>saisi deux fois</strong>, et les deux saisies doivent correspondre avant d'être enregistrées. Le numéro est enregistré sous une forme cohérente (majuscules, sans espaces ni ponctuation &mdash; par exemple <code>DE123456789</code>).</p>
    <ul>
        <li><strong>Validation en direct gratuite.</strong> Lorsque vous avez fini de saisir, la plateforme vérifie le numéro auprès du service officiel <strong>EU VIES</strong> (le Système d'échange d'informations sur la TVA de la Commission européenne). VIES est gratuit, ne nécessite pas de compte et reflète le registre en direct de chaque État membre.</li>
        <li><strong>Informatif, jamais bloquant.</strong> Si VIES ne peut pas confirmer le numéro, celui-ci est quand même enregistré &mdash; une notice vous demande simplement de le vérifier. Si VIES est momentanément lent ou si le registre d'un pays est temporairement indisponible, le numéro est enregistré et vous êtes invité à le vérifier ultérieurement.</li>
        <li><strong>Détails à la demande.</strong> Lorsque VIES confirme un numéro, un bouton d'information (&#9432;) apparaît à côté. En cliquant dessus, un panneau s'ouvre affichant le nom de l'entreprise enregistrée et l'adresse retournés par VIES.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Mapper la TVA à la fiche fournisseur.</strong> Un champ dédié <code>vat_number</code> est disponible, de sorte qu'une question TVA mappée à ce champ enregistre la valeur sur le fournisseur. Lorsque vous choisissez le type de question TVA dans le Générateur de modèles, ce mapping est sélectionné automatiquement pour vous.
    </div>

    <h3>TVA sur la page fournisseur</h3>
    <p>Le numéro de TVA du fournisseur est affiché dans la carte <strong>Informations fournisseur</strong> sur la page du fournisseur (intitulée Tableau de bord des fournisseurs). Si aucune TVA n'est enregistrée, un bouton <strong>&ldquo;+ Ajouter TVA&rdquo;</strong> apparaît pour passer directement en mode édition avec le champ TVA en focus.</p>

    <h3>Rechercher des fournisseurs par numéro de TVA</h3>
    <p>La zone de <strong>recherche rapide</strong> en haut à droite de la plateforme permet désormais également de rechercher par numéro de TVA, en plus du nom du fournisseur, du domaine et de la partie prenante. Les correspondances directes sur le nom, le domaine ou le numéro de TVA d'un fournisseur sont toujours affichées en premier.</p>

    <h2>Bannière de score d'intégration par l'approvisionnement</h2>
    <p>Lorsque le statut d'<strong>intégration par l'approvisionnement</strong> d'un fournisseur est défini sur <strong>Non</strong>, une bannière indique désormais clairement que <em>la notation automatique du fournisseur est désactivée jusqu'à ce que le fournisseur complète l'intégration par l'approvisionnement</em>. Elle apparaît à la fois sur la page du fournisseur et sous la question d'évaluation correspondante, et se met à jour immédiatement en fonction du changement de réponse.</p>

    <h2>Soumettre une évaluation : vérification préalable des champs obligatoires</h2>
    <p>Lorsqu'un fournisseur clique sur <strong>Soumettre</strong> dans une évaluation, la plateforme vérifie désormais que toutes les questions obligatoires ont reçu une réponse <em>avant</em> de demander les détails d'attestation du soumetteur. Auparavant, une réponse manquante n'était signalée qu'après que l'attestation était remplie, obligeant à la ressaisir.</p>
</div>


<!-- ================================================================
     GRC MODULE - COMPREHENSIVE DOCUMENTATION
     ================================================================ -->
<div class="doc-section" id="grc-overview">
    <h2>Module GRC : Qu'est-ce que la Gouvernance, le Risque &amp; la Conformité ?</h2>
    <p><strong>GRC</strong> signifie <strong>Gouvernance, Risque et Conformité</strong>. C'est la pratique consistant à s'assurer que votre organisation respecte les exigences réglementaires, suit les meilleures pratiques de sécurité, gère les risques et peut prouver sa conformité aux auditeurs et aux régulateurs.</p>

    <p>Le module GRC vous aide à :</p>
    <ul>
        <li><strong>Évaluer votre maturité en matière de sécurité</strong> à l'aide d'un questionnaire unifié unique qui s'applique simultanément à plusieurs référentiels de conformité</li>
        <li><strong>Suivre la conformité</strong> par rapport à SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls, et plus encore</li>
        <li><strong>Gérer les contrôles internes</strong> &mdash; documenter les mesures de sécurité que votre organisation a mises en place</li>
        <li><strong>Collecter et stocker des preuves</strong> &mdash; importer des captures d'écran, des exports de configuration, des documents de politique et des certificats qui prouvent la conformité</li>
        <li><strong>Gérer les politiques</strong> &mdash; créer, versionner, approuver et publier les politiques de sécurité organisationnelles</li>
        <li><strong>Réaliser des audits</strong> &mdash; planifier les audits, enregistrer les constatations, affecter des mesures correctives et suivre leur clôture</li>
        <li><strong>Suivre les risques</strong> &mdash; maintenir un registre des risques avec notation de la probabilité/impact et plans de traitement</li>
        <li><strong>Surveiller en continu</strong> &mdash; mettre en place des vérifications automatisées qui contrôlent les contrôles de conformité selon un calendrier</li>
    </ul>

    <div class="callout callout-warning">
        <strong>Concept important &mdash; Questions unifiées :</strong> La plateforme contient <strong>173 questions de sécurité unifiées</strong> organisées en <strong>15 domaines de sécurité</strong> (Gouvernance, Gestion des identités &amp; des accès, Sécurité des données, Sécurité réseau, etc.). Chaque question est pré-mappée aux exigences spécifiques de plusieurs référentiels de conformité. Lorsque vous répondez à une question une seule fois, la réponse s'applique automatiquement à chaque référentiel auquel cette question est mappée. Cela élimine le besoin de répondre à la même question séparément pour SOC 2, ISO 27001 et PCI DSS.
    </div>
</div>


<div class="doc-section" id="grc-getting-started">
    <h2>Démarrer avec GRC &mdash; Guide de démarrage rapide</h2>
    <p>Si vous êtes tout nouveau dans le module GRC, suivez ces étapes dans l'ordre. À la fin, vous aurez une évaluation de conformité complète avec des scores pour tous les référentiels.</p>

    <div class="callout callout-info">
        <strong>Prérequis :</strong><br>
        &bull; Vous devez être connecté en tant qu'utilisateur appartenant au groupe <strong>Administrateur</strong> ou <strong>Cyber GRC</strong><br>
        &bull; Vous devez pouvoir voir <span class="menu-label">Module GRC</span> dans la barre latérale gauche<br>
        &bull; Si vous ne le voyez pas, demandez à votre administrateur de vous affecter au groupe Cyber GRC (Admin &rarr; Utilisateurs &rarr; cliquez sur le bouton Groupes à côté de votre nom &rarr; cochez « Cyber GRC » &rarr; Enregistrer les attributions)
    </div>

    <p>Le flux de travail recommandé est :</p>
    <ol>
        <li><strong>Créer une évaluation</strong> &mdash; Cela définit le périmètre et l'objectif de votre revue de conformité</li>
        <li><strong>Répondre aux questions</strong> &mdash; Parcourez les 173 questions unifiées en évaluant votre niveau de maturité pour chacune</li>
        <li><strong>Importer des preuves</strong> &mdash; Joignez des documents, captures d'écran et fichiers qui prouvent vos réponses</li>
        <li><strong>Consulter vos scores</strong> &mdash; Vérifiez vos pourcentages de conformité sur la page Référentiels</li>
        <li><strong>Générer des rapports</strong> &mdash; Créez des rapports de conformité détaillés par référentiel à destination des auditeurs</li>
    </ol>
    <p>Chaque étape est expliquée en détail ci-dessous.</p>
</div>


<div class="doc-section" id="grc-step1">
    <h2>Étape 1 : Créer votre première évaluation</h2>
    <p>Une <strong>Évaluation</strong> est une revue de conformité de votre organisation. Elle représente une évaluation à un moment précis au cours de laquelle vous répondez à des questions de sécurité, enregistrez des niveaux de maturité et collectez des preuves. Considérez-la comme un « instantané de conformité ».</p>

    <h3>Comment créer une nouvelle évaluation</h3>
    <ol class="steps">
        <li>Dans la barre latérale gauche, cliquez sur <span class="menu-label">Module GRC</span> pour le développer.</li>
        <li>Cliquez sur la section <span class="menu-label">Évaluation &amp; Audit</span> pour la développer.</li>
        <li>Cliquez sur <span class="menu-label">Questionnaire d'évaluation</span>. Cela ouvre la page principale d'évaluation.</li>
        <li>En haut de la page, vous verrez un bouton <span class="btn-label">Nouvelle évaluation</span>. Cliquez dessus.</li>
        <li>Un formulaire apparaîtra. Remplissez les champs suivants :
            <ul>
                <li><span class="field-label">Titre</span> &mdash; Donnez à votre évaluation un nom descriptif. Exemple : <code>2026 Annual Security Assessment - ACME Corp</code></li>
                <li><span class="field-label">Description</span> &mdash; Facultatif. Une courte note sur l'objet de cette évaluation.</li><li><span class="field-label">Type</span> &mdash; Sélectionnez le type d'évaluation :
                    <ul>
                        <li><strong>Initiale</strong> &mdash; Votre toute première évaluation (recommandée pour les nouveaux utilisateurs)</li>
                        <li><strong>Périodique</strong> &mdash; Une évaluation récurrente régulière (par ex., revue annuelle)</li>
                        <li><strong>Ciblée</strong> &mdash; Une évaluation focalisée sur un domaine spécifique</li>
                        <li><strong>Pré-audit</strong> &mdash; Préparation avant un audit formel</li>
                        <li><strong>Certification</strong> &mdash; Évaluation à des fins de certification (par ex., SOC 2 Type II)</li>
                    </ul>
                </li>
                <li><span class="field-label">Périmètre</span> &mdash; Sélectionnez ou décrivez le périmètre organisationnel. Cela définit la partie de votre organisation qui est évaluée (par ex., « Tous les systèmes informatiques » ou « Infrastructure cloud »).</li>
                <li><span class="field-label">Auditeur principal</span> : sélectionnez la personne qui dirige cette évaluation. La liste déroulante n'affiche que les utilisateurs des groupes Administrateur ou Cyber GRC. Un auditeur principal dont le compte a été désactivé reste sélectionné jusqu'à ce que vous en choisissiez un autre.</li>
                <li><span class="field-label">Début prévu</span> et <span class="field-label">Fin prévue</span> : les dates auxquelles vous prévoyez de commencer et de terminer.</li>
            </ul>
        </li>
        <li>Cliquez sur <span class="btn-label">Créer l'évaluation</span>.</li>
        <li>Votre nouvelle évaluation est créée avec le statut <span class="status-label">Brouillon</span>. Vous pouvez maintenant commencer à répondre aux questions.</li>
    </ol>

    <div class="example-box">
        <strong>Exemple :</strong> Vous réalisez la première revue annuelle de sécurité de votre organisation.<br><br>
        &bull; Titre : <code>2026 Annual Security Assessment</code><br>
        &bull; Type : <code>Initiale</code><br>
        &bull; Périmètre : <code>Tous les systèmes informatiques de l'entreprise</code><br>
        &bull; Auditeur principal : <code>Jane Smith</code><br>
        &bull; Date de début : <code>1er mars 2026</code><br>
        &bull; Date de fin : <code>30 avril 2026</code>
    </div>

    <h3>Statuts d'évaluation</h3>
    <table class="doc-table">
        <tr><th>Statut</th><th>Signification</th></tr>
        <tr><td><span class="status-label">Brouillon</span></td><td>L'évaluation a été créée mais le travail n'a pas encore commencé. Les questions peuvent être répondues.</td></tr>
        <tr><td><span class="status-label">En cours</span></td><td>Évaluation active &mdash; les membres de l'équipe répondent aux questions et importent des preuves.</td></tr>
        <tr><td><span class="status-label">En revue</span></td><td>Toutes les questions ont reçu une réponse &mdash; un auditeur principal ou un validateur examine les réponses.</td></tr>
        <tr><td><span class="status-label">Terminée</span></td><td>L'évaluation est achevée. Une évaluation terminée ne peut pas être supprimée.</td></tr>
        <tr><td><span class="status-label">Archivée</span></td><td>Évaluation historique conservée pour les archives. Plus active. Cliquez sur <span class="btn-label">Désarchiver</span> pour la rétablir avec le statut qu'elle avait auparavant.</td></tr>
    </table>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment.png" alt="Assessment list on the Assessment Questionnaire page" loading="lazy">
        <figcaption><strong>Module GRC &rarr; Questionnaire d'évaluation.</strong> Chaque évaluation est listée avec sa référence, son titre, son type, son statut, l'auditeur principal, le score CSF actuel et le pourcentage de conformité, ainsi que la date prévue. Utilisez <span class="btn-label">Nouvelle évaluation</span> pour en commencer une, ou <span class="btn-label">Ouvrir</span> pour continuer à répondre à une évaluation existante. Les onglets de statut en haut filtrent la liste.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step2">
    <h2>Étape 2 : Répondre aux questions d'évaluation</h2>
    <p>Une fois que vous avez créé une évaluation, vous devez répondre aux 173 questions de sécurité unifiées. Chaque question appartient à l'un des 15 domaines de sécurité.</p>

    <h3>Les 15 domaines de sécurité</h3>
    <table class="doc-table">
        <tr><th>Code</th><th>Nom du domaine</th><th>Questions</th><th>Ce qu'il couvre</th></tr>
        <tr><td><code>GOV</code></td><td>Gouvernance &amp; Leadership</td><td>12</td><td>Direction du programme de sécurité, stratégie, budget, reporting au conseil</td></tr>
        <tr><td><code>IAM</code></td><td>Gestion des identités &amp; des accès</td><td>14</td><td>Comptes utilisateurs, authentification, contrôles d'accès, accès privilégiés</td></tr>
        <tr><td><code>DSP</code></td><td>Sécurité des données &amp; Confidentialité</td><td>12</td><td>Classification des données, chiffrement, confidentialité, prévention des pertes de données</td></tr>
        <tr><td><code>EPS</code></td><td>Sécurité des terminaux &amp; des plateformes</td><td>10</td><td>Ordinateurs portables, serveurs, appareils mobiles, mises à jour, EDR</td></tr>
        <tr><td><code>NET</code></td><td>Sécurité réseau</td><td>11</td><td>Pare-feu, segmentation, VPN, sécurité DNS, Wi-Fi</td></tr>
        <tr><td><code>APS</code></td><td>Sécurité des applications</td><td>10</td><td>Développement sécurisé, revues de code, sécurité des API, WAF</td></tr>
        <tr><td><code>OPS</code></td><td>Opérations de sécurité</td><td>12</td><td>SIEM, journalisation, surveillance, analyse des vulnérabilités, SOC</td></tr>
        <tr><td><code>INC</code></td><td>Gestion des incidents</td><td>10</td><td>Plans de réponse aux incidents, exercices de simulation, notification de violation</td></tr>
        <tr><td><code>SCM</code></td><td>Chaîne d'approvisionnement &amp; Tiers</td><td>10</td><td>Gestion des fournisseurs, risque de la chaîne d'approvisionnement, contrats</td></tr>
        <tr><td><code>PHY</code></td><td>Physique &amp; Environnemental</td><td>8</td><td>Centres de données, badges d'accès, vidéosurveillance, contrôles environnementaux</td></tr>
        <tr><td><code>HRS</code></td><td>Sécurité des ressources humaines</td><td>10</td><td>Vérifications des antécédents, formation à la sécurité, procédures de départ</td></tr>
        <tr><td><code>BCP</code></td><td>Continuité des activités</td><td>10</td><td>Sauvegarde, reprise après sinistre, tests du PCA, RTO/RPO</td></tr>
        <tr><td><code>CRY</code></td><td>Cryptographie &amp; Gestion des clés</td><td>8</td><td>Normes de chiffrement, rotation des clés, gestion des certificats</td></tr>
        <tr><td><code>CMP</code></td><td>Conformité &amp; Assurance</td><td>9</td><td>Conformité réglementaire, audit interne, préparation à l'audit externe</td></tr>
        <tr><td><code>AIG</code></td><td>Gouvernance et fiabilité de l'IA</td><td>27</td><td>Politiques et inventaire de l'IA, gestion des risques liés à l'IA, équité, transparence, IA de tiers</td></tr>
    </table>

    <h3>Comment répondre aux questions</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Évaluation &amp; Audit</span> &rarr; <span class="menu-label">Questionnaire d'évaluation</span>.</li>
        <li>Trouvez votre évaluation dans la liste et cliquez sur <span class="btn-label">Ouvrir</span>.</li>
        <li>Vous verrez les 15 domaines de sécurité présentés sous forme d'une rangée d'onglets (GOV, IAM, DSP, etc.). Cliquez sur un onglet pour voir les questions de ce domaine, ou sur <strong>Tous les domaines</strong> pour voir toutes les questions.</li>
        <li>Pour chaque question, vous devez fournir deux informations :
            <ul>
                <li><span class="field-label">Niveau de maturité</span> &mdash; Quel est le niveau de maturité de la mise en œuvre de ce contrôle par votre organisation ? L'échelle est de 1&ndash;4 par défaut, ou de 1&ndash;5 lorsqu'un modèle de maturité personnalisé est configuré (voir <a href="#admin-risk-scoring">Modèles de maturité configurables</a>). Niveaux par défaut :
                    <ul>
                        <li><strong>1 &mdash; Initial :</strong> Aucun processus formel. Réalisé de manière incohérente ou pas du tout.</li>
                        <li><strong>2 &mdash; En développement :</strong> Certains processus existent mais ne sont pas suivis de manière cohérente. Partiellement documenté.</li>
                        <li><strong>3 &mdash; Défini :</strong> Des processus formels et documentés sont en place et suivis de manière cohérente.</li>
                        <li><strong>4 &mdash; Géré :</strong> Les processus sont mesurés, surveillés et continuellement améliorés.</li>
                    </ul>
                </li>
                <li><span class="field-label">Statut de conformité</span> &mdash; Votre statut de conformité pour cette question :
                    <ul>
                        <li><strong>Conforme</strong> &mdash; Entièrement mis en œuvre et satisfait à l'exigence</li>
                        <li><strong>Partiel</strong> &mdash; Partiellement mis en œuvre ; des lacunes subsistent</li>
                        <li><strong>Non conforme</strong> &mdash; Non mis en œuvre ou ne satisfait pas à l'exigence</li>
                        <li><strong>Non applicable</strong> &mdash; Cette question ne s'applique pas à votre organisation</li>
                    </ul>
                </li>
            </ul>
        </li>
        <li>Facultativement, ajoutez des <span class="field-label">Notes</span> pour expliquer votre réponse. Ceci est fortement recommandé &mdash; les auditeurs voudront voir votre raisonnement.</li>
        <li>Vos réponses sont <strong>sauvegardées automatiquement</strong> au fur et à mesure. Vous n'avez pas besoin de cliquer sur un bouton de sauvegarde. Si vous modifiez une réponse déjà validée, elle repasse au statut En attente afin de pouvoir être vérifiée à nouveau.</li>
        <li>Continuez à répondre aux questions dans les 15 domaines. Vous n'avez pas besoin de tout terminer en une seule session &mdash; revenez à tout moment pour reprendre.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Conseil &mdash; La maturité conduit à la conformité :</strong> Lorsque vous définissez un niveau de maturité, le système peut automatiquement déduire le statut de conformité : Maturité 3-4 = Conforme, Maturité 2 = Partiel, Maturité 1 = Non conforme. Vous pouvez le remplacer si nécessaire.
    </div>

    <div class="callout callout-warning">
        <strong>Important :</strong> Chaque question à laquelle vous répondez est mappée aux exigences de plusieurs référentiels. Par exemple, répondre à une question sur l'« Authentification multifacteur » (dans le domaine IAM) met à jour simultanément vos scores de conformité pour SOC 2, ISO 27001, PCI DSS, NIST CSF et CMMC. Vous n'avez jamais besoin de répondre deux fois au même concept.
    </div>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment-questions.png" alt="Answering questions in the assessment questionnaire" loading="lazy">
        <figcaption><strong>Répondre au questionnaire.</strong> L'en-tête suit la <em>Progression</em>, la <em>Maturité CSF</em> en direct et la <em>Conformité</em> au fur et à mesure. Les onglets de domaine (GOV, IAM, DSP, &hellip;) affichent chacun le score actuel de ce domaine ; cliquez sur l'un d'eux pour accéder à ses questions. Pour chaque question, vous définissez un niveau de <strong>Maturité</strong> (1&ndash;4 par défaut, ou 1&ndash;5 avec une échelle personnalisée configurée) et un statut de <strong>Conformité</strong> &mdash; les réponses sont sauvegardées automatiquement. Utilisez <span class="btn-label">Afficher les questions sans réponse</span> pour trouver ce qui reste.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step3">
    <h2>Étape 3 : Importer des preuves</h2>
    <p>Les preuves démontrent que vos réponses sont exactes. Les auditeurs s'attendent à voir des preuves pour chaque affirmation de conformité. Les preuves peuvent inclure des captures d'écran, des exports de configuration, des documents de politique, des journaux d'audit, des certificats, et plus encore.</p>

    <h3>Comment importer des preuves lors d'une évaluation</h3>
    <ol class="steps">
        <li>Lors de la réponse à une question dans le <span class="menu-label">Questionnaire d'évaluation</span>, cliquez sur <span class="btn-label">Notes</span> pour cette question. Le panneau qui s'ouvre contient une section <strong>Pièces justificatives</strong>.</li>
        <li>Sélectionnez un fichier depuis votre ordinateur. Les types pris en charge incluent PDF, images (PNG, JPG), documents Word, feuilles de calcul Excel et fichiers texte.</li>
        <li>Cliquez sur <span class="btn-label">Téléverser</span>.</li>
        <li>Le nom du fichier devient le titre de la preuve ; donnez donc au fichier un nom clair avant de le téléverser (par ex., « Capture d'écran de configuration MFA - Console Admin Okta.png »).</li>
        <li>La preuve est automatiquement liée à la question d'évaluation en cours.</li>
        <li>Vous pouvez importer plusieurs fichiers de preuves par question.</li>
    </ol>

    <div class="callout callout-success">
        <strong>Sécurité :</strong> Tous les fichiers de preuves importés sont chiffrés (AES-256-CBC) avant d'être stockés dans la base de données. Lorsque vous téléchargez des preuves, elles sont déchiffrées à la volée. Cela garantit que les documents de conformité sensibles sont protégés au repos.
    </div>

    <h3>Bibliothèque de preuves</h3>
    <p>Vous pouvez également gérer les preuves séparément via <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Preuves &amp; Surveillance</span> &rarr; <span class="menu-label">Bibliothèque de preuves</span>. Cette page affiche toutes les preuves de toutes les évaluations et contrôles, avec filtrage par type, statut et date d'expiration.</p>
</div>


<div class="doc-section" id="grc-step4">
    <h2>Étape 4 : Consulter vos scores de conformité</h2>
    <p>Au fur et à mesure que vous répondez aux questions, la plateforme calcule en temps réel votre pourcentage de conformité pour chaque référentiel.</p>

    <h3>Consulter les scores sur la page Référentiels</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Conformité</span> &rarr; <span class="menu-label">Référentiels</span>.</li>
        <li>En haut de la page, vous verrez un menu déroulant <span class="field-label">Évaluation</span>. Sélectionnez l'évaluation pour laquelle vous souhaitez voir les scores. Par défaut, l'évaluation la plus récente est sélectionnée.</li>
        <li>En dessous du menu déroulant, vous verrez des cartes de référentiels &mdash; une pour chaque référentiel de conformité auquel des questions sont mappées. Chaque carte affiche :
            <ul>
                <li>Un <strong>graphique en anneau</strong> montrant la <strong>Préparation selon les questions</strong> (par ex., 75 %), avec les nombres sur lesquels elle repose indiqués en dessous</li>
                <li>Le <strong>code et le nom du référentiel</strong> (par ex., « SOC2 &mdash; SOC 2 Type II »)</li>
                <li>Le score de <strong>maturité moyenne</strong> (si des données de maturité existent, affiché par ex. sous la forme « 3,50 / 4,00 »)</li>
                <li>Compteurs de métriques : <strong>Conforme</strong>, <strong>Partiel</strong>, <strong>Non conforme</strong> et <strong>Questions mappées</strong></li>
            </ul>
        </li>
        <li>Cliquez sur n'importe quelle carte de référentiel pour ouvrir le <strong>Rapport de conformité</strong> détaillé pour ce référentiel.</li>
    </ol>

    <h3>Calcul du pourcentage de conformité</h3>
    <p>Le pourcentage de conformité est calculé comme suit :</p>
    <div class="example-box">
        <strong>Formule :</strong> <code>(Conforme + Partiel &times; 0,5) &divide; Réponses mappées applicables &times; 100</code><br><br>
        &bull; Les réponses <strong>Conformes</strong> comptent pour 100 % d'accomplissement<br>
        &bull; Les réponses <strong>Partielles</strong> comptent pour 50 % d'accomplissement<br>
        &bull; Les réponses <strong>Non applicables</strong> sont exclues du calcul<br>
        &bull; Les réponses <strong>Non conformes</strong> et <strong>Non évaluées</strong> comptent pour 0 %
    </div><p>La carte du référentiel compte chaque réponse à une question mappée au référentiel. Le Rapport de conformité note chaque exigence ; son pourcentage peut donc être différent de celui de la carte.</p>

    <h3>Référentiels actuellement pris en charge</h3>
    <table class="doc-table">
        <tr><th>Référentiel</th><th>Version</th><th>Questions mappées</th></tr>
        <tr><td>NIST Cybersecurity Framework (CSF)</td><td>2.0</td><td>146</td></tr>
        <tr><td>ISO/IEC 27001</td><td>2022</td><td>146</td></tr>
        <tr><td>SOC 2 Type II</td><td>2017</td><td>146</td></tr>
        <tr><td>PCI DSS</td><td>4.0</td><td>132</td></tr>
        <tr><td>CMMC / NIST 800-171</td><td>v2.0</td><td>97</td></tr>
        <tr><td>CIS Controls</td><td>v8</td><td>95</td></tr>
        <tr><td>NIST SP 800-171</td><td>Rev 2</td><td>90</td></tr>
        <tr><td>HIPAA Security Rule</td><td>2013</td><td>61</td></tr>
        <tr><td>NIST AI Risk Management Framework</td><td>1.0</td><td>43</td></tr>
        <tr><td>Sarbanes-Oxley Act (SOX)</td><td>2002</td><td>19</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-step5">
    <h2>Étape 5 : Générer un rapport de conformité par référentiel</h2>
    <p>Une fois que vous avez répondu aux questions, vous pouvez générer un rapport de conformité détaillé pour n'importe quel référentiel. Ce rapport est adapté au partage avec des auditeurs, des régulateurs ou la direction.</p>

    <h3>Comment générer un rapport</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Conformité</span> &rarr; <span class="menu-label">Référentiels</span>.</li>
        <li>Sélectionnez votre évaluation dans le menu déroulant <span class="field-label">Évaluation</span> en haut.</li>
        <li>Cliquez sur la carte du référentiel sur lequel vous souhaitez faire un rapport (par ex., « SOC2 &mdash; SOC 2 Type II »).</li>
        <li>La page <strong>Rapport de conformité par référentiel</strong> s'ouvre et affiche :
            <ul>
                <li><strong>En-tête du rapport</strong> &mdash; Nom du référentiel, titre de l'évaluation, type, statut, périmètre, auditeur principal, dates et <strong>Couverture des exigences</strong>, avec les nombres sur lesquels elle repose et le nombre d'exigences sans question mappée</li>
                <li><strong>Statistiques récapitulatives</strong> &mdash; Cartes cliquables affichant le total des exigences, les compteurs Conforme, Partiel, Non conforme, Non évalué et N/A</li>
                <li><strong>Cartes d'exigences</strong> &mdash; Une carte par exigence du référentiel, affichant la référence de l'exigence, le titre, le badge de statut et toutes les questions mappées avec leurs réponses</li>
            </ul>
        </li>
        <li>Pour <strong>filtrer les exigences par statut</strong>, cliquez sur l'une des cartes de statistiques récapitulatives en haut. Par exemple, cliquez sur <strong>Non conforme</strong> pour n'afficher que les exigences non conformes. Cliquez à nouveau dessus (ou cliquez sur « Total des exigences ») pour tout afficher.</li>
        <li>Pour <strong>imprimer le rapport</strong>, cliquez sur le bouton <span class="btn-label">Imprimer le rapport</span> en haut. La boîte de dialogue d'impression de votre navigateur s'ouvrira. Vous pouvez imprimer sur papier ou sélectionner « Enregistrer au format PDF » pour créer un fichier PDF.</li>
    </ol>

    <h3>Ce que chaque carte d'exigence affiche</h3>
    <p>Pour chaque exigence dans le rapport, vous verrez :</p>
    <ul>
        <li><strong>Référence de l'exigence</strong> &mdash; Le numéro de référence officiel (par ex., « CC6.1 » pour SOC 2)</li>
        <li><strong>Titre de l'exigence</strong> &mdash; Ce que dit l'exigence</li>
        <li><strong>Badge de statut</strong> &mdash; Code couleur : vert (Conforme), ambre (Partiel), rouge (Non conforme), gris (Non évalué / N/A)</li>
        <li><strong>Questions mappées</strong> &mdash; Chaque question mappée à cette exigence, affichant :
            <ul>
                <li>Référence et texte de la question</li>
                <li>Niveau de maturité (1-4) avec une barre visuelle</li>
                <li>Statut de conformité</li>
                <li>Statut de validation (En attente, Validé, Rejeté, Nécessite une révision)</li>
                <li>Nom de l'évaluateur et date</li>
                <li>Force du mapping (Exact, Fort, Partiel, Connexe)</li>
                <li>Notes de l'évaluateur</li>
                <li>Notes de validation</li>
                <li>Pièces jointes de preuves (avec liens de téléchargement)</li>
            </ul>
        </li>
    </ul>
</div>


<div class="doc-section" id="grc-fairscore">
    <h2>Tableau de bord du score de maturité CSF</h2>
    <p>La page <strong>Score de maturité CSF</strong> fournit un tableau de bord visuel montrant la maturité de votre organisation dans les 15 domaines de sécurité, aligné sur le NIST Cybersecurity Framework.</p>

    <h3>Comment y accéder</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Évaluation &amp; Audit</span> &rarr; <span class="menu-label">Score de maturité CSF</span>.</li>
        <li>Si vous avez plusieurs évaluations, sélectionnez celle souhaitée dans le menu déroulant.</li>
        <li>La page affiche :
            <ul>
                <li><strong>Score FAIR global</strong> &mdash; Un score de maturité moyen pondéré sur tous les domaines</li>
                <li><strong>Graphique radar</strong> &mdash; Un graphique araignée/radar visuel représentant vos scores sur les 15 domaines</li>
                <li><strong>Cartes de score par domaine</strong> &mdash; Des cartes individuelles pour chaque domaine montrant la maturité moyenne, les questions répondues et la répartition de la conformité</li>
                <li><strong>Préparation par référentiel selon les questions</strong> &mdash; Des barres horizontales montrant, pour chaque référentiel, combien de questions mappées sont satisfaites</li>
                <li><strong>Carte thermique des risques</strong> &mdash; Les risques actifs par probabilité et impact, avec un lien vers le Registre des risques complet</li><li><strong>Analyse des écarts - Principaux constats</strong> &mdash; Un tableau des questions dont la réponse est Partiel ou Non conforme et des exigences de référentiel que chacune affecte</li>
            </ul>
        </li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grc-fairscore.png" alt="CSF Maturity Score dashboard with radar chart" loading="lazy">
        <figcaption><strong>Module GRC &rarr; Score de maturité CSF.</strong> Les quatre tuiles principales &mdash; <em>Score de maturité CSF</em> (échelle 1&ndash;4), <em>Taux de conformité</em>, <em>Questions répondues</em> et <em>Écarts trouvés</em> &mdash; résument votre posture en un coup d'œil. Le <strong>Radar de maturité des domaines de sécurité</strong> représente les 15 domaines, et la liste à droite donne le score moyen exact de chaque domaine. Choisissez l'évaluation souhaitée dans le menu déroulant en haut.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-gaps">
    <h2>Analyse des écarts</h2>
    <p>La page <strong>Analyse des écarts</strong> regroupe toutes les faiblesses identifiées lors d'une évaluation &mdash; toutes les questions répondues <strong>Non conforme</strong> ou <strong>Partiel</strong> &mdash; en une seule liste de travail priorisée. Elle répond à la question « où sommes-nous en retard, et qu'affecte chaque lacune ? »</p>

    <h3>Comment y accéder</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Évaluation &amp; Audit</span> &rarr; <span class="menu-label">Écarts</span>.</li>
        <li>Sélectionnez l'évaluation que vous souhaitez analyser dans le menu déroulant <span class="field-label">Évaluation</span>.</li>
    </ol>

    <h3>Ce que la page affiche</h3>
    <p>Quatre tuiles récapitulatives en haut comptent vos <strong>Écarts totaux</strong>, <strong>Non conformes</strong>, <strong>Partiels</strong> et les écarts <strong>Avec risque associé</strong>. En dessous, chaque écart est listé sous forme de ligne avec :</p>
    <ul>
        <li><strong>Gravité</strong> &mdash; un badge : <em>Non conforme</em> (rouge) ou <em>Partiel</em> (ambre).</li>
        <li><strong>Domaine</strong> et <strong>Réf.</strong> &mdash; le domaine de sécurité et la référence exacte de la question (par ex., <code>GOV-08</code>).</li>
        <li><strong>Constatation</strong> &mdash; le texte de la question décrivant ce qui manque.</li>
        <li><strong>Impact sur les référentiels</strong> &mdash; des badges pour chaque exigence de référentiel affectée par cet écart, afin que vous puissiez voir d'un coup d'œil si une seule correction améliore simultanément SOC 2, ISO 27001, PCI DSS, et plus encore.</li>
        <li><strong>Risque</strong> &mdash; si un risque a été enregistré pour cet écart, et une action <span class="btn-label">Voir</span> pour ouvrir le détail complet.</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/grc-gaps.png" alt="Gap Analysis page listing non-conforming and partial findings" loading="lazy">
        <figcaption><strong>Module GRC &rarr; Écarts.</strong> Chaque réponse non conforme ou partielle devient un écart. La colonne <strong>Impact sur les référentiels</strong> montre quelles exigences de chaque référentiel l'écart touche &mdash; combler un écart peut améliorer plusieurs référentiels en même temps.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-frameworks">
    <h2>Page Référentiels</h2>
    <p>La page <strong>Référentiels</strong> est votre centre névralgique pour voir le statut de conformité sur tous les référentiels pris en charge. Elle affiche les données de conformité issues des évaluations.</p>

    <h3>Comment l'utiliser</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Conformité</span> &rarr; <span class="menu-label">Référentiels</span>.</li>
        <li>Sélectionnez une évaluation dans le menu déroulant <span class="field-label">Évaluation</span>. La page affiche par défaut votre évaluation la plus récente.</li>
        <li>La page affiche les cartes de référentiels en grille. Seuls les référentiels avec des questions mappées apparaissent. Chaque carte affiche la <strong>Préparation selon les questions</strong> (le pourcentage de questions mappées qui sont satisfaites), le score de maturité et les compteurs de métriques.</li>
        <li>Cliquez sur une carte de référentiel pour ouvrir le rapport de conformité détaillé.</li>
    </ol>

    <figure class="doc-figure">
        <img src="app/docs/grc-frameworks.png" alt="Compliance Frameworks page with per-framework compliance cards" loading="lazy">
        <figcaption><strong>Module GRC &rarr; Référentiels.</strong> Les tuiles du haut comptent vos référentiels, la préparation moyenne, le total des exigences et combien <em>nécessitent attention</em>. Chaque carte affiche l'anneau de conformité d'un référentiel, sa maturité moyenne et la répartition Conforme / Partiel / Non conforme / Questions mappées. Cliquez sur n'importe quelle carte pour ouvrir le rapport de conformité complet de ce référentiel. Le pourcentage de la carte mesure la préparation par questions : combien de questions mappées sont satisfaites. Le rapport compte les exigences, les deux chiffres diffèrent donc.</figcaption>
    </figure>

    <h3>Arborescence des exigences du référentiel</h3>
    <p>Chaque référentiel dispose également d'une liste d'exigences. Pour l'ouvrir, ouvrez le rapport de conformité d'un référentiel et cliquez sur <span class="btn-label">Retour au référentiel</span>. (Si vous n'avez pas encore d'évaluation, cliquer sur une carte de référentiel ouvre aussi cette liste.) La liste affiche toutes les exigences du référentiel avec leur référence, leur titre, leur description et les contrôles qui leur sont mappés. Les administrateurs et les utilisateurs Cyber GRC peuvent ajouter et modifier des exigences ici.</p>
</div>


<div class="doc-section" id="grc-controls">
    <h2>Contrôles internes</h2>
    <p>Les <strong>Contrôles internes</strong> sont les mesures de sécurité spécifiques que votre organisation a mises en place. Exemples : « Authentification multifacteur sur tous les systèmes », « Sauvegardes chiffrées quotidiennes », « Tests de pénétration annuels ».</p>

    <h3>Comment créer un contrôle</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Conformité</span> &rarr; <span class="menu-label">Contrôles internes</span>.</li>
        <li>Cliquez sur <span class="btn-label">+ Nouveau contrôle</span>.</li>
        <li>Remplissez les champs :
            <ul>
                <li><span class="field-label">Titre</span> : un nom court (par exemple « MFA pour tous les comptes utilisateurs »)</li>
                <li><span class="field-label">Description</span> : ce que fait ce contrôle</li>
                <li><span class="field-label">Type</span> : Préventif, Détectif, Correctif ou Directif</li>
                <li><span class="field-label">Catégorie</span> : Technique, Administratif ou Physique</li>
                <li><span class="field-label">Statut</span> : Planifié, En cours, Mis en œuvre ou Sans objet</li>
                <li><span class="field-label">Responsable</span> : la personne responsable (membres Administrateur et Cyber GRC)</li>
                <li><span class="field-label">Fréquence</span> : la périodicité d'exécution du contrôle (Continue, Quotidienne, Hebdomadaire, Mensuelle, Trimestrielle, Annuelle ou Ponctuelle)</li>
                <li><span class="field-label">Niveau de risque</span> : Faible, Moyen, Élevé ou Critique</li>
            </ul>
        </li>
        <li>Cliquez sur <span class="btn-label">Créer un contrôle</span>.</li>
        <li>Ouvrez le contrôle et utilisez <span class="btn-label">Ajouter un mappage</span> pour relier les exigences du référentiel qu'il satisfait, avec une couverture complète ou partielle. Un même contrôle peut couvrir des exigences de plusieurs référentiels.</li>
    </ol>

    <div class="callout callout-success">
        <strong>Avantage clé &mdash; Mapping multi-référentiels :</strong> Un seul contrôle comme « MFA » peut satisfaire simultanément les exigences de SOC 2 (CC6.1), ISO 27001 (A.8.5), PCI DSS (8.4.2) et NIST CSF (PR.AC-7). Mappez-le une fois et il couvre tous les référentiels.
    </div>
</div>


<div class="doc-section" id="grc-crosswalk">
    <h2>Correspondance des référentiels</h2>
    <p>La <strong>Correspondance des référentiels</strong> montre comment la conformité avec un référentiel fournit automatiquement une couverture pour un autre. Par exemple, si vous êtes conforme SOC 2, quelle partie d'ISO 27001 couvrez-vous déjà ?</p>

    <h3>Comment l'utiliser</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Conformité</span> &rarr; <span class="menu-label">Correspondance des référentiels</span>.</li>
        <li>Sélectionnez un <span class="field-label">Référentiel source</span> (le référentiel que vous avez déjà complété, par ex., « SOC 2 »).</li>
        <li>Sélectionnez un <span class="field-label">Référentiel cible</span> (le référentiel auquel vous souhaitez vous comparer, par ex., « ISO 27001 »).</li>
        <li>Cliquez sur <span class="btn-label">Générer la correspondance</span>. La page montre quelles exigences cibles sont couvertes par vos contrôles sources et lesquelles présentent des écarts.</li>
    </ol>
</div>


<div class="doc-section" id="grc-evidence">
    <h2>Bibliothèque de preuves</h2>
    <p>La <strong>Bibliothèque de preuves</strong> est un référentiel centralisé pour toutes les preuves de conformité de votre organisation.</p>

    <h3>Comment importer des preuves</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Preuves &amp; Surveillance</span> &rarr; <span class="menu-label">Bibliothèque de preuves</span>.</li>
        <li>Cliquez sur <span class="btn-label">+ Importer une preuve</span>.</li>
        <li>Renseignez <span class="field-label">Titre</span>, <span class="field-label">Type de preuve</span> (capture d'écran, document, certificat, configuration, rapport, etc.), <span class="field-label">Description</span> et, si la preuve expire, <span class="field-label">Valide jusqu'au (facultatif)</span>.</li>
        <li>Sélectionnez le fichier à téléverser ou saisissez un lien vers l'emplacement où la preuve est conservée.</li>
        <li>Cliquez sur <span class="btn-label">Téléverser une preuve</span>. Le fichier est chiffré et stocké de manière sécurisée.</li>
        <li>Vous pouvez ensuite relier cette preuve à des contrôles ou à des réponses d'évaluation précis.</li>
    </ol>

    <h3>Statuts des preuves</h3>
    <table class="doc-table">
        <tr><th>Statut</th><th>Signification</th></tr>
        <tr><td><strong>Actuelle</strong></td><td>Preuve active et valide</td></tr>
        <tr><td><strong>Expirée</strong></td><td>Passé sa date d'expiration &mdash; doit être renouvelée</td></tr>
        <tr><td><strong>Remplacée</strong></td><td>Remplacée par une preuve plus récente</td></tr>
        <tr><td><strong>Expire bientôt</strong></td><td>Valide, mais expire dans les 30 jours</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-policies">
    <h2>Gestion des politiques</h2>
    <p>La page <strong>Politiques</strong> fournit un cycle de vie complet des politiques &mdash; de la rédaction à l'approbation, à la publication et à la révision périodique.</p>

    <h3>Comment créer une politique</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Gestion des politiques</span> &rarr; <span class="menu-label">Politiques</span>.</li>
        <li>Cliquez sur <span class="btn-label">+ Nouvelle politique</span>.</li>
        <li>Renseignez le titre, la catégorie (Sécurité, Confidentialité, Conformité, Contrôle d'accès, Réponse aux incidents, Continuité d'activité, RH, Informatique, Opérations ou Autre) et le nombre de mois pouvant s'écouler entre deux revues.</li>
        <li>Rédigez le contenu de la politique. La mise en forme Markdown est prise en charge. La page l'affiche mis en forme. Le responsable reçoit un e-mail lorsque la révision est due dans les 30 jours ou en retard, au plus une fois par semaine.</li>
        <li>Cliquez sur <span class="btn-label">Créer une politique</span>. La politique démarre au statut <span class="status-label">Brouillon</span>.</li>
        <li>Lorsqu'elle est prête, faites-la passer par <strong>Examen</strong> &rarr; <strong>Approuvée</strong> &rarr; <strong>Publiée</strong>. Les lecteurs peuvent alors en accuser réception.</li>
    </ol>

    <h3>Cycle de vie d'une politique</h3>
    <p><span class="status-label">Brouillon</span> &rarr; <span class="status-label">Révision</span> &rarr; <span class="status-label">Approuvée</span> &rarr; <span class="status-label">Publiée</span> &rarr; (Révision périodique ou <span class="status-label">Retirée</span>)</p><p>Les détails d'une politique (titre, catégorie, responsable, fréquence de révision) peuvent être modifiés sans nouvelle version. Une nouvelle fréquence déplace la prochaine date de révision.</p>
</div>


<div class="doc-section" id="grc-audits">
    <h2>Audits &amp; Constatations</h2>
    <p>La page <strong>Audits</strong> gère le cycle de vie complet de l'audit &mdash; de la planification aux travaux sur le terrain, aux constatations, à la remédiation et à la clôture.</p>

    <h3>Comment créer un audit</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Évaluation &amp; Audit</span> &rarr; <span class="menu-label">Audits</span>.</li>
        <li>Cliquez sur <span class="btn-label">+ Nouvel audit</span>.</li>
        <li>Renseignez le titre, le type (Interne, Externe, Certification, Surveillance, Préparation), <span class="field-label">Référentiel</span>, <span class="field-label">Auditeur principal</span>, <span class="field-label">Début prévu</span> et <span class="field-label">Fin prévue</span>.</li>
        <li>Cliquez sur <span class="btn-label">Créer un audit</span>. Le rapport d'audit s'ouvre avec un texte type ; <span class="btn-label">Rédiger avec l'IA</span> rédige un brouillon si une plateforme d'IA est configurée.</li>
    </ol>

    <h3>Enregistrement des constatations</h3>
    <p>Les constatations sont conservées dans leur audit ; il n'existe pas de page distincte pour les constatations.</p>
    <ol class="steps">
        <li>Ouvrez un audit et cliquez sur <span class="btn-label">Ajouter une constatation</span>.</li>
        <li>Renseignez <span class="field-label">Titre de la constatation</span>, <span class="field-label">Gravité</span> (Informationnelle, Faible, Moyenne, Élevée, Critique), <span class="field-label">Type de constatation</span> (Non-conformité, Observation, Opportunité, Point fort) et <span class="field-label">Description</span>.</li>
        <li>Reliez la constatation à une exigence ou à un contrôle associé.</li>
        <li>Sous <strong>Plans de remédiation</strong>, attribuez la correction à une personne avec une date cible.</li>
        <li>Suivez la constatation jusqu'à ce qu'elle soit <strong>Vérifiée et clôturée</strong>, ou enregistrez-la comme <strong>Risque accepté</strong>.</li>
    </ol>

    <h3>Statuts d'audit</h3>
    <table class="doc-table">
        <tr><th>Statut</th><th>Signification</th></tr>
        <tr><td><strong>Planification</strong></td><td>Définition du périmètre, des objectifs et du calendrier</td></tr>
        <tr><td><strong>Travaux sur le terrain</strong></td><td>Tests actifs, examen des preuves et entretiens</td></tr>
        <tr><td><strong>Rédaction du rapport</strong></td><td>Rédaction du rapport d'audit et documentation des constatations</td></tr>
        <tr><td><strong>Remédiation</strong></td><td>Les constatations ont été rapportées ; l'équipe corrige les problèmes</td></tr>
        <tr><td><strong>Clôturé</strong></td><td>Toutes les constatations résolues et l'audit est complet</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-risks">
    <h2>Registre des risques</h2>
    <p>Le <strong>Registre des risques</strong> suit les risques organisationnels avec une notation de probabilité/impact, des plans de traitement et des liens vers les contrôles.</p>

    <h3>Comment ajouter un risque</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Évaluation &amp; Audit</span> &rarr; <span class="menu-label">Registre des risques</span>.</li>
        <li>Cliquez sur <span class="btn-label">+ Nouveau risque</span>.</li>
        <li>Renseignez <span class="field-label">Titre du risque</span>, <span class="field-label">Description</span> et <span class="field-label">Catégorie</span> (Stratégique, Opérationnel, Financier, Conformité, Réputationnel, Technologique, Tiers).</li>
        <li>Définissez <span class="field-label">Probabilité</span> (Rare, Improbable, Possible, Probable, Presque certain) et <span class="field-label">Impact</span> (Insignifiant, Mineur, Modéré, Majeur, Catastrophique).</li>
        <li>Le système calcule le <strong>Score de risque inhérent</strong> (Probabilité &times; Impact, sur une échelle de 1 à 25).</li>
        <li>Sélectionnez un <span class="field-label">Traitement</span> : Accepter, Atténuer, Transférer ou Éviter.</li>
        <li>Reliez les contrôles internes qui atténuent le risque et saisissez le <strong>Score de risque résiduel</strong> qui subsiste. S'il est laissé vide, il est identique au score inhérent.</li>
    </ol>
</div>


<div class="doc-section" id="grc-monitors">
    <h2>Moniteurs continus</h2>
    <p>Les <strong>Moniteurs continus</strong> sont des vérifications automatisées qui contrôlent vos contrôles de sécurité selon un calendrier (horaire, quotidien, hebdomadaire ou mensuel).</p>

    <h3>Comment créer un moniteur</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Preuves &amp; Surveillance</span> &rarr; <span class="menu-label">Moniteurs continus</span>.</li>
        <li>Cliquez sur <span class="btn-label">+ Nouveau moniteur</span>.</li>
        <li>Renseignez le nom du moniteur, le collecteur (ce qui est vérifié), la fréquence d'exécution (Horaire, Quotidienne, Hebdomadaire, Mensuelle) et les paramètres du collecteur au format JSON. Choisissez aussi l'intégration dont il lit les données : un moniteur ne peut pas être enregistré sans elle.</li>
        <li>Reliez le moniteur à un contrôle interne.</li>
        <li>Enregistrez-le. Un moniteur activé s'exécute automatiquement selon sa planification ; vous pouvez le désactiver à tout moment.</li>
        <li>Consultez les résultats (Réussi, Échec, Erreur, Avertissement) et l'historique d'exécution sur la page de détail du moniteur. Pour lancer une vérification immédiatement, cliquez sur <span class="btn-label">Exécuter maintenant</span> sur cette page et confirmez.</li>
    </ol>
</div>


<div class="doc-section" id="grc-tasks">
    <h2>Boîte de réception des tâches</h2>
    <p>La <strong>Boîte de réception des tâches</strong> affiche toutes les tâches GRC qui vous sont assignées dans toutes les évaluations. Les tâches sont créées lors des évaluations pour déléguer des travaux tels que la collecte de preuves, la remédiation, les révisions ou la documentation. Les administrateurs et l'équipe GRC peuvent annuler une tâche et la rouvrir plus tard.</p>

    <h3>Comment l'utiliser</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Évaluation &amp; Audit</span> &rarr; <span class="menu-label">Boîte de réception des tâches</span>.</li>
        <li>Vous verrez une liste de tâches qui vous sont assignées. Chaque tâche affiche : titre, type (Demande de preuve, Remédiation, Révision, Documentation, Mise en œuvre), priorité, date d'échéance et statut.</li>
        <li>Filtrez la liste par statut ou par priorité, et utilisez le nom <span class="field-label">Évaluation</span> de chaque tâche pour voir à quoi elle se rattache.</li>
        <li>Cliquez sur <span class="btn-label">Commencer le travail</span> lorsque vous commencez une tâche et sur <span class="btn-label">Marquer comme terminée</span> lorsqu'elle est achevée.</li>
    </ol>
</div>


<div class="doc-section" id="grc-dashboard">
    <h2>Tableau de bord GRC</h2>
    <p>Le <strong>Tableau de bord GRC</strong> est votre centre de commande de la conformité &mdash; une vue d'ensemble d'une seule page de l'ensemble de votre posture GRC.</p>

    <h3>Ce que le tableau de bord affiche</h3>
    <ul>
        <li><strong>Vue d'ensemble de la conformité aux référentiels</strong> et <strong>Préparation aux référentiels</strong> : pourcentages de conformité pour chaque référentiel</li>
        <li><strong>Statut de mise en œuvre des contrôles</strong> : nombre de contrôles mis en œuvre et nombre de contrôles planifiés</li>
        <li><strong>Preuves actuelles</strong> et <strong>Preuves expirant (30 j)</strong> : les preuves valides et les preuves à renouveler bientôt</li>
        <li><strong>Constats ouverts</strong> et <strong>Remédiation en retard</strong> : constats d'audit restant à corriger</li>
        <li><strong>Politiques à réviser</strong> : politiques dont la date de revue est arrivée</li>
        <li><strong>État de la surveillance continue</strong> : état de réussite ou d'échec des moniteurs continus</li>
    </ul>

    <h3>Comment y accéder</h3>
    <p>Accédez à <span class="menu-label">Module GRC</span> &rarr; <span class="menu-label">Conformité</span> &rarr; <span class="menu-label">Tableau de bord GRC</span>.</p>
</div>


<!-- ================================================================
     TPRM MODULE
     ================================================================ -->
<div class="doc-section" id="tprm-overview">
    <h2>Module TPRM : Qu'est-ce que la gestion des risques tiers ?</h2>
    <p>Chaque entreprise dépend de fournisseurs externes &mdash; prestataires cloud, prestataires de paie, plateformes marketing, consultants informatiques. Chaque fournisseur peut avoir accès à vos données ou systèmes. Le <strong>TPRM</strong> vous aide à répondre à la question : « Quel est le niveau de risque de chaque fournisseur, et protègent-ils nos données ? »</p>
    <ul>
        <li>Ajoutez et suivez tous vos fournisseurs en un seul endroit</li>
        <li>Attribuez un niveau de risque (Niveau 1 = risque le plus élevé, Niveau 3 = le plus faible)</li>
        <li>Envoyez des questionnaires de sécurité (évaluations) aux fournisseurs</li>
        <li>Notez automatiquement les fournisseurs en utilisant des services externes de notation de sécurité</li>
        <li>Réalisez une analyse quantitative des risques (FAIR) pour estimer les pertes financières potentielles</li>
        <li>Suivez les risques de quatrième partie (les fournisseurs de vos fournisseurs)</li>
        <li>Découvrir les applications SaaS non gérées (Shadow SaaS)</li>
        <li>Vérifier les fournisseurs au regard de la loi californienne sur la confidentialité et conserver leurs contrats, signatures et renouvellements (<a href="#legal-overview">La section Juridique</a>)</li>
    </ul>
</div>

<div class="doc-section" id="tprm-add-vendor">
    <h2>Ajouter un nouveau fournisseur</h2>
    <ol class="steps">
        <li>Dans la barre latérale gauche, développez <span class="menu-label">Module TPRM</span>, puis développez la section <span class="menu-label">Parties prenantes</span>.</li>
        <li>Cliquez sur <span class="menu-label">Nouvelle demande</span>. Cela ouvre le formulaire d'intégration conçu par votre administrateur. S'il y en a plusieurs, choisissez celui qui convient.</li>
        <li>Répondez aux questions obligatoires, signalées sur le formulaire. Les plus importantes sont :
            <ul>
                <li>La <strong>raison sociale</strong> de l'entreprise</li>
                <li>Le <strong>domaine principal</strong>, sans https:// (par exemple « acmecloud.com »). Les notations de sécurité l'utilisent pour trouver le fournisseur</li>
                <li>Le <strong>contact principal</strong> : nom, e-mail et téléphone</li>
                <li>Les <strong>données que le fournisseur traitera</strong> : le nombre d'enregistrements PII, PII sensibles (SPII) et SOX</li>
                <li>Les questions <strong>Confidentialité Californie (CCPA)</strong>, lorsque le <a href="#legal-ccpa">module CCPA</a> est activé</li>
            </ul>
        </li>
        <li>Enregistrez le formulaire. Le fournisseur démarre au statut <span class="status-label">Brouillon</span>. Voir <a href="#onboarding-workflow">Intégration des Fournisseurs</a> pour le soumettre à la revue.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Explication des niveaux de fournisseurs :</strong><br>
        &bull; <strong>Niveau 1 - Critique</strong> : une violation pourrait causer un réel préjudice financier, ou une panne pourrait gravement perturber l'activité. Noté à nouveau chaque mois.<br>
        &bull; <strong>Niveau 2 - Standard</strong> : un certain préjudice financier ou des pénalités sont possibles, mais bien moindres. Noté à nouveau tous les 90 jours.<br>
        &bull; <strong>Niveau 3 - Priorite faible</strong> : peu ou pas de données et de risque financier. Noté à nouveau une fois par an.
    </div>
</div>

<div class="doc-section" id="tprm-lifecycle">
    <h2>Cycle de vie du fournisseur</h2>
    <p>Un fournisseur commence sous forme de demande et passe par les statuts suivants :</p>
    <p><span class="status-label">Brouillon</span> &rarr; <span class="status-label">Soumise</span> &rarr; <span class="status-label">En cours d'examen</span>, <span class="status-label">Analyse IA</span> ou <span class="status-label">Évaluation</span> &rarr; <span class="status-label">Approuvée</span> ou <span class="status-label">Rejetée</span></p>
    <p>Chaque statut est expliqué sous <a href="#onboarding-workflow">Intégration des Fournisseurs</a>. Un fournisseur que vous n'utilisez plus est marqué <span class="status-label">Inactif</span>. Un fournisseur approuvé est réexaminé tous les 365 jours : ouvrez <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Revues Annuelles</span> &rarr; <span class="menu-label">Revues des Fournisseurs</span> pour voir les revues en retard ou bientôt dues, puis cliquez sur <span class="btn-label">Terminer la revue</span> sur un fournisseur pour en effectuer une. Un certificat de l'onglet Documents d'un fournisseur qui expire bientôt apparaît dans la liste de tâches Cyber, et les utilisateurs Cyber TPRM reçoivent un e-mail 30 jours avant l'expiration, puis un autre une fois expiré.</p>
</div>

<div class="doc-section" id="assessment-respondent">
    <h2>Répondant à l'évaluation</h2>
    <p>Chaque fournisseur peut avoir un <strong>Répondant au questionnaire</strong> désigné -- un contact spécifique qui reçoit les évaluations de sécurité à la place du contact principal du fournisseur.</p>
    <h3>Définir le répondant</h3>
    <p>Ouvrez l'onglet <span class="menu-label">Données personnalisées</span> d'un fournisseur et faites défiler jusqu'à la section <span class="field-label">Répondant au questionnaire</span>. Saisissez un nom et une adresse e-mail, puis cochez <span class="field-label">Utiliser comme destinataire par défaut pour les évaluations de ce fournisseur</span> et enregistrez.</p>
    <p>Lorsque la case est cochée, toutes les futures évaluations envoyées à ce fournisseur sont dirigées vers l'e-mail du répondant. Le répondant peut être modifié à tout moment ; les évaluations en cours ne sont pas affectées.</p>
    <div class="callout callout-info">
        <strong>Conseil :</strong> Utilisez cette option lorsque le questionnaire de sécurité doit être envoyé à un contact technique spécifique (par exemple, un RSSI ou un responsable informatique) plutôt qu'à l'adresse e-mail principale du fournisseur enregistrée.
    </div>
</div>

<div class="doc-section" id="assessment-stakeholder-copy">
    <h2>Envoyer l'évaluation aux parties prenantes</h2>
    <p>Lorsque vous créez ou renvoyez une évaluation, cochez <span class="field-label">Envoyer aussi à la partie prenante</span> pour informer la partie prenante du fournisseur. Chaque partie prenante suppléante est répertoriée sous <span class="field-label">Envoyer aussi aux parties prenantes suppléantes :</span> avec sa propre case à cocher. Rien n'est coché par défaut. Le renvoi envoie de nouveau le lien par e-mail et le prolonge de 30 jours. Une évaluation terminée ne peut pas être renvoyée. Pour que votre équipe reçoive un e-mail lorsqu'un fournisseur soumet une évaluation, un administrateur l'active sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Paramètres de messagerie</span> &rarr; <strong>Fournisseur</strong> et choisit Cyber TPRM, des adresses précises ou les deux. Désactivé par défaut.</p>
    <p>Rédigez une note sous <span class="field-label">Pour la partie prenante</span> : celle-ci reçoit alors sa propre copie de l'e-mail avec votre note en bandeau en haut ; le fournisseur ne la voit jamais. Le champ contient une note standard ; si vous la supprimez, elle est simplement mise en copie (CC). C'est toujours au fournisseur de remplir le questionnaire lui-même.</p>
</div>

<div class="doc-section" id="tprm-assessments">
    <h2>Évaluations des fournisseurs</h2>
    <p>Les évaluations des fournisseurs sont des questionnaires de sécurité envoyés aux fournisseurs pour évaluer leur posture de sécurité. <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Évaluations des Fournisseurs</span> &rarr; <span class="menu-label">Toutes les Évaluations</span> les répertorie ; <span class="menu-label">En attente</span> et <span class="menu-label">En cours</span> affichent celles qui sont encore ouvertes.</p>
    <ol class="steps">
        <li>Ouvrez un fournisseur et allez à l'onglet <strong>Évaluations</strong>, puis cliquez sur <span class="btn-label">+ Nouvelle évaluation</span>. Vous pouvez aussi partir de la page Évaluations des Fournisseurs.</li>
        <li>Choisissez le <span class="field-label">Type d'évaluation</span> et la durée de validité du lien, et vérifiez le contact fournisseur qui le recevra.</li>
        <li>Cliquez sur <span class="btn-label">Créer une évaluation</span>. Le fournisseur reçoit un e-mail contenant un lien vers le questionnaire.</li>
        <li>Une fois le questionnaire soumis, ouvrez-le pour examiner les réponses. Pour les évaluations comportant des règles d'écart, comme le questionnaire CCPA, les réponses qui ne satisfont pas à l'exigence sont répertoriées comme des écarts.</li>
    </ol>
</div>

<div class="doc-section" id="assessment-forms">
    <h2>Formulaires d'évaluation : Télécharger, remplir, importer &amp; Remplissage automatique par IA</h2>
    <p>Tous les fournisseurs ne souhaitent pas répondre à un questionnaire dans le navigateur. Depuis la page d'une évaluation individuelle (<span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Évaluations des fournisseurs</span> &rarr; ouvrez une évaluation), vous pouvez remettre au fournisseur une copie hors ligne, récupérer un fichier complété, ou laisser un fournisseur IA préremplir les réponses à partir des propres certificats du fournisseur. Les boutons se trouvent sur une ligne près du haut de l'évaluation.</p>

    <h3>Télécharger l'évaluation sous forme de fichier à remplir</h3>
    <ul>
        <li><span class="btn-label">Télécharger le formulaire à remplir (PDF)</span> &mdash; un formulaire PDF à remplir. Chaque question devient un véritable champ de formulaire, de sorte que le fournisseur peut saisir du texte et cocher des cases directement dans le fichier.</li>
        <li><span class="btn-label">Télécharger le formulaire à remplir (Excel)</span> &mdash; un véritable classeur <code>.xlsx</code> qui peut être complété dans Excel, Google Sheets ou LibreOffice. Les questions à choix unique disposent de listes déroulantes intégrées aux cellules, et les questions conditionnelles se grisent automatiquement lorsqu'elles ne s'appliquent pas.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Le PDF à remplir fonctionne désormais dans n'importe quel navigateur, pas seulement Adobe.</strong> Les cases à cocher intègrent des apparences prégénérées afin de s'afficher et de basculer dans Chrome, Edge et d'autres visionneuses PDF intégrées (auparavant, elles ne fonctionnaient que dans Adobe Acrobat/Reader). Un champ de nom saisi intitulé <strong>&ldquo;SIGNATURE (TYPE FULL NAME)&rdquo;</strong> permet à quiconque de signer dans n'importe quelle visionneuse ; les champs de signature numérique et de date de signature propres à Adobe restent masqués sauf dans Acrobat/Reader, qui peut réellement les utiliser.
    </div>

    <h3>Importer une évaluation complétée (PDF, Excel ou CSV)</h3>
    <p>Lorsque le fournisseur renvoie le fichier terminé, cliquez sur <span class="btn-label">Importer l'évaluation complétée</span> et importez-le. Le bouton n'est plus affiché une fois l'évaluation terminée ou toutes les questions répondues. La plateforme détecte le format automatiquement &mdash; un <strong>PDF</strong>, un fichier <strong>Excel (.xlsx)</strong> ou un <strong>CSV</strong> complété &mdash; et fusionne les réponses dans les réponses existantes de l'évaluation.</p>
    <div class="callout callout-warning">
        <strong>La référence du fichier doit correspondre.</strong> Chaque fichier téléchargé porte une <strong>Référence</strong> masquée (l'ID de l'évaluation). Si la référence est manquante ou appartient à une autre évaluation, l'import est refusé et rien n'est écrit &mdash; les réponses ne peuvent donc jamais aboutir sur la mauvaise évaluation.
    </div>

    <h3>Vous avez plutôt un certificat ?</h3>
    <p>Un fournisseur qui complète une évaluation peut se voir proposer un raccourci : s'il détient une certification pertinente, il peut l'importer au lieu de répondre à chaque question. L'invite <strong>&ldquo;Avez-vous un certificat ?&rdquo;</strong> affiche désormais les <strong>Instructions d'import de certificat</strong> rédigées par l'auteur du modèle, elle n'est donc plus limitée à ISO 27001 &mdash; un modèle peut inviter un certificat SOC 2 Type 2, ISO 27001 ou tout autre certificat. (Les auteurs de modèles définissent ce texte dans le Générateur de modèles ; voir <a href="#admin-templates">Générateur de modèles d'évaluation</a>.)</p>

    <h3>Remplissage automatique par IA à partir des certifications</h3>
    <p>Si votre administrateur a configuré un <a href="#admin-ai">fournisseur IA</a>, un examinateur autorisé peut laisser l'IA lire les documents de certification importés par le fournisseur et préremplir le questionnaire. Cliquez sur <span class="btn-label">&#9889; Remplissage automatique à partir des certifications</span> sur la page d'évaluation.</p>
    <figure class="doc-figure">
        <img src="app/docs/assessment-ai-autofill.png" alt="The Auto-Fill from Certifications button on a vendor assessment" loading="lazy">
        <figcaption><strong>Remplissage automatique à partir des certifications.</strong> Avec un fournisseur IA configuré, le bouton apparaît à côté de <strong>Télécharger le formulaire à remplir (PDF)</strong>, <strong>Télécharger le formulaire à remplir (Excel)</strong> et <strong>Importer l'évaluation complétée</strong>. Il lit les documents de certification actuels du fournisseur et remplit les questions auxquelles ces documents répondent.</figcaption>
    </figure>
    <p>Lorsque vous cliquez dessus, un rappel s'affiche : <em>&ldquo;Cela analysera les documents de certification du fournisseur et préremplira les questions sans réponse. Les réponses existantes ne seront pas modifiées.&rdquo;</em> L'IA parcourt ensuite les certificats du fournisseur et rapporte, par exemple, <em>&ldquo;12 des 30 questions applicables ont été remplies.&rdquo;</em> Quelques points à connaître :</p>
    <ul>
        <li><strong>Seuls les certificats actuels sont utilisés.</strong> Elle lit les documents importés du fournisseur dont le type est <em>Certification</em> et qui sont <strong>actifs et non expirés</strong> (documents PDF, CSV, Excel et HTML ; les quelques plus récents). Un certificat expiré ou remplacé est ignoré.</li>
        <li><strong>Un questionnaire CCPA peut aussi lire la politique publiée.</strong> Saisissez l'<em>URL de la politique CCPA</em> à côté du bouton, ou joignez une page enregistrée depuis votre navigateur en HTML, un PDF ou un fichier CSV. Chaque fichier est d'abord analysé contre les virus. Cyber TPRM et le service juridique peuvent tous deux le faire ; lorsque le service juridique lance le remplissage automatique, seuls la page et les fichiers joints sont lus, pas les certificats du fournisseur. Si le site web refuse la visite de ce serveur et que votre fournisseur d'IA est Anthropic, le lecteur de pages de ce fournisseur est sollicité. Les réponses que la politique laisse seulement entendre sont listées pour vérification.</li>
        <li><strong>Elle ne remplit que les champs vides.</strong> Les questions auxquelles vous avez déjà répondu restent intactes, et elle n'écrase jamais une réponse existante.</li>
        <li><strong>Elle ne répond qu'à partir de ce que disent réellement les documents.</strong> L'IA a pour consigne de ne pas deviner ; tout ce qu'elle ne peut pas étayer avec certitude à partir des documents reste sans réponse pour qu'une personne le complète.</li>
        <li><strong>Vous gardez le contrôle.</strong> Les réponses remplies sont enregistrées et la page se recharge en les affichant, de sorte que vous pouvez examiner et modifier n'importe quelle réponse avant que l'évaluation ne soit soumise.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Qui peut l'utiliser, et quand il apparaît.</strong> Le bouton est affiché aux <strong>Administrateurs</strong> et aux utilisateurs <strong>Cyber TPRM</strong> lorsqu'un fournisseur IA est activé et que le fournisseur possède au moins un document de certification actuel au dossier. Sur un questionnaire qui demande l'adresse de la page de politique du fournisseur, comme celui du CCPA, l'IA peut aussi lire cette page ; aucun certificat n'est donc nécessaire, et les utilisateurs <strong>Juridique</strong> disposent également du bouton. Il est masqué sur les évaluations terminées.
    </div>
</div>

<div class="doc-section" id="tprm-action-plan">
    <h2>Plan d'action fournisseur</h2>
    <p>L'onglet <strong>Plan d'action</strong> sur la page d'un fournisseur permet à l'équipe cyber de planifier un travail de suivi pour ce fournisseur &mdash; contacter le fournisseur, envoyer une autre évaluation, forcer une révision annuelle &mdash; avec une date d'échéance, des responsables et un ensemble de notes de statut. Une tâche quotidienne déclenche chaque action à l'arrivée de sa date et la transforme en tâche à faire suivie.</p>
    <p>Ouvrez un fournisseur depuis <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Parties Prenantes</span> &rarr; <span class="menu-label">Intégration des Fournisseurs</span>, puis cliquez sur l'onglet <strong>Plan d'action</strong>. L'onglet est accessible aux utilisateurs <strong>Administrateurs</strong> et <strong>Cyber TPRM</strong>.</p>

    <h3>Planifier une action</h3>
    <ol class="steps">
        <li>Dans l'onglet <strong>Plan d'action</strong>, cliquez sur <span class="btn-label">+ Créer une action</span>.</li>
        <li>Choisissez l'<span class="field-label">Action</span> : <strong>Contacter le fournisseur</strong>, <strong>Contacter la partie prenante</strong>, <strong>Envoyer une évaluation</strong> ou <strong>Forcer la révision annuelle</strong>. (Si vous choisissez <strong>Envoyer une évaluation</strong>, un sélecteur <span class="field-label">Évaluation du fournisseur</span> apparaît pour vous permettre de choisir le modèle à envoyer.)</li>
        <li>Définissez la <span class="field-label">Date d'échéance</span> &mdash; le jour où l'action doit se déclencher.</li>
        <li>Sous <span class="field-label">Assigner à (Cyber TPRM)</span>, cochez un ou plusieurs responsables Cyber TPRM. (S'il n'y en a aucun, l'action revient à la partie prenante du fournisseur.)</li>
        <li>Cochez facultativement <span class="field-label">Envoyer un e-mail aux personnes assignées au déclenchement de cette action</span>, et utilisez <span class="field-label">Adresses e-mail de notification</span> pour envoyer plutôt à des adresses spécifiques &mdash; séparées par des virgules. Laissez ce champ vide pour utiliser les adresses e-mail de compte des personnes assignées.</li>
        <li>Rédigez une <span class="field-label">Description</span> (elle est reportée dans la tâche à faire qui est créée), puis cliquez sur <span class="btn-label">Créer une action</span>.</li>
    </ol>

    <h3>Ce qui se passe lorsqu'une action se déclenche</h3>
    <p>Chaque action se déclenche une fois, à sa date d'échéance ou après. Le déclenchement crée une <strong>tâche cyber</strong> liée qui renvoie directement vers cet onglet Plan d'action, exécute l'action (pour <strong>Envoyer une évaluation</strong>, elle envoie le questionnaire par e-mail au fournisseur ; pour <strong>Forcer la révision annuelle</strong>, elle marque la révision annuelle comme due) et &mdash; si vous l'avez activé &mdash; envoie un e-mail aux responsables ou aux adresses que vous avez listées.</p>

    <h3>Statuts des actions</h3>
    <p>Une action passe par ces statuts :</p>
    <p><span class="status-label">En attente</span> &rarr; <span class="status-label">En cours</span> (défini automatiquement lors du déclenchement) &rarr; <span class="status-label">Terminée</span>, ou <span class="status-label">Problème</span> si quelque chose s'est mal passé lors du déclenchement, ou <span class="status-label">Annulée</span> si vous l'annulez avant son déclenchement. Vous pouvez modifier le statut vous-même à tout moment ; la tâche quotidienne n'écrase jamais un statut que vous avez défini.</p>

    <h3>Notes de statut</h3>
    <p>Ouvrez une action pour ajouter des <strong>Notes de statut</strong> datées au fur et à mesure de l'avancement. Tapez une note et cliquez sur <span class="btn-label">Ajouter une note</span>. Vous pouvez modifier ou supprimer vos propres notes ; les administrateurs peuvent modifier ou supprimer celles de n'importe qui. Chaque création, modification et suppression est consignée dans le journal d'audit.</p>

    <div class="callout callout-info">
        <strong>La tâche &ldquo;Calendrier de remédiation des fournisseurs&rdquo;.</strong> La tâche quotidienne qui déclenche les actions dues s'appelle <strong>Calendrier de remédiation des fournisseurs</strong> et s'exécute chaque jour à <strong>7h00</strong> par défaut. Les administrateurs peuvent l'activer, la désactiver ou la reprogrammer sur la page <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Planificateur</span>. Si elle a été désactivée, elle rattrape son retard lors de sa prochaine exécution, en déclenchant tout ce qui est devenu dû entre-temps.
    </div>
</div>

<div class="doc-section" id="alternate-stakeholders">
    <h2>Parties prenantes alternatives</h2>
    <p>Une <strong>partie prenante suppléante</strong> remplace la partie prenante d'un fournisseur, par exemple pendant des congés.</p>

    <h3>Ce qu'un suppléant peut faire</h3>
    <p>Sur les fournisseurs auxquels il est rattaché, un suppléant peut faire ce que la partie prenante peut faire : voir et modifier le fournisseur, travailler sur les évaluations, les notes et les dossiers, et réaliser la revue annuelle. Il reçoit les mêmes rappels. Un suppléant <strong>ne peut pas</strong> :</p>
    <ul>
        <li>Réattribuer le fournisseur à une autre partie prenante</li>
        <li>Transmettre le fournisseur lors de la revue annuelle</li>
        <li>Ajouter ou retirer des suppléants</li>
        <li>Ouvrir les fichiers de l'onglet Documents du fournisseur</li>
    </ul>

    <h3>Désigner un suppléant</h3>
    <ol class="steps">
        <li>Ouvrez la page du fournisseur et cliquez sur <span class="btn-label">Suppléants</span>.</li>
        <li>Dans la fenêtre <strong>Parties prenantes suppléantes</strong>, recherchez l'utilisateur par nom ou par e-mail.</li>
        <li>Cliquez sur <span class="btn-label">Ajouter un suppléant</span>. Un fournisseur peut en avoir plusieurs, et vous les retirez dans la même fenêtre.</li>
    </ol>

    <h3>Copies d'évaluation pour les suppléants</h3>
    <p>Les suppléants peuvent recevoir une copie de l'e-mail d'évaluation, avec une case à cocher par personne. Voir <a href="#assessment-stakeholder-copy">Envoi de l'évaluation à la partie prenante</a>.</p>
</div>

<div class="doc-section" id="tprm-srs">
    <h2>Notation SRS (notations de sécurité)</h2>
    <p>La Notation SRS attribue à chaque fournisseur un score de sécurité externe automatisé, fondé sur la configuration DNS, SSL/TLS, la sécurité de la messagerie (SPF, DKIM, DMARC), les ports ouverts et d'autres indicateurs techniques. Accédez à <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">Notation SRS</span> pour voir le score de chaque fournisseur, rechercher une CVE ou noter à nouveau un fournisseur.</p><p>Lorsqu'une source de notation comme UpGuard est désactivée, le score qu'elle a laissé est retiré d'un fournisseur lors de sa prochaine évaluation. Les anciens scores sont conservés pour le rapport de conformité.</p><p><strong>Ce qui a été vérifié.</strong> L'analyse externe indique quelle part de ses contrôles a pu être effectuée. Une note exige au moins 80 %, selon les poids définis sous <span class="menu-label">Admin</span>. En dessous, le fournisseur affiche <em>Preuves insuffisantes</em> : pas de note, pas de feu vert, et rien n'entre dans le score combiné ni dans une analyse FAIR. C'est le cas lorsqu'un domaine ne répond que pour la messagerie. Le feu n'est jamais vert tant qu'une vulnérabilité critique est ouverte ; vérifiez-la ou accordez une dérogation si elle ne s'applique pas. Lorsqu'un fournisseur a plusieurs domaines, le principal doit atteindre les 80 % ; la carte indique la part de chacun. Un administrateur peut marquer d'autres domaines comme critiques pour l'activité sur la page du score : tant qu'un tel domaine n'est pas assez vérifié, le feu n'est pas vert. Les contrôles de messagerie ne comptent que pour un domaine qui reçoit du courriel (il a un enregistrement MX) : l'absence d'un enregistrement SPF ou DMARC y fait baisser le score. Pour tout autre domaine, la messagerie est sans objet et n'est pas prise en compte.</p>
    <p>Un administrateur choisit la provenance des scores sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SRS</span>. Une seule source de notation est active à la fois : <strong>UpGuard</strong> (par défaut), <strong>Bitsight</strong>, <strong>SecurityScorecard</strong> ou <strong>Black Kite</strong>, chacune avec son propre onglet et votre propre compte auprès de cette société. <strong>Shodan</strong> peut être utilisé en complément. Les fournisseurs sont notés à nouveau selon une périodicité qui dépend de leur niveau. Chaque source a sa propre échelle : si vous en changez, les scores actuels sont retirés et la nouvelle source note à nouveau chaque fournisseur ; l'historique daté conserve les anciens scores.</p>
</div>

<div class="doc-section" id="tprm-fair">
    <h2>Analyse FAIR</h2>
    <p><strong>FAIR</strong> (Factor Analysis of Information Risk) est un modèle de risque quantitatif qui estime la perte financière probable résultant d'un incident de sécurité impliquant un fournisseur.</p>
    <p>Accédez à <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">Analyse FAIR</span> pour créer et consulter des analyses.</p><p>Le tableau de bord montre la perte annuelle attendue de vos fournisseurs actifs (approuvés), sur une ligne séparée celle des fournisseurs encore en évaluation, la répartition de chaque groupe par niveau de risque et la dernière analyse de chacun. Une note de contrôle ne compte que si elle dit clairement qu'un contrôle est en place ou absent ; la page de résultat liste les notes prises en compte. Si l'impact métier est vide, une panne compte pour 0 $. Un fournisseur sans enregistrements, sans partage de données et avec un impact inférieur à 10 000 $ est plafonné à 1 000 $ par an. Un ancien résultat plafonné à 1 000 $ alors que le fournisseur détient des enregistrements le signale : ouvrez-le et soumettez-le à nouveau. Le chiffre est une estimation ponctuelle, pas une simulation. Le plafond d'assurance du fournisseur est affiché pour comparaison et ne modifie pas la perte ; la couverture suggérée est un incident majeur ou 3 fois la perte annuelle, le montant le plus élevé, arrondi au plafond de police usuel supérieur. Un contrat peut exiger un autre montant. Si le tableau de bord liste des analyses à soumettre à nouveau, leur chiffre a été enregistré selon une ancienne règle. Les trois nombres d'enregistrements sont requis pour soumettre ; saisissez 0 uniquement si le fournisseur n'en détient aucun. Un certificat ISO 27001 ne réduit le chiffre que jusqu'à sa date d'expiration ; sans date, il ne compte pas tant que la date n'est pas ajoutée. Les réponses proviennent de tous les questionnaires terminés du fournisseur, le plus récent d'abord. Chaque enregistrement est conservé : la page de résultat liste les versions avec leurs chiffres. L'<strong>analyse assistée</strong>, si un administrateur l'a activée, permet à l'IA d'expliquer les chiffres calculés et de lister ce qu'il faut vérifier. Elle ne fixe ni ne modifie jamais un chiffre. Les administrateurs, Cyber TPRM et le Juridique voient le total de toute l'entreprise et les analyses de chacun sur les fournisseurs enregistrés ; les autres voient les leurs. Seul l'auteur modifie une analyse. Pour utiliser une autre note que celle issue des scores du fournisseur, indiquez une raison ; elle est enregistrée avec votre nom et affichée sur la page du résultat.</p><p>Le formulaire demande si vos données sont partagées avec le fournisseur. Le plafond annuel de 1 000 $ pour un fournisseur sans vos données ne s'applique qu'après un Non clair. La notation externe compte une seule fois, dans le score de sécurité.</p><p>Le calcul demande au lieu de deviner. Sans enregistrements et sans <span class="field-label">Business Impact</span>, celui-ci vous est demandé (0 est une réponse valable). Seul un <em>Non</em> clair à la question sur le partage compte comme un non. Lorsqu'une note cite un contrôle et aussi une exception ("MFA enforced; no MFA for payroll"), le contrôle ne réduit rien et la page du résultat montre les deux parties, pour que vous puissiez trancher. Un certificat ISO 27001 compte de son premier à son dernier jour, sauf si son document indique qu'il ne couvre pas le service utilisé. La page du résultat montre aussi la perte annuelle avant les règles propres à votre organisation, comme celle du niveau du fournisseur, et la liste des versions enregistrées indique de combien chaque enregistrement a changé le montant.</p><p><strong>Confirmer un certificat.</strong> Un certificat ISO 27001 ne réduit un chiffre qu'après avoir été ouvert et confirmé par Cyber TPRM ou un administrateur dans l'onglet Documents du fournisseur. Si ses dates ou son fichier changent ensuite, il faut le confirmer à nouveau. Il indique qu'un certificat existe, pas comment fonctionne chaque contrôle. Si le score de sécurité est laissé vide, la note des scores propres au fournisseur est utilisée ; s'il n'en a pas, elle vous est demandée. Un scénario de perte calculé pour une date passée utilise les réponses telles qu'elles étaient à cette date, ou indique qu'elles ne sont plus connues. Une notation provenant d'une source désactivée ne compte pas aujourd'hui. Cyber TPRM et les administrateurs peuvent aussi cocher eux-mêmes la case du formulaire ; pour les autres, elle ne compte qu'avec un certificat confirmé.</p>
    <p><strong>Les scénarios de perte</strong> sont une autre façon de voir le risque, à côté de l'analyse ci-dessus, dont ils ne changent pas les chiffres. Ils sont désactivés jusqu'à ce qu'un administrateur les active sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Valeurs par défaut FAIR</span>. Ensuite, les administrateurs, Cyber TPRM et Juridique trouvent <span class="menu-label">Scénarios de perte</span> sous <span class="menu-label">Modules</span>.</p><p>Un scénario indique un service, une chose qui pourrait arriver, sa fréquence et le coût de chaque événement. Aucun taux n'est intégré : vous en saisissez un et dites d'où il vient. La page calcule de nombreuses années simulées et montre la moyenne, la probabilité d'une perte et le coût des mauvaises années. Chaque changement est une nouvelle version. Les administrateurs et Cyber TPRM approuvent une version avec un motif ; d'ici là, elle est marquée comme test.</p><p>Si le taux dépend de la qualité des contrôles du fournisseur, la page des preuves montre ce que disent les questionnaires, les certificats, les notations et vos propres vérifications, ce qui compte et pourquoi le reste ne compte pas. Des constats qui se contredisent ne comptent pas en faveur du fournisseur tant que personne n'a tranché.</p><p>Choisissez plusieurs scénarios pour les regarder ensemble : une panne qui touche plusieurs fournisseurs ne compte alors qu'une fois. Vos propres assurances et contrats peuvent être déduits du résultat. L'assurance d'un fournisseur n'est jamais comptée, car elle paie le fournisseur.</p>
    <p>Les <strong>brouillons</strong> ne figurent pas sur le tableau de bord FAIR ; retrouvez-les dans les rapports avec le filtre des brouillons. Un brouillon jamais terminé est supprimé après 5 jours sans modification (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>, FAIR Draft Cleanup). Une analyse déjà terminée auparavant est conservée.</p>
    <p><strong>Une analyse par fournisseur.</strong> Commencer une analyse pour un fournisseur qui en a déjà une ouvre celle-ci, et une importation ou un questionnaire terminé la met à jour. Son auteur, les administrateurs et Cyber TPRM peuvent la modifier ; Legal ne peut modifier que les siennes. Chaque résultat envoyé reste dans l'historique de la page de résultat, avec la personne qui l'a enregistré. Un brouillon de modifications ne touche pas au résultat terminé, qui reste utilisé jusqu'à l'envoi du brouillon. Les fournisseurs qui ont encore plusieurs analyses sont présentés aux administrateurs sur le tableau de bord FAIR ; ils choisissent celle à conserver et les autres rejoignent son historique.</p>
</div>

<div class="doc-section" id="tprm-fourth-party">
    <h2>Risque de quatrième partie</h2>
    <p>Suivez les fournisseurs dont <em>vos fournisseurs</em> dépendent. Si votre fournisseur cloud utilise un sous-traitant pour le stockage des données, il s'agit d'un risque de quatrième partie. Depuis la barre latérale, vous pouvez ouvrir <span class="menu-label">Risque de quatrième partie</span> (concentration technologique), <span class="menu-label">Recherche CVE</span> et <span class="menu-label">Sous-traitants</span>. Cette fonctionnalité est disponible pour les administrateurs et les utilisateurs Cyber TPRM ; les auditeurs peuvent consulter mais pas agir.</p>

    <h3>Accorder une dérogation pour une CVE</h3>
    <p>Si une CVE ne concerne pas un fournisseur, ouvrez <span class="menu-label">Recherche CVE</span>, trouvez-la et cliquez sur l'icône de dérogation dans la colonne de statut. Indiquez un motif et confirmez. La CVE ne compte plus dans le score de ce fournisseur et n'apparaît plus dans ses pages ni ses rapports. Le constat est conservé : cliquez sur le X à côté de l'étiquette de dérogation pour la supprimer, et la CVE compte à nouveau. Les deux actions sont inscrites au journal d'audit avec l'utilisateur, le fournisseur, la CVE et le motif.</p>

    <h3>Concentration des sous-traitants</h3>
    <p>Ouvrez <span class="menu-label">Sous-traitants</span> pour voir la vue <strong>Concentration des sous-traitants</strong> : chaque sous-traitant que vos fournisseurs ont déclaré, et combien de vos fournisseurs utilisent chacun d'eux. Un sous-traitant partagé par plusieurs fournisseurs est mis en évidence &mdash; cette dépendance partagée constitue un risque de concentration de la chaîne d'approvisionnement. (Les sous-traitants sont ajoutés à un fournisseur depuis la page de détail de ce fournisseur.)</p>
    <p>Pour en ajouter plusieurs à la fois, ouvrez l'onglet des sous-traitants du fournisseur et cliquez sur <span class="btn-label">Importer un CSV</span>. La fenêtre propose un modèle CSV avec les colonnes Subprocessor name, Domain et Description. Un sous-traitant dont le domaine est déjà connu est lié au fournisseur au lieu d'être ajouté de nouveau, et le résultat détaille chaque ligne.</p>

    <h3>Trouver les quatrièmes parties dans le DNS public</h3>
    <p>Les enregistrements DNS publics d'un fournisseur révèlent beaucoup des services qu'il utilise, comme la messagerie, l'assistance ou l'authentification unique. Un administrateur active la tâche <strong>Fourth Party Discovery</strong> sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>. Elle vérifie chaque fournisseur une fois par semaine et n'envoie que des requêtes DNS ; les fournisseurs ne sont pas contactés. <span class="menu-label">Sous-traitants Ultérieurs</span> &rarr; <span class="menu-label">Vus dans le DNS</span> liste ensuite les services et les enregistrements correspondants. Cliquez sur <span class="btn-label">Ajouter aux sous-traitants</span> ou <span class="btn-label">Écarter</span> ; une entreprise déjà enregistrée est réutilisée, pas ajoutée deux fois. Un résultat est un indice, pas une preuve, et ne modifie aucun score.</p>
    <p>La liste <span class="menu-label">Tâches Cyber</span> signale ce qu'il y a à examiner : un élément pour tout ce que le premier passage a trouvé chez les fournisseurs de niveau 1, puis un pour chaque fournisseur de niveau 1 qui commence à utiliser un nouveau service. L'élément disparaît lorsque tous les résultats sont ajoutés ou écartés. Le nombre à côté de <span class="menu-label">Sous-traitants Ultérieurs</span> compte les fournisseurs de tous niveaux encore en attente. Les résultats à décider figurent aussi dans l'onglet <span class="menu-label">Sous-traitants</span> du fournisseur.</p>

    <h3>Envoyer une évaluation à tous ceux qui utilisent un sous-traitant</h3>
    <p>Lorsqu'un sous-traitant concentre le risque, vous pouvez interroger les fournisseurs qui en dépendent en une seule action :</p>
    <ol class="steps">
        <li>Dans la liste des sous-traitants, cliquez sur <span class="btn-label">Envoyer une évaluation</span> sur la ligne de ce sous-traitant.</li>
        <li>Dans le sélecteur de fournisseurs, choisissez lesquels des fournisseurs utilisant ce sous-traitant doivent recevoir l'évaluation (ou <span class="field-label">Sélectionner tous les éléments visibles</span>), puis continuez.</li>
        <li>Choisissez un <span class="field-label">Modèle d'évaluation</span> et une fenêtre <span class="field-label">Expire dans</span> (14, 30, 60 ou 90 jours), puis cliquez sur <span class="btn-label">Attribuer l'évaluation</span>.</li>
    </ol>
    <p>Chaque fournisseur sélectionné reçoit le questionnaire par e-mail (une demande d'informations), et un rappel est suivi afin que les relances soient envoyées automatiquement. Les fournisseurs sans adresse e-mail au dossier sont ignorés, et tout envoi qui échoue est retenté par la tâche de rappel. Le même flux <strong>Attribuer l'évaluation</strong> est disponible depuis les vues de concentration technologique et de CVE.</p>
</div>

<div class="doc-section" id="tprm-shadow-saas">
    <h2>Découverte du Shadow SaaS</h2>
    <p>Découvrez les applications SaaS utilisées dans votre organisation qui n'ont peut-être pas été formellement approuvées ou évaluées. Accédez à <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">Shadow SaaS</span>. La liste peut être alimentée automatiquement par l'intégration <a href="#shadow-saas-grip">Grip</a> ou <a href="#shadow-saas-hero">Hero</a>, et les applications non autorisées peuvent être bloquées dans <a href="#zscaler">Zscaler</a>.</p>
    <p>Lorsque Grip est connecté, Shadow SaaS devient un groupe comprenant les pages suivantes : <span class="menu-label">Applications</span>, <span class="menu-label">Nouveaux</span>, <span class="menu-label">Sécurité de l'IA</span>, <span class="menu-label">Posture</span>, <span class="menu-label">Détection &amp; réponse aux menaces d'identité</span> et <span class="menu-label">Demandes</span>.</p>
</div>

<div class="doc-section" id="shadow-saas-requests">
    <h2>Demandes Shadow SaaS</h2>
    <p>Lorsque vous trouvez une application que personne n'a approuvée, vous pouvez demander à ceux qui l'utilisent à quoi elle leur sert. La <span class="field-label">Méthode de demande Shadow SaaS</span> détermine le moyen : via <strong>Grip</strong>, ou avec les e-mails de demande propres à <strong>FairTPRM</strong> décrits ici.</p>
    <h3>Configuration (administrateurs)</h3>
    <ol class="steps">
        <li>Sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span>, réglez <span class="field-label">Méthode de demande Shadow SaaS</span> sur <strong>FairTPRM</strong> et cliquez sur <span class="btn-label">Enregistrer la méthode de demande</span>.</li>
        <li>Sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Paramètres de messagerie</span>, ouvrez l'onglet <strong>Shadow SaaS</strong>. Indiquez qui est prévenu lorsqu'un formulaire revient, le nombre de jours de validité d'un lien et les choix proposés par l'e-mail (jusqu'à 4 boutons). Par défaut, il s'agit de Personal Use et de Business Use. Chaque bouton ouvre un formulaire issu du Générateur de modèles.</li>
    </ol>
    <h3>Envoyer une demande</h3>
    <ol class="steps">
        <li>Ouvrez <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">Demandes</span> et cliquez sur <span class="btn-label">Nouvelle demande</span>.</li>
        <li>Choisissez l'application, saisissez les adresses e-mail des personnes qui l'utilisent et ajoutez une remarque si vous le souhaitez. Cliquez sur <span class="btn-label">Envoyer la demande</span>.</li>
        <li>Chaque personne reçoit son propre lien à durée limitée et indique comment elle utilise l'application. Un formulaire User Request se termine par une attestation signée ; un formulaire Onboarding lance l'intégration fournisseur pour l'application.</li>
    </ol>
    <h3>Prendre une décision</h3>
    <p>Filtrez la liste par <span class="field-label">En attente d'examen</span>, <span class="field-label">En attente de l'utilisateur</span>, <span class="field-label">Approuvée</span>, <span class="field-label">Refusée</span> ou <span class="field-label">Clos</span>, puis ouvrez une demande pour statuer :</p>
    <ul>
        <li><span class="btn-label">Approuver</span> ou <span class="btn-label">Approuver et intégrer</span>, qui crée en plus un fournisseur en brouillon à partir de l'application.</li>
        <li><span class="btn-label">Refuser</span>. Une décision peut être annulée ultérieurement, avec un motif.</li>
        <li><span class="btn-label">Annuler</span> une demande à laquelle personne n'a répondu ; son lien cesse de fonctionner. Les administrateurs peuvent aussi supprimer une demande.</li>
    </ul>
</div>

<div class="doc-section" id="shadow-saas-privacy-alerts">
    <h2>Alertes de confidentialité Shadow SaaS</h2>
    <p>Accédez à <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Paramètres de messagerie</span> et ouvrez l'onglet <strong>Shadow SaaS</strong> pour configurer les alertes d'augmentation du risque pour la confidentialité.</p>
    <p>Lorsqu'activée, une notification par e-mail est envoyée à une liste de destinataires chaque fois que la note de risque de confidentialité évaluée par IA d'une application augmente. Vous pouvez choisir :</p>
    <ul>
        <li><strong>Toute augmentation</strong> -- alerter dès que la note augmente (par exemple, Faible à Moyen, ou Moyen à Élevé).</li>
        <li><strong>Vers Élevé seulement</strong> -- alerter uniquement lorsque la note atteint Élevé.</li>
    </ul>
    <p>Les destinataires sont saisis sous forme de liste d'adresses e-mail séparées par des virgules. Cela est utile pour les équipes de sécurité qui souhaitent être notifiées de manière proactive lorsque le risque de confidentialité d'une application Shadow SaaS s'aggrave.</p>
</div>



<!-- ================================================================
     VENDOR ONBOARDING & PROCUREMENT
     ================================================================ -->
<div class="doc-section" id="onboarding-workflow">
    <h2>Intégration des fournisseurs &amp; Intégration par l'approvisionnement</h2>
    <p>Une <strong>demande d'intégration de fournisseur</strong> est la manière dont un nouveau fournisseur entre dans la plateforme. Elle passe par une série de <strong>statuts</strong>, du premier brouillon à la décision finale. Avant que l'équipe cyber examine un fournisseur, celui-ci doit d'abord être <strong>intégré via votre processus d'approvisionnement</strong> et disposer d'un <strong>ID fournisseur (VID)</strong> valide. Cette section explique pourquoi et comment cela fonctionne exactement.</p>

    <h3>Le parcours d'intégration (statuts)</h3>
    <table class="doc-table">
        <tr><th>Statut</th><th>Ce que cela signifie</th></tr>
        <tr><td><span class="status-label">Brouillon</span></td><td>La demande est en cours de saisie. Elle n'a pas encore été envoyée pour révision.</td></tr>
        <tr><td><span class="status-label">Soumise</span></td><td>La demande a passé les vérifications de soumission et a été envoyée à l'équipe cyber.</td></tr>
        <tr><td><span class="status-label">En cours de révision</span></td><td>L'équipe cyber examine le fournisseur.</td></tr>
        <tr><td><span class="status-label">Examen IA</span></td><td>Les services du fournisseur utilisent l'IA et il est dans l'étape d'examen IA dédiée (voir <a href="#ai-review">Examen IA</a>).</td></tr>
        <tr><td><span class="status-label">Évaluation</span></td><td>Le fournisseur est en cours d'essai ou d'évaluation.</td></tr>
        <tr><td><span class="status-label">Approuvé</span></td><td>Le fournisseur a été approuvé et est intégré.</td></tr>
        <tr><td><span class="status-label">Rejeté</span></td><td>Le fournisseur n'a pas été approuvé.</td></tr>
        <tr><td><span class="status-label">Inactif</span></td><td>Le fournisseur n'est plus actif.</td></tr>
    </table>

    <h3>Trouver vos demandes de fournisseurs</h3>
    <p>Allez dans <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Parties prenantes</span> &rarr; <span class="menu-label">Intégration des fournisseurs</span>. Vous verrez une liste de fournisseurs avec possibilité de recherche, affichant leur statut et des actions rapides. Les colonnes et les actions dépendent de votre rôle : par exemple, le rôle Approvisionnement ne voit pas les colonnes de niveau et de score de sécurité et ne dispose que de l'action Voir. Utilisez les filtres en haut (par exemple <strong>Tous</strong>, <strong>Approuvés</strong>, <strong>En révision</strong>) pour affiner la liste. Utilisez <span class="btn-label">+ Nouvelle demande</span> pour démarrer un nouveau fournisseur.</p>
    <figure class="doc-figure">
        <img src="app/docs/vendor-onboarding-list.png" alt="Vendor Onboarding Requests list" loading="lazy">
        <figcaption><strong>Liste d'intégration des fournisseurs.</strong> Recherche, filtres et actions par fournisseur. Le filtre <strong>En révision</strong> est une vue unique qui combine les fournisseurs <em>En cours de révision</em> et <em>Examen IA</em>.</figcaption>
    </figure>

    <h3 id="procurement-onboarding">Les deux éléments dont chaque fournisseur a besoin avant examen</h3>
    <p>Ouvrez un fournisseur et consultez la carte <strong>Informations fournisseur</strong>. Deux champs contrôlent si le fournisseur peut être soumis pour examen cyber :</p>
    <ul>
        <li><strong>Intégration par l'approvisionnement</strong> &mdash; un champ Oui/Non répondant à la question <em>« Ce fournisseur a-t-il complété l'intégration par l'approvisionnement ? »</em> Ce champ doit être défini sur <strong>Oui</strong>.</li>
        <li><strong>ID fournisseur (VID)</strong> &mdash; l'identifiant à 4&ndash;8 chiffres attribué au fournisseur par votre système d'approvisionnement. Ce doit être un numéro valide de 4&ndash;8 chiffres.</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/vendor-info-card.png" alt="Vendor Information card showing Procurement Onboarding and Vendor ID fields" loading="lazy">
        <figcaption><strong>Carte Informations sur le fournisseur.</strong> L'<strong>Identifiant fournisseur (VID)</strong> et le champ d'onboarding des achats doivent tous deux être renseignés avant que le fournisseur puisse être soumis. <em>Remarque :</em> un modèle d'une version antérieure peut encore appeler ce champ <strong>« VSU Onboarded »</strong> ; il s'agit du même champ.</figcaption>
    </figure>

    <h3>Soumettre un fournisseur pour examen</h3>
    <ol class="steps">
        <li>Ouvrez le fournisseur depuis la liste <span class="menu-label">Intégration des fournisseurs</span> (la demande doit être en état <strong>Brouillon</strong>).</li>
        <li>Dans la carte <strong>Informations fournisseur</strong>, définissez <span class="field-label">Intégration par l'approvisionnement</span> sur <strong>Oui</strong> et entrez un <span class="field-label">ID fournisseur (VID)</span> valide (4&ndash;8 chiffres). Enregistrez vos modifications. Les utilisateurs Approvisionnement peuvent renseigner ces deux champs.</li>
        <li>Cliquez sur <span class="btn-label">Soumettre pour examen</span>. Il vous sera demandé de confirmer : <em>« Soumettre ce fournisseur pour examen ? Le fournisseur doit avoir un VID valide et être intégré à VSU. »</em> Cela concerne le bouton de la page du fournisseur. Une demande envoyée avec le formulaire d'intégration n'exige ni l'un ni l'autre, car un nouveau fournisseur est généralement examiné avant que les achats puissent créer son identifiant.</li>
        <li>Si les deux vérifications réussissent, le statut passe à <strong>Soumis</strong>; le fournisseur apparaît comme soumis pour l'équipe cyber. Aucun e-mail n'est envoyé.</li>
    </ol>
    <div class="callout callout-danger">
        <strong>Si la soumission est bloquée,</strong> vous verrez l'un de ces messages :
        <ul style="margin:8px 0 0;">
            <li>« Impossible de soumettre : Le fournisseur doit être intégré à VSU avant la soumission. Veuillez compléter l'évaluation d'intégration avec les détails VSU. » &rarr; définissez <strong>Intégration par l'approvisionnement</strong> sur <strong>Oui</strong>.</li>
            <li>« Impossible de soumettre : Un ID fournisseur (VID) valide est requis (4-8 chiffres). Veuillez compléter l'évaluation d'intégration avec l'ID fournisseur VSU. » &rarr; entrez un <strong>ID fournisseur</strong> valide de 4&ndash;8 chiffres.</li>
        </ul>
        Voir <a href="#troubleshooting">Dépannage</a> pour comprendre pourquoi cette règle existe.
    </div>
</div>

<div class="doc-section" id="custom-onboarding">
    <h2>Champs d'intégration personnalisés &amp; l'onglet Données personnalisées</h2>
    <p>Les champs fournisseur standard (nom, domaine, niveau, TVA, etc.) couvrent la plupart des besoins, mais chaque organisation suit des éléments supplémentaires. Un modèle d'intégration peut définir des <strong>champs personnalisés</strong> qui n'ont pas de colonne fournisseur standard. Leurs valeurs sont saisies par fournisseur et affichées dans l'onglet <strong>Donnees personnalisees</strong> du fournisseur.</p>

    <h3>Où résident les valeurs personnalisées : l'onglet Données personnalisées</h3>
    <p>Ouvrez un fournisseur depuis <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Parties Prenantes</span> &rarr; <span class="menu-label">Intégration des Fournisseurs</span>. Un onglet <strong>Donnees personnalisees</strong> se trouve à côté des autres onglets du fournisseur. Il contient toujours le répondant au questionnaire, et il liste aussi les valeurs des champs personnalisés du fournisseur lorsque le modèle d'intégration en définit, avec le nombre de valeurs enregistrées. Apportez vos modifications et cliquez sur le bouton d'enregistrement de l'onglet. Les champs sont regroupés selon la section de leur modèle. Les utilisateurs autorisés à voir un champ mais pas à le modifier le voient marqué <em>(lecture seule)</em>.</p>

    <h3>Définir un champ personnalisé (administrateurs)</h3>
    <p>Un champ personnalisé est simplement une question sur un modèle de catégorie <strong>Intégration</strong> dont le <span class="field-label">Nom du champ</span> n'est <em>pas</em> une colonne fournisseur intégrée. Il y a deux étapes, toutes deux dans le Portail d'administration :</p>
    <ol class="steps">
        <li><strong>Enregistrez le nom du champ.</strong> Allez dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Référence des champs</span>, cliquez sur <span class="btn-label">+ Ajouter un champ</span>, et ajoutez votre champ personnalisé (lettres minuscules, chiffres et traits de soulignement ; par ex. <code>data_residency_region</code>). Choisissez un type de colonne (texte, nombre, date, etc.) et la catégorie <span class="field-label">Intégration</span>.</li>
        <li><strong>Ajoutez une question qui y est mappée.</strong> Dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Générateur de modèles</span>, ouvrez votre modèle d'intégration, ajoutez une question et définissez son <span class="field-label">Nom du champ</span> sur le champ que vous venez d'enregistrer. Voir <a href="#admin-templates">Générateur de modèles d'évaluation</a>.</li>
    </ol>

    <h3>Nouveaux types de champs pour des réponses plus riches</h3>
    <p>Au-delà des types texte, nombre, date, liste déroulante et bouton radio existants, les questions (personnalisées ou standard) peuvent désormais utiliser :</p>
    <table class="doc-table">
        <tr><th>Type</th><th>Ce que voit le fournisseur</th></tr>
        <tr><td><strong>Cases à cocher</strong></td><td>Une liste à choix multiple &mdash; cochez chaque option applicable.</td></tr>
        <tr><td><strong>Groupe de boutons (multiple)</strong></td><td>Le même choix multiple, affiché sous forme de rangée de boutons bascule.</td></tr>
        <tr><td><strong>Téléphone</strong></td><td>Un numéro de téléphone avec un sélecteur d'indicatif pays &amp; drapeau (voir <a href="#question-types">Types de questions Téléphone &amp; TVA</a>).</td></tr>
        <tr><td><strong>Numéro de TVA</strong></td><td>Un numéro de TVA UE avec double saisie et validation VIES en direct (voir <a href="#question-types">Types de questions Téléphone &amp; TVA</a>).</td></tr>
    </table>
    <p>Les équivalents à choix unique (<strong>Liste déroulante</strong>, <strong>Boutons radio</strong>, <strong>Groupe de boutons</strong>) sont toujours disponibles. Les types à choix multiple nécessitent une liste d'<span class="field-label">Options</span> (une par ligne).</p>

    <h3>Contrôler qui peut voir et modifier un champ (restriction par rôle)</h3>
    <p>Sur les modèles d'intégration, chaque section et question <strong>personnalisée</strong> comporte deux contrôles de rôle, afin que vous puissiez tenir les champs sensibles à l'écart des personnes qui ne devraient pas les voir :</p>
    <ul>
        <li><span class="field-label">Visible par les rôles</span> &mdash; quels rôles peuvent <em>voir</em> le champ.</li>
        <li><span class="field-label">Rôles avec accès en visualisation et modification</span> &mdash; quels rôles peuvent le <em>modifier</em>.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Les champs personnalisés sont privés par défaut.</strong> Contrairement à une question standard, un champ personnalisé est masqué jusqu'à ce que vous accordiez un rôle. Tant qu'aucun rôle n'est accordé, seuls les super administrateurs peuvent le voir ou le modifier. Un champ qu'un utilisateur n'est pas autorisé à voir est exclu de l'onglet Données personnalisées, de la page fournisseur, de l'export CSV et de l'API pour cette personne. (Cette valeur par défaut d'octroi uniquement s'applique aux champs personnalisés ; les questions d'intégration standard ne sont jamais restreintes de cette façon.)
    </div>
    <p>L'octroi d'une section et l'octroi d'une question doivent tous deux autoriser une personne avant qu'elle ne voie cette question, vous pouvez donc masquer une section entière ou seulement des champs individuels à l'intérieur.</p>

    <h3>Valeurs personnalisées dans les exports et l'API</h3>
    <ul>
        <li><strong>Export CSV.</strong> Sur la liste <span class="menu-label">Intégration des fournisseurs</span>, <span class="btn-label">Exporter en CSV</span> (administrateurs et Cyber TPRM) ajoute désormais une colonne par champ personnalisé, nommée <code>custom:&lt;field_name&gt;</code>, à côté des colonnes standard.</li>
        <li><strong>API REST.</strong> La réponse pour un seul fournisseur (<code>GET /vendors/{id}</code>) inclut un tableau <code>custom_onboarding_data</code> ; chaque entrée contient <code>field_name</code>, <code>label</code>, <code>value</code>, <code>type</code>, <code>section</code> et <code>template_name</code>.</li>
    </ul>
    <p>Les deux lisent depuis le même endroit que l'onglet Données personnalisées et respectent la même visibilité par rôle &mdash; un champ que l'appelant (ou le propriétaire de la clé API) ne peut pas voir est laissé vide ou omis.</p>
</div>

<div class="doc-section" id="ai-review">
    <h2>Examen IA pour les fournisseurs</h2>
    <p>Certains fournisseurs proposent des services qui recourent à l'intelligence artificielle. Ces fournisseurs peuvent présenter des risques différents ; un statut <strong>Analyse IA</strong> dédié permet donc de les suivre séparément pendant le processus de revue.</p>

    <h3>Comment un fournisseur entre en Examen IA</h3>
    <p>Sur la carte <strong>Informations fournisseur</strong>, il y a un champ <span class="field-label">Les services utilisent l'IA</span>. Lorsque ce champ est défini sur <strong>Oui</strong>, un examinateur autorisé (un utilisateur <strong>Cyber TPRM</strong> ou un <strong>Administrateur</strong>) voit un lien <span class="btn-label">Forcer l'examen IA</span> directement sous ce champ.</p>
    <ol class="steps">
        <li>Ouvrez le fournisseur et confirmez que <span class="field-label">Les services utilisent l'IA</span> est défini sur <strong>Oui</strong>.</li>
        <li>Cliquez sur <span class="btn-label">Forcer l'examen IA</span>. Confirmez l'invite : <em>« Forcer ce fournisseur en Examen IA ? »</em></li>
        <li>Le statut du fournisseur passe à <strong>Examen IA</strong>.</li>
    </ol>
    <div class="callout callout-info">
        <strong>Pourquoi le lien pourrait-il ne pas apparaître ?</strong> Le lien <strong>Forcer l'examen IA</strong> s'affiche uniquement lorsque (1) vous avez la permission d'approuver, (2) <strong>Les services utilisent l'IA</strong> est sur <strong>Oui</strong>, et (3) le fournisseur n'est pas déjà en Examen IA. S'il n'est pas sur Oui, modifiez-le d'abord sur le fournisseur.
    </div>
    <p>Sur la page <a href="#procurement-cyber-status">Statut cyber de l'approvisionnement</a> et sur le filtre <strong>En révision</strong> de la liste des fournisseurs, les fournisseurs en <strong>Cours de révision</strong> et en <strong>Examen IA</strong> sont affichés ensemble &mdash; ainsi rien de ce qui est en cours d'examen n'est jamais masqué simplement parce qu'il est examiné avec l'IA.</p>
</div>

<div class="doc-section" id="procurement-cyber-status">
    <h2>Statut cyber de l'approvisionnement</h2>
    <p>La page <strong>Statut cyber</strong> offre à l'<strong>équipe d'approvisionnement</strong> une vue simple et toujours à jour des fournisseurs que l'équipe cyber examine et des dernières informations sur chacun d'eux &mdash; sans avoir besoin d'accéder aux outils de sécurité complets. L'équipe cyber publie de courtes mises à jour datées ; l'approvisionnement les lit ici (et dans un e-mail hebdomadaire).</p>
    <p>Ouvrez-la depuis <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Approvisionnement</span> &rarr; <span class="menu-label">Statut cyber</span>. Elle est disponible pour les utilisateurs <strong>Approvisionnement</strong>, <strong>Juridique</strong>, <strong>Cyber TPRM</strong> et <strong>Administrateur</strong>.</p>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status.png" alt="Procurement Cyber Status page" loading="lazy">
        <figcaption><strong>Approvisionnement &rarr; Statut cyber.</strong> Liste tous les fournisseurs dont le statut est <em>En cours de révision</em> ou <em>Examen IA</em>, avec le nombre de mises à jour et la date de la dernière mise à jour. Lorsqu'aucun fournisseur n'est en cours de révision, le tableau est remplacé par le message « Aucun fournisseur en cours de révision ».</figcaption>
    </figure>

    <h3>Consulter l'historique des mises à jour d'un fournisseur</h3>
    <ol class="steps">
        <li>Cliquez sur le nom d'un fournisseur dans le tableau <strong>Fournisseurs en cours de révision</strong>.</li>
        <li>Le panneau <strong>Historique des mises à jour d'approvisionnement</strong> s'ouvre, affichant toutes les mises à jour de la plus récente à la plus ancienne : la date et l'heure, qui l'a rédigée, le statut du fournisseur à ce moment-là et la note elle-même.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status-updates.png" alt="Procurement Update History for a vendor in review" loading="lazy">
        <figcaption><strong>Historique des mises à jour d'un fournisseur.</strong> Cliquer sur le nom d'un fournisseur ouvre son <strong>Historique des mises à jour d'approvisionnement</strong>. Chaque entrée affiche la date et l'heure, l'auteur, un badge indiquant le statut du fournisseur au moment de la rédaction de la note, et la note de l'équipe cyber &mdash; afin que l'approvisionnement puisse voir exactement où en est chaque examen. Les historiques longs sont paginés avec le contrôle <em>Afficher par page</em>.</figcaption>
    </figure>

    <h3>Pour les examinateurs cyber : publier une mise à jour pour l'approvisionnement</h3>
    <p>Les utilisateurs Cyber TPRM et les administrateurs peuvent publier une mise à jour pour un ou plusieurs fournisseurs à la fois :</p>
    <ol class="steps">
        <li>Sur la page <strong>Statut cyber</strong>, cochez la case à côté de chaque fournisseur que vous souhaitez mettre à jour.</li>
        <li>Cliquez sur <span class="btn-label">Fournir une mise à jour à l'approvisionnement</span>.</li>
        <li>Dans la fenêtre <strong>Fournir une mise à jour à l'approvisionnement</strong>, tapez votre note dans la zone <span class="field-label">Mise à jour</span>.</li>
        <li>Utilisez facultativement <span class="field-label">Changer le statut</span> pour faire avancer le(s) fournisseur(s) (par exemple vers <strong>Évaluation</strong>, <strong>Approuvé</strong> ou <strong>Rejeté</strong>). Laissez-le sur <em>Conserver le statut actuel</em> pour ajouter uniquement une note.</li>
        <li>Cliquez sur <span class="btn-label">Enregistrer la mise à jour</span>. La mise à jour est enregistrée pour chaque fournisseur sélectionné.</li>
    </ol>

    <h3>L'e-mail hebdomadaire de résumé d'approvisionnement</h3>
    <p>Pour tenir l'approvisionnement informé sans que quiconque ait besoin de se connecter, la plateforme peut envoyer par e-mail un <strong>résumé hebdomadaire</strong> listant tous les fournisseurs en cours de révision avec leur mise à jour la plus récente. Par défaut, il est envoyé <strong>chaque lundi à 7h00</strong>.</p>
    <ol class="steps">
        <li>Un administrateur va dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Paramètres de messagerie</span>, clique sur l'onglet <strong>Approvisionnement</strong> et trouve les options <strong>Résumé des mises à jour d'approvisionnement</strong>.</li>
        <li>Définissez <span class="field-label">Activer le récapitulatif des achats</span> sur <strong>Activé</strong> et entrez une ou plusieurs adresses e-mail dans <span class="field-label">Destinataires du récapitulatif</span> (séparées par des virgules).</li>
        <li>Cliquez sur <span class="btn-label">Enregistrer les paramètres</span>. Vous pouvez également en envoyer un immédiatement avec <span class="btn-label">Envoyer le résumé maintenant</span> pour le tester.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-scheduler.png" alt="Admin Scheduler showing the Procurement Update Digest job" loading="lazy">
        <figcaption><strong>Admin &rarr; Planificateur.</strong> La tâche <strong>Résumé des mises à jour d'approvisionnement</strong> (vers le bas de la liste) s'exécute chaque semaine. Le Planificateur est l'endroit où les administrateurs activent, désactivent et planifient toutes les tâches automatisées.</figcaption>
    </figure>
</div>

<!-- ================================================================
     INTEGRATIONS: GRIP, HERO, ZSCALER
     ================================================================ -->
<div class="doc-section" id="shadow-saas-grip">
    <h2>Intégration Grip Shadow SaaS</h2>
    <p>Le « Shadow SaaS » désigne les applications cloud utilisées par les employés sans avoir jamais été formellement approuvées. <strong>Grip Security</strong> est un service qui découvre ces applications. Connectez votre compte Grip : la plateforme importe automatiquement les applications trouvées par Grip, avec le nombre de personnes qui utilisent chacune, un score de risque et des alertes de sécurité, et les répertorie sur votre page <a href="#tprm-shadow-saas">Shadow SaaS</a>.</p>
    <p>Il est configuré par un administrateur dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> sous l'onglet <strong>Grip</strong>. Grip est l'un des deux fournisseurs Shadow SaaS (l'autre est <a href="#shadow-saas-hero">Hero</a>) ; un seul peut être activé à la fois.</p>

    <h3>Connexion à Grip (étape par étape)</h3>
    <ol class="steps">
        <li>Dans Grip, créez un <strong>jeton API</strong> et notez l'URL de base de votre tenant (elle se termine par <code>/public/saas</code>, par exemple <code>https://tenant.dep.grip.security/public/saas</code>).</li>
        <li>Dans la plateforme, allez dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> et trouvez la carte <strong>Connexion Grip Security</strong>.</li>
        <li>Cochez <span class="field-label">Activer l'intégration Grip Security</span>.</li>
        <li>Collez l'URL de votre tenant dans <span class="field-label">Serveur (URL de base du tenant)</span> et votre jeton dans <span class="field-label">Jeton API</span>.</li>
        <li>Cliquez sur <span class="btn-label">Enregistrer la configuration</span>, puis sur <span class="btn-label">Tester la connexion</span> pour confirmer. Un message de succès ressemble à <em>« Connecté à Grip — l'exemple a retourné 1 enregistrement(s) »</em>.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grip-card.png" alt="Grip Security Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Connexion Grip Security.</strong> Entrez l'URL de votre tenant et le jeton API, enregistrez, puis testez.</figcaption>
    </figure>

    <h3>Maintenir les données à jour automatiquement</h3>
    <p>Utilisez la carte partagée <strong>Réhydratation planifiée</strong> (sous les onglets de fournisseurs) pour actualiser les données du fournisseur activé selon un calendrier. Cochez <span class="field-label">Activer la réhydratation planifiée</span> et entrez une <span class="field-label">Planification (expression cron)</span> &mdash; par exemple <code>0 2 * * *</code> pour une actualisation quotidienne à 2h00 ; la carte affiche un résumé en langage courant de ce que vous avez saisi. La tâche est installée automatiquement dans le planificateur système (aucune étape manuelle sur le serveur) et survit aux redémarrages. Vous pouvez également cliquer sur <span class="btn-label">Exécuter maintenant</span> pour actualiser immédiatement. Le même calendrier s'applique au fournisseur actuellement activé (Grip ou Hero).</p>

    <h3>Ce que vous verrez ensuite</h3>
    <p>Les applications découvertes apparaissent sur la page <span class="menu-label">Shadow SaaS</span> en tant qu'entrées <strong>En attente</strong> avec un score de risque (affiché sur une échelle de 1&ndash;5), une catégorie et un nombre d'utilisateurs. Pour une application En attente, vous pouvez la <strong>Refuser</strong> (la marquer comme non autorisée et éventuellement la bloquer dans Zscaler) ou l'<strong>Ignorer</strong>. Pour intégrer des applications en tant que fournisseurs, cochez-les et cliquez sur <span class="btn-label">Intégrer la sélection</span>. Une application que vous avez refusée affiche un bouton <strong>Autoriser</strong>, qui l'intègre en tant que fournisseur et supprime le blocage Zscaler. Tant que Grip est connecté, le bouton Ignorer s'appelle <strong>Tolérer</strong> et le statut affiché est <strong>Toléré</strong>.</p>
    <figure class="doc-figure">
        <img src="app/docs/shadow-saas.png" alt="Shadow SaaS list page" loading="lazy">
        <figcaption><strong>La page Shadow SaaS.</strong> Applications découvertes et importées avec leurs risques et actions. Les applications intégrées en tant que fournisseurs sont ignorées lors des synchronisations futures, et tout ce que vous ignorez ou tolérez le reste, sauf si son état est modifié dans Grip.</figcaption>
    </figure>

    <h3>Source de données Live vs. Local (en cache)</h3>
    <p>Sur la carte Connexion Grip Security, <span class="field-label">Source de données</span> contrôle d'où les pages Grip lisent :</p>
    <ul>
        <li><strong>Live</strong> &mdash; appelle l'API Grip pour chaque page. Toujours à jour, mais plus lourd pour l'API.</li>
        <li><strong>Local (hydraté/en cache)</strong> &mdash; sert à partir de la copie des données Grip conservée dans la base de données de la plateforme. Plus léger pour l'API. En mode Local, chaque synchronisation <strong>actualise entièrement</strong> cette copie ; entre les synchronisations, les pages servent à partir de l'instantané plutôt que d'appeler Grip.</li>
    </ul>

    <h3>Surveiller et contrôler une synchronisation</h3>
    <p>Pendant qu'une synchronisation est en cours, la carte <strong>Dernière synchronisation</strong> affiche un relevé de progression en direct &mdash; <em>&ldquo;Hydratation des listes d'utilisateurs par application &mdash; NN% (D / T applications)&rdquo;</em> &mdash; au-dessus d'un bouton <span class="btn-label">Arrêter la synchronisation</span> qui annule l'exécution de manière coopérative. Pour effacer entièrement les données Grip servies localement, utilisez <span class="btn-label">Vider les données</span> sur la même carte : cela efface les tables miroir Grip, les lignes Grip de la liste Shadow SaaS et la télémétrie Grip apposée sur les fiches fournisseurs (l'onglet Données SaaS). Votre historique de synchronisation est conservé, et la synchronisation suivante réhydrate tout à partir de Grip.</p>

    <h3>Note SecurityScorecard (SSC)</h3>
    <p>Lorsque Grip est connecté, une colonne <strong>SSC</strong> affiche la note en lettre <strong>SecurityScorecard</strong> (A&ndash;F) de chaque application ou fournisseur sur la liste Shadow SaaS, sur la liste SRS des fournisseurs et sur l'onglet Données SaaS du fournisseur. Elle n'apparaît que lorsque Grip est activé.</p>

    <h3>L'onglet &ldquo;Données SaaS&rdquo; du fournisseur</h3>
    <p>Lorsqu'un fournisseur correspond à une application découverte par Grip, un onglet <strong>Données SaaS</strong> en lecture seule apparaît sur la page de ce fournisseur, faisant remonter la télémétrie Grip recueillie lors de la synchronisation sans quitter le fournisseur : <strong>Première découverte</strong>, <strong>Comptes actifs</strong> (un lien vers la liste des utilisateurs affectés), <strong>Dernière utilisation connue</strong>, classification de l'application, note <strong>Security Scorecard</strong>, catégorie, profondeur d'IA, signaux de conformité et prise en charge SAML/MFA.</p>

    <h3>Alertes de violation Grip</h3>
    <p>Grip peut également alimenter la plateforme en incidents de sécurité. Cochez <span class="field-label">Faire remonter les informations de violation Grip dans les Alertes de violation / cyber</span> sur la carte de connexion et les alertes Grip &ldquo;Security Incident Detected&rdquo; sont écrites dans votre liste <a href="#breach-alerts">Alertes de violation / cyber</a> à chaque synchronisation. (Cela nécessite également que la fonctionnalité Alertes de violation / cyber soit activée sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Paramètres de messagerie</span>.)</p>
    <div class="callout callout-info">
        <strong>Les données personnelles sont chiffrées au repos.</strong> Les noms, adresses e-mail et autres détails personnels dans les données Grip mises en cache sont chiffrés dans la base de données et déchiffrés uniquement lorsqu'ils sont affichés dans l'application ou renvoyés par l'API. Ceci est automatique et ne nécessite aucune configuration.
    </div>
</div>

<div class="doc-section" id="posture-management-role">
    <h2>Rôle Gestion de la posture (Grip)</h2>
    <p>Grip vérifie les paramètres de sécurité de vos tenants SaaS connectés, par exemple un tenant Okta ou un tenant Microsoft 365, et les résultats apparaissent sous <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">Posture</span> &rarr; <span class="menu-label">Gestion de la posture</span>. Le groupe <strong>Gestion de la posture</strong> permet de donner à quelqu'un accès à la posture des seuls tenants <em>choisis</em>. Un administrateur Okta, par exemple, peut voir la posture du tenant Okta sans voir quoi que ce soit d'autre dans la plateforme. Le groupe n'est proposé que lorsque l'<a href="#shadow-saas-grip">intégration Grip</a> est activée.</p>

    <h3>Ce que voit un utilisateur Gestion de la posture</h3>
    <ul>
        <li>La <strong>Gestion de la posture</strong> de ses tenants uniquement : le score de posture, les cartes des tenants et des domaines de sécurité, la liste des contrôles et les constats de chaque contrôle. Un contrôle d'un autre tenant ne peut pas être ouvert.</li>
        <li>L'<strong>ITDR</strong> (menaces d'identité) de ses tenants uniquement. Grip n'indique pas de quel tenant provient une menace ; une menace n'est donc affichée que lorsqu'un seul tenant connecté provient du même produit (par exemple une menace Azure AD et l'unique tenant Microsoft 365). Une menace qui pourrait appartenir à plusieurs tenants lui est masquée.</li>
        <li>Aucune autre page Shadow SaaS. Un utilisateur dont le seul groupe est Gestion de la posture arrive directement sur la Gestion de la posture après sa connexion.</li>
        <li>Il ne peut pas actualiser les données depuis Grip ni accorder lui-même des dérogations ; il peut <strong>demander</strong> une dérogation (voir ci-dessous).</li>
    </ul>
    <p>Les utilisateurs Administrateur, Cyber TPRM et Auditeur continuent de voir tous les tenants, exactement comme auparavant.</p>

    <h3>Accorder l'accès aux tenants (étape par étape)</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utilisateurs</span> et cliquez sur le bouton <span class="btn-label">Groupes</span> sur la ligne de l'utilisateur.</li>
        <li>Cochez <span class="field-label">Gestion de la posture</span>. Une liste des <strong>tenants SaaS connectés</strong> apparaît sous les groupes. Il s'agit des tenants pour lesquels Grip remonte des contrôles de posture, avec le produit et le nombre de contrôles de chaque tenant.</li>
        <li>Cochez les tenants que cet utilisateur peut voir, par exemple <em>Okta SSPM</em> et <em>O365</em>.</li>
        <li>Cliquez sur <span class="btn-label">Enregistrer les attributions</span>. La modification est consignée dans le journal d'activité.</li>
    </ol>
    <p>Pour modifier les tenants plus tard, ouvrez la même boîte de dialogue et cochez-les ou décochez-les. Retirer l'utilisateur du groupe supprime également son accès aux tenants. Si aucun tenant n'apparaît, lancez d'abord une synchronisation Grip : les tenants sont listés dès que Grip a renvoyé des contrôles de posture.</p>

    <h3>Demander et approuver des dérogations</h3>
    <p>Une dérogation indique qu'un constat est un risque accepté ; il ne pèse donc plus sur le score de posture. Les utilisateurs Gestion de la posture peuvent en demander une ; seul un approbateur peut l'accorder.</p>
    <ol class="steps">
        <li>L'utilisateur ouvre un contrôle, coche les constats, rédige une <span class="field-label">Justification</span>, définit éventuellement une date d'expiration, puis clique sur <span class="btn-label">Demander une dérogation pour la sélection</span>.</li>
        <li>Les constats affichent <strong>En attente d'approbation</strong>. Une demande ne change encore rien : le contrôle conserve son statut et le score reste inchangé. L'utilisateur peut <span class="btn-label">Retirer</span> une demande en attente.</li>
        <li>Les approbateurs (Administrateur et Cyber TPRM) voient <strong>Demandes de dérogation en attente de votre approbation</strong> sur la page Gestion de la posture, ainsi qu'un compteur à côté de Gestion de la posture dans la barre latérale. Ils ouvrent le contrôle et cliquent sur <span class="btn-label">Approuver</span>, ou sur <span class="btn-label">Rejeter</span> avec un motif facultatif.</li>
        <li>Lors de l'approbation, la plateforme vérifie d'abord que Grip remonte toujours le constat et que la date d'expiration est toujours valide, puis crée la dérogation. La dérogation indique qui l'a demandée. Si Grip ne remonte plus le constat, la demande est clôturée à la place.</li>
    </ol>
    <p>Les utilisateurs voient l'issue de leurs demandes, ainsi que tout motif fourni, sous <strong>Vos demandes de dérogation</strong> sur la page Gestion de la posture.</p>

    <h3>Notifications par e-mail</h3>
    <p>Lorsque l'e-mail est activé, chaque nouvelle demande est envoyée par e-mail à tous les approbateurs qui peuvent voir tous les tenants, et chaque décision est renvoyée par e-mail à la personne qui l'a demandée. Le retrait d'une demande n'envoie rien. Les e-mails nomment le contrôle et le tenant et renvoient vers le contrôle, mais ne nomment jamais le constat lui-même, car les constats peuvent permettre d'identifier des personnes. Le texte se modifie dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Paramètres de messagerie</span> &rarr; <strong>Shadow SaaS</strong> (modèles <em>Posture Waiver Requested</em> et <em>Posture Waiver Decided</em>).</p>
    <p>Pour ne plus envoyer ces e-mails, décochez <span class="field-label">Envoyer les e-mails de dérogation de posture</span> dans le même onglet. Les demandes et les approbations continuent de fonctionner ; seuls les e-mails cessent.</p>
    <p>Pour envoyer les nouvelles demandes à des adresses précises, par exemple une boîte partagée, saisissez-les dans <span class="field-label">Destinataires des demandes de dérogation</span> dans le même onglet, séparées par des virgules. Si ce champ est vide, chaque approbateur qui voit tous les locataires reçoit un e-mail. Les e-mails de décision vont toujours au demandeur.</p>

    <h3>Autorisations sur la page Groupes ACL</h3>
    <p><span class="menu-label">Admin</span> &rarr; <span class="menu-label">Groupes ACL</span> affiche une section <strong>Gestion de la posture (Grip)</strong> avec trois autorisations :</p>
    <table class="doc-table">
        <tr><th>Permission</th><th>Ce qu'elle autorise</th></tr>
        <tr><td><code>posture.view</code></td><td>Consulter la Gestion de la posture et l'ITDR pour les tenants attribués à l'utilisateur</td></tr>
        <tr><td><code>posture.waiver_request</code></td><td>Demander des dérogations pour les constats de ces tenants</td></tr>
        <tr><td><code>posture.waiver_approve</code></td><td>Approuver ou rejeter les demandes de dérogation</td></tr>
    </table>
    <p>Le groupe Gestion de la posture dispose de la consultation et de la demande ; Administrateur et Cyber TPRM disposent des trois ; Auditeur dispose de la consultation. Les groupes intégrés ne peuvent pas être modifiés, mais vous pouvez créer un groupe personnalisé et lui attribuer ces permissions. Un groupe personnalisé disposant de <code>posture.view</code> obtient également la liste des tenants dans la boîte de dialogue Groupes.</p>

    <h3>Carte du tableau de bord</h3>
    <p>Lorsque Grip est connecté, le tableau de bord peut afficher une carte <strong>Gestion de la posture</strong> avec le score de posture, le nombre de contrôles en échec et le nombre de tenants connectés. Les approbateurs voient également combien de demandes de dérogation sont en attente ; les autres utilisateurs voient combien de contrôles de gravité élevée sont en échec. Les utilisateurs Gestion de la posture voient uniquement les chiffres de leurs propres tenants. Choisissez les cartes affichées sous <span class="menu-label">Profil</span> &rarr; <strong>Modules du tableau de bord</strong> (jusqu'à 10).</p>
</div>

<div class="doc-section" id="shadow-saas-hero">
    <h2>Intégration Hero Shadow SaaS</h2>
    <p><strong>HERO Security</strong> est un fournisseur alternatif de Shadow SaaS. Au lieu de Grip, vous pouvez connecter un compte HERO et la plateforme importe les fournisseurs que HERO découvre &mdash; avec leur statut, un score de risque, le contact le plus actif et un nombre d'utilisateurs &mdash; dans la même liste <a href="#tprm-shadow-saas">Shadow SaaS</a>. Grip et Hero sont <strong>mutuellement exclusifs</strong> : activer Hero désactive automatiquement Grip (et vice-versa), de sorte que la liste est toujours alimentée par exactement un fournisseur.</p>
    <p>Il est configuré par un administrateur dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> sous l'onglet <strong>Hero</strong>.</p>

    <h3>Connexion à Hero (étape par étape)</h3>
    <ol class="steps">
        <li>Dans le panneau d'administration HERO, créez un <strong>client API</strong> et copiez son <strong>Client ID</strong> et son <strong>Client Secret</strong> (le secret n'est affiché qu'une seule fois).</li>
        <li>Dans la plateforme, allez dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> et ouvrez l'onglet <strong>Hero</strong> pour trouver la carte <strong>Connexion HERO Security</strong>.</li>
        <li>Cochez <span class="field-label">Activer l'intégration HERO Security</span> (cela désactive Grip).</li>
        <li>Laissez <span class="field-label">Serveur (URL de base)</span> sur <code>https://api.herosecurity.ai/stable</code> sauf indication contraire, et collez votre <span class="field-label">Client ID</span> et votre <span class="field-label">Client Secret</span>.</li>
        <li>Cliquez sur <span class="btn-label">Enregistrer la configuration</span>, puis sur <span class="btn-label">Tester la connexion</span>. Un message de succès ressemble à <em>« Connecté à HERO — l'exemple a retourné 1 enregistrement(s) »</em>.</li>
    </ol>

    <h3>Ce que vous verrez ensuite</h3>
    <p>Les fournisseurs HERO apparaissent sur la page <span class="menu-label">Shadow SaaS</span> de la même façon que les applications Grip &mdash; en tant qu'entrées <strong>En attente</strong> que vous pouvez Refuser ou Ignorer, ou intégrer en tant que fournisseurs avec <span class="btn-label">Intégrer la sélection</span>. Pour chaque fournisseur, la plateforme enregistre :</p>
    <ul>
        <li><strong>Score de risque (1&ndash;5)</strong> &mdash; dérivé du problème de sécurité ouvert le plus grave que HERO a pour ce fournisseur (critique&nbsp;=&nbsp;5 jusqu'à faible&nbsp;=&nbsp;2 ; les fournisseurs sans problèmes ouverts ne sont pas notés). C'est la même échelle de 1&ndash;5 que Grip utilise.</li>
        <li><strong>Responsable de la relation</strong> &mdash; le contact observé le plus actif du fournisseur (l'utilisateur ayant la plus haute activité par e-mail).</li>
        <li><strong>Nombre d'utilisateurs</strong> &mdash; combien d'utilisateurs ont été observés interagissant avec le fournisseur.</li>
        <li><strong>Type de risque</strong> &mdash; un résumé des signaux d'engagement de HERO (autorisation, activité, engagement commercial) et le nombre de problèmes ouverts.</li>
    </ul>
    <p>Certaines colonnes fournies par d'autres sources (catégorie d'application, support MFA, historique des violations, volumes de trafic, partage de fichiers) ne font pas partie de l'API HERO, elles restent donc vides pour les lignes Hero.</p>

    <div class="callout callout-info">
        <strong>Avertissement sur le temps de synchronisation.</strong> HERO retourne ses données par fournisseur et limite le débit des requêtes, donc une actualisation complète d'un grand tenant s'exécute pendant plusieurs minutes en arrière-plan. La tâche planifiée et « Exécuter maintenant » s'auto-régulent automatiquement pour rester dans les limites de HERO.
    </div>
</div>

<div class="doc-section" id="zscaler">
    <h2>Intégration de blocage Zscaler</h2>
    <p><strong>Zscaler</strong> est un service de sécurité web capable de bloquer l'accès à des sites web. Grâce à cette intégration, lorsque vous <strong>Refusez</strong> une application non autorisée sur la page Shadow SaaS, la plateforme peut automatiquement ajouter le domaine web de cette application à une liste de blocage dans votre compte Zscaler &mdash; afin que les utilisateurs ne puissent plus y accéder. Cliquer sur <strong>Autoriser</strong> par la suite intègre l'application en tant que fournisseur et supprime le blocage.</p>
    <p>Il est configuré par un administrateur dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span>, sur la carte <strong>Connexion Zscaler</strong>.</p>

    <h3>Connexion à Zscaler (étape par étape)</h3>
    <ol class="steps">
        <li>Dans Zscaler (ZIdentity), créez un <strong>client API</strong> et copiez son <strong>Client ID</strong> et son <strong>Client Secret</strong>. Notez votre <strong>domaine personnalisé</strong> (la partie avant <code>.zslogin.net</code>).</li>
        <li>Dans ZIA, créez (ou sélectionnez) une <strong>catégorie d'URL personnalisée</strong> à laquelle les domaines bloqués seront ajoutés, et notez son nom exact.</li>
        <li>Dans la carte <strong>Connexion Zscaler</strong> de la plateforme, cochez <span class="field-label">Activer le blocage par catégorie d'URL Zscaler lors du refus</span>.</li>
        <li>Remplissez <span class="field-label">URL de l'API</span> (par défaut <code>https://api.zsapi.net</code>), <span class="field-label">Domaine personnalisé ZIdentity</span>, <span class="field-label">Client ID</span>, <span class="field-label">Client Secret</span> et le nom de la <span class="field-label">Catégorie d'URL</span>.</li>
        <li>Cliquez sur <span class="btn-label">Enregistrer la configuration</span>, puis sur <span class="btn-label">Tester la connexion</span> pour confirmer que les identifiants fonctionnent.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/zscaler-card.png" alt="Zscaler Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Connexion Zscaler.</strong> Lorsqu'activé, le bouton <strong>Refuser</strong> sur une application Shadow SaaS ajoute son domaine à la catégorie d'URL que vous nommez ici. La catégorie doit déjà exister dans Zscaler.</figcaption>
    </figure>
    <div class="callout callout-info">
        <strong>Si le blocage est désactivé,</strong> refuser une application la marque uniquement comme non autorisée dans la plateforme ; rien n'est envoyé à Zscaler. Vous verrez <em>« Marquée non autorisée. L'intégration Zscaler n'est pas activée ; le domaine n'a pas été bloqué. »</em>
    </div>
</div>


<div class="doc-section" id="breach-alerts">
    <h2>Alertes de violation / cyber</h2>
    <p>La page <strong>Violations / Alertes Cyber</strong> rassemble en un seul endroit les signaux de violation et de renseignement sur les menaces concernant votre chaîne d'approvisionnement fournisseurs. Ouvrez-la depuis <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Violations / Alertes Cyber</span> &rarr; <span class="menu-label">Alertes de Violation</span> ; un badge rouge indique le nombre de nouvelles alertes. Les administrateurs, les utilisateurs Cyber TPRM et les auditeurs peuvent la consulter.</p>

    <h3>D'où proviennent les alertes</h3>
    <p>Les alertes comprennent les violations révélées par les analyseurs IA de violations &amp; OSINT (voir <a href="#admin-ai">Intégration IA</a>) et, lorsqu'ils sont activés, les incidents de sécurité de <a href="#shadow-saas-grip">Grip</a>. Chaque alerte affiche l'entité affectée, les utilisateurs potentiellement impactés, la technologie et la date de détection. Un incident sur une application SaaS que vous n'avez <strong>pas</strong> intégrée en tant que fournisseur est étiqueté <strong>&ldquo;Shadow SaaS&rdquo;</strong> avec le nombre d'utilisateurs potentiellement impactés ; si cette application est intégrée ultérieurement, les incidents futurs sont plutôt rattachés au fournisseur. Ouvrez une alerte pour voir les fournisseurs concernés, chacun avec un lien.</p>

    <h3>Qui a été affecté</h3>
    <p>Pour un incident provenant de Grip, le nombre d'utilisateurs impactés renvoie à une liste des <strong>utilisateurs affectés</strong> pour cette application. La liste est paginée et filtrable (par exemple par méthode d'authentification) et dispose d'une zone <strong>Rechercher par nom ou e-mail</strong> pour trouver une personne spécifique. Comme la liste des utilisateurs est stockée chiffrée, la recherche s'exécute sur les données déchiffrées dans l'application, elle fonctionne donc de la même manière que le tri et la pagination.</p>

    <h3>Traiter les alertes en masse</h3>
    <p>Les administrateurs et les utilisateurs Cyber TPRM disposent d'une barre d'outils à sélection multiple sur la liste. Cochez les alertes souhaitées (ou utilisez <strong>Tout cocher</strong>) et appliquez une action à toutes en même temps :</p>
    <ul>
        <li><span class="btn-label">Accuser réception</span> &mdash; marquez les alertes comme vues.</li>
        <li><span class="btn-label">Faux positif</span> &mdash; marquez-les comme n'étant pas un problème réel.</li>
        <li><span class="btn-label">Supprimer</span> &mdash; supprimez-les. <strong>Administrateurs uniquement</strong>, et confirmé avant exécution.</li>
    </ul>
</div>


<!-- ================================================================
     LEGAL: CCPA AND CONTRACTS (CLM)
     ================================================================ -->
<div class="doc-section" id="legal-overview">
    <h2>La section Juridique : CCPA et contrats (CLM)</h2>
    <p>La section <span class="menu-label">Juridique</span> de la barre latérale contient deux modules facultatifs. Les deux sont désactivés tant qu'un administrateur ne les a pas activés.</p>
    <ol class="steps">
        <li>Allez dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Fonctionnalités</span>.</li>
        <li>Activez le <strong>Module CCPA</strong>, la <strong>Gestion du cycle de vie des contrats (CLM)</strong>, ou les deux, et cliquez sur <span class="btn-label">Enregistrer les fonctionnalités</span>.</li>
        <li>Attribuez aux personnes les bons groupes sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utilisateurs</span> avec le bouton <span class="btn-label">Groupes</span>, par exemple <strong>Juridique</strong> ou <strong>Achats</strong>.</li>
    </ol>
    <p>La désactivation d'un module masque ses pages, ses modèles et ses questions. Ses données sont conservées et réapparaissent lorsque vous le réactivez.</p>
    <h3>Où tout se trouve</h3>
    <table class="doc-table">
        <tr><th>Page</th><th>Ce que vous y faites</th><th>Qui la voit</th></tr>
        <tr><td><span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Juridique</span> &rarr; <span class="menu-label">Contrats (CLM)</span></td><td>La liste des contrats, les nouveaux contrats, les renouvellements, les approbations qui vous attendent. La page renvoie au tableau de bord, au playbook, à la page d'importation et aux paramètres</td><td>Juridique, Achats, Cyber TPRM, Administrateurs *</td></tr>
        <tr><td><span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Juridique</span> &rarr; <span class="menu-label">Tableau de bord des contrats</span></td><td>Des graphiques et une liste des contrats à traiter</td><td>Les mêmes personnes</td></tr>
        <tr><td><span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Juridique</span> &rarr; <span class="menu-label">Fournisseurs CCPA</span></td><td>Les fournisseurs dans le périmètre de la CCPA, leur questionnaire et leurs écarts</td><td>Juridique, Cyber TPRM, Administrateurs</td></tr>
        <tr><td><span class="menu-label">Signatures en attente</span> (en haut de la barre latérale)</td><td>Les contrats en attente de votre signature</td><td>Signataires autorisés</td></tr>
        <tr><td><span class="menu-label">Paramètres CLM</span> (sur la page Contrats, ou <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Paramètres CLM</span>)</td><td>Politique d'accès, règles d'approbation, alertes et connexions à Microsoft 365, DocuSign et Acrobat Sign</td><td>Les personnes qui gèrent les contrats ; les connexions sont réservées aux administrateurs</td></tr>
    </table>
    <p>* C'est le réglage par défaut. La <a href="#legal-clm-access">Politique d'accès aux contrats</a> peut modifier qui lit et qui gère les contrats.</p>
    <h3>Un contrat du début à la fin</h3>
    <ol>
        <li>Les Achats ou le service juridique <a href="#legal-clm-create">créent le contrat</a> et téléversent le premier brouillon.</li>
        <li>Le service juridique <a href="#legal-clm-ai">le vérifie par rapport au playbook</a> et au risque du fournisseur, puis ajoute les protections manquantes.</li>
        <li>Le service juridique <a href="#legal-contract-portal">le partage avec le cocontractant</a> et traite ses modifications.</li>
        <li>Des collègues <a href="#legal-clm-approval-rules">approuvent</a> la version finale après une <a href="#legal-clm-final-review">revue finale</a>.</li>
        <li>Il est <a href="#legal-contract-signature">signé</a> et passe au statut Signé.</li>
        <li>Les <a href="#legal-clm-renewals">alertes de renouvellement</a> vous rappellent à temps de renouveler, de renégocier ou de notifier un préavis.</li>
    </ol>
</div>

<div class="doc-section" id="legal-ccpa">
    <h2>Fournisseurs CCPA</h2>
    <p>Le <strong>Module CCPA</strong> vous aide à repérer et à évaluer les fournisseurs qui traitent des informations personnelles de résidents de Californie au titre du California Consumer Privacy Act. Un administrateur l'active dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Fonctionnalités</span>.</p>
    <h3>1. Le formulaire d'intégration pose les questions de périmètre</h3>
    <p>Les nouvelles demandes de fournisseur comportent une section <strong>Confidentialité Californie (CCPA)</strong> avec cinq courtes questions : si le fournisseur aura accès à des informations personnelles de résidents de Californie, s'il effectue du suivi publicitaire ou utilise nos données pour son propre compte, si les données sont sensibles, si le fournisseur nous fournit des données personnelles, et si des mineurs de moins de 16 ans ou des décisions automatisées sont concernés. Les réponses déterminent trois éléments :</p>
    <ul>
        <li><strong>Statut :</strong> <span class="status-label">Dans le périmètre CCPA</span>, <span class="status-label">Hors du périmètre CCPA</span> ou <span class="status-label">Non évalué</span>.</li>
        <li><strong>Risque :</strong> Risque élevé ou Risque standard.</li>
        <li><strong>Rôle probable :</strong> prestataire de services ou contractant, tiers (vente ou partage), ou source de données ou courtier en données. Le service juridique confirme le rôle.</li>
    </ul>
    <p>Lorsqu'un fournisseur s'avère être dans le périmètre, il reçoit un badge CCPA et le groupe <strong>Juridique</strong> est prévenu par e-mail. Le résultat est affiché sur la carte <strong>Confidentialité Californie (CCPA)</strong> de l'onglet <strong>Fournisseur</strong> du fournisseur.</p>
    <h3>2. Traiter la liste Fournisseurs CCPA</h3>
    <p>Ouvrez <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Juridique</span> &rarr; <span class="menu-label">Fournisseurs CCPA</span>. Les onglets <span class="field-label">Dans le périmètre</span>, <span class="field-label">Hors périmètre</span> et <span class="field-label">Non évalué</span> classent les fournisseurs. Chaque ligne indique le risque, le rôle probable, si le statut provient des réponses ou a été défini manuellement, l'état du questionnaire et les écarts ouverts. Dans la liste Intégration des Fournisseurs, le filtre <span class="field-label">CCPA uniquement</span> affiche les mêmes fournisseurs.</p>
    <h3>3. Envoyer le questionnaire</h3>
    <ol class="steps">
        <li>Ouvrez le fournisseur et allez à son onglet <strong>Évaluations</strong>.</li>
        <li>Cliquez sur <span class="btn-label">+ Nouvelle évaluation</span> et choisissez <strong>CCPA Vendor Privacy Assessment</strong>.</li>
        <li>Vérifiez le destinataire et créez l'évaluation. Le fournisseur reçoit un lien par e-mail.</li>
    </ol>
    <p>Le questionnaire comporte 60 questions réparties en 10 sections ; les questions qui ne s'appliquent pas au fournisseur restent masquées. Il n'est jamais envoyé automatiquement. Le service juridique, Cyber TPRM et les administrateurs peuvent l'envoyer à n'importe quel fournisseur.</p>
    <h3>4. Combler les écarts</h3>
    <p>Chaque réponse qui ne satisfait pas à l'exigence est répertoriée comme un <strong>écart</strong>, avec sa référence juridique, sa gravité et des indications sur ce qu'il faut demander. Le fournisseur ne voit jamais cette liste. Pour chaque écart, consignez une décision accompagnée d'une remarque : Ouvert, En remédiation, Risque accepté, Résolu ou Sans objet. Les administrateurs et les utilisateurs Cyber TPRM peuvent aussi transformer un écart en action de suivi dans le <a href="#tprm-action-plan">Plan d'action</a> du fournisseur.</p>
    <h3>Définir le statut manuellement</h3>
    <p>Les administrateurs et les utilisateurs Cyber TPRM peuvent ouvrir <span class="field-label">Définir le statut CCPA manuellement</span> sur la carte CCPA, choisir le statut et indiquer un motif. Un statut manuel est conservé jusqu'à ce que vous choisissiez de nouveau <span class="field-label">Utiliser les réponses d'intégration</span>. Chaque changement est journalisé.</p>
    <div class="callout callout-info">
        <strong>CCPA et contrats :</strong> lorsque CLM est également activé, le contrat d'un fournisseur dans le périmètre affiche un <strong>Runbook CCPA</strong> qui insère les clauses requises dans le contrat. Voir <a href="#legal-clm-ai">Playbook, analyse IA et runbooks</a>.
    </div>
    <div class="callout callout-warning">
        <strong>Il ne s'agit pas d'un avis juridique :</strong> le résultat de la détermination du périmètre et la liste des écarts aident votre conseil à travailler plus vite. Ils ne remplacent pas une décision juridique.
    </div>
</div>

<div class="doc-section" id="legal-contracts">
    <h2>Contrats (CLM) : statuts, versions et commentaires</h2>
    <p>La <strong>gestion du cycle de vie des contrats</strong> conserve en un seul endroit chaque contrat, chacune de ses versions et tout ce qui lui est arrivé. Un administrateur l'active dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Fonctionnalités</span> ; ouvrez-la depuis <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Juridique</span> &rarr; <span class="menu-label">Contrats (CLM)</span>. La <a href="#legal-clm-access">Politique d'accès aux contrats</a> détermine qui lit et qui gère les contrats.</p>

    <h3>Statuts et droits de modification</h3>
    <p>Un contrat passe par les étapes <strong>Réception, Rédaction, Revue juridique, Négociation, Approbation, Prêt pour signature, Signé</strong> (ou <strong>Expiré</strong> / <strong>Résilié</strong>). Les Achats ouvrent les demandes et peuvent les modifier aux étapes Réception et Rédaction, puis les envoient en Revue juridique. De la Revue juridique jusqu'à l'Approbation, les Achats peuvent uniquement consulter un contrat, sauf si un utilisateur du service juridique accorde à une personne nommée des droits de modification sur celui-ci dans la carte <span class="field-label">Accès en modification pour les achats</span>. <strong>Prêt pour signature</strong> verrouille une version finale (sans modifications suivies, commentaires ni texte masqué) : rien de nouveau ne peut être téléversé tant que le service juridique n'a pas fait revenir le contrat en arrière. Lorsque les achats envoient un contrat en revue juridique, son responsable juridique (ou le groupe juridique) reçoit un e-mail.</p>

    <h3>Versions, comparaison et analyse de chaque fichier</h3>
    <ul>
        <li><strong>Déposez</strong> des fichiers Word (.docx) ou PDF, de votre côté ou de celui du cocontractant. Chaque fichier est conservé exactement tel qu'il a été déposé, avec son empreinte SHA-256, et analysé pour détecter les logiciels malveillants.</li>
        <li>Chaque version est analysée automatiquement : modifications suivies, commentaires, texte masqué, contenu à risque comme les macros ou les liens externes, et <strong>modifications faites sans suivi des modifications</strong> par rapport à la version dont elle est issue.</li>
        <li><strong>Comparez</strong> deux versions quelconques et téléchargez une version comparée Word avec de vraies modifications suivies, ou une copie PDF. La mise en forme Word est conservée.</li>
        <li><strong>Restaurez</strong> une version antérieure : elle est ajoutée à nouveau comme nouvelle version, rien n'est donc perdu.</li>
    </ul>

    <h3>Traiter les modifications du cocontractant</h3>
    <ol class="steps">
        <li>Dans la carte <span class="field-label">Commentaires</span>, utilisez <span class="btn-label">Télécharger vN pour le cocontractant</span>, ou envoyez le lien sécurisé décrit ci-dessous. Les commentaires internes sont exclus, et le fichier contient une référence masquée à la version que vous avez envoyée. N est le numéro de version (par exemple v7) ; vous obtenez une copie Word que vous pouvez envoyer sans risque au fournisseur.</li>
        <li>Lorsque sa copie revient, déposez-la et laissez <span class="field-label">Basé sur</span> en automatique. Elle est rattachée à la version que vous avez envoyée, même si vous avez créé des versions plus récentes depuis.</li>
        <li>Dans la carte <span class="field-label">Approuver ou contester</span>, acceptez ou refusez chaque modification suivie, cochez <span class="field-label">Rétablir notre formulation</span> pour les modifications faites sans suivi des modifications, ou acceptez ou refusez tout le reste. Vos décisions sont enregistrées comme une nouvelle version ; le fichier du cocontractant est conservé tel que reçu.</li>
    </ol>

    <h3>Commentaires et notes</h3>
    <p>Les commentaires Word d'une version sont marqués <strong>internes</strong> ou <strong>partagés</strong>. Seuls les commentaires partagés figurent dans la copie destinée au cocontractant. Vous pouvez aussi ajouter un commentaire au document, ou une note interne qui n'est jamais écrite dans aucun fichier. Dans un fichier de l'autre partie, chaque commentaire est d'abord interne. Ceux de personnes qui ne sont pas utilisateurs ici sont listés avec un bouton qui partage tous les commentaires de cette personne ; partagez ceux de l'autre partie pour que l'échange reste dans le fichier.</p>

    <h3>Analyse IA et questions (facultatif)</h3>
    <p>Le service juridique peut vérifier une version par rapport à son propre playbook, poser des questions à son sujet et faire rédiger des modifications. Voir <a href="#legal-clm-ai">Playbook, analyse IA et runbooks</a>.</p>

    <h3>Journal d'activité</h3>
    <p>Chaque dépôt, téléchargement, changement de statut, décision et action sur le portail est enregistré dans un journal infalsifiable : chaque entrée est chaînée à la précédente, et la page indique si la chaîne est intacte.</p>
</div>

<div class="doc-section" id="legal-clm-create">
    <h2>Créer un contrat et le retrouver</h2>
    <h3>Nouveau contrat</h3>
    <ol class="steps">
        <li>Ouvrez <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Juridique</span> &rarr; <span class="menu-label">Contrats (CLM)</span> et cliquez sur <strong>Nouveau contrat</strong>.</li>
        <li>Saisissez un <span class="field-label">Titre</span> et choisissez le <span class="field-label">Type de contrat</span> : Contrat-cadre de services (MSA), Contrat de services professionnels (PSA), Énoncé des travaux (SOW), Bon de commande, Accord de traitement des données (DPA), Accord de confidentialité (NDA), Accord d'associé commercial (BAA), Avenant, Renouvellement, Contrat de licence, Lettre annexe ou Autre.</li>
        <li>Tapez dans la zone <span class="field-label">Fournisseur</span> pour trouver le fournisseur par société, domaine, ou nom ou e-mail du contact, puis <strong>choisissez-le dans la liste</strong>. Un texte simplement saisi ne rattache aucun fournisseur. C'est ce rattachement qui apporte au contrat le risque, les assurances et le statut CCPA du fournisseur.</li>
        <li>Ajoutez le <span class="field-label">Cocontractant (entité juridique)</span>, le montant, la devise et les dates que vous connaissez. Le service juridique peut définir le <span class="field-label">Responsable juridique</span> ; un <span class="field-label">Responsable achats/approvisionnement</span> peut également être défini.</li>
        <li>Créez-le. Le contrat démarre au statut <span class="status-label">Réception</span>. Téléversez le premier brouillon Word ou PDF sur sa page.</li>
    </ol>
    <h3>La liste des contrats</h3>
    <ul>
        <li><strong>Onglets :</strong> <span class="field-label">Ouverts</span>, <span class="field-label">Renouvellements</span>, <span class="field-label">En revue juridique</span>, <span class="field-label">Prêt pour signature</span>, <span class="field-label">Clos</span> et <span class="field-label">Tous</span>. La zone de recherche porte sur tous les onglets, et <span class="btn-label">Exporter en CSV</span> télécharge la liste que vous voyez.</li>
        <li><strong>En attente de votre action :</strong> les approbations qui vous ont été demandées, les tâches laissées par un collègue et les demandes de suppression sont affichées au-dessus de la liste.</li>
    </ul>
    <h3>Tableau de bord des contrats</h3>
    <p><span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Juridique</span> &rarr; <span class="menu-label">Tableau de bord des contrats</span> affiche les contrats ouverts, la valeur en vigueur, ce qui attend une signature, ce qui se renouvelle ou expire dans les 90 prochains jours, la durée de chaque étape et les clauses du playbook que les fournisseurs contestent le plus. Cliquez sur une barre pour ouvrir les contrats correspondants. <span class="field-label">À traiter</span> répertorie ceux qui présentent une échéance sans décision, une notification manquante ou tardive, un écart d'assurance ou aucune évolution depuis plus de 30 jours.</p>
    <h3>Contrats pour les Achats</h3>
    <p><span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Achats</span> &rarr; <span class="menu-label">Contrats</span> est une autre page : elle répertorie les documents contractuels classés avec les fournisseurs. Un contrat CLM signé y est classé automatiquement, et sa date d'expiration suit le contrat, de sorte que le service juridique et les Achats travaillent toujours avec une seule date.</p>
</div>

<div class="doc-section" id="legal-clm-ai">
    <h2>Playbook, analyse IA, risque fournisseur et runbooks</h2>
    <h3>Le playbook</h3>
    <p>Le playbook est la liste des clauses du service juridique avec sa position sur chacune : la formulation privilégiée, une position de repli acceptable et la ligne rouge. Ouvrez-le avec <span class="menu-label">Playbook</span> sur la page Contrats. Une clause peut comporter un texte type, ne s'appliquer qu'à certains types de contrat et être obligatoire lorsque le fournisseur présente un certain risque, par exemple lorsqu'il traite des informations personnelles. La plateforme est livrée avec un playbook par défaut que le service juridique peut modifier.</p>
    <h3>Analyse IA</h3>
    <p>Un administrateur active <span class="field-label">Analyse IA des contrats</span> sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Fonctionnalités</span>, avec une plateforme d'IA configurée sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Intégration de l'IA</span>. Le texte des contrats est alors envoyé à cette plateforme.</p>
    <ul>
        <li><strong>Analyser une version :</strong> chaque clause du playbook reçoit un résultat (Conforme à notre position, Position de repli acceptable, Moins favorable que notre position de repli ou Absente) avec la citation sur laquelle il repose. Les changements depuis la dernière version sont expliqués en termes simples. Une fenêtre montre chaque étape et chaque clause pendant la revue.</li>
        <li><strong>Poser une question sur ce contrat :</strong> tapez une question telle que « Le fournisseur peut-il modifier ses prix sans notre consentement ? ». La réponse provient uniquement du contrat, avec des citations.</li>
        <li><strong>Rédiger les modifications :</strong> l'IA transforme une suggestion en modifications précises. Vous les vérifiez, et celles que vous conservez deviennent des modifications suivies dans une nouvelle version. Quand plusieurs clauses ont des brouillons, <strong>Modifications rédigées prêtes à appliquer</strong> applique ensemble ceux que vous cochez, dans une seule version. Une clause que le contrat ne contient pas encore est ajoutée dans un paragraphe distinct. Un projet qui ne peut plus être appliqué, car son texte a changé, reste dans la liste : rédigez-le de nouveau ou retirez-le.</li>
    </ul>
    <p>Chaque citation est vérifiée par rapport au document, le texte masqué n'est jamais envoyé, et un texte du contrat qui tente de donner des instructions à l'IA n'est pas suivi mais vous est signalé. L'analyse IA ne constitue pas un avis juridique et peut omettre ou mal interpréter des clauses.</p><p>Les modifications suivies faites par votre partie sont signalées comme les vôtres. Vous pouvez les garder, les retirer ou les reformuler.</p>
    <h3>Risque fournisseur et « Ajouter au document »</h3>
    <p>La carte <span class="field-label">Risque fournisseur</span> montre ce que vos propres dossiers indiquent sur le fournisseur (réponses d'intégration, notation de sécurité, alertes de violation, revue de confidentialité) et les protections que cela exige. <span class="btn-label">Ajouter au document</span> insère une protection manquante dans la version Word la plus récente sous forme de modification suivie. Le cocontractant ne voit jamais cette carte. Pour ajouter plusieurs clauses ensemble, utilisez <strong>Plusieurs clauses à la fois</strong> sur la même carte : cochez les clauses, choisissez la rédaction une seule fois et cliquez sur le bouton. La rédaction issue de la revue par IA est d'abord préparée en brouillon, pour que vous puissiez la vérifier avant de l'intégrer. Une clause qui ne peut pas être placée est nommée et n'arrête pas les autres.</p><p>Pour le service juridique, Cyber TPRM et les administrateurs, la carte montre aussi la dernière analyse FAIR terminée du fournisseur : la perte attendue par an (pour le prix et les conditions), le coût d'un incident majeur (le pire cas, pour le plafond de responsabilité) et un montant recommandé de cyberassurance. Elle signale un contrat ou une attestation qui prévoit moins. Ne partagez pas ces chiffres avec le fournisseur.</p>
    <h3>Runbooks</h3>
    <p>Un runbook est une liste de contrôle qui apparaît sur la page du contrat lorsqu'il s'applique. Chacun peut ajouter ses clauses manquantes sous forme de modifications suivies et montre ce qu'il reste à faire avant la signature.</p>
    <table class="doc-table">
        <tr><th>Runbook</th><th>Affiché lorsque</th><th>Ce qu'il vérifie</th></tr>
        <tr><td><strong>CCPA</strong></td><td>Le fournisseur est dans le périmètre CCPA</td><td>Le rôle du fournisseur, les clauses exigées par la CCPA pour ce rôle, le questionnaire et ses écarts ouverts</td></tr>
        <tr><td><strong>Chiffrement résistant au quantique</strong></td><td>Le fournisseur traite des données sensibles</td><td>La clause de chiffrement post-quantique, et si le serveur du fournisseur accepte un échange de clés résistant au quantique</td></tr>
        <tr><td><strong>Tarification en reconduction automatique</strong></td><td>Le contrat est reconduit automatiquement</td><td>Le prix reste le même sauf si les deux parties signent un avenant, et un délai de préavis est consigné</td></tr>
    </table>
</div>

<div class="doc-section" id="legal-clm-word">
    <h2>Modifier à plusieurs dans Word pour le web (SharePoint)</h2>
    <p>Des collègues peuvent modifier ensemble un brouillon dans Word pour le web. Le cocontractant ne voit jamais SharePoint ; il continue d'utiliser le lien sécurisé.</p>
    <h3>Lorsque Microsoft 365 est connecté</h3>
    <ol class="steps">
        <li>Sur le contrat, ouvrez <span class="field-label">Modifier dans Word pour le web (SharePoint)</span>, choisissez la version et cliquez sur <span class="btn-label">Modifier dans Word pour le web</span>. Une copie avec le suivi des modifications activé est placée dans votre bibliothèque SharePoint.</li>
        <li>Modifiez-la et commentez-la avec vos collègues. <span class="btn-label">Rechercher des modifications</span> indique qui l'a modifiée en dernier.</li>
        <li>Cliquez sur <span class="btn-label">Rapatrier comme nouvelle version</span>. Elle devient une nouvelle version interne soumise aux vérifications habituelles. Les commentaires qui y ont été faits restent internes tant que vous ne les partagez pas.</li>
    </ol>
    <h3>Lorsqu'il n'est pas connecté</h3>
    <p>Téléchargez la copie destinée à SharePoint depuis la même carte, placez-la vous-même dans SharePoint, puis téléversez la copie révisée lorsque vous avez terminé.</p>
    <h3>Connecter Microsoft 365 (administrateurs)</h3>
    <p>Ouvrez <span class="menu-label">Paramètres CLM</span> et remplissez la carte <strong>Microsoft 365</strong> : ID d'annuaire, ID d'application, certificat ou secret client, ainsi que le site et la bibliothèque SharePoint. La carte énumère chaque étape à l'intention de votre administrateur Microsoft 365. L'application n'a accès qu'à un seul site (Sites.Selected). Cliquez sur <span class="btn-label">Enregistrer et tester</span>.</p>
</div>

<div class="doc-section" id="legal-contract-portal">
    <h2>Partager un contrat avec le cocontractant (lien sécurisé)</h2>
    <p>Au lieu d'échanger des fichiers par e-mail, le Juridique peut envoyer à l'équipe juridique du cocontractant un <strong>lien sécurisé</strong>. Grâce à ce lien, elle peut télécharger la version que vous avez choisie, déposer sa réponse, vous envoyer un message ou confirmer son accord.</p>
    <ol class="steps">
        <li>Sur le contrat, ouvrez la carte <span class="field-label">Partager avec le cocontractant</span> puis <span class="field-label">Envoyer un lien sécurisé</span>.</li>
        <li>Saisissez son adresse e-mail (et son nom), choisissez la version à partager, le nombre de jours de validité du lien (de 1 à 60, 14 par défaut), s'il peut téléverser une réponse, et un message facultatif.</li>
        <li>Cliquez sur <span class="btn-label">Créer le lien</span>. Le lien lui est envoyé par e-mail et vous est affiché pour que vous puissiez le copier. Tant qu'il est valide, vous pouvez l'afficher de nouveau avec <span class="btn-label">Afficher le lien</span> ; cette action est enregistrée dans le journal d'activité.</li>
    </ol>
    <p><strong>Ce que voit le cocontractant :</strong> chaque fois qu'il ouvre le lien dans un nouveau navigateur, nous lui envoyons par e-mail un code à 6 chiffres, de sorte qu'un lien transféré est inutilisable par quelqu'un d'autre. Après avoir saisi le code, il peut télécharger la version partagée (sans les commentaires internes), déposer des fichiers Word ou PDF, envoyer un message et cocher une case pour confirmer son accord sur la version telle que partagée. Ses dépôts deviennent de nouvelles versions du cocontractant, rattachées à la version que vous avez partagée, avec toutes les vérifications habituelles. À la création du lien, <strong>Dans le navigateur, le destinataire peut</strong> définit s'il peut suggérer des modifications et commenter, commenter uniquement, ou ni l'un ni l'autre ; vous pouvez le changer ensuite sur la carte. Dans son éditeur, chaque modification est suivie, il ne peut ni accepter ni refuser de modifications et ne voit que les commentaires partagés. Il peut enregistrer un brouillon privé que personne de votre côté ne peut voir ; vous recevez une nouvelle version lorsqu'il clique sur Envoyer. Word reste toujours possible. Avant de partager un commentaire interne, la carte Commentaires affiche le texte exact et les personnes qui pourront le voir.</p>
    <p><strong>Ce que vous voyez :</strong> la carte liste chaque lien avec son état (Actif, Expiré, Retiré, Remplacé, Verrouillé ou Contrat clos) et le nombre de fois où il a été ouvert, et affiche ses messages et ses accords. Le responsable juridique du contrat (ou, à défaut, le groupe Juridique) reçoit un e-mail chaque fois que le cocontractant dépose un fichier, écrit ou donne son accord.</p>
    <div class="callout callout-info">
        <strong>Protections intégrées :</strong> les codes expirent au bout de 10 minutes et sont limités à 5 par heure ; 20 codes erronés verrouillent le lien. Envoyer un lien plus récent à la même personne remplace l'ancien. Vous pouvez retirer un lien à tout moment. Les dépôts s'arrêtent dès que le contrat est Prêt pour signature, et tous les liens cessent de fonctionner lorsque le contrat est signé, expiré ou résilié.
    </div>
</div>

<div class="doc-section" id="legal-nda">
    <h2>NDA en libre-service <span class="new-badge">Nouveau dans 3.1.0</span></h2>
    <p>Les achats, Cyber TPRM et le service juridique peuvent inviter une autre entreprise à conclure un accord de confidentialité (NDA) mutuel avant qu'elle ne soit fournisseur. Ni fiche fournisseur ni compte ne sont nécessaires. Un administrateur active cette fonction sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Fonctionnalités</span> &rarr; <span class="field-label">NDA en libre-service</span>. La page s'ouvre depuis Contrats (CLM) avec <span class="btn-label">Accords NDA</span>.</p>
    <h3>Publier un modèle (service juridique)</h3>
    <ol class="steps">
        <li>Attribuez le rôle <strong>Signataires autorisés</strong> à la personne qui signe pour votre entreprise.</li>
        <li>Ajoutez le texte de départ recommandé, ou votre propre fichier Word avec les champs indiqués, par exemple <code>{{their_company}}</code>. Faites relire le texte par vos juristes.</li>
        <li>Une autre personne du service juridique ouvre le fichier Word et le publie. Personne ne peut publier un modèle qu'il a lui-même ajouté.</li>
    </ol>
    <p>Un texte publié ne change jamais ; ajoutez plutôt une nouvelle révision. <strong>Archiver</strong> empêche les nouvelles invitations et laisse aboutir celles en cours. <strong>Retirer</strong> arrête immédiatement celles en cours, et plus rien n'est envoyé pour signature avec ce texte.</p>
    <h3>Inviter une entreprise</h3>
    <p>Saisissez le nom et l'e-mail professionnel du contact, choisissez la finalité et créez l'invitation. Elle est envoyée par e-mail, et le lien est affiché une seule fois pour être copié. Il fonctionne pendant 14 jours et uniquement avec le code que nous envoyons par e-mail au contact. Vous voyez vos propres invitations ; le service juridique les voit toutes.</p>
    <h3>Ce que fait l'autre entreprise</h3>
    <p>Elle confirme le code, saisit sa dénomination sociale et son adresse, lit l'accord et l'accepte. Si le contact signe pour l'entreprise et que rien n'a été modifié, le NDA passe directement à la signature. Accepter le texte n'est pas une signature : chaque signataire reçoit un lien et un code distincts. Avant de signer, notre signataire confirme les informations saisies par l'autre entreprise.</p>
    <p>Tout le reste passe d'abord par le service juridique : une modification, que l'autre entreprise fait dans le navigateur ou dans Word, une question ou un autre signataire. Il en va de même lorsqu'une règle d'approbation couvre les NDA ou qu'une revue finale est exigée. Un NDA signé est un contrat comme un autre et peut être lié plus tard à un fournisseur.</p>
    <h3>Un lien réutilisable</h3>
    <p>Un administrateur peut aussi activer <span class="field-label">Lien NDA réutilisable</span> sous Fonctionnalités. Le service juridique crée alors un lien sur la page NDA, pour un site web ou une signature d'e-mail. Toute entreprise peut l'utiliser pour demander un NDA. La page ne montre ni accord ni nom.</p>
    <p>Le visiteur saisit son nom, son e-mail professionnel, son entreprise et l'e-mail professionnel de son interlocuteur chez vous, puis confirme le code que nous envoyons. La demande attend ensuite sur la page NDA. Le service juridique voit toutes les demandes ; l'interlocuteur indiqué la voit aussi, s'il peut envoyer des NDA. Assurez-vous de connaître l'entreprise : seule l'adresse e-mail est confirmée. <span class="btn-label">Envoyer l'invitation</span> lance une invitation normale, et <span class="btn-label">Écarter, ne rien envoyer</span> ferme la demande. Les nouvelles demandes sont signalées par e-mail à l'interlocuteur indiqué, ou au service juridique, au plus une fois par heure. L'e-mail doit être activé. Le nombre de demandes par boîte aux lettres, par adresse réseau et par jour est limité, et les demandes que personne n'a confirmées sont supprimées après deux jours, celles déjà traitées après 90 jours.</p>
</div>

<div class="doc-section" id="employee-ndas">
    <h2>Accords de confidentialité des employés <span class="new-badge">Nouveau dans 3.1.0</span></h2>
    <p>Les RH peuvent demander à un employé de lire et de signer un accord de confidentialité sur une page privée. Un administrateur active <span class="field-label">Accords de confidentialité des employés</span> sous Admin &rarr; Fonctionnalités. Personne ne peut l'utiliser tant que quelqu'un n'a pas le groupe <strong>HR</strong> ou <strong>Employment Legal</strong>, attribué sur le compte de l'utilisateur comme tout autre groupe. Les administrateurs et le service juridique n'y ont pas accès automatiquement.</p>
    <p>Le Juridique social ajoute le texte de l'accord sur la page Accords de confidentialité des employés : son propre fichier Word ou le texte de départ recommandé. Il indique l'employeur, les États où le texte peut être utilisé et ce que les employés peuvent faire : poser des questions, aussi commenter, ou aussi proposer des modifications. Une deuxième personne du Juridique social le publie. <strong>Faites relire le texte par votre avocat en droit du travail pour chaque État où vous l'utilisez.</strong> Le texte recommandé est un point de départ, pas un conseil juridique.</p>
    <ol class="steps">
        <li>Les RH envoient l'invitation par e-mail.</li>
        <li>L'employé confirme son identité avec un code reçu par e-mail ou, si l'authentification unique est configurée, avec le compte de l'entreprise. Cela ne donne aucun accès au reste de FairTPRM.</li>
        <li>L'employé vérifie le nom, la fonction et le service et choisit l'État où il travaille. L'authentification unique remplit ce qu'elle connaît, et rien ne bloque si elle n'envoie rien. Les RH voient ce qui a été modifié.</li>
        <li>L'employé lit l'accord, peut le télécharger et signe en saisissant son nom. Les deux parties reçoivent un PDF scellé avec un certificat.</li>
    </ol>
    <p>Une question, un commentaire ou une modification proposée suspend la signature jusqu'à la réponse du Juridique social. Les RH voient qu'un point est ouvert, pas ce qui a été écrit. Si le texte change, l'employé le relit avant de signer. Si aucun texte ne couvre l'État, le Juridique social est averti.</p>
    <p>Les accords sont chiffrés et n'apparaissent nulle part ailleurs : ni dans les contrats, ni dans la recherche, les rapports ou l'API. Personne ne voit le sien de l'intérieur. En cas d'urgence, un administrateur peut demander quelques heures d'accès en lecture avec un motif écrit. Le Juridique social est averti aussitôt et chaque NDA ouvert est journalisé.</p>
</div>

<div class="doc-section" id="legal-clm-final-review">
    <h2>Revue finale avant signature</h2>
    <p>La carte <span class="field-label">Revue finale</span> constitue le dernier contrôle de la version la plus récente avant son envoi pour accord ou signature. Elle nécessite que l'analyse IA soit activée. Elle recherche les modifications et commentaires non résolus, les espaces réservés et notes de rédaction restés dans le texte, les clauses du playbook manquantes ou devenues moins favorables, ainsi que les montants, dates, définitions, renvois et noms des parties qui ne concordent pas entre eux. Le service juridique peut aussi la passer : ouvrez <strong>Passer la revue finale et envoyer vN à la signature telle quelle</strong>, indiquez un motif, et la version la plus récente est verrouillée pour signature. Les modifications suivies sont acceptées dans une copie propre. Les approbations exigées restent nécessaires et le motif reste dans l'historique.</p>
    <ol class="steps">
        <li>Lancez la revue finale sur la version la plus récente. Cela peut prendre quelques minutes.</li>
        <li>Traitez la liste des points à renvoyer. Chaque élément peut être transformé en modifications suivies avec <span class="btn-label">Rédiger les modifications</span>.</li>
        <li>Téléversez ou créez une nouvelle version et relancez la revue jusqu'à ce que la carte indique que la version est prête.</li>
    </ol>
    <p>Sous <span class="menu-label">Paramètres CLM</span>, le service juridique peut exiger une revue finale réussie avant le statut Prêt pour signature. Elle peut tout de même être ignorée avec un motif écrit, qui est consigné dans le journal d'activité.</p>
    <h3>Modifier dans le navigateur</h3>
    <p>Aucune licence Word n'est nécessaire. Sur la carte Versions, <span class="btn-label">Modifier dans le navigateur</span> ouvre la version Word la plus récente dans un éditeur sur la page. Seules les personnes affectées au contrat peuvent l'utiliser : ses responsables, les personnes ayant un droit de modification et celles de sa liste d'accès, et seulement tant que le contrat peut être modifié. L'autre partie n'accède jamais à cette page : un lien sécurisé peut lui donner son propre éditeur (voir le partage d'un contrat avec le cocontractant). Le suivi des modifications est toujours activé et ne peut pas être désactivé. <span class="btn-label">Enregistrer comme nouvelle version</span> conserve toutes les versions précédentes. Pendant les étapes Réception et Rédaction, tout membre des achats qui peut ouvrir le contrat peut aussi l'utiliser, de même qu'un membre des achats à qui une approbation est demandée, jusqu'à sa décision.</p>
    <p>Vous pouvez modifier le texte et la mise en forme, ajouter et résoudre des commentaires, et voir les modifications de l'autre partie. Acceptez ou refusez les modifications sur la page du contrat. Les images, liens, nouveaux tableaux, nouvelles listes et notes de bas de page ne sont pas possibles ici ; utilisez Word pour cela. Si quelqu'un ajoute une version pendant votre modification, l'enregistrement est refusé et rien n'est perdu : choisissez File &gt; Create a Copy pour garder votre travail. Vos commentaires restent internes tant que vous ne les partagez pas.</p>
    <h3>Chronologie &amp; Mes tâches CLM</h3>
    <p>Sous le titre d'un contrat, <strong>Chronologie</strong> montre chaque étape avec sa date et sa durée, et qui le contrat attend maintenant : des personnes de votre équipe, l'autre partie ou les deux. La photo de profil est affichée si la personne en a une. L'autre partie ne la voit jamais. Au-dessus, <strong>Étape suivante</strong> indique la seule chose à faire maintenant, avec un lien ; quand quelqu'un d'autre doit agir d'abord, son nom est affiché. Les onglets montrent une partie du contrat à la fois, et <strong>Tout afficher</strong> affiche la page entière. Partout où l'on choisit une personne, saisissez une partie du nom ou de l'e-mail et choisissez dans la liste.</p>
    <p><strong>Mes tâches CLM</strong>, dans la barre latérale, liste ce qui vous attend dans les contrats : approbations, signatures, réponses à examiner, prochaines étapes des contrats dont vous êtes responsable et renouvellements à décider dans les 30 jours. Cela fonctionne sans e-mail. Ouvrez une tâche pour la réaliser ; elle quitte la liste une fois le travail fait. Les personnes qui gèrent les contrats voient aussi le travail sans responsable actif. Le nombre à côté de <span class="menu-label">Contrats (CLM)</span> dans le menu indique combien de contrats attendent votre approbation ou votre revue.</p>
</div>

<div class="doc-section" id="legal-clm-approval-rules">
    <h2>Règles et étapes d'approbation <span class="new-badge">Nouveau dans 3.1.0</span></h2>
    <p>Les règles d'approbation indiquent qui doit approuver un contrat avant qu'il puisse être signé. Elles sont gérées sur la page Contrats sous <span class="menu-label">Paramètres CLM</span> &rarr; <span class="menu-label">Règles d'approbation</span> par les personnes qui gèrent les contrats. En l'absence de règles, le service juridique choisit les approbateurs sur la carte <span class="field-label">Approbations</span> d'un contrat, et une approbation n'est nécessaire qu'une fois qu'elle a été demandée. Le service juridique peut aussi solliciter toute personne par son nom, par exemple le responsable métier. Sans rôle lié aux contrats, elle accède uniquement à ce contrat, pour le lire dans le navigateur et décider ; les auditeurs ne peuvent pas être sollicités. Cet accès prend fin à la clôture de sa tâche d'approbation : décision prise, demande rejetée ou retirée, ou version plus récente ajoutée. Pour garder quelqu'un sur le contrat, cochez <span class="field-label">Conserver l'accès ainsi donné après la clôture de la tâche</span> lors de la demande, ou cliquez sur <span class="btn-label">Conserver l'accès</span> dans la carte d'accès. La personne qui a demandé l'approbation reçoit le résultat par e-mail.</p>
    <p>Une règle se lit ainsi : les contrats d'<em>un type</em> (ou de tout type) d'une valeur d'<em>au moins un montant</em> (ou de tout montant) nécessitent l'approbation d'<em>une personne nommée</em>, ou de <em>n'importe quel membre d'un groupe</em>, à <em>une étape</em> de 1 à 5.</p>
    <ol class="steps">
        <li>Dans la carte Règles d'approbation, sous Ajouter une règle, donnez un <span class="field-label">Nom</span> à la règle, puis choisissez le <span class="field-label">Type de contrat</span>, le montant (<span class="field-label">Valeur d'au moins</span>) et sa <span class="field-label">Devise</span>, l'<span class="field-label">Étape</span> et qui approuve (<span class="field-label">Approbation de</span> : une personne ou un groupe). Cliquez ensuite sur <span class="btn-label">Ajouter la règle</span>.</li>
        <li>Lorsque quelqu'un demande l'approbation d'une version, le formulaire énumère les règles qui s'appliquent et qui peut répondre pour chacune. Un approbateur doit être nommé pour chaque règle.</li>
        <li>Les étapes se déroulent dans l'ordre. Les approbateurs d'une même étape sont sollicités ensemble. Une étape ultérieure n'est sollicitée, et ne peut décider, que lorsque l'étape précédente est terminée.</li>
        <li>Lorsque toutes les étapes ont approuvé, la version peut être verrouillée pour signature.</li>
    </ol>
    <h3>Ce que les règles garantissent</h3>
    <ul>
        <li><strong>Une règle ne peut pas être contournée.</strong> Sans approbateur pour chaque règle, la demande est refusée, le demandeur ne peut pas répondre pour une règle, et retirer un dossier ne lève pas ce qu'une règle exige.</li>
        <li><strong>Une valeur inconnue compte comme supérieure au montant.</strong> Un contrat sans valeur, ou dont la valeur est dans une autre devise que celle de la règle, est traité comme nécessitant l'approbation.</li>
        <li><strong>L'approbation est liée aux conditions.</strong> Elle couvre la version exacte ainsi que le type, la valeur et la devise du contrat. Lorsque l'un d'eux change, le dossier ne compte plus et l'approbation est demandée de nouveau. Il en va de même si le fournisseur du contrat change ou si un nouveau risque est enregistré pour lui.</li>
        <li><strong>Vérifiées deux fois.</strong> Les règles sont vérifiées lorsque la version est verrouillée pour signature, puis de nouveau lorsqu'elle est envoyée pour signature (signature électronique intégrée, DocuSign ou Acrobat Sign), par rapport au contrat et aux règles tels qu'ils sont à ce moment-là.</li>
        <li><strong>Les remplaçants gardent leur place.</strong> Le remplaçant d'un approbateur parti reprend la même étape et la même règle.</li><li><strong>Une personne différente par règle, si vous le souhaitez.</strong> Une personne membre de deux groupes peut répondre à deux règles. Activez <span class="field-label">Chaque règle exige une personne différente</span> sur la carte des règles d'approbation pour l'empêcher.</li>
    </ul>
    <p>L'ajout, la désactivation et la suppression d'une règle sont inscrits dans le journal d'audit.</p>
</div>

<div class="doc-section" id="legal-contract-signature">
    <h2>Signature électronique</h2>
    <p>Lorsqu'un contrat est <strong>Prêt pour signature</strong>, le Juridique peut envoyer la version verrouillée à toutes les personnes qui signent, de notre côté comme de celui du cocontractant. Les signataires n'ont pas besoin de compte. Seule exception : un signataire choisi comme signataire autorisé, qui se connecte et confirme avec son mot de passe. Lorsque la dernière personne a signé, FairTPRM ajoute un certificat d'achèvement, scelle le PDF et fait passer le contrat au statut <strong>Signé</strong>.</p>
    <ol class="steps">
        <li>Faites passer le contrat au statut <span class="field-label">Prêt pour signature</span>. Cela verrouille la version à signer (elle ne doit contenir ni modifications suivies, ni commentaires, ni texte masqué).</li>
        <li>Dans la carte <span class="field-label">Signatures</span>, ajoutez chaque signataire : nom, e-mail et, facultativement, fonction, société et côté (le nôtre ou celui du cocontractant). Pour notre côté, vous pouvez choisir à la place un <a href="#legal-clm-signing-authorities">signataire autorisé</a>. Jusqu'à 10 signataires.</li>
        <li>Choisissez s'ils signent <strong>l'un après l'autre</strong> dans l'ordre indiqué ou tous en même temps, le nombre de jours pendant lesquels la demande reste ouverte (de 1 à 60, 30 par défaut), et un message facultatif.</li>
        <li>Cliquez sur <span class="btn-label">Envoyer pour signature</span>. Chaque signataire dont c'est le tour reçoit un e-mail contenant son propre lien. Les liens vous sont aussi affichés <strong>une seule fois</strong>, pour que vous les copiiez si un e-mail n'arrive pas.</li>
    </ol>
    <p><strong>Avant l'envoi,</strong> l'application compare le PDF à signer avec le texte du fichier Word. Les mots présents dans un seul des deux, par exemple à partir d'un champ ou d'un libellé de liste, sont affichés au-dessus du bouton d'envoi ; vérifiez-les et cochez la case pour envoyer. La plupart des contrats n'affichent aucune liste.</p>
    <p><strong>Un rappel</strong> apparaît dans la carte Signatures lorsqu’une assurance exigée par ce contrat manque, est insuffisante ou a expiré, ou lorsque le texte contient encore des adresses fictives comme name@company.example. Vous pouvez tout de même envoyer. La révision finale signale aussi les adresses fictives. Une copie propre n’est verrouillée que si elle dit exactement la même chose que la version dont elle est issue.</p>
    <h3>Ce que fait un signataire</h3>
    <ol class="steps">
        <li><strong>Il confirme son identité :</strong> à l'ouverture du lien, un code à 6 chiffres lui est demandé, qui lui est envoyé par e-mail. Un lien transféré est inutilisable sans accès à sa boîte aux lettres.</li>
        <li><strong>Il accepte de signer électroniquement :</strong> il lit un court avis de consentement (documents et signatures électroniques, copie papier sur demande, modalités de retrait) et coche une case.</li>
        <li><strong>Il ouvre le document :</strong> le PDF à signer s'ouvre dans un nouvel onglet. Il ne peut pas signer avant de l'avoir ouvert.</li>
        <li><strong>Il signe :</strong> il saisit son nom complet (et, s'il le souhaite, sa fonction) et coche une case confirmant son intention de signer ce document, identifié par son empreinte. Il peut aussi <strong>refuser</strong>, en indiquant un motif.</li>
    </ol>
    <p>Tous signent le même PDF. Son empreinte SHA-256 est enregistrée à l'envoi de la demande et confirmée par chaque signataire, de sorte que personne ne peut signer un autre fichier.</p>
    <h3>L'exemplaire signé</h3>
    <p>Après la dernière signature, FairTPRM établit un <strong>Certificat de réalisation</strong> qui indique chaque signataire, son e-mail, les moments où il a été vérifié, a donné son consentement, a ouvert et a signé, le nom qu'il a saisi, son adresse IP et son navigateur, ainsi que l'empreinte du document. Le certificat est joint à la fin de l'accord ou conservé comme document distinct : le réglage par défaut est défini sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Fonctionnalités</span>, et le service juridique peut choisir différemment pour un contrat. Le PDF est ensuite scellé par une signature numérique : toute modification ultérieure apparaît comme non valide dans le panneau des signatures d'un lecteur PDF. Les signataires et le service juridique reçoivent par e-mail un lien vers l'exemplaire signé, et le service juridique peut le télécharger, ainsi que le PDF qui a été envoyé, depuis la carte Signatures.</p><p>Si une copie signée enregistrée indique qu'un émetteur de certificat n'est pas dans la liste, le service juridique peut vérifier à nouveau les certificats après une mise à jour.</p>
    <p><strong>Horodatage de confiance facultatif :</strong> un administrateur peut définir un serveur d'horodatage (RFC 3161) sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Fonctionnalités</span>. Chaque exemplaire signé porte alors aussi un horodatage de ce serveur, qui prouve la date de signature indépendamment de ce système. Si le serveur est injoignable, les signatures restent valables et le service juridique peut relancer le scellement depuis la carte Signatures.</p>
    <h3>Emplacement des signatures dans le document</h3>
    <p>Les balises de signature déjà présentes dans le document sont détectées et utilisées. Pour placer vous-même les champs, ouvrez <span class="field-label">Placer les champs de signature</span> sur un contrat au statut Prêt pour signature et faites glisser Signature, Initiales, Nom, Fonction, Date de signature, Société ou E-mail sur la page pour chaque signataire. Le signataire 1 correspond à la ligne 1 de la liste des signataires. Toute personne sans champ signe sur une page de signature ajoutée après le document.</p>
    <h3>Signé ailleurs</h3>
    <p>Pour un contrat signé sur papier ou avec un autre service, utilisez <span class="field-label">Enregistrer comme signé ailleurs</span> sur la carte Signatures et téléversez le PDF signé exactement tel qu'il a été remis. Ses signatures numériques sont vérifiées, le contrat passe au statut Signé et l'exemplaire est classé avec le fournisseur.</p>
    <h3>Suivi et modifications</h3>
    <p>La carte Signatures affiche l'étape de chaque signataire (invité, a ouvert le lien, identité vérifiée, a donné son accord, a ouvert le document, a signé, a refusé, verrouillé). Le Juridique reçoit un e-mail lorsqu'une personne signe, refuse ou verrouille son lien. Le Juridique peut envoyer un nouveau lien à un signataire (l'ancien cesse de fonctionner et un lien verrouillé est déverrouillé) ou retirer toute la demande en indiquant un motif. Faire sortir le contrat du statut Prêt pour signature retire automatiquement une demande ouverte. Une demande refusée, retirée ou expirée peut être remplacée par une nouvelle.</p>
    <div class="callout callout-info">
        <strong>Protections intégrées :</strong> seules les personnes qui gèrent les contrats peuvent envoyer, renvoyer ou retirer une demande. Il s'agit du Juridique, ainsi que des administrateurs avec la politique d'accès Small team. Les liens ne sont conservés que sous forme d'empreintes. Les codes expirent au bout de 10 minutes et sont limités à 5 par heure ; 20 codes erronés verrouillent le lien. Chaque étape (envoi, demande de code, vérification, consentement, ouverture du document, signature, refus, retrait, achèvement, téléchargement) est enregistrée dans le journal d'activité infalsifiable du contrat.
    </div>
    <div class="callout callout-warning">
        <strong>À propos de la valeur juridique :</strong> il s'agit d'une signature électronique simple telle que reconnue aux États-Unis par l'ESIGN Act et l'UETA, et dans l'UE par le règlement eIDAS. Certains documents (par exemple certains actes immobiliers, familiaux ou notariés, ou les contrats qui exigent une signature électronique qualifiée) ne peuvent pas être signés de cette façon. En cas de doute, consultez votre conseil juridique.
    </div>
</div>

<div class="doc-section" id="legal-clm-signing-authorities">
    <h2>Signataires autorisés et Signatures en attente</h2>
    <p>Un <strong>signataire autorisé</strong> signe des contrats pour votre entreprise à l'intérieur de l'application, sans liens par e-mail. Le groupe n'existe que lorsque CLM est activé.</p>
    <h3>Configuration</h3>
    <ol class="steps">
        <li>Un administrateur ajoute la personne au groupe <strong>Signataires autorisés</strong> sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utilisateurs</span> avec le bouton <span class="btn-label">Groupes</span>.</li>
        <li>Lorsque le service juridique envoie un contrat pour signature, il choisit la personne dans la liste <span class="field-label">Signataire autorisé</span> d'un signataire de notre côté.</li>
    </ol>
    <h3>Signer un contrat</h3>
    <ol class="steps">
        <li>Vous recevez un e-mail, et <span class="menu-label">Signatures en attente</span> en haut de votre barre latérale affiche un compteur. Ouvrez la page.</li>
        <li>La première fois, cliquez sur <span class="btn-label">Configurer ma signature</span> : tapez-la, dessinez-la ou téléversez une image. Elle est stockée chiffrée et apposée sur chaque contrat que vous signez.</li>
        <li>Cliquez sur <span class="btn-label">Examiner et signer</span>, puis ouvrez et lisez le document. Vous ne pouvez pas signer avant de l'avoir ouvert.</li>
        <li>Saisissez votre mot de passe, et votre code d'authentification si vous en utilisez un, puis cliquez sur <span class="btn-label">Signer le contrat</span>. Vous pouvez aussi refuser.</li>
    </ol>
    <p>Vous ne voyez que les contrats qui vous ont été attribués. Des mots de passe erronés répétés bloquent la demande ; le service juridique peut la renvoyer.</p>
    <p><strong>Contrats que vous avez signés</strong> liste tous les contrats que vous avez signés dans l'application. Ouvrez-y la copie finale ; tant que tout le monde n'a pas signé, vous obtenez le document que vous avez signé. Chaque ouverture est notée dans le journal d'activité du contrat.</p>
</div>

<div class="doc-section" id="legal-clm-docusign">
    <h2>Connecteur DocuSign <span class="new-badge">Nouveau dans 3.1.0</span></h2>
    <p>La version verrouillée pour signature peut être envoyée par votre propre compte DocuSign au lieu de la signature électronique intégrée. L'envoi utilise les mêmes vérifications, la même version verrouillée et exactement le même PDF. Les signataires reçoivent l'e-mail propre à DocuSign et signent là-bas. Lorsque l'enveloppe est terminée, FairTPRM télécharge le PDF combiné (documents et certificat d'achèvement), le conserve octet pour octet, le vérifie comme tout exemplaire signé, le classe avec le fournisseur et fait passer le contrat au statut <strong>Signé</strong>.</p>
    <h3>Connecter votre compte DocuSign</h3>
    <p>Un administrateur effectue cette opération une seule fois, sur la page Contrats sous <span class="menu-label">Paramètres CLM</span> &rarr; <span class="menu-label">DocuSign</span>. Vous avez besoin d'un compte DocuSign avec accès à l'API ; un compte développeur gratuit suffit pour un essai.</p>
    <ol class="steps">
        <li><strong>Créez une application.</strong> Dans DocuSign, ouvrez <span class="menu-label">Apps and Keys</span> et ajoutez une application. Si DocuSign demande le type d'intégration, choisissez celui d'une intégration utilisée par votre propre organisation (affiché sous le nom <em>Private custom integration</em>), et non un type partenaire ou revendeur. Copiez la <strong>clé d'intégration</strong> de l'application.</li>
        <li><strong>Ajoutez une paire de clés.</strong> Dans l'application, sous Service Integration, générez une paire de clés RSA et copiez la <strong>clé privée</strong> immédiatement : DocuSign ne l'affiche qu'une seule fois. Aucune clé secrète n'est nécessaire.</li>
        <li><strong>Ajoutez un URI de redirection.</strong> Dans l'application, ajoutez l'adresse de votre page Paramètres CLM (affichée sur la carte DocuSign) comme URI de redirection. Elle ne sert qu'à l'étape de consentement ci-dessous.</li>
        <li><strong>Trouvez l'ID utilisateur.</strong> Sur la page Apps and Keys, copiez le <strong>User ID</strong> de l'utilisateur DocuSign au nom duquel les contrats sont envoyés.</li>
        <li><strong>Saisissez les valeurs.</strong> Sur la carte DocuSign, cochez <span class="field-label">Utiliser DocuSign pour les signatures</span>, choisissez l'<span class="field-label">Environnement</span> (Développeur (démo) ou Production), saisissez la <span class="field-label">Clé d'intégration</span>, l'<span class="field-label">ID utilisateur de l'expéditeur</span> et la <span class="field-label">Clé privée RSA de la clé d'intégration</span>, puis cliquez sur <span class="btn-label">Enregistrer et tester</span>. La connexion est testée immédiatement.</li>
        <li><strong>Donnez le consentement une fois.</strong> Le premier test répond que le consentement est requis. Cliquez sur <span class="btn-label">Ouvrir la page de consentement DocuSign</span>, connectez-vous en tant que cet utilisateur DocuSign (ou en tant qu'administrateur DocuSign) et acceptez. Vous revenez aux Paramètres CLM, qui testent de nouveau la connexion et affichent le résultat.</li>
    </ol>
    <p>La clé privée, la clé Connect et le jeton d'accès sont stockés chiffrés et ne sont plus jamais affichés. Le serveur doit pouvoir joindre <code>account.docusign.com</code> (production) ou <code>account-d.docusign.com</code> (développeur) et <code>*.docusign.net</code> en HTTPS.</p>
    <h3>Facultatif : messages d'état de DocuSign (Connect)</h3>
    <p>Sans cela, une tâche planifiée (<span class="field-label">CLM DocuSign Status</span>, toutes les 15 minutes) lit chaque enveloppe ouverte. Avec cela, DocuSign informe FairTPRM d'une signature en quelques secondes. Votre adresse FairTPRM doit être joignable depuis Internet en HTTPS.</p>
    <ol class="steps">
        <li>Dans DocuSign, ouvrez les pages d'administration, puis <span class="menu-label">Integrations</span> &rarr; <span class="menu-label">Connect</span> &rarr; <span class="menu-label">Connect Keys</span>, et ajoutez une clé secrète. Copiez-la immédiatement.</li>
        <li>Sur la carte DocuSign, saisissez-la comme <span class="field-label">Clé HMAC Connect</span> et cochez <span class="field-label">Recevoir les messages d'état de DocuSign (Connect)</span>.</li>
    </ol>
    <p>Aucune configuration Connect n'est nécessaire dans DocuSign : chaque enveloppe porte l'adresse à notifier. Un message n'est accepté que si sa signature HMAC-SHA256 correspond à la clé stockée, un message répété est traité une seule fois, et rien de ce que contient un message n'est tenu pour vrai : il amène seulement FairTPRM à lire cette enveloppe auprès de DocuSign.</p>
    <h3>Envoyer et suivre une enveloppe</h3>
    <ol class="steps">
        <li>Verrouillez la version pour signature et ajoutez les signataires, comme pour la signature électronique intégrée.</li>
        <li>Sous <span class="field-label">Envoyer avec</span>, choisissez <strong>DocuSign</strong>, puis cliquez sur <span class="btn-label">Envoyer pour signature</span>. Les champs de signature proviennent des emplacements de signature du document ; un signataire qui n'en a pas reçoit un champ au bas de la dernière page. Les signataires signent dans l'ordre ou tous en même temps, et l'enveloppe expire après le nombre de jours que vous avez choisi.</li>
        <li>La carte Signatures affiche le statut de l'enveloppe. Le Juridique peut lire le statut à la demande ou annuler l'enveloppe avec un motif. Le statut peut être relu après une minute.</li>
    </ol>
    <ul>
        <li>Aucune enveloppe n'est envoyée deux fois : lorsqu'une réponse de DocuSign est perdue, l'enveloppe est recherchée avant tout nouvel envoi.</li>
        <li>Les enveloppes refusées, annulées et expirées se ferment avec le motif et laissent le contrat prêt à être envoyé de nouveau.</li>
        <li>Tant qu'une enveloppe est en cours, le contrat ne peut pas être déverrouillé, envoyé de nouveau ni enregistré comme signé ailleurs. Annulez d'abord l'enveloppe.</li>
    </ul>
    <div class="callout callout-warning">
        <strong>Limites de cette version :</strong> un seul PDF par enveloppe, pas de signature intégrée (embedded signing) et pas de modèles DocuSign. Le passage d'un compte développeur à la production suit la revue de mise en production (go-live) de l'application, propre à DocuSign.
    </div>
    <p>DocuSign est une marque de Docusign, Inc. FairTPRM n'est ni affilié à Docusign, Inc. ni approuvé par cette société.</p>
</div>

<div class="doc-section" id="legal-clm-acrobat-sign">
    <h2>Connecteur Adobe Acrobat Sign <span class="new-badge">Nouveau en 3.1.0</span></h2>
    <p>La version verrouillée peut aussi être envoyée via votre propre compte Acrobat Sign. Il fonctionne comme le connecteur DocuSign : mêmes vérifications, même PDF, et l'exemplaire signé avec son rapport d'audit revient dans le contrat, qui passe au statut <strong>Signé</strong>. Seul l'expéditeur a besoin d'une licence Acrobat Sign.</p>
    <h3>Connecter votre compte (administrateurs)</h3>
    <ol class="steps">
        <li>Dans Acrobat Sign, ouvrez les applications API de votre compte et créez une application pour votre propre compte (domaine : Customer).</li>
        <li>Sur la carte <span class="field-label">Adobe Acrobat Sign</span> dans <span class="menu-label">Paramètres CLM</span>, copiez l'adresse de redirection et saisissez-la dans les paramètres OAuth de l'application. Activez les portées énumérées par la carte, chacune avec le modificateur « self ».</li>
        <li>Saisissez l'<span class="field-label">ID d'application (ID client)</span> et le <span class="field-label">Secret client</span> sur la carte, cochez <span class="field-label">Utiliser Acrobat Sign pour les signatures de contrats</span> et enregistrez.</li>
        <li>Cliquez sur <span class="btn-label">Se connecter à Acrobat Sign</span>, connectez-vous avec l'utilisateur au nom duquel les contrats sont envoyés et autorisez l'application.</li>
    </ol>
    <div class="callout callout-info">
        <strong>La page de connexion signale une demande non valide ?</strong> Votre compte se trouve peut-être à sa propre adresse. Copiez l'adresse affichée dans votre navigateur lorsque vous êtes connecté à Acrobat Sign, par exemple <code>secure.na4.adobesign.com</code>, dans <span class="field-label">Adresse de connexion du compte (facultatif)</span>, enregistrez, puis reconnectez.
    </div>
    <h3>Envoyer et suivre un accord</h3>
    <ol class="steps">
        <li>Verrouillez la version pour signature, ajoutez les signataires et choisissez <strong>Acrobat Sign</strong> sous <span class="field-label">Envoyer avec</span>.</li>
        <li>Les signataires reçoivent l'e-mail propre à Acrobat Sign et signent dans ce service. La tâche <span class="field-label">CLM Acrobat Sign Status</span> lit le statut toutes les 15 minutes, ou en moins d'une minute lorsque vous activez les messages de statut (webhook) sur la carte.</li>
        <li>Un accord refusé, annulé ou expiré est clos et laisse le contrat prêt à être renvoyé. Le service juridique peut annuler un accord avec un motif.</li>
    </ol>
    <p>Adobe et Acrobat Sign sont des marques d'Adobe. FairTPRM n'est ni affilié à Adobe, ni approuvé par Adobe, ni parrainé par Adobe.</p>
</div>

<div class="doc-section" id="legal-clm-execution-evidence">
    <h2>Preuves de signature et corrections <span class="new-badge">Nouveau dans 3.1.0</span></h2>
    <p>La carte <span class="field-label">Preuves de signature</span> d'un contrat montre comment le contrat a été signé et dans quelle mesure cela est prouvé : scellé par la signature électronique intégrée, un exemplaire signé dont la signature a été vérifiée, un exemplaire accepté avec un motif écrit, ou aucun exemplaire enregistré. Le Juridique peut rectifier l'enregistrement après coup. Le fichier stocké n'est jamais modifié, et chaque action est inscrite dans le journal d'activité et dans le journal d'audit avec les anciennes et les nouvelles valeurs.</p>
    <h3>Enregistrer l'exemplaire signé plus tard</h3>
    <p>Un contrat signé ou expiré sans exemplaire signé enregistré (signé avant que les preuves ne soient conservées, ou marqué comme signé avec un motif) peut recevoir le PDF une fois celui-ci retrouvé. Le fichier subit la même vérification de signature que tout exemplaire signé ailleurs, devient la preuve en vigueur et est classé avec le fournisseur. Le statut et les dates du contrat ne changent pas.</p>
    <h3>Corriger les informations</h3>
    <p>La date de signature, les signataires et la référence saisis avec un exemplaire signé ailleurs peuvent être corrigés, avec un motif.</p>
    <h3>Annuler un enregistrement erroné</h3>
    <p>Lorsque l'enregistrement lui-même est erroné (mauvais fichier, mauvais contrat, signature sans pouvoir) :</p>
    <ol class="steps">
        <li>Un utilisateur du Juridique demande la rescision et en donne le motif.</li>
        <li>Un <strong>deuxième</strong> utilisateur du Juridique la confirme. La personne qui a fait la demande ne peut pas confirmer sa propre demande ; la demande peut aussi être abandonnée.</li>
        <li>Un contrat signé revient en <strong>Négociation</strong>, déverrouillé. Un contrat expiré ou résilié garde son statut.</li>
    </ol>
    <p>Le fichier reste enregistré, marqué comme n'étant plus l'exemplaire signé, et la carte continue d'indiquer qui l'a annulé et pourquoi. Un exemplaire correct peut être enregistré par la suite.</p>
    <div class="callout callout-info">
        <strong>À propos des vérifications de signature :</strong> dans un PDF signé, on vérifie que la signature numérique est intacte et qu'aucune modification n'a été faite après la signature. Les données de validation qu'un service de signature ajoute après sa signature (certificats et réponses de révocation, comme dans un PDF DocuSign) ne sont pas une modification. Une signature intacte mais émise par une autorité de certification que ce serveur ne connaît pas est affichée comme valide mais non approuvée.
    </div>
</div>

<div class="doc-section" id="legal-clm-renewals">
    <h2>Renouvellements, préavis et lettres de notification</h2>
    <p>La carte <span class="field-label">Renouvellement et préavis</span> d'un contrat calcule le dernier jour pour notifier un préavis à partir de la date d'expiration et du délai de préavis.</p>
    <table class="doc-table">
        <tr><th>Type de renouvellement</th><th>Ce qui se passe à la date de fin</th></tr>
        <tr><td><strong>Durée déterminée</strong></td><td>Le contrat expire</td></tr>
        <tr><td><strong>Renouvellement automatique</strong></td><td>Le contrat passe à sa période suivante, sauf si une notification y mettant fin a été envoyée à temps</td></tr>
        <tr><td><strong>Tacite reconduction</strong></td><td>Il n'y a pas de date de fin ; le contrat court jusqu'à ce que quelqu'un notifie un préavis</td></tr>
    </table>
    <h3>Décider à temps</h3>
    <ol class="steps">
        <li>Ouvrez <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Juridique</span> &rarr; <span class="menu-label">Contrats (CLM)</span> et choisissez l'onglet <span class="field-label">Renouvellements</span>. Il répertorie les contrats signés ayant une échéance dans les 120 prochains jours, les plus proches en premier.</li>
        <li>Ouvrez le contrat et enregistrez la décision : <span class="field-label">Renouveler</span>, <span class="field-label">Renégocier</span> ou <span class="field-label">Résilier</span>. Seul le service juridique peut enregistrer Résilier.</li>
        <li>Si le contrat doit prendre fin, envoyez la notification et assurez-vous qu'elle est enregistrée, comme décrit ci-dessous.</li>
    </ol>
    <p>Les responsables et le demandeur reçoivent un e-mail 120, 90, 60, 30, 14, 7 et 1 jour avant une date limite de préavis ou une expiration. Ces jours, ainsi que les groupes également informés, sont définis sous <span class="menu-label">Paramètres CLM</span> &rarr; <span class="menu-label">Alertes de renouvellement</span>. La tâche quotidienne <strong>CLM Renewals</strong> envoie les alertes et fait passer les contrats à leur période suivante.</p>
    <div class="callout callout-warning">
        <strong>La décision Résilier à elle seule ne met pas fin à un contrat à reconduction automatique.</strong> Il ne prend fin que lorsqu'une notification envoyée avant la date limite est consignée. Sans elle, le contrat reste au statut Signé et les responsables en sont informés, afin que le service juridique puisse régler la situation.
    </div>
    <h3>Lettres de notification</h3>
    <p>Sur un contrat signé, le service juridique peut cliquer sur <span class="btn-label">Rédiger une lettre de notification</span> pour un non-renouvellement, une résiliation ou une renégociation, modifier le texte, puis choisir son mode d'envoi :</p>
    <ul>
        <li><strong>L'envoyer par e-mail depuis l'application.</strong> La lettre est envoyée au format PDF et la notification est enregistrée avec le PDF comme preuve.</li>
        <li><strong>L'envoyer vous-même,</strong> puis enregistrer à qui elle a été envoyée, quand et comment.</li>
        <li><strong>La confier aux Achats.</strong> Ils l'envoient depuis leur propre boîte aux lettres et l'enregistrent.</li>
    </ul>
    <h3>Notifications envoyées</h3>
    <p>La liste <span class="field-label">Notifications envoyées</span> conserve chaque notification avec la date, le mode d'envoi, le destinataire et la preuve, et indique si elle a été faite à temps. Un enregistrement erroné est annulé avec un motif, jamais supprimé.</p>
</div>

<div class="doc-section" id="legal-clm-insurance">
    <h2>Attestations d'assurance (COI)</h2>
    <p>La carte <span class="field-label">Assurances</span> d'un contrat compare la couverture exigée par le contrat avec l'attestation d'assurance du fournisseur. Une attestation d'assurance déposée à la main dans l'onglet Documents du fournisseur apparaît dans les tâches Cyber et les rappels de certificats ; ses plafonds ne sont pas comparés au contrat.</p>
    <ol class="steps">
        <li>Sur la carte, ouvrez <span class="field-label">Assurances exigées par ce contrat</span> et saisissez le plafond minimal pour la responsabilité cyber, générale, professionnelle (E&amp;O) et complémentaire (umbrella). Laissez vide ce qui n'est pas exigé.</li>
        <li>Cliquez sur <span class="btn-label">Demander une attestation d'assurance au fournisseur</span>. Le fournisseur reçoit un court formulaire, téléverse l'attestation et saisit ses plafonds et ses dates.</li>
        <li>L'attestation est classée dans les documents du fournisseur. La carte indique ce qui est satisfait, manquant, insuffisant ou expiré. Lorsque la plateforme d'IA est activée, elle lit aussi l'attestation ; en cas de divergence, c'est le plafond le plus bas qui compte.</li>
    </ol>
    <p>L'attestation en vigueur aujourd'hui est celle qui compte. Une attestation qui prend effet plus tard est indiquée comme également enregistrée. La tâche <strong>COI Expiry Reminders</strong> demande au fournisseur une nouvelle attestation 30 jours avant l'expiration de l'ancienne et envoie un e-mail aux personnes définies sous <span class="menu-label">Paramètres CLM</span>.</p>
</div>

<div class="doc-section" id="legal-clm-terms">
    <h2>Conditions en vigueur et accords liés <span class="new-badge">Nouveau en 3.1.0</span></h2>
    <p>Un accord-cadre, une commande et un avenant peuvent chacun dire quelque chose de différent sur le même sujet, par exemple le délai dans lequel un incident doit être signalé. La carte <span class="field-label">Conditions en vigueur</span> indique quelle stipulation régit ce contrat à une date que vous choisissez, et cite le passage.</p>
    <ol class="steps">
        <li><strong>Enregistrer une condition.</strong> Le service juridique choisit la condition (notification d'incident, notification de violation, suppression des données, délai de préavis, conditions de paiement, plafond de responsabilité, assurance cyber, disponibilité, droits d'audit ou droit applicable), saisit la valeur, la section et le passage cité.</li>
        <li><strong>La confirmer.</strong> Une condition ne compte qu'après confirmation par un utilisateur du service juridique, et uniquement lorsque l'accord est signé.</li>
        <li><strong>Enregistrer les liens entre les accords.</strong> Indiquez que cet accord modifie, remplace, intègre, renouvelle un autre accord ou s'y applique. Une condition n'en remplace une autre que lorsqu'un tel lien le prévoit ; sinon, la carte signale un conflit au lieu de deviner.</li>
    </ol>
    <p>Le simple lien vers l'accord principal (<span class="field-label">Fait partie de (accord principal)</span>) sous Renouvellement et préavis sert à la navigation, par exemple d'une commande vers son accord-cadre.</p>
</div>

<div class="doc-section" id="legal-clm-obligations">
    <h2>Obligations après la signature <span class="new-badge">Nouveau en 3.1.0</span></h2>
    <p>Un contrat signé demande aux personnes de faire des choses : envoyer un rapport d'audit chaque année, nous signaler un incident dans les 48 heures, supprimer les données à la fin. La carte Obligations, dans l'onglet Conditions d'un contrat signé, indique qui doit faire quoi et pour quand, avec le passage d'origine. Le service juridique ajoute une obligation à la main, ou laisse l'IA lire la version la plus récente et proposer ce qu'elle trouve. Rien ne compte tant que le service juridique ne l'a pas vérifié, n'a pas choisi un responsable et ne l'a pas confirmé.</p>
    <ul>
        <li><strong>À une date</strong> ou <strong>à intervalles réguliers</strong> (tous les tant de mois). Une série qui commence le 31 utilise le dernier jour des mois plus courts.</li>
        <li><strong>Après un événement</strong>, par exemple 48 heures après un incident. Le service juridique enregistre l'événement avec une référence et l'heure à laquelle nous l'avons appris. Si personne ne connaît encore l'heure, l'obligation la demande et n'affiche pas d'échéance. Le délai peut aussi venir des conditions en vigueur : un avenant change alors de lui-même l'échéance du travail ouvert.</li>
        <li>Les heures sont des heures réelles, même lors du changement d'heure. Les jours ouvrés ne comprennent ni les week-ends ni les jours fériés indiqués sous Contrats &rarr; Paramètres.</li>
    </ul>
    <p>Le responsable trouve l'obligation dans <strong>Mes tâches CLM</strong> et la signale comme faite, avec un document comme justificatif lorsqu'il est demandé. Il n'a pas besoin d'accéder au contrat : il voit seulement le titre, la date et le nom du contrat. Pour un contrat restreint, seule une personne qui peut l'ouvrir peut être désignée. Quand le compte du responsable n'est plus actif, le suppléant prend le relais ; sans suppléant, le service juridique est averti.</p>
    <p>Une personne du service juridique qui n'a pas envoyé le justificatif l'accepte ou le refuse. Un travail fait à temps reste à temps, même s'il est vérifié plus tard. Le service juridique peut se passer d'une date jusqu'à un jour donné, avec un motif ; après ce jour, elle est de nouveau ouverte. Une modification clôt l'ancienne règle et en commence une nouvelle : ce qui est fait ou en retard reste tel quel. Quand le contrat prend fin, seules les obligations marquées comme restant dues continuent.</p>
    <p><strong>Juridique &rarr; Obligations</strong> liste les obligations de tous les contrats que vous pouvez ouvrir, avec un export CSV. Une tâche horaire envoie chaque rappel une seule fois : avant l'échéance, en cas de retard et quand un justificatif attend d'être vérifié. L'API donne les dates à <code>GET /contracts/{id}/obligations</code>.</p>
</div>

<div class="doc-section" id="legal-clm-credits">
    <h2>Crédits de service en cas d'indisponibilité <span class="new-badge">Nouveau en 3.1.0</span></h2>
    <p>Certains contrats promettent qu'un service est disponible pendant une certaine part de chaque mois, et rendent de l'argent quand ce n'est pas le cas. La carte Crédits de service, dans l'onglet Conditions d'un contrat signé, enregistre cette promesse : la disponibilité, les paliers de crédit, la redevance, les limites, les jours pour réclamer et le passage d'origine. Le service juridique l'ajoute et la confirme. Les nouvelles conditions s'appliquent à partir du mois que vous saisissez ; les mois clos gardent les conditions sous lesquelles ils ont été clos.</p>
    <ul>
        <li><strong>Enregistrer les indisponibilités.</strong> Le responsable du service saisit chaque panne avec le début, la fin et une référence, ou importe un fichier CSV. Les pannes qui se chevauchent sont comptées une seule fois, et la même référence ne compte qu'une fois. Le temps que le contrat laisse de côté, comme une maintenance annoncée, est enregistré comme "ne compte pas", avec un motif.</li>
        <li><strong>Clore le mois.</strong> Quand un mois est terminé, le responsable déclare que son relevé est complet et le clôt. C'est seulement alors que la disponibilité et le crédit sont calculés. Un mois que personne n'a pu mesurer est clos comme "non mesuré" ; il ne compte jamais comme 100 pour cent.</li>
        <li><strong>Réclamer et comptabiliser.</strong> Le service juridique ou les achats enregistrent la réclamation, la réponse et ce qui a été reçu, chaque fois avec une référence. Un montant ne compte comme reçu qu'une fois comptabilisé, et personne ne peut comptabiliser plus que ce qui est dû. Une écriture n'est jamais modifiée : une somme reçue puis reprise et une correction sont des écritures à part.</li>
    </ul>
    <p>Le responsable n'a pas besoin d'accéder au contrat : il voit le service, l'objectif et les indisponibilités, mais aucun montant ni passage. Un mois clos peut être rouvert avec un motif, tant que rien n'a été réclamé ni comptabilisé. Les mois sont clos et l'argent est comptabilisé uniquement sous votre propre nom, pas pendant que vous êtes connecté sous l'identité d'une autre personne.</p>
    <p>Quand le contrat donne un droit supplémentaire après plusieurs mois manqués, le service juridique reçoit une tâche pour l'examiner. Le produit ne met fin à aucun contrat et n'envoie aucune réclamation de lui-même, et aucun score ni chiffre de risque ne change.</p>
    <p><strong>Juridique &rarr; Crédits de service</strong> liste ce qui reste dû, ce qui est réclamé et ce qui est reçu dans chaque devise pour tous les contrats que vous pouvez ouvrir, avec un export CSV. Une tâche horaire envoie chaque rappel une seule fois : un mois à clore, un crédit à réclamer et les sept derniers jours pour le réclamer. L'API donne les chiffres à <code>GET /contracts/{id}/service-credits</code>.</p>
</div>

<div class="doc-section" id="legal-clm-library">
    <h2>Modèles et clauses approuvées <span class="new-badge">Nouveau en 3.1.0</span></h2>
    <p><strong>Juridique &rarr; Modèles et clauses</strong> contient les textes approuvés par le service juridique : des modèles de contrats entiers et des clauses isolées. Une personne du service ajoute un texte comme brouillon, une deuxième le lit et le publie. Un texte publié ne change jamais. Une nouvelle révision le remplace, et la page montre quels contrats ont utilisé quelle révision.</p>
    <ul>
        <li><strong>Ajouter un modèle.</strong> Importez un fichier Word propre pour un type de contrat et écrivez un champ comme <code>{{name}}</code> là où quelque chose doit être rempli. Les noms des deux sociétés, le titre, les dates et la valeur viennent de la fiche du contrat. Les autres champs sont demandés, avec un libellé que le service juridique peut modifier tant que le texte est un brouillon.</li>
        <li><strong>Créer un contrat à partir d'un modèle.</strong> Sur un contrat en réception ou en rédaction qui n'a pas encore de version, choisissez "Partir d'un modèle" sur la carte Versions, remplissez les champs et lisez le texte final. Seul le texte que vous avez lu est enregistré, comme version 1.</li>
        <li><strong>Ajouter une clause approuvée.</strong> Dès que le contrat a une version Word, "Ajouter une clause approuvée" l'insère mot pour mot, en modification suivie dans une nouvelle version. Indiquez le numéro du paragraphe qu'elle doit suivre, ou laissez la case vide pour la placer avant les signatures.</li>
    </ul>
    <p>Toute personne qui peut ajouter une version à un contrat peut utiliser les textes publiés pour ce type. Le texte peut ensuite être modifié comme tout autre, et chaque contrat passe donc toujours par les relectures et approbations habituelles. Le journal d'activité indique le texte et sa révision.</p>
    <p>Le service juridique peut mettre un texte hors service, pour que personne ne puisse plus le choisir, ou le retirer avec un motif lorsqu'il n'aurait pas dû être utilisé. Les contrats qui le contiennent restent tels quels : ouvrez la liste des contrats sous le texte et vérifiez-les.</p>
</div>

<div class="doc-section" id="legal-clm-term-search">
    <h2>Rechercher des contrats par condition <span class="new-badge">Nouveau en 3.1.0</span></h2>
    <p><strong>Juridique &rarr; Recherche par condition</strong> répond à des questions sur tous les contrats signés à la fois, par exemple qui doit nous signaler un incident de sécurité dans les 48 heures. Choisissez une condition, puis un critère comme "au plus 48", et qui doit s'en charger. La recherche utilise les conditions que le service juridique a enregistrées et confirmées sur la page du contrat. Elle ne lit pas les documents et ne recherche pas les obligations.</p>
    <ul>
        <li><strong>Correspondances.</strong> La condition qui régit le contrat aujourd'hui répond à la recherche. Une commande sans condition propre suit son contrat-cadre, et un avenant remplace ce qu'il modifie, exactement comme sur la carte des conditions en vigueur.</li>
        <li><strong>À vérifier à la main.</strong> Les données ne permettent pas de trancher : des mentions différentes sans rien qui indique laquelle s'applique, un accord restreint que vous ne pouvez pas ouvrir, un montant dans une autre devise, ou aucun responsable indiqué.</li>
        <li><strong>Aucune condition confirmée.</strong> Rien de confirmé n'est enregistré. Lisez cette liste comme un travail à faire, pas comme un "non".</li>
    </ul>
    <p>La recherche porte sur les contrats en vigueur. Cochez la case pour inclure les contrats terminés. Vous ne voyez que les contrats que vous pouvez ouvrir. "CSV" exporte la liste affichée, avec le passage cité et son emplacement, et l'export est inscrit au journal d'audit.</p>
</div>

<div class="doc-section" id="legal-clm-access">
    <h2>Politique d'accès aux contrats <span class="new-badge">Nouveau dans 3.1.0</span></h2>
    <p>Une seule politique détermine qui peut lire, examiner et gérer les contrats. Chaque page, liste, téléchargement de fichier, chiffre du tableau de bord, e-mail et appel API interroge cette même politique, de sorte qu'une personne ne voit jamais à un endroit ce qui lui est refusé à un autre. Définissez-la sur la page Contrats sous <span class="menu-label">Paramètres CLM</span> &rarr; <span class="menu-label">Politique d'accès</span>.</p>
    <table class="doc-table">
        <tr><th>Réglage</th><th>Qui peut faire quoi</th></tr>
        <tr><td><strong>Small team</strong> (par défaut)</td><td>Les administrateurs et le Juridique gèrent les contrats. Cyber TPRM lit et commente. L'Approvisionnement travaille sur la réception et la rédaction et lit le reste.</td></tr>
        <tr><td><strong>Enterprise</strong></td><td>Les fonctions sont séparées. Seul le Juridique gère les contrats. Cyber TPRM lit et commente. L'Approvisionnement travaille sur la réception et la rédaction. Les auditeurs lisent. Un compte administrateur n'a, à lui seul, aucun accès aux contrats. Une version ne peut être verrouillée pour signature qu'après l'approbation d'un dossier d'approbation.</td></tr>
    </table>
    <p>Avant que vous ne changiez le réglage, la page montre ce que le changement signifie pour chaque personne. <strong>Durcir</strong> la politique s'applique immédiatement. <strong>L'assouplir</strong> n'est que proposé : le changement prend effet lorsqu'une deuxième personne du groupe Juridique le confirme. La révision de la politique en vigueur est inscrite dans le journal d'activité chaque fois qu'une version est verrouillée pour signature.</p>
    <h3>Contrats restreints</h3>
    <p>Un contrat peut être restreint à son responsable juridique et à une liste d'accès nominative, avec un motif. Pour toutes les autres personnes, le contrat est omis partout : listes, compteurs, vue des renouvellements, accords liés, tableau de bord, suggestions de noms, e-mails de renouvellement et d'assurance, téléchargements de fichiers et API (un jeton d'API n'atteint jamais un contrat restreint). L'ouverture de son adresse affiche un avis qui ne nomme rien.</p>
    <ul>
        <li>Les approbateurs, les délégués et la personne à qui une lettre de notification est remise sont ajoutés automatiquement à la liste d'accès.</li>
        <li>La dernière personne qui gère le contrat ne peut pas être retirée de la liste.</li>
        <li>Une personne sans rôle lié aux contrats peut être ajoutée pour lire un seul contrat.</li>
        <li>Un contrat signé et restreint laisse une ligne dans l'onglet <strong>Documents</strong> du fournisseur avec son type et ses dates : sans nom ni fichier. Les collègues savent ainsi qu'il existe et peuvent demander à le lire.</li>
    </ul>
    <h3>Accès temporaire en lecture</h3>
    <p>Il existe deux façons de permettre à une personne de lire un seul contrat jusqu'à une date située au plus 30 jours plus tard :</p>
    <ul>
        <li><strong>Sur demande :</strong> dans l'onglet <strong>Documents</strong> du fournisseur, une personne clique sur la ligne d'un contrat restreint et explique pourquoi elle en a besoin. Le responsable juridique et la liste d'accès sont prévenus par e-mail, puis accordent ou refusent l'accès sur la carte <span class="field-label">Accès</span> du contrat.</li>
        <li><strong>Accordé directement :</strong> le service juridique, les Achats ou un administrateur ouvre la carte <span class="field-label">Accès</span> d'un contrat qu'il peut lui-même lire, choisit la personne, la date de fin et un motif, puis clique sur <span class="btn-label">Accorder l'accès en lecture</span>.</li>
    </ul>
    <p>La personne peut lire et télécharger, mais ne rien modifier. L'accès ne peut pas être transmis à quelqu'un d'autre. Il prend fin de lui-même, ou plus tôt avec <span class="btn-label">Terminer maintenant</span>.</p>
    <h3>Accès exceptionnel</h3>
    <p>Seul un super administrateur peut ouvrir un contrat qu'il n'est pas autorisé à voir, et uniquement en indiquant un motif écrit. Cela ne fonctionne pas tant qu'un administrateur agit en tant qu'un autre utilisateur. L'accès :</p>
    <ul>
        <li>prend fin de lui-même après un nombre d'heures défini (4 par défaut ; de 1 à 24, défini sur la carte Politique d'accès) ;</li>
        <li>est consigné dans le journal d'activité du contrat et dans le journal d'audit ;</li>
        <li>est signalé par e-mail au responsable juridique et à la liste d'accès ;</li>
        <li>reste sur une liste de revue jusqu'à ce qu'une seconde personne l'ait examiné ;</li>
        <li>ne donne que des droits de lecture, pour une personne dont le rôle ne comprend pas la gestion des contrats.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Bon à savoir :</strong> le tableau de bord conserve ses chiffres mis en cache séparément pour chaque public, de sorte qu'un décompte ne révèle jamais l'existence d'un contrat restreint.
    </div>
</div>

<div class="doc-section" id="legal-clm-account-changes">
    <h2>Tâches liées aux contrats lorsqu'un compte change <span class="new-badge">Nouveau dans 3.1.0</span></h2>
    <p>Lorsqu'un compte est désactivé ou supprimé (par SCIM, par un administrateur ou par une action planifiée), ou perd le rôle qu'une tâche exige, FairTPRM prend en charge les tâches de cette personne liées aux contrats. Un contrôle quotidien repère les changements faits ailleurs. <strong>Rien n'est réattribué automatiquement :</strong> une personne du Juridique décide qui prend le relais.</p>
    <table class="doc-table">
        <tr><th>La personne était</th><th>Ce qui se passe</th></tr>
        <tr><td>Un approbateur avec une approbation en attente</td><td>L'approbation est libérée. Le dossier d'approbation reste ouvert et le contrat ne peut pas être verrouillé pour signature tant que le Juridique n'a pas nommé un remplaçant ou retiré le dossier. Les décisions déjà prises restent enregistrées, et le remplaçant les voit.</td></tr>
        <tr><td>Le responsable juridique ou le responsable achats d'un contrat ouvert</td><td>Le contrat va dans une file d'attente sur la liste des contrats. Le Juridique nomme le successeur sur la page du contrat.</td></tr>
        <tr><td>Un signataire qui doit encore une signature dans l'application</td><td>La signature va dans la même file d'attente. Un signataire n'est jamais remplacé par le système.</td></tr>
        <tr><td>Titulaire de droits de modification, d'une entrée dans une liste d'accès, d'une lettre de notification ou d'un changement de politique proposé</td><td>Ces éléments sont repris.</td></tr>
    </table>
    <p>Un fournisseur d'identité signale souvent le même changement plus d'une fois : un signalement répété ne crée pas de seconde tâche. Réactiver le compte ne rétablit rien ; les tâches sont attribuées de nouveau par une personne. Chaque étape est inscrite dans le journal d'activité du contrat et dans le journal d'audit, et les personnes qui gèrent les contrats reçoivent un e-mail par changement.</p>
</div>

<div class="doc-section" id="legal-clm-import">
    <h2>Importation de contrats signés <span class="new-badge">Nouveau en 3.1.0</span></h2>
    <p>Importez en une seule fois dans CLM des contrats signés ailleurs. Les personnes qui gèrent les contrats peuvent effectuer l'importation.</p>
    <ol class="steps">
        <li>Sur la page Contrats, cliquez sur <span class="menu-label">Importer des contrats signés</span>, puis sur <span class="btn-label">Télécharger le modèle (ZIP)</span>. Il contient un exemple <code>contracts.csv</code>, un fichier README qui explique chaque colonne et deux exemples de PDF.</li>
        <li>Remplissez <code>contracts.csv</code>, ajoutez vos fichiers PDF et téléversez le ZIP. Vous pouvez aussi téléverser uniquement le CSV lorsque sa colonne de fichier contient des liens https.</li>
        <li>Cliquez sur <span class="btn-label">Vérifier le fichier</span>. L'aperçu montre chaque ligne avec le fournisseur auquel elle a été associée, la vérification de sa signature numérique et les éléments à corriger. Rien n'a encore été créé. Lorsque la plateforme d'IA est activée, <span class="btn-label">Auto Attribution</span> peut proposer des fournisseurs pour les lignes sans correspondance.</li>
        <li>Cochez la confirmation et importez les lignes prêtes. Cette opération s'exécute en arrière-plan.</li>
        <li>Les contrats importés arrivent <strong>inactifs</strong> : seuls vous et les administrateurs les voyez. Vérifiez-les, puis activez ceux que vous voulez conserver. D'ici là, vous pouvez les supprimer immédiatement.</li>
    </ol>
    <p>Chaque contrat doit avoir une date de début et une date de fin ; seul un contrat evergreen n'a pas de date de fin. Les dates peuvent s'écrire de plusieurs façons, comme 2027-01-31, 1/31/2027 ou Jan 31, 2027. Pour les dates comme 3/4/2027, choisissez au téléversement si le mois ou le jour vient en premier. Rien d'autre n'est supposé non plus : lorsque la devise, le type de renouvellement, le statut, l'accès ou la date de signature manque, l'aperçu vous le demande et la ligne attend votre réponse.</p>
    <p>Importer de nouveau le même fichier ignore chaque contrat déjà présent.</p>
</div>

<div class="doc-section" id="legal-clm-delete">
    <h2>Suppression d'un contrat <span class="new-badge">Nouveau en 3.1.0</span></h2>
    <p>La suppression retire un contrat avec ses fichiers, versions, commentaires et historique, et elle est irréversible. C'est pourquoi un contrat actif nécessite deux personnes :</p>
    <ul>
        <li>Lorsque le service juridique le demande, un administrateur décide.</li>
        <li>Lorsqu'un administrateur le demande, le responsable juridique du contrat ou un membre du service juridique décide.</li>
        <li>Un super administrateur peut supprimer seul un contrat, avec un motif.</li>
    </ul>
    <p>La demande exige un motif et prend fin au bout de 14 jours sans décision. La seconde personne peut la refuser avec une remarque, et la personne qui l'a faite peut la retirer. Un contrat auquel d'autres contrats sont rattachés ne peut pas être supprimé tant que ceux-ci n'ont pas été déplacés ou supprimés. Une trace permanente de la suppression est conservée, et l'exemplaire signé reste dans les documents du fournisseur.</p>
    <p><strong>Conservation légale :</strong> sur la page du contrat, une personne qui gère les contrats peut placer une conservation en indiquant l'affaire et un motif. Tant qu'elle est active, personne ne peut supprimer le contrat, ses exemplaires signés dans les documents du fournisseur, ni le fournisseur, pas même un super administrateur. Une autre personne, du service juridique ou un administrateur, lève la conservation avec un motif. La personne qui a levé une conservation ne peut pas être celle qui supprime le contrat. Un contrat conservé pour plusieurs affaires reste protégé jusqu'à la levée de toutes les conservations. Si un contrat sous conservation devient restreint, sa copie quitte les documents du fournisseur comme d'habitude ; l'exemplaire signé reste avec le contrat. Le fournisseur d'un contrat sous conservation ne peut pas être changé.</p>
</div>

<div class="doc-section" id="legal-clm-settings">
    <h2>Les Paramètres CLM en un coup d'œil</h2>
    <p>Ouvrez <span class="menu-label">Module TPRM</span> &rarr; <span class="menu-label">Juridique</span> &rarr; <span class="menu-label">Contrats (CLM)</span> &rarr; <span class="menu-label">Paramètres CLM</span>, ou <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Paramètres CLM</span>. L'activation du module lui-même, l'analyse IA, le certificat et le serveur d'horodatage se trouvent sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Fonctionnalités</span>.</p>
    <table class="doc-table">
        <tr><th>Carte</th><th>Ce qu'elle contrôle</th></tr>
        <tr><td><strong>Politique d'accès</strong></td><td>Qui lit, examine et gère les contrats. Voir <a href="#legal-clm-access">Politique d'accès aux contrats</a></td></tr>
        <tr><td><strong>Règles d'approbation</strong></td><td>Qui doit approuver, selon le type et le montant du contrat. Voir <a href="#legal-clm-approval-rules">Règles et étapes d'approbation</a></td></tr>
        <tr><td><strong>Alertes de renouvellement</strong></td><td>Quand les alertes sont envoyées, qui d'autre est informé et la durée de renouvellement par défaut</td></tr>
        <tr><td><strong>E-mails relatifs aux attestations d'assurance</strong></td><td>Qui reçoit un e-mail lorsque l'attestation d'un fournisseur est sur le point d'expirer</td></tr>
        <tr><td><strong>Revue finale</strong></td><td>Si une revue finale réussie est nécessaire avant le statut Prêt pour signature</td></tr>
        <tr><td><strong>Microsoft 365</strong></td><td>La connexion pour Word pour le web. Voir <a href="#legal-clm-word">Modifier à plusieurs dans Word pour le web</a></td></tr>
        <tr><td><strong>DocuSign</strong></td><td>Voir <a href="#legal-clm-docusign">Connecteur DocuSign</a></td></tr>
        <tr><td><strong>Adobe Acrobat Sign</strong></td><td>Voir <a href="#legal-clm-acrobat-sign">Connecteur Adobe Acrobat Sign</a></td></tr>
    </table>
</div>


<!-- ================================================================
     ADMIN PORTAL
     ================================================================ -->
<div class="doc-section" id="admin-pages">
    <h2>Se repérer dans le Portail d'administration</h2>
    <p>Cliquez sur <span class="menu-label">Administration</span> dans la barre latérale, ou sur <span class="btn-label">Admin</span> dans la barre supérieure. La page s'ouvre sur <span class="menu-label">Tous les paramètres</span>, où chaque page de paramètres est regroupée par domaine. La ligne en haut de chaque page (Paramètres &rsaquo; Domaine &rsaquo; Page) indique où vous vous trouvez. Dans ce guide, <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Paramètres de messagerie</span> signifie : ouvrez Administration, puis Paramètres de messagerie.</p>
    <table class="doc-table">
        <tr><th>Domaine</th><th>Pages</th></tr>
        <tr><td><strong>Plateforme</strong></td><td><strong>Général</strong> (nom, image de marque, langues, fuseau horaire, limites de connexion), <strong>Fonctionnalités</strong> (activation de la CCPA et de CLM), <strong>Paramètres de messagerie</strong>, <strong>Planificateur</strong> (tâches automatisées), <strong>Verrouillage</strong> (pare-feu web et limites de débit), <strong>Sauvegarde de la base de données</strong> *, <strong>Mises à jour SQL</strong>, <strong>Journal d'activité</strong>, <strong>Version</strong></td></tr>
        <tr><td><strong>Identité et accès</strong></td><td><strong>Utilisateurs</strong>, <strong>Groupes ACL</strong>, <strong>Utilisateurs partis</strong>, <strong>SSO SAML</strong> *, <strong>API RESTful</strong> (jetons d'API et documentation), <strong>Jetons d'intégration</strong></td></tr>
        <tr><td><strong>Risque fournisseur</strong></td><td><strong>Règles de flux de travail</strong>, <strong>Générateur de modèles</strong>, <strong>Référence des champs</strong>, <strong>Notation des risques</strong>, <strong>Valeurs par défaut FAIR</strong> (coûts des violations et plafonds de pertes)</td></tr>
        <tr><td><strong>Surveillance et intégrations</strong></td><td><strong>SRS</strong> (sources de notation), <strong>Shadow SaaS</strong> (Grip, Hero, Zscaler), <strong>Intégration de l'IA</strong>, <strong>open-ctem</strong></td></tr>
        <tr><td><strong>Juridique</strong></td><td><strong>Paramètres CLM</strong></td></tr>
    </table>
    <p>* Super administrateurs uniquement. Les utilisateurs Cyber TPRM qui ne sont pas administrateurs peuvent ouvrir Règles de flux de travail, Générateur de modèles et Référence des champs.</p>
</div>

<div class="doc-section" id="admin-general">
    <h2>Portail d'administration : Paramètres généraux</h2>
    <p><span class="menu-label">Admin</span> &rarr; <span class="menu-label">Général</span> contient le nom de l'entreprise, l'adresse de la plateforme, le délai d'expiration de session, le nombre d'échecs de connexion avant le verrouillage d'un compte, la durée de conservation du journal d'activité, le fuseau horaire, les <a href="#language">langues</a> et l'<a href="#admin-branding">image de marque</a>. Cliquez sur <span class="btn-label">Enregistrer la configuration</span> pour appliquer. L'expiration de session (5 minutes à 24 heures), les échecs de connexion (1 à 50) et la durée de verrouillage (1 minute à 24 heures) s'appliquent tels qu'enregistrés.</p><p>Sous <span class="menu-label">Utilisateurs</span>, un compte verrouillé après des échecs de connexion indique jusqu'à quand il l'est. Vous pouvez le déverrouiller aussitôt ; un nouveau mot de passe met aussi fin au verrouillage. Seul un super administrateur peut déverrouiller le compte d'un administrateur.</p><p>Sous <span class="menu-label">Lockdown</span>, le blocage des scanners, la limitation de débit et les adresses de confiance sont des réglages distincts, et la page montre ce que les règles actives du pare-feu appliquent. Les modèles d'e-mail s'enregistrent avec le pare-feu activé.</p><p>Sous <span class="menu-label">Scheduler</span>, la tâche <strong>Certificate Expiry Reminders</strong> est désactivée jusqu'à ce que vous l'activiez. Sous la liste, choisissez qui reçoit l'e-mail : tous les utilisateurs Cyber TPRM actifs, une liste d'adresses, ou les deux.</p><p>La tâche <strong>Public Registries</strong> du Scheduler est désactivée jusqu'à ce que vous l'activiez. Elle télécharge une fois par jour la liste publique du FedRAMP Marketplace ; aucune donnée de fournisseur n'est envoyée. L'onglet <span class="menu-label">Documents</span> du fournisseur propose alors des correspondances. Seuls Cyber TPRM et les administrateurs les confirment ou les rejettent. Une inscription ne change aucun score et n'est pas un certificat au dossier.</p>
</div>

<div class="doc-section" id="admin-branding">
    <h2>Image de marque &amp; Thème</h2>
    <p>Personnalisez l'apparence de la plateforme : téléversez les logos d'en-tête et de pied de page ainsi que le favicon, et définissez les couleurs de l'en-tête, du pied de page, des boutons et de la navigation, ainsi que la largeur de celle-ci. Faites défiler jusqu'à la partie consacrée à l'image de marque dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Général</span>. Chaque utilisateur peut toujours choisir pour lui-même le mode clair ou sombre, voir <a href="#dashboard-modules">Votre profil</a>.</p>
</div>

<div class="doc-section" id="admin-super-admin">
    <h2>Niveau super-administrateur</h2>
    <p>FairTPRM comporte deux niveaux de comptes administrateur : <strong>Super administrateurs</strong> et <strong>Administrateurs</strong>.</p>
    <table class="doc-table">
        <tr><th>Niveau</th><th>Comment le reconnaître</th></tr>
        <tr><td><strong>Super administrateur</strong></td><td>Le compte porte l'indicateur <span class="field-label">Super administrateur</span>, visible dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utilisateurs</span></td></tr>
        <tr><td><strong>Administrateur</strong></td><td>Le compte est un compte administrateur ou appartient au groupe intégré Administrateur, sans l'indicateur Super administrateur</td></tr>
    </table>
    <h3>Ce que seul un super administrateur peut faire</h3>
    <ul>
        <li>Créer, modifier, désactiver ou supprimer des comptes administrateur, et ajouter des personnes au groupe Administrateur</li>
        <li>Créer et modifier des groupes ACL</li>
        <li>Ouvrir <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Sauvegarde de la base de données</span> et <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SSO SAML</span></li>
        <li>Obtenir un accès exceptionnel à un contrat restreint, ou supprimer seul un contrat</li>
    </ul>
    <p>Cela empêche un administrateur ordinaire de créer d'autres administrateurs ou d'élever ses propres droits.</p>
    <div class="callout callout-warning">
        <strong>Récupération :</strong> le premier compte créé lors de l'installation est un super administrateur. Conservez au moins deux comptes de ce type. Si l'authentification unique échoue, la <a href="#admin-saml">connexion locale de secours</a> vous permet de revenir.
    </div>
</div>

<div class="doc-section" id="admin-users">
    <h2>Gestion des utilisateurs</h2>
    <p>Gérez les comptes utilisateurs et les affectations de groupes. Accédez à <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utilisateurs</span>.</p>

    <h3>Affecter des utilisateurs aux groupes ACL</h3>
    <ol class="steps">
        <li>Accédez à <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utilisateurs</span>.</li>
        <li>Trouvez l'utilisateur dans la liste.</li>
        <li>Cliquez sur le bouton <span class="btn-label">Groupes</span> à côté du nom de l'utilisateur.</li>
        <li>Une fenêtre modale apparaîtra affichant tous les groupes disponibles avec des cases à cocher. Cochez les groupes que vous souhaitez affecter (par ex., <strong>Cyber GRC</strong>, <strong>Administrateur</strong>).</li>
        <li>Cliquez sur <span class="btn-label">Enregistrer les attributions</span>.</li>
    </ol>
    <p>Au-delà de l'attribution des groupes livrés, les super administrateurs peuvent créer leurs propres groupes avec un ensemble d'autorisations personnalisé, voir <a href="#admin-acl-groups">Groupes ACL &amp; contrôle d'accès personnalisé</a>.</p>

    <h3>Lorsqu'une personne part : Utilisateurs partis</h3>
    <p>La désactivation d'un compte empêche seulement la personne de se connecter. Sa suppression (ici, ou depuis votre fournisseur d'identité via SCIM) met définitivement fin à tout accès, mais son nom reste sur tout ce qu'elle a fait. Ce dont elle était responsable, comme des fournisseurs, des tâches et des contrôles, devient non attribué :</p>
    <ol class="steps">
        <li>Allez dans <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utilisateurs partis</span> et cliquez sur <span class="btn-label">Ouvrir</span> à côté de la personne.</li>
        <li>Sélectionnez tout ou partie des enregistrements, choisissez une personne habilitée à les détenir et cliquez sur <span class="btn-label">Réattribuer la sélection</span>. Les enregistrements dont personne n'a besoin peuvent être clos avec une remarque.</li>
        <li>Les tâches contractuelles sont en revanche confiées au service juridique, voir <a href="#legal-clm-account-changes">Tâches contractuelles lorsqu'un compte change</a>.</li>
    </ol>
</div>

<div class="doc-section" id="admin-acl-groups">
    <h2>Groupes ACL &amp; Contrôle d'accès personnalisé</h2>
    <p>La plateforme est livrée avec des groupes intégrés : Administrateur, Cyber TPRM, Achats, Partie prenante, Auditeur, Cyber GRC, GRC Contributors, Juridique, Gestion de la posture (utilisé avec Grip) et Signataires autorisés (utilisé avec CLM). Les <strong>super administrateurs</strong> peuvent également créer leurs propres groupes et définir précisément ce que chacun peut faire. Ouvrez <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Groupes ACL</span>. Tout administrateur peut consulter cette page ; seuls les super administrateurs voient les commandes de création, de modification et d'autorisations.</p>

    <h3>Les groupes fournis sont protégés</h3>
    <p>Les groupes intégrés sont marqués <strong>Système</strong>. Ils ne peuvent être ni supprimés ni renommés, et leurs autorisations sont en lecture seule : vous pouvez ouvrir <span class="btn-label">Voir les autorisations</span> pour voir exactement ce qu'ils accordent, mais pas les modifier. Les valeurs par défaut sur lesquelles tout le monde s'appuie restent ainsi stables.</p>

    <h3>Créer un groupe personnalisé</h3>
    <ol class="steps">
        <li>Cliquez sur <span class="btn-label">+ Créer un groupe</span>.</li>
        <li>Entrez un <span class="field-label">Nom de groupe (machine)</span> (lettres minuscules, chiffres, traits de soulignement &mdash; il est fixé une fois créé), un <span class="field-label">Nom d'affichage</span> convivial et une <span class="field-label">Description</span>.</li>
        <li>Vous pouvez utiliser <span class="field-label">Copier les autorisations de</span> pour <strong>cloner</strong> un groupe existant (y compris un groupe Système) comme point de départ, puis l'affiner. Laissez l'option sur <em>Commencer sans aucune autorisation</em> pour partir de zéro.</li>
        <li>Cliquez sur <span class="btn-label">Créer le groupe</span>.</li>
    </ol>

    <h3>Ajuster la matrice des permissions</h3>
    <p>Ouvrez les <span class="btn-label">Permissions</span> d'un groupe personnalisé. Les permissions sont regroupées par module (Intégration des fournisseurs, Analyse FAIR, Évaluations, Notation de sécurité (SRS), Révisions annuelles, GRC, Gestion de la posture (Grip) et Api). Chaque permission est étiquetée soit <strong>Lecture</strong>, soit <strong>Lecture/Écriture</strong>, et chaque module dispose de trois préréglages en un clic :</p>
    <ul>
        <li><span class="btn-label">Lecture</span> &mdash; accorde uniquement les permissions de consultation/liste/export pour ce module.</li>
        <li><span class="btn-label">Lecture &amp; Écriture</span> &mdash; accorde tout (consulter <em>et</em> modifier).</li>
        <li><span class="btn-label">Aucune</span> &mdash; efface le module.</li>
    </ul>
    <p>Cliquez sur <span class="btn-label">Enregistrer les permissions</span> une fois terminé. Accorder la <strong>Lecture</strong> n'implique jamais l'accès en écriture &mdash; la capacité de modifier quelque chose est toujours un octroi séparé et explicite. Toutes les modifications de groupe sont consignées dans le journal d'audit.</p>
</div>

<div class="doc-section" id="admin-templates">
    <h2>Générateur de modèles d'évaluation</h2>
    <p>Le <strong>Générateur de modèles</strong> (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Générateur de modèles</span>) est l'endroit où les administrateurs et les utilisateurs Cyber TPRM conçoivent les questionnaires d'évaluation et d'intégration. Utilisez <span class="btn-label">+ Ajouter une section</span> et <span class="btn-label">+ Ajouter une question</span> pour construire un modèle.</p>

    <h3>Qui peut envoyer un modèle, et règles d'écart</h3>
    <p><span class="field-label">Qui peut envoyer cette évaluation</span> limite un modèle aux groupes choisis ; les administrateurs et Cyber TPRM peuvent toujours l'envoyer. Le questionnaire CCPA s'en sert pour permettre au service juridique de l'envoyer à n'importe quel fournisseur. Une question peut aussi comporter une règle d'écart : lorsque la réponse n'est pas la réponse conforme, les examinateurs la voient comme un écart avec une gravité et des indications. Les répondants ne voient jamais les règles d'écart.</p>

    <h3>Types de questions et mapping des champs</h3>
    <p>Le <span class="field-label">Type de question</span> d'une question inclut désormais <strong>Téléphone</strong>, <strong>Numéro de TVA</strong>, <strong>Cases à cocher</strong> et <strong>Groupe de boutons (multiple)</strong> en plus des types texte, liste déroulante et radio habituels (voir <a href="#custom-onboarding">Champs d'intégration personnalisés</a> pour savoir ce que chacun capture). Le <span class="field-label">Nom du champ</span> d'une question mappe sa réponse sur un champ fournisseur ; choisissez un champ intégré ou un champ personnalisé que vous avez enregistré sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Référence des champs</span>.</p>

    <h3>Instructions d'import de certificat</h3>
    <p>Sur un modèle, vous pouvez renseigner les <span class="field-label">Instructions d'import de certificat</span> &mdash; le texte affiché à un fournisseur dans l'invite <em>&ldquo;Avez-vous un certificat ?&rdquo;</em>. Cela permet à un modèle d'inviter n'importe quel certificat (SOC 2 Type 2, ISO 27001, etc.), pas seulement ISO 27001. Si vous le laissez vide, un message générique est affiché.</p>

    <h3>Visibilité par rôle sur les modèles d'intégration</h3>
    <p>Pour les modèles d'<strong>intégration</strong>, les sections et questions personnalisées comportent des contrôles <span class="field-label">Visible par les rôles</span> et <span class="field-label">Rôles avec accès en visualisation et modification</span>, afin que vous décidiez qui peut voir et modifier chaque champ personnalisé. Voir <a href="#custom-onboarding">Champs d'intégration personnalisés &amp; l'onglet Données personnalisées</a>.</p>

    <h3>Les modèles désactivés sont masqués par défaut</h3>
    <p>La liste des modèles n'affiche que les modèles <strong>actifs</strong>. Si certains ont été désactivés, un bouton <span class="btn-label">Afficher les désactivés (N)</span> les révèle (et bascule sur <span class="btn-label">Masquer les désactivés (N)</span>), gardant la liste d'un tenant de longue date centrée sur les modèles réellement utilisés sans perdre l'accès à ceux qui ont été retirés.</p>
</div>

<div class="doc-section" id="admin-risk-scoring">
    <h2>Configuration de la notation des risques &amp; de la maturité</h2>
    <p>Accédez à <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Notation des risques</span> pour personnaliser l'affichage et la notation des risques dans le Registre des Risques, sa carte de chaleur et tous les formulaires de risque. Les changements prennent effet immédiatement ; aucun redémarrage n'est requis.</p>

    <h3>Bandes de risque</h3>
    <p>La plateforme utilise quatre bandes de risque : <strong>Critique</strong>, <strong>Élevé</strong>, <strong>Moyen</strong> et <strong>Faible</strong>. Pour chaque bande, vous pouvez modifier trois éléments :</p>
    <ul>
        <li><strong>Libellé d'affichage</strong> &mdash; Le nom affiché sur les badges, rapports et le registre des risques (ex. : remplacer « Critique » par « Très élevé » pour correspondre à votre SMSI).</li>
        <li><strong>Seuil de score</strong> &mdash; Le score minimum (1&ndash;25) qu'un risque doit atteindre pour entrer dans cette bande. Les seuils doivent rester ordonnés : Critique &gt; Élevé &gt; Moyen. La plateforme l'applique automatiquement.</li>
        <li><strong>Couleur</strong> &mdash; Utilisez le sélecteur de couleur ou saisissez directement un code hexadécimal. Un badge de prévisualisation se met à jour au fur et à mesure que vous tapez.</li>
    </ul>
    <p>Cliquez sur <span class="btn-label">Enregistrer les paramètres</span> pour appliquer. Cliquez sur <span class="btn-label">Réinitialiser aux valeurs par défaut</span> pour rétablir toutes les valeurs d'origine.</p>

    <div class="callout callout-info">
        <strong>Seuils par défaut :</strong> Critique &ge;20, Élevé &ge;12, Moyen &ge;6, Faible &lt;6. La formule de score sous-jacente (Vraisemblance &times; Impact, 1&ndash;25) ne change pas.
    </div>

    <h3>Noms des niveaux de vraisemblance et de conséquence</h3>
    <p>Le registre des risques utilise une matrice 5&times;5. Vous pouvez renommer les cinq niveaux de vraisemblance (par défaut : Rare / Improbable / Possible / Probable / Presque certain) et les cinq niveaux de conséquence (par défaut : Insignifiant / Mineur / Modéré / Majeur / Catastrophique) pour correspondre à la terminologie approuvée de votre organisation. Il s'agit uniquement de libellés d'affichage &mdash; les valeurs numériques sous-jacentes et la formule de calcul restent inchangées.</p>

    <h3>Noms des catégories de risque</h3>
    <p>Les sept libellés de catégories de risque (Stratégique, Opérationnel, Financier, Conformité, Réputation, Technologie, Tiers) peuvent également être renommés pour correspondre à votre langage interne.</p>

    <h3>Modèles de maturité configurables (SSE-CMM / CMMI)</h3>
    <p>Faites défiler la page Notation des risques jusqu'à la section <strong>Modèle de maturité</strong>. Par défaut, la plateforme utilise une échelle de maturité intégrée à 4 niveaux (Initial / En développement / Défini / Géré). Cette fonctionnalité vous permet de passer à une échelle à 5 niveaux ou de renommer les niveaux pour correspondre à CMMI ou à SSE-CMM, sans rien changer d'autre.</p>

    <h4>Activation du modèle personnalisé</h4>
    <ol class="steps">
        <li>Cochez <span class="field-label">Activer le modèle de maturité personnalisé</span>. Les champs de configuration apparaissent sous le bouton.</li>
        <li>Sous <span class="field-label">Nombre de niveaux de maturité</span>, choisissez <strong>4 niveaux</strong> (par défaut) ou <strong>5 niveaux</strong> (CMMI / SSE-CMM).</li>
        <li>Saisissez votre propre libellé dans chaque champ de niveau. Vous pouvez également cliquer sur l'un des boutons de preset :
            <ul>
                <li><span class="btn-label">Appliquer SSE-CMM (5 niveaux)</span> &mdash; remplit Réalisé de manière informelle / Planifié et suivi / Bien défini / Contrôlé quantitativement / Amélioration continue.</li>
                <li><span class="btn-label">Réinitialiser aux valeurs par défaut (4 niveaux)</span> &mdash; remplit les libellés d'origine Initial / En développement / Défini / Géré.</li>
            </ul>
        </li>
        <li>Cliquez sur <span class="btn-label">Enregistrer les paramètres de maturité</span>.</li>
    </ol>

    <h4>Où l'échelle configurée apparaît</h4>
    <p>Une fois enregistrée, l'échelle configurée est reflétée partout où la maturité est affichée :</p>
    <ul>
        <li><strong>Questionnaire d'évaluation</strong> &mdash; le sélecteur de maturité affiche vos noms de niveaux sur les boutons et dans les info-bulles.</li>
        <li><strong>Tableau de bord Score de maturité CSF</strong> &mdash; le score global et les scores par domaine sont reportés sur votre maximum configuré (4,0 ou 5,0).</li>
        <li><strong>Page Référentiels</strong> &mdash; la maturité moyenne par référentiel affiche « X,XX / 4,00 » ou « X,XX / 5,00 ».</li>
        <li><strong>Rapport PDF d'évaluation</strong> &mdash; les cases de niveau, les libellés de niveau et les largeurs de barre utilisent tous vos niveaux et libellés configurés.</li>
    </ul>

    <div class="callout callout-warning">
        <strong>Désactiver la fonctionnalité</strong> rétablit le comportement à 4 niveaux par défaut partout. Les données d'évaluation historiques déjà stockées (niveaux de maturité 1&ndash;4) ne sont pas modifiées &mdash; les réponses existantes se mappent simplement à nouveau sur les libellés par défaut.
    </div>
</div>

<div class="doc-section" id="workflow-rules">
    <h2>Règles de workflow</h2>
    <p>Les règles de flux de travail créent pour vous des évaluations de suivi. Accédez à <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Règles de flux de travail</span>. Les administrateurs et les utilisateurs Cyber TPRM peuvent les gérer.</p>

    <h3>Fonctionnement des règles</h3>
    <p>Chaque règle comporte trois parties :</p>
    <ul>
        <li><strong>Déclencheur :</strong> l'intégration d'un fournisseur est approuvée, ou un modèle d'évaluation choisi est rempli.</li>
        <li><strong>Condition :</strong> toujours, ou uniquement lorsqu'une question est égale à une valeur. Par exemple : le fournisseur a répondu que son produit utilise l'IA.</li>
        <li><strong>Action :</strong> une ou plusieurs évaluations sont créées et envoyées par e-mail au <span class="field-label">Contact fournisseur</span>, à la <span class="field-label">Partie prenante</span> ou au <span class="field-label">Créateur de l'évaluation</span>.</li>
    </ul>

    <h3>Chaînes</h3>
    <p>Lorsqu'une évaluation créée par une règle est terminée, les règles associées à ce modèle s'exécutent à leur tour, ce qui permet de construire une chaîne. Une protection contre les boucles arrête les règles qui se déclencheraient indéfiniment les unes les autres.</p>

    <h3>Créer une règle</h3>
    <ol class="steps">
        <li>Cliquez sur <span class="btn-label">+ Créer une règle</span> et saisissez un <span class="field-label">Nom de la règle</span>.</li>
        <li>Choisissez le déclencheur.</li>
        <li>Choisissez la condition : toujours, ou une question et la valeur qu'elle doit avoir.</li>
        <li>Cochez les évaluations à créer et choisissez qui les reçoit.</li>
        <li>Cliquez sur <span class="btn-label">Créer la règle</span>. Vous pourrez désactiver, modifier ou supprimer une règle ultérieurement.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Chaque approbation compte.</strong> Les règles s'exécutent que le fournisseur soit approuvé sur sa propre page ou en masse dans la liste des fournisseurs.
    </div>
</div>

<div class="doc-section" id="admin-ai-costs">
    <h2>Utilisation et coûts IA</h2>
    <p>Accédez à <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Intégration de l'IA</span> pour gérer les paramètres des plateformes d'IA et suivre les dépenses.</p>
    <h3>Utilisation et tarifs</h3>
    <p>La carte <strong>Utilisation, coût et limite mensuelle de l'IA</strong> montre l'utilisation de l'IA du mois par fonctionnalité et son coût, avec une projection jusqu'à la fin du mois. Pour chaque plateforme, vous pouvez saisir les tarifs de votre fournisseur : en dollars américains par <strong>1 million</strong> de jetons d'entrée et de sortie, et par tranche de 1 000 recherches web. L'<span class="field-label">Estimateur de coûts</span> chiffre l'utilisation du mois sur chaque plateforme, ce qui vous permet de comparer avant de changer.</p>
    <h3>Limite mensuelle</h3>
    <p>Définissez la <span class="field-label">Limite mensuelle d'IA</span> en dollars américains ou en jetons, ou ne fixez aucune limite. Lorsque l'utilisation l'atteint, toutes les fonctionnalités d'IA s'arrêtent jusqu'au premier jour du mois suivant. <span class="field-label">Avertir à (% de la limite)</span> affiche un avertissement plus tôt, et vous pouvez alors suspendre les tâches d'arrière-plan, comme la revue de confidentialité des fournisseurs, pour réserver le reste aux personnes. Cliquez sur <span class="btn-label">Enregistrer les tarifs et la limite</span>.</p>
    <div class="callout callout-info">
        <strong>Remarque sur la confidentialité :</strong> les réponses aux évaluations, les données des fournisseurs et, lorsque l'analyse IA des contrats est activée, le texte des contrats sont envoyés à la plateforme d'IA que vous configurez. Vérifiez votre accord avec ce fournisseur.
    </div>
</div>

<div class="doc-section" id="admin-email">
    <h2>Configuration des e-mails</h2>
    <p>Accédez à <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Paramètres de messagerie</span>. Les e-mails sont envoyés via <strong>Microsoft 365 (Graph API)</strong> ou un serveur <strong>SMTP</strong> (hôte, port, nom d'utilisateur, mot de passe, chiffrement et adresse de l'expéditeur). Cliquez sur <span class="btn-label">Enregistrer les paramètres d'e-mail</span>, puis envoyez un e-mail de test. Les autres onglets contiennent le texte des e-mails et les paramètres des mises à jour aux achats, des alertes de violation et de Shadow SaaS.</p>
</div>

<div class="doc-section" id="admin-saml">
    <h2>SAML / SSO</h2>
    <p><strong>Seul un super administrateur peut ouvrir cette page.</strong></p>
    <p>Configurez l'authentification unique avec SAML 2.0. Accédez à <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SSO SAML</span>. Les utilisateurs peuvent ainsi se connecter avec le fournisseur d'identité de votre organisation (Okta, Microsoft Entra ID, etc.).</p>
    <ol class="steps">
        <li>Cochez <span class="field-label">Activer SAML 2.0</span>.</li>
        <li>Remplissez tous les champs obligatoires du fournisseur d'identité (<span class="field-label">ID d'entite IdP</span>, <span class="field-label">URL d'authentification unique de l'IdP</span>, <span class="field-label">Certificat X.509 de l'IdP</span>) et du fournisseur de services (<span class="field-label">ID d'entite SP</span>, <span class="field-label">URL du service consommateur d'assertions (ACS) du SP</span>). Le SSO ne s'active que lorsque <strong>tous</strong> ces champs sont renseignés ; un formulaire partiellement rempli reste désactivé.</li>
        <li>Cliquez sur <span class="btn-label">Enregistrer la configuration SAML</span>.</li>
    </ol>

    <h3>Utiliser la connexion locale et le SSO ensemble</h3>
    <p>Par défaut, activer le SSO ne désactive <strong>pas</strong> le formulaire de nom d'utilisateur/mot de passe local &mdash; la page de connexion affiche un bouton <strong>Se connecter avec SSO</strong> <em>et</em> une option de connexion locale, de sorte que les deux fonctionnent en parallèle. Le comportement est contrôlé par un seul interrupteur de connexion locale :</p>
    <table>
        <tr><th>Mode</th><th>Ce que voient les utilisateurs</th></tr>
        <tr><td><strong>Connexion locale activée</strong> (par défaut)</td><td>Bouton SSO <em>et</em> formulaire de nom d'utilisateur/mot de passe. Utilisez ceci pour faire fonctionner les deux en même temps.</td></tr>
        <tr><td><strong>Connexion locale désactivée</strong> (SSO uniquement)</td><td>Le SSO est le seul chemin pour les utilisateurs normaux. Le compte administrateur <strong>de secours</strong> désigné peut toujours se connecter localement, de sorte qu'un fournisseur d'identité défaillant ne puisse jamais verrouiller tout le monde.</td></tr>
    </table>
    <p>Si SAML n'est pas réellement configuré, l'interrupteur est ignoré et la connexion locale reste toujours disponible (filet de sécurité anti-verrouillage).</p>

    <h3>Secours : autoriser SAML et la connexion locale ensemble (fichier de configuration)</h3>
    <p>L'interrupteur de connexion locale peut être défini de deux façons. Le paramètre du fichier de configuration, lorsqu'il est présent, <strong>prend la priorité sur la valeur de la base de données</strong> &mdash; un contrôle de secours qui ne nécessite pas d'accès à la base de données, vous pouvez ainsi toujours restaurer la connexion locale même si le SSO est défaillant.</p>
    <table>
        <tr><th>Où</th><th>Comment</th></tr>
        <tr><td>Page Admin &rarr; SSO SAML</td><td>Dans la carte <strong>Parametres de connexion</strong>, cochez ou décochez <span class="field-label">Autoriser la connexion locale par nom d'utilisateur/mot de passe (en plus du SSO)</span> et cliquez sur <span class="btn-label">Enregistrer la configuration SAML</span>. Cela écrit le paramètre <code>local_login_enabled</code> (activé par défaut) ; aucun SQL n'est nécessaire.</td></tr>
        <tr><td>Fichier de configuration (prioritaire si défini)</td><td>Dans <code>config/config.php</code>, sous le bloc <code>auth</code>, définissez <code>'local_login_enabled' =&gt; true</code> pour garder la connexion locale toujours disponible (local + SSO), ou <code>false</code> pour SSO uniquement. Cela <strong>remplace</strong> l'interrupteur ci-dessus ; pendant qu'il est défini, la case à cocher sur la page SAML est affichée en lecture seule. Supprimez la ligne pour la gérer à nouveau depuis l'interface. Redémarrez le conteneur après avoir modifié <code>config.php</code>.</td></tr>
    </table>
    <p>Pour exécuter <strong>à la fois SAML et la connexion locale</strong> sans modifications de la base de données, configurez SAML comme ci-dessus et ajoutez ceci au bloc <code>auth</code> de <code>config/config.php</code>, puis redémarrez le conteneur :</p>
    <pre><code>'auth' =&gt; [
    // ...
    // Secours : true = connexion locale toujours disponible avec le SSO ;
    // false = SSO uniquement (l'admin de secours peut toujours se connecter localement).
    'local_login_enabled' =&gt; true,
],</code></pre>
</div>

<div class="doc-section" id="admin-ai">
    <h2>Intégration IA</h2>
    <p>Activez les fonctionnalités reposant sur l'IA, notamment l'amélioration des notes d'évaluation, les suggestions de contrôles, les commentaires sur les fournisseurs, l'explication en langage simple des résultats FAIR (l'IA ne fixe ni ne modifie jamais un chiffre), l'analyse des contrats, la revue de confidentialité des fournisseurs et l'aide à la rédaction des rapports. Accédez à <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Intégration de l'IA</span> pour choisir un fournisseur et saisir sa clé API. Une seule plateforme est active à la fois. Le modèle FAIR / Structured Output ne s'applique qu'à OpenWebUI.</p>
    <p>Plateformes IA prises en charge :</p>
    <ul>
        <li><strong>Anthropic (Claude)</strong> &mdash; se connecte directement à l'API native de Claude (par ex. <code>claude-opus-4-8</code>). Collez votre clé API Anthropic ; le point de terminaison correspond par défaut à l'URL Messages standard. Prend en charge la <strong>recherche web</strong> en direct, de sorte que les alertes de violation et les analyses OSINT sont basées sur des sources actuelles et citées.</li>
        <li><strong>OpenAI (ChatGPT)</strong> &mdash; se connecte directement à OpenAI (par ex. <code>gpt-4o</code>). Collez votre clé API OpenAI. Pour les analyses de violation &amp; OSINT, il utilise un modèle capable de recherche web (par défaut <code>gpt-4o-search-preview</code>) afin que ces analyses soient basées sur des sources en direct.</li>
        <li><strong>OpenWebUI</strong> &mdash; jeton bearer JWT contre un point de terminaison compatible OpenAI.</li>
        <li><strong>LibreChat</strong> &mdash; authentification par clé API, basé sur des agents ; l'agent gère son propre modèle et son propre échantillonnage.</li>
        <li><strong>Personnalisé</strong> &mdash; collez un modèle d'en-têtes + corps de type curl pour tout autre point de terminaison compatible OpenAI (ou orchestrateur).</li>
    </ul>
    <p><strong>Choisir &amp; charger un modèle :</strong> après avoir saisi et <strong>enregistré</strong> une clé, cliquez sur <span class="btn-label">Charger les modèles</span> pour récupérer la liste des modèles. Le bouton se trouve sur les cartes OpenWebUI et OpenAI, ainsi qu'à côté du champ partagé du modèle FAIR, qui ne s'applique qu'à OpenWebUI. Pour Anthropic, tapez directement le nom du modèle (par ex. <code>claude-opus-4-8</code>).</p>
    <p><strong>Ancrage des alertes de violation :</strong> les analyseurs de violation &amp; OSINT ont besoin d'un fournisseur capable de rechercher sur le web. <strong>Anthropic (Claude)</strong> et <strong>OpenAI (ChatGPT)</strong> s'ancrent nativement ; OpenWebUI / LibreChat s'ancrent uniquement si l'agent sous-jacent dispose d'une capacité de navigation ; la plateforme personnalisée s'ancre uniquement lorsqu'une URL de recherche web est configurée.</p>
    <p>Le fournisseur IA actif alimente également la <strong>traduction automatique des questions d'évaluation</strong> (voir <a href="#language">Changer votre langue</a>).</p>
</div>

<!-- ================================================================
     LARGE DATABASE BACKUPS
     ================================================================ -->
<div class="doc-section" id="admin-backup">
    <h2>Sauvegardes et restaurations de grandes bases de données</h2>
    <p><strong>Seul un super administrateur peut ouvrir cette page.</strong></p>
    <p>La sauvegarde et la restauration (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Sauvegarde de la base de données</span>) prennent en charge des <strong>bases de données de plusieurs gigaoctets</strong> et des enregistrements individuels approchant <strong>1&nbsp;GB</strong>. Créez une sauvegarde et téléchargez-la avant chaque mise à niveau, et conservez-en une copie hors du serveur. La restauration remplace toutes les données actuelles ; vous saisissez <code>RESTORE</code> pour confirmer.</p>
    <div class="callout callout-info">
        <strong>Pour les très grandes bases de données :</strong> La sauvegarde ou la restauration d'un fichier de plusieurs gigaoctets peut prendre un certain temps &mdash; laissez la page ouverte jusqu'à la fin. Les ensembles de données extrêmement volumineux (dizaines de gigaoctets) sont mieux restaurés depuis la ligne de commande du serveur.
    </div>
</div>

<div class="doc-section" id="admin-updates">
    <h2>Mise à jour de la plateforme</h2>
    <p>Les administrateurs peuvent rechercher de nouvelles versions dans la plateforme. Accédez à <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Version</span>.</p>
    <ol class="steps">
        <li>La carte <strong>État actuel</strong> affiche votre <span class="field-label">Version installée</span> et indique si une version plus récente est disponible.</li>
        <li>La page interroge le registre chaque fois que vous l'ouvrez. Si votre registre exige une connexion, ouvrez <strong>Registry credentials</strong> dans la carte <span class="field-label">Serveur de mise à jour</span>. L'adresse du registre elle-même est fixe.</li>
        <li>Ouvrez les étapes de mise à niveau recommandées sur la page et suivez-les sur l'hôte : sauvegardez, téléchargez la nouvelle image et remplacez le conteneur.</li>
    </ol>
    <p><strong>Mise à niveau sur l'hôte ou bouton Mettre à niveau ?</strong> La mise à niveau sur l'hôte remplace l'ensemble du conteneur, y compris le système d'exploitation et ses correctifs de sécurité. Le bouton Mettre à niveau remplace uniquement les fichiers de l'application.</p>
    <div class="callout callout-danger">
        <strong>Passage à la version 3.1.0 depuis la version 3.0.1 ou une version antérieure :</strong> utilisez la mise à niveau sur l'hôte. Le premier démarrage met à niveau le dossier de la base de données vers MariaDB 11.8. Cette opération est irréversible, et une image plus ancienne ne peut plus ouvrir ce dossier. Créez d'abord une sauvegarde sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Sauvegarde de la base de données</span> et téléchargez-la. N'exécutez jamais <code>docker compose down -v</code> : cette commande supprime votre base de données.
    </div>
</div>


<!-- ================================================================
     FAQ (SEARCHABLE)
     ================================================================ -->
<div class="doc-section" id="faq">
    <h2>Foire aux questions</h2>
    <p>Tapez un mot-clé ci-dessous pour filtrer instantanément les questions &mdash; par exemple <em>langue</em>, <em>VID</em>, <em>intégration</em>, <em>Grip</em> ou <em>mot de passe</em>.</p>
    <div class="faq-search-wrap">
        <input type="text" id="faqSearch" class="faq-search" placeholder="Rechercher dans la FAQ&hellip;" aria-label="Search frequently asked questions" autocomplete="off">
    </div>
    <p class="faq-count" id="faqCount"></p>
    <div id="faqList">

        <details class="faq-item"><summary>Les utilisateurs peuvent-ils se connecter avec SSO et un mot de passe local en même temps ?<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>Oui. L'activation du SSO SAML ne désactive <strong>pas</strong> la connexion locale par défaut : la page de connexion affiche à la fois un bouton <strong>Se connecter avec le SSO</strong> et une option de connexion locale par nom d'utilisateur/mot de passe. Vous contrôlez cela avec la case <strong>Autoriser la connexion locale par nom d'utilisateur/mot de passe</strong> sur la page <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SSO SAML</span> (laissez-la cochée pour utiliser les deux ; décochez-la pour le SSO uniquement, auquel cas l'administrateur de secours peut toujours se connecter localement). Pour un contrôle de secours sans base de données, le même paramètre peut être forcé dans <code>config/config.php</code> au moyen de <code>'local_login_enabled' =&gt; true</code>, qui prévaut sur la case à cocher. Voir <a href="#admin-saml">SAML / SSO</a>.</p></div></details>

        <details class="faq-item"><summary>Le SSO est mal configuré et personne ne peut se connecter. Comment récupérer l'accès ?<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>Utilisez le contrôle de secours : dans <code>config/config.php</code>, sous le bloc <code>auth</code>, définissez <code>'local_login_enabled' =&gt; true</code> et redémarrez le conteneur. Cela réactive le formulaire de nom d'utilisateur/mot de passe local quelle que soit la valeur de la base de données, vous permettant de vous connecter et de corriger la configuration SAML. Voir <a href="#admin-saml">SAML / SSO</a>.</p></div></details>

        <details class="faq-item"><summary>Comment changer la langue de la plateforme ?<span class="faq-tag">Language</span></summary>
            <div class="faq-body"><p>Cliquez sur <strong>Profil</strong> (en haut à droite), ouvrez la carte <strong>Préférence de langue</strong>, choisissez votre langue et cliquez sur <strong>Mettre à jour la langue</strong>. Cela ne change que votre propre écran. Voir <a href="#language">Changer votre langue</a>.</p></div></details>

        <details class="faq-item"><summary>Quelles langues sont prises en charge ?<span class="faq-tag">Language</span></summary>
            <div class="faq-body"><p>Anglais, espagnol, italien, ukrainien, chinois (simplifié), hindi, français et portugais. Votre administrateur décide lesquelles apparaissent dans votre liste ; l'anglais est toujours disponible.</p></div></details>

        <details class="faq-item"><summary>J'ai changé ma langue mais certains textes sont encore en anglais. Pourquoi ?<span class="faq-tag">Language</span></summary>
            <div class="faq-body"><p>Plusieurs éléments différents peuvent rester en anglais même après le changement de langue :</p>
            <ul>
                <li><strong>Texte d'interface pas encore traduit.</strong> Les menus, boutons et étiquettes sont traduits partout où une traduction existe pour votre langue. Si une chaîne particulière n'a pas encore été traduite dans votre langue, elle revient à l'anglais plutôt que d'afficher un vide &mdash; vous pouvez donc voir occasionnellement une étiquette en anglais.</li>
                <li><strong>Tout ce qui a été saisi.</strong> Le contenu que vous ou vos fournisseurs saisissez &mdash; noms de fournisseurs, notes, noms de documents importés, réponses en texte libre &mdash; est affiché exactement tel qu'il a été écrit, quelle que soit la langue.</li>
                <li><strong>Questions d'évaluation sans fournisseur IA.</strong> Le texte des <em>questions</em> d'évaluation des fournisseurs n'est traduit automatiquement que lorsque votre administrateur a configuré un fournisseur IA ; sans cela, les questions restent dans la langue dans laquelle elles ont été rédigées. Les valeurs des réponses enregistrées restent toujours en anglais afin que la notation reste cohérente.</li>
                <li><strong>Les e-mails et certains composants tiers</strong> ne sont pas contrôlés par votre paramètre de langue.</li>
            </ul>
            <p>Si vous voyez une étiquette d'interface qui devrait être traduite mais ne l'est pas, informez-en votre administrateur afin que le texte manquant puisse être ajouté.</p></div></details>

        <details class="faq-item"><summary>Pourquoi je ne peux pas soumettre mon fournisseur pour examen ?<span class="faq-tag">Onboarding</span></summary>
            <div class="faq-body"><p>Un fournisseur ne peut être soumis qu'une fois qu'il a complété l'<strong>Intégration par l'approvisionnement</strong> (définie sur <strong>Oui</strong>) et dispose d'un <strong>ID fournisseur (VID)</strong> valide de 4&ndash;8 chiffres. Ouvrez le fournisseur, remplissez les deux champs dans la carte <strong>Informations fournisseur</strong>, enregistrez, puis cliquez sur <strong>Soumettre pour examen</strong>. Voir <a href="#onboarding-workflow">Intégration des fournisseurs</a> et <a href="#troubleshooting">Dépannage</a>.</p></div></details>

        <details class="faq-item"><summary>Qu'est-ce qu'un ID fournisseur (VID) et où puis-je l'obtenir ?<span class="faq-tag">Onboarding</span></summary>
            <div class="faq-body"><p>Le VID est un numéro de 4&ndash;8 chiffres attribué au fournisseur par votre système d'approvisionnement lors de l'intégration du fournisseur. Il relie le fournisseur ici à vos enregistrements d'approvisionnement et financiers. Si vous n'en avez pas, le fournisseur n'a pas encore terminé l'intégration par l'approvisionnement.</p></div></details>

        <details class="faq-item"><summary>Le champ de mon fournisseur indique « VSU Onboarded », mais le guide dit « Onboarding des achats ». Lequel est le bon ?<span class="faq-tag">Intégration</span></summary>
            <div class="faq-body"><p>Il s'agit du même champ. Il a été renommé avec un libellé plus clair : <strong>« Onboarding des achats »</strong>. Un modèle créé dans une version antérieure peut encore afficher l'ancien nom ; un administrateur peut modifier le texte de la question dans le Générateur de modèles.</p></div></details>

        <details class="faq-item"><summary>Je ne vois pas la section Juridique dans la barre latérale. Pourquoi ?<span class="faq-tag">Juridique</span></summary>
            <div class="faq-body"><p>Elle n'apparaît que lorsqu'un administrateur a activé le module CCPA ou CLM sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Fonctionnalités</span>, et uniquement pour les personnes dont le groupe peut l'utiliser. Voir <a href="#legal-overview">La section Juridique</a>.</p></div></details>

        <details class="faq-item"><summary>Qui peut voir et modifier les contrats ?<span class="faq-tag">Juridique</span></summary>
            <div class="faq-body"><p>Par défaut, le service juridique et les administrateurs gèrent les contrats, Cyber TPRM les lit et les commente, et les Achats travaillent sur la réception et la rédaction et lisent le reste. Le service juridique peut choisir une politique plus stricte ou restreindre un contrat en particulier. Voir <a href="#legal-clm-access">Politique d'accès aux contrats</a>.</p></div></details>

        <details class="faq-item"><summary>Quelle est la différence entre les contrats des Achats et les contrats du service juridique (CLM) ?<span class="faq-tag">Juridique</span></summary>
            <div class="faq-body"><p><span class="menu-label">Juridique</span> &rarr; <span class="menu-label">Contrats (CLM)</span> est l'endroit où un contrat est rédigé, négocié, signé et renouvelé. <span class="menu-label">Achats</span> &rarr; <span class="menu-label">Contrats</span> répertorie les documents contractuels classés avec les fournisseurs. Un contrat signé dans CLM y est classé automatiquement, avec la même date d'expiration.</p></div></details>

        <details class="faq-item"><summary>Comment savoir si un fournisseur relève de la CCPA ?<span class="faq-tag">Juridique</span></summary>
            <div class="faq-body"><p>Consultez la carte <strong>Confidentialité Californie (CCPA)</strong> sur la page du fournisseur, ou ouvrez <span class="menu-label">Juridique</span> &rarr; <span class="menu-label">Fournisseurs CCPA</span>. Le statut provient des réponses d'intégration ou a été défini manuellement. Voir <a href="#legal-ccpa">Fournisseurs CCPA</a>.</p></div></details>

        <details class="faq-item"><summary>Où signer un contrat ?<span class="faq-tag">Juridique</span></summary>
            <div class="faq-body"><p>Si vous êtes un signataire autorisé, ouvrez <span class="menu-label">Signatures en attente</span> en haut de la barre latérale. Toutes les autres personnes signent via le lien reçu par e-mail. Voir <a href="#legal-clm-signing-authorities">Signataires autorisés</a> et <a href="#legal-contract-signature">Signature électronique</a>.</p></div></details>

        <details class="faq-item"><summary>Que signifie « Examen IA » pour un fournisseur ?<span class="faq-tag">AI Review</span></summary>
            <div class="faq-body"><p>C'est un statut de révision distinct pour les fournisseurs dont les services utilisent l'IA, afin qu'ils puissent être suivis séparément des examens ordinaires. Un utilisateur Cyber TPRM ou administrateur y déplace un fournisseur via le lien <strong>Forcer l'examen IA</strong>. Voir <a href="#ai-review">Examen IA pour les fournisseurs</a>.</p></div></details>

        <details class="faq-item"><summary>Je ne vois pas le lien « Forcer l'examen IA ». Pourquoi ?<span class="faq-tag">AI Review</span></summary>
            <div class="faq-body"><p>Il n'apparaît que lorsque vous avez la permission d'approbation, que le champ <strong>Les services utilisent l'IA</strong> du fournisseur est sur <strong>Oui</strong> et que le fournisseur n'est pas déjà en Examen IA.</p></div></details>

        <details class="faq-item"><summary>Qu'est-ce que la page Statut cyber de l'approvisionnement ?<span class="faq-tag">Procurement</span></summary>
            <div class="faq-body"><p>Une page en langage simple (<strong>TPRM &rarr; Approvisionnement &rarr; Statut cyber</strong>) où l'approvisionnement peut voir quels fournisseurs l'équipe cyber examine et lire les mises à jour datées que l'équipe cyber publie. Voir <a href="#procurement-cyber-status">Statut cyber de l'approvisionnement</a>.</p></div></details>

        <details class="faq-item"><summary>Comment l'approvisionnement reçoit-il des e-mails de mise à jour ?<span class="faq-tag">Procurement</span></summary>
            <div class="faq-body"><p>Un administrateur active le <strong>Résumé des mises à jour d'approvisionnement</strong> sous <strong>Admin &rarr; Paramètres de messagerie</strong> et ajoute des adresses de destinataires. Il est envoyé par e-mail chaque semaine (par défaut le lundi à 7h00) et peut également être envoyé à la demande.</p></div></details>

        <details class="faq-item"><summary>Qu'est-ce que Grip et que fait-il ici ?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>Grip Security découvre les applications SaaS utilisées dans votre organisation. Lorsqu'il est connecté (<strong>Admin &rarr; Shadow SaaS</strong>), la plateforme importe automatiquement ces applications, leur nombre d'utilisateurs, leurs scores de risque et leurs alertes dans votre liste Shadow SaaS. Voir <a href="#shadow-saas-grip">Intégration Grip Shadow SaaS</a>.</p></div></details>

        <details class="faq-item"><summary>Quelle est la différence entre les intégrations Grip et Hero ?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>Les deux alimentent la même liste Shadow SaaS depuis un service de découverte tiers &mdash; Grip Security ou HERO Security &mdash; et partagent tous deux le blocage Zscaler et la tâche de réhydratation planifiée. Ils sont <strong>mutuellement exclusifs</strong> : activer l'un désactive l'autre, vous utilisez donc le fournisseur que votre organisation emploie. Voir <a href="#shadow-saas-hero">Intégration Hero Shadow SaaS</a>.</p></div></details>

        <details class="faq-item"><summary>Mon « Test de connexion » Grip a échoué. Que dois-je vérifier ?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>Confirmez que le <strong>Serveur (URL de base du tenant)</strong> se termine par <code>/public/saas</code>, que le <strong>Jeton API</strong> est à jour et que votre serveur peut atteindre le point de terminaison Grip. Une erreur de jeton signale <em>« Non autorisé — jeton rejeté »</em> ; une erreur d'URL signale <em>« Point de terminaison introuvable — vérifiez l'URL de base »</em>.</p></div></details>

        <details class="faq-item"><summary>Que fait l'intégration Zscaler ?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>Lorsque vous <strong>Refusez</strong> une application non autorisée, la plateforme peut ajouter son domaine web à une catégorie d'URL de blocage dans votre compte Zscaler afin que les utilisateurs ne puissent pas y accéder. Cliquer sur <strong>Autoriser</strong> par la suite pour une application refusée l'intègre en tant que fournisseur et supprime le blocage. Voir <a href="#zscaler">Intégration de blocage Zscaler</a>.</p></div></details>

        <details class="faq-item"><summary>Quelle est la différence entre Autoriser, Refuser et Ignorer sur une application Shadow SaaS ?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p><strong>Autoriser</strong> lance l'intégration de l'application comme fournisseur ; <strong>Refuser</strong> la marque comme non autorisée (et peut la bloquer dans Zscaler) ; <strong>Ignorer</strong> la masque de la liste. Les applications ignorées le restent, même après les synchronisations ultérieures.</p></div></details>

        <details class="faq-item"><summary>Comment trouver rapidement une page ou un paramètre ?<span class="faq-tag">Général</span></summary>
            <div class="faq-body"><p>Appuyez sur <code>/</code> ou <code>Ctrl+K</code>, ou cliquez sur <span class="btn-label">Rechercher</span> en haut de la barre latérale, puis tapez une partie de son nom.</p></div></details>

        <details class="faq-item"><summary>Qui peut voir le module GRC ?<span class="faq-tag">Access</span></summary>
            <div class="faq-body"><p>Les utilisateurs des groupes <strong>Administrateur</strong>, <strong>Cyber GRC</strong> ou <strong>Auditeur</strong> voient le module complet. Les contributeurs GRC voient un menu GRC réduit avec la boîte de réception des tâches, le questionnaire d'évaluation et le registre des risques. Si vous ne voyez pas le module, demandez à votre administrateur de vous ajouter au bon groupe. Voir <a href="#roles">Rôles utilisateurs &amp; Permissions</a>.</p></div></details>

        <details class="faq-item"><summary>Comment activer l'authentification à deux facteurs (2FA) ?<span class="faq-tag">Account</span></summary>
            <div class="faq-body"><p>Ouvrez <strong>Profil</strong> et utilisez la carte <strong>Authentification à deux facteurs (TOTP)</strong> pour l'activer avec une application d'authentification telle que Google Authenticator ou Microsoft Authenticator.</p></div></details>

        <details class="faq-item"><summary>Puis-je enregistrer ou imprimer cette documentation ?<span class="faq-tag">General</span></summary>
            <div class="faq-body"><p>Oui, un administrateur peut le faire. Dans le produit, il ouvre <strong>Documentation</strong> dans la barre latérale gauche (seuls les administrateurs ont ce lien) et clique sur <strong>Télécharger le PDF</strong> en haut de cette page. Cela produit un document formaté avec une page de couverture, une table des matières et des numéros de page.</p></div></details>

        <details class="faq-item"><summary>Comment savoir quelle version j'utilise ?<span class="faq-tag">General</span></summary>
            <div class="faq-body"><p>Les administrateurs peuvent consulter <strong>Admin &rarr; Version</strong>. Ce guide décrit la version <strong>v3.1.0</strong>. Voir <a href="#admin-updates">Mise à jour de la plateforme</a>.</p></div></details>

    </div>
    <p class="faq-no-results" id="faqNoResults">Aucune question ne correspond à votre recherche. Essayez un autre mot-clé.</p>
</div>


<!-- ================================================================
     TROUBLESHOOTING
     ================================================================ -->
<div class="doc-section" id="troubleshooting">
    <h2>Dépannage</h2>

    <h3>Pourquoi l'intégration via l'approvisionnement est importante (la règle VID &amp; Intégration par l'approvisionnement)</h3>
    <p>C'est la chose la plus courante qui empêche un fournisseur d'avancer, il vaut donc la peine de la comprendre. Le bouton <strong>Soumettre pour revue</strong> d'un fournisseur à l'état de brouillon <strong>ne fonctionnera pas</strong> tant que deux informations d'approvisionnement ne sont pas enregistrées sur le fournisseur :</p>
    <ul>
        <li><strong>Intégration par l'approvisionnement = Oui</strong> &mdash; confirmation que le fournisseur a été configuré et validé par le processus d'approvisionnement de votre organisation.</li>
        <li>Un <strong>ID fournisseur (VID)</strong> valide &mdash; le numéro de 4&ndash;8 chiffres attribué au fournisseur par l'approvisionnement.</li>
    </ul>
    <p>Pourquoi imposer cette règle ? Parce que le VID est la clé partagée qui relie ce fournisseur aux enregistrements d'approvisionnement, financiers et contractuels. Si l'équipe cyber examinait et approuvait un fournisseur que l'approvisionnement n'avait jamais intégré, vous vous retrouveriez avec des fournisseurs en double ou « fantômes », un travail de sécurité qui ne peut pas être relié à un bon de commande réel, et des rapports qui ne se recoupent pas. Exiger l'intégration par l'approvisionnement <em>en premier</em> garantit que l'examen de sécurité et l'enregistrement d'approvisionnement pointent vers le même fournisseur réel.</p>
    <div class="callout callout-warning">
        <strong>Correction :</strong> Ouvrez le fournisseur et, dans la carte <strong>Informations fournisseur</strong>, définissez <strong>Intégration par l'approvisionnement</strong> sur <strong>Oui</strong> et entrez l'<strong>ID fournisseur (VID)</strong> de 4&ndash;8 chiffres de votre système d'approvisionnement. Enregistrez, puis cliquez à nouveau sur <strong>Soumettre pour examen</strong>. Si vous n'avez pas encore de VID, le fournisseur n'a pas complété l'intégration par l'approvisionnement &mdash; commencez par là.
    </div>

    <h3>Problèmes courants et comment les résoudre</h3>
    <table class="doc-table">
        <tr><th>Symptôme</th><th>Cause probable &amp; solution</th></tr>
        <tr><td>« Impossible de soumettre : Le fournisseur doit être intégré à VSU avant la soumission&hellip; »</td><td>Le champ <strong>Intégration par l'approvisionnement</strong> n'est pas défini sur <strong>Oui</strong>. Définissez-le sur Oui dans la carte Informations fournisseur et enregistrez.</td></tr>
        <tr><td>« Impossible de soumettre : Un ID fournisseur (VID) valide est requis (4-8 chiffres)&hellip; »</td><td>L'<strong>ID fournisseur</strong> est manquant ou ne comporte pas 4&ndash;8 chiffres. Entrez un VID valide de l'approvisionnement.</td></tr>
        <tr><td>« Seules les demandes en brouillon peuvent être soumises pour examen. »</td><td>Le fournisseur est déjà au-delà du stade Brouillon. Vous ne pouvez soumettre qu'une demande encore en statut <strong>Brouillon</strong>.</td></tr>
        <tr><td>Le bouton <strong>Soumettre pour examen</strong> n'est pas visible</td><td>Il n'apparaît que pour les fournisseurs en état <strong>Brouillon</strong> lorsque vous disposez de la permission de modification.</td></tr>
        <tr><td>Le lien <strong>Forcer l'examen IA</strong> n'apparaît pas</td><td>Définissez <strong>Les services utilisent l'IA</strong> sur <strong>Oui</strong> pour le fournisseur avant de forcer l'examen IA.</td></tr>
        <tr><td>« Trop de tentatives de connexion. Veuillez patienter quelques minutes, puis réessayer. »</td><td>Trop de mots de passe erronés pour ce nom d'utilisateur sont venus de votre adresse réseau. Attendez, au maximum la durée de verrouillage (30 minutes par défaut), puis réessayez avec le bon mot de passe.</td></tr><tr><td>« Account is locked. Please try again in ... minute(s). »</td><td>Les tentatives erronées ont atteint la limite définie sous <strong>Admin &rarr; Général</strong>. Attendez le temps indiqué, ou demandez à un administrateur de cliquer sur <span class="btn-label">Déverrouiller</span> à côté de votre nom sous <strong>Admin &rarr; Utilisateurs</strong>. Définir un nouveau mot de passe met aussi fin au verrouillage. Seul un super administrateur peut déverrouiller le compte d'un administrateur.</td></tr><tr><td>Je ne vois pas le module GRC dans la barre latérale</td><td>Vous devez appartenir au groupe <strong>Administrateur</strong>, <strong>Cyber GRC</strong> ou <strong>Auditeur</strong>. Contactez un administrateur. Les contributeurs GRC voient un menu GRC réduit : boîte de réception des tâches, questionnaire d'évaluation et registre des risques.</td></tr>
        <tr><td>Mon changement de langue n'a pas été conservé</td><td>Assurez-vous d'avoir cliqué sur <strong>Mettre à jour la langue</strong> (pas seulement changé le menu déroulant), et que la langue est activée par votre administrateur.</td></tr>
        <tr><td>Le « Test de connexion » Grip échoue</td><td>Vérifiez que l'URL de base se termine par <code>/public/saas</code> et que le jeton API est valide et à jour.</td></tr>
        <tr><td>Refuser une application Shadow SaaS ne l'a pas bloquée dans Zscaler</td><td>Le blocage Zscaler doit être activé et configuré, et la <strong>Catégorie d'URL</strong> nommée doit déjà exister dans Zscaler.</td></tr>
        <tr><td>Les Achats n'ont pas reçu l'e-mail récapitulatif</td><td>Sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Paramètres de messagerie</span>, ouvrez l'onglet <strong>Approvisionnement</strong> et vérifiez que le récapitulatif est activé avec des destinataires, que la tâche <strong>Résumé des mises à jour d'approvisionnement</strong> est activée sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Planificateur</span> et qu'un e-mail de test arrive bien.</td></tr>
        <tr><td>Le bouton Mettre à niveau indique « Could not fetch manifest »</td><td>Un problème de réseau empêche d'atteindre le registre d'images. Sous <strong>Admin &rarr; Version</strong>, la carte <strong>Serveur de mise à jour</strong> affiche le nom du registre, qui ne peut pas être modifié. Vérifiez que le serveur peut atteindre cette adresse et, si le registre exige une connexion, que les <strong>Registry credentials</strong> de cette page sont corrects.</td></tr>
        <tr><td>La section Juridique est absente de la barre latérale</td><td>Activez le module CCPA ou CLM sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Fonctionnalités</span> et vérifiez que vous appartenez au groupe <strong>Juridique</strong> (ou à un autre groupe qui peut l'utiliser).</td></tr>
        <tr><td>Je ne peux pas faire passer un contrat au statut Prêt pour signature</td><td>La version la plus récente contient encore des modifications suivies, des commentaires ou du texte masqué, une approbation manque, ou une revue finale est requise. La page du contrat en indique la raison.</td></tr>
        <tr><td>Je ne peux pas modifier un contrat ni y téléverser de fichier</td><td>Il est verrouillé pour signature, en attente de signature, ou dans un statut où seul le service juridique peut le modifier. Le service juridique peut accorder à un utilisateur des Achats un accès en modification sur le contrat. Ce n'est plus possible une fois le contrat exécuté, expiré ou résilié.</td></tr>
        <tr><td>Mention « Not linked to a vendor » sur un contrat</td><td>Le fournisseur a été saisi mais pas choisi dans la liste. Modifiez les détails du contrat, tapez le nom et choisissez le fournisseur.</td></tr>
        <tr><td>L'analyse IA n'est pas proposée sur un contrat</td><td>Activez <span class="field-label">Analyse IA des contrats</span> sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Fonctionnalités</span> et configurez une plateforme sous <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Intégration de l'IA</span>. Une limite mensuelle atteinte la bloque également.</td></tr>
        <tr><td>Acrobat Sign répond « invalid request » lors de la connexion</td><td>Saisissez l'adresse propre à votre compte dans <span class="field-label">Adresse de connexion du compte (facultatif)</span>. Voir <a href="#legal-clm-acrobat-sign">Connecteur Adobe Acrobat Sign</a>.</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>Toujours bloqué ?</strong> Notez le message exact affiché à l'écran et la page sur laquelle vous étiez, puis contactez votre administrateur de plateforme. Les administrateurs peuvent consulter <strong>Admin &rarr; Journal d'activité</strong> pour plus de détails.
    </div>
</div>


<!-- ================================================================
     GLOSSARY
     ================================================================ -->
<div class="doc-section" id="glossary">
    <h2>Glossaire</h2>
    <table class="doc-table">
        <tr><th>Terme</th><th>Définition</th></tr>
        <tr><td><strong>ACL</strong></td><td>Liste de contrôle d'accès (Access Control List) &mdash; définit les actions que les utilisateurs d'un groupe peuvent effectuer</td></tr>
        <tr><td><strong>Action Plan</strong></td><td>Un onglet par fournisseur pour planifier des actions de suivi (contacter, envoyer une évaluation, forcer une révision annuelle) avec des dates d'échéance, des responsables et des notes de statut ; déclenché quotidiennement par la tâche Calendrier de remédiation des fournisseurs</td></tr>
        <tr><td><strong>AI Review</strong></td><td>Un statut d'intégration de fournisseur pour les fournisseurs dont les services utilisent l'IA, suivi séparément lors de l'examen</td></tr>
        <tr><td><strong>Évaluation</strong></td><td>Une appréciation de la conformité à un instant donné à l'aide du questionnaire unifié</td></tr>
        <tr><td><strong>CCPA</strong></td><td>California Consumer Privacy Act : une loi qui accorde aux résidents de Californie des droits sur leurs informations personnelles et fixe des conditions pour les contrats avec les fournisseurs (voir <a href="#legal-ccpa">Fournisseurs CCPA</a>)</td></tr>
        <tr><td><strong>Certificat de réalisation</strong></td><td>La trace indiquant qui a signé un contrat, quand et comment, ajoutée à un contrat signé</td></tr>
        <tr><td><strong>CIS Controls</strong></td><td>Contrôles du Center for Internet Security &mdash; un ensemble hiérarchisé de bonnes pratiques de sécurité</td></tr>
        <tr><td><strong>CLM</strong></td><td>Contract Lifecycle Management (gestion du cycle de vie des contrats) : le module servant à rédiger, négocier, signer et renouveler les contrats (voir <a href="#legal-contracts">Contrats (CLM)</a>)</td></tr>
        <tr><td><strong>CMMC</strong></td><td>Cybersecurity Maturity Model Certification &mdash; requis pour les sous-traitants du Département de la Défense américain</td></tr>
        <tr><td><strong>COI</strong></td><td>Attestation d'assurance : la preuve de la couverture dont dispose un fournisseur (voir <a href="#legal-clm-insurance">Attestations d'assurance</a>)</td></tr>
        <tr><td><strong>Statut de conformité</strong></td><td>Indique si une exigence est Conforme, Partiel, Non conforme, Sans objet ou Non évalué</td></tr>
        <tr><td><strong>Control</strong></td><td>Une mesure de sécurité spécifique mise en œuvre pour satisfaire aux exigences de conformité</td></tr>
        <tr><td><strong>Crosswalk</strong></td><td>Un mappage entre deux référentiels montrant quelles exigences se recoupent</td></tr>
        <tr><td><strong>CSF</strong></td><td>NIST Cybersecurity Framework &mdash; un référentiel de gestion des risques de cybersécurité largement utilisé</td></tr>
        <tr><td><strong>Custom Field / Custom Data</strong></td><td>Un champ d'intégration propre à l'organisation sans colonne fournisseur standard ; capturé par fournisseur et affiché dans l'onglet Données personnalisées du fournisseur, avec une visibilité par rôle (voir <a href="#custom-onboarding">Champs d'intégration personnalisés</a>)</td></tr>
        <tr><td><strong>Domain</strong></td><td>Une catégorie de questions de sécurité (par ex., Gouvernance, Gestion des identités &amp; des accès)</td></tr>
        <tr><td><strong>Evidence</strong></td><td>Documents, captures d'écran ou fichiers prouvant une affirmation de conformité</td></tr>
        <tr><td><strong>FAIR</strong></td><td>Factor Analysis of Information Risk &mdash; une méthodologie d'analyse quantitative des risques</td></tr>
        <tr><td><strong>FairScore</strong></td><td>Le score de maturité global calculé à partir des réponses aux évaluations. À l'écran, il est intitulé <strong>Score de maturité CSF</strong></td></tr>
        <tr><td><strong>Finding</strong></td><td>Un problème découvert lors d'un audit (non-conformité, observation, opportunité ou point fort)</td></tr>
        <tr><td><strong>Framework</strong></td><td>Un standard de conformité tel que SOC 2, ISO 27001, PCI DSS, etc.</td></tr>
        <tr><td><strong>Écart (CCPA)</strong></td><td>Une réponse à un questionnaire fournisseur qui ne satisfait pas à l'exigence, répertoriée avec sa référence et sa gravité</td></tr>
        <tr><td><strong>GRC</strong></td><td>Gouvernance, risque et conformité</td></tr>
        <tr><td><strong>Grip</strong></td><td>Grip Security &mdash; un service qui découvre les applications SaaS en cours d'utilisation ; peut alimenter la liste Shadow SaaS (voir <a href="#shadow-saas-grip">Intégration Grip Shadow SaaS</a>)</td></tr>
        <tr><td><strong>Hero</strong></td><td>HERO Security &mdash; un service alternatif de découverte Shadow SaaS pouvant alimenter la liste Shadow SaaS (mutuellement exclusif avec Grip ; voir <a href="#shadow-saas-hero">Intégration Hero Shadow SaaS</a>)</td></tr>
        <tr><td><strong>HIPAA</strong></td><td>Health Insurance Portability and Accountability Act &mdash; loi américaine sur la protection des données de santé</td></tr>
        <tr><td><strong>ISO 27001</strong></td><td>Norme internationale pour les systèmes de management de la sécurité de l'information</td></tr>
        <tr><td><strong>Niveau de maturité</strong></td><td>Un score indiquant le degré de maturité d'une pratique de sécurité : de 1 (Initial) à 4 (Géré) par défaut, ou jusqu'à 5 avec un modèle de maturité personnalisé</td></tr>
        <tr><td><strong>Date limite de préavis</strong></td><td>Le dernier jour pour informer le cocontractant qu'un contrat ne sera pas renouvelé</td></tr>
        <tr><td><strong>NIST 800-171</strong></td><td>Directives NIST pour la protection des informations non classifiées contrôlées (CUI)</td></tr>
        <tr><td><strong>PCI DSS</strong></td><td>Norme de sécurité des données de l'industrie des cartes de paiement (Payment Card Industry Data Security Standard)</td></tr>
        <tr><td><strong>Playbook</strong></td><td>La position du service juridique sur chaque clause contractuelle : formulation privilégiée, position de repli et ligne rouge</td></tr>
        <tr><td><strong>PII</strong></td><td>Informations personnellement identifiables (noms, e-mails, adresses, etc.)</td></tr>
        <tr><td><strong>Onboarding des achats</strong></td><td>Confirmation (Oui/Non) qu'un fournisseur a été enregistré via votre processus d'achat ; obligatoire, avec un VID valide, avant qu'un fournisseur puisse être soumis à la revue. (Certains anciens modèles l'appellent « VSU Onboarded ».)</td></tr>
        <tr><td><strong>Redline</strong></td><td>Une copie d'un contrat qui montre chaque changement sous forme de modification suivie</td></tr>
        <tr><td><strong>Exigence</strong></td><td>Une clause ou un objectif de contrôle précis au sein d'un référentiel de conformité</td></tr>
        <tr><td><strong>Runbook</strong></td><td>Une liste de contrôle sur la page d'un contrat pour un sujet particulier, comme la CCPA</td></tr>
        <tr><td><strong>SaaS</strong></td><td>Software as a Service &mdash; applications cloud accessibles via le web</td></tr>
        <tr><td><strong>Shadow SaaS</strong></td><td>Applications SaaS utilisées dans l'organisation sans avoir jamais été formellement approuvées ou évaluées</td></tr>
        <tr><td><strong>Signataire autorisé</strong></td><td>Une personne qui signe des contrats pour l'entreprise à l'intérieur de l'application</td></tr>
        <tr><td><strong>SOC 2</strong></td><td>Service Organization Control Type 2 &mdash; critères de services de confiance pour les organisations de services</td></tr>
        <tr><td><strong>SPII</strong></td><td>PII sensibles (numéros de sécurité sociale, données financières, dossiers médicaux)</td></tr>
        <tr><td><strong>SRS</strong></td><td>Carte de score des risques de sécurité (Security Risk Scorecard) &mdash; la notation/note de sécurité externe de la plateforme pour un fournisseur</td></tr>
        <tr><td><strong>SSC (SecurityScorecard)</strong></td><td>Une note de sécurité tierce en lettre (A&ndash;F) affichée pour les applications et fournisseurs découverts par Grip lorsque Grip est connecté</td></tr>
        <tr><td><strong>Subprocessor</strong></td><td>Le fournisseur en aval d'un fournisseur ; le même sous-traitant partagé par plusieurs de vos fournisseurs indique une concentration de la chaîne d'approvisionnement (voir <a href="#tprm-fourth-party">Risque de quatrième partie</a>)</td></tr>
        <tr><td><strong>Niveau</strong></td><td>L'importance critique d'un fournisseur pour vous, définie lors de la revue cyber : Niveau 1 Critique (réévalué chaque mois), Niveau 2 Standard (réévalué tous les 90 jours) ou Niveau 3 Priorité faible (réévalué chaque année)</td></tr><tr><td><strong>TPRM</strong></td><td>Gestion des risques tiers (Third Party Risk Management)</td></tr>
        <tr><td><strong>Unified Question</strong></td><td>Une question de sécurité unique mappée aux exigences de plusieurs référentiels</td></tr>
        <tr><td><strong>VID</strong></td><td>ID fournisseur (Vendor ID) &mdash; un identifiant de 4&ndash;8 chiffres attribué à un fournisseur par votre système d'approvisionnement</td></tr>
        <tr><td><strong>VSU</strong></td><td>La fonction d'approvisionnement/configuration des fournisseurs ; « intégré à VSU » signifie que le fournisseur a complété l'intégration par l'approvisionnement</td></tr>
        <tr><td><strong>Zscaler</strong></td><td>Un service de sécurité web pouvant bloquer des domaines web ; intégré pour que les applications non autorisées puissent être bloquées lors d'un refus (voir <a href="#zscaler">Blocage Zscaler</a>)</td></tr>
    </table>
</div>


                </div><!-- /.doc-body -->

                <!-- Sticky right-side TOC (screen only) -->
                <nav class="doc-sidebar-toc" id="sidebarToc">
                    <h4>Démarrage</h4>
                    <a href="#overview">Présentation de la plateforme</a>
                    <a href="#navigation">Navigation dans la barre latérale</a>
                    <a href="#roles">Rôles utilisateurs &amp; Permissions</a>
                    <a href="#first-login">Votre première connexion</a>
                    <a href="#whats-new">Nouveautés de la version 3.1.0</a>
                    <a href="#language">Changer votre langue</a>
                    <a href="#dashboard-modules">Votre profil &amp; tableau de bord</a>
                    <a href="#question-types">Types de questions Téléphone &amp; TVA</a>

                    <h4>GRC — Démarrage rapide</h4>
                    <a href="#grc-overview">Qu'est-ce que le GRC ?</a>
                    <a href="#grc-getting-started">Démarrage</a>
                    <a href="#grc-step1">Étape 1 : Créer une évaluation</a>
                    <a href="#grc-step2">Étape 2 : Répondre aux questions</a>
                    <a href="#grc-step3">Étape 3 : Importer des preuves</a>
                    <a href="#grc-step4">Étape 4 : Voir les scores</a>
                    <a href="#grc-step5">Étape 5 : Générer un rapport</a>

                    <h4>GRC — Fonctionnalités</h4>
                    <a href="#grc-fairscore">Score de maturité CSF</a>
                    <a href="#grc-gaps">Analyse des écarts</a>
                    <a href="#grc-frameworks">Référentiels</a>
                    <a href="#grc-controls">Contrôles internes</a>
                    <a href="#grc-crosswalk">Correspondance des référentiels</a>
                    <a href="#grc-evidence">Bibliothèque de preuves</a>
                    <a href="#grc-policies">Gestion des politiques</a>
                    <a href="#grc-audits">Audits &amp; Constatations</a>
                    <a href="#grc-risks">Registre des risques</a>
                    <a href="#grc-monitors">Moniteurs continus</a>
                    <a href="#grc-tasks">Boîte de réception des tâches</a>
                    <a href="#grc-dashboard">Tableau de bord GRC</a>

                    <h4>Module TPRM</h4>
                    <a href="#tprm-overview">Qu'est-ce que le TPRM ?</a>
                    <a href="#tprm-add-vendor">Ajouter un fournisseur</a>
                    <a href="#tprm-lifecycle">Cycle de vie du fournisseur</a>
                    <a href="#assessment-respondent">Répondant à l'évaluation</a>
                    <a href="#assessment-stakeholder-copy">Envoyer l'évaluation aux parties prenantes</a>
                    <a href="#tprm-assessments">Évaluations des fournisseurs</a>
                    <a href="#assessment-forms">Formulaires d'évaluation &amp; Remplissage IA</a>
                    <a href="#tprm-action-plan">Plan d'action fournisseur</a>
                    <a href="#alternate-stakeholders">Parties prenantes alternatives</a>
                    <a href="#tprm-srs">Notation SRS</a>
                    <a href="#tprm-fair">Analyse FAIR</a>
                    <a href="#tprm-fourth-party">Risque de quatrième partie</a>
                    <a href="#tprm-shadow-saas">Shadow SaaS</a>
                    <a href="#shadow-saas-requests">Demandes Shadow SaaS</a>
                    <a href="#shadow-saas-privacy-alerts">Alertes de confidentialité Shadow SaaS</a>

                    <h4>Intégration &amp; Approvisionnement</h4>
                    <a href="#onboarding-workflow">Intégration des fournisseurs</a>
                    <a href="#custom-onboarding">Champs d'intégration personnalisés</a>
                    <a href="#ai-review">Examen IA</a>
                    <a href="#procurement-cyber-status">Statut cyber de l'approvisionnement</a>
                    <a href="#shadow-saas-grip">Intégration Grip Shadow SaaS</a>
                    <a href="#posture-management-role">Rôle Gestion de la posture (Grip)</a>
                    <a href="#shadow-saas-hero">Intégration Hero Shadow SaaS</a>
                    <a href="#zscaler">Blocage Zscaler</a>
                    <a href="#breach-alerts">Alertes de violation / cyber</a>

                    <h4>Juridique : CCPA &amp; contrats</h4>
                    <a href="#legal-overview">La section Juridique</a>
                    <a href="#legal-ccpa">Fournisseurs CCPA</a>
                    <a href="#legal-contracts">Contrats (CLM)</a>
                    <a href="#legal-clm-create">Créer &amp; retrouver des contrats</a>
                    <a href="#legal-clm-ai">Playbook, IA &amp; runbooks</a>
                    <a href="#legal-clm-word">Word pour le web</a>
                    <a href="#legal-contract-portal">Lien sécurisé</a>
                    <a href="#legal-nda">NDA en libre-service</a>
                    <a href="#employee-ndas">Accords de confidentialité des employés</a>
                    <a href="#legal-clm-final-review">Revue finale</a>
                    <a href="#legal-clm-approval-rules">Règles d'approbation</a>
                    <a href="#legal-contract-signature">Signature électronique</a>
                    <a href="#legal-clm-signing-authorities">Signataires autorisés</a>
                    <a href="#legal-clm-docusign">Connecteur DocuSign</a>
                    <a href="#legal-clm-acrobat-sign">Connecteur Acrobat Sign</a>
                    <a href="#legal-clm-execution-evidence">Preuves de signature</a>
                    <a href="#legal-clm-renewals">Renouvellements &amp; préavis</a>
                    <a href="#legal-clm-insurance">Attestations d'assurance</a>
                    <a href="#legal-clm-terms">Conditions en vigueur</a>
                    <a href="#legal-clm-obligations">Obligations après la signature</a>
                    <a href="#legal-clm-credits">Crédits de service en cas d'indisponibilité</a>
                    <a href="#legal-clm-library">Modèles et clauses approuvées</a>
                    <a href="#legal-clm-term-search">Rechercher des contrats par condition</a>
                    <a href="#legal-clm-access">Politique d'accès aux contrats</a>
                    <a href="#legal-clm-account-changes">Tâches lors d'un changement de compte</a>
                    <a href="#legal-clm-import">Importation de contrats</a>
                    <a href="#legal-clm-delete">Suppression d'un contrat</a>
                    <a href="#legal-clm-settings">Paramètres CLM</a>

                    <h4>Portail d'administration</h4>
                    <a href="#admin-pages">Se repérer</a>
                    <a href="#admin-general">Paramètres généraux</a>
                    <a href="#admin-branding">Image de marque &amp; Thème</a>
                    <a href="#admin-super-admin">Niveau super-administrateur</a>
                    <a href="#admin-users">Gestion des utilisateurs</a>
                    <a href="#admin-acl-groups">Groupes ACL</a>
                    <a href="#admin-templates">Modèles d'évaluation</a>
                    <a href="#admin-risk-scoring">Notation des risques &amp; Maturité</a>
                    <a href="#workflow-rules">Règles de workflow</a>
                    <a href="#admin-ai-costs">Utilisation et coûts IA</a>
                    <a href="#admin-email">Configuration des e-mails</a>
                    <a href="#admin-saml">SAML / SSO</a>
                    <a href="#admin-ai">Intégration IA</a>
                    <a href="#admin-backup">Sauvegardes de grandes bases de données</a>
                    <a href="#admin-updates">Mise à jour de la plateforme</a>

                    <h4>Aide &amp; Référence</h4>
                    <a href="#faq">FAQ</a>
                    <a href="#troubleshooting">Dépannage</a>
                    <a href="#glossary">Glossaire</a>
                </nav>

