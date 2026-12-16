# Site WordPress de Claude Lévy-Desruet

Thème WordPress sur mesure (thème « bloc ») pour le cabinet de conseil conjugal et familial d'Enghien-les-Bains, avec un WordPress local pour le tester.

## Lancer le site en local

Il faut seulement Node.js : WordPress Playground fait tourner WordPress sans PHP ni base de données à installer.

```bash
npm install
npm start
```

Le site s'ouvre sur http://localhost:9401 (connecté en administrateur). Chaque démarrage repart d'un WordPress neuf : les modifications faites dans l'administration ne sont pas conservées, celles des fichiers du thème oui.

## Ce que fait le thème

À l'activation, le thème crée automatiquement (sans toucher aux pages existantes) :

- les pages Accueil, Pourquoi consulter, Les séances, Qui suis-je, Prendre RDV et Mentions légales, remplies avec leur contenu ;
- la page d'accueil statique ;
- le menu principal.

Tout le contenu reste modifiable dans l'éditeur de blocs. Les sections sont aussi disponibles comme compositions (catégorie « Conseil conjugal ») pour les réinsérer.

| Fichier | Rôle |
| --- | --- |
| `theme.json` | Couleurs, polices, tailles, boutons |
| `assets/css/theme.css` | Mise en page des sections |
| `assets/js/theme.js` | Flèches du carrousel de témoignages |
| `templates/`, `parts/` | Gabarits (accueil, pages, articles, 404) et en-tête / pied |
| `patterns/` | Contenu de chaque page et sections réutilisables |
| `inc/setup.php` | Création des pages et du menu à l'activation |
| `inc/contact-form.php` | Formulaire `[cc_formulaire_contact]` envoyé par e-mail |

## Mettre en ligne

1. `npm run zip` crée `conseil-conjugal.zip`.
2. Dans l'administration du WordPress hébergé : Apparence → Thèmes → Ajouter → Téléverser, puis Activer.
3. Réglages → Permaliens : choisir « Titre de la publication ».
4. Réglages → Général : titre « Claude Lévy-Desruet », slogan « Conseil conjugal et familial · Enghien-les-Bains », e-mail d'administration = adresse qui doit recevoir les demandes de rendez-vous.
5. Installer une extension SMTP (par exemple WP Mail SMTP) pour que les e-mails du formulaire arrivent bien.

## Référencement (SEO)

Géré par `conseil-conjugal/inc/seo.php`. Tout se désactive seul si une extension SEO (Yoast, Rank Math…) est installée.

- **Titres et descriptions Google** : un par page, avec « Enghien-les-Bains », dans `cc_seo_pages()`.
- **Partage sur les réseaux** (Open Graph, X/Twitter) : image `assets/images/partage.jpg` (1200 × 630).
- **Données structurées** (schema.org) : cabinet (`ProfessionalService`, adresse, coordonnées GPS, communes desservies, tarif), conseillère (`Person`, ANCCEF), site, page et fil d’Ariane. Coordonnées et communes dans `cc_cabinet()`.
- **Plan du site** `/wp-sitemap.xml` : uniquement les pages utiles ; mentions légales en `noindex`.
- **Langue** : `lang="fr-FR"`, même si l’administration est en anglais.
- Pas de balise `meta keywords` : Google l’ignore et Bing la considère comme de la suroptimisation.

Après la mise en ligne :
1. Déclarer le site dans Google Search Console et Bing Webmaster Tools, et y envoyer `/wp-sitemap.xml`.
2. Tester une page sur https://search.google.com/test/rich-results.
3. Ajouter l’adresse de la fiche Google Business Profile (et Doctolib, ANCCEF…) dans `'profils'` de `cc_cabinet()`.

## Réservation en ligne des consultations en visio

Page Prendre RDV, ancre `#reservation` (`inc/reservation.php`, script dans `assets/js/theme.js`).

- **Réglages** : menu *Rendez-vous › Réglages* dans l’administration : plages horaires par jour, durée des séances, pause, délai minimum (24 h), réservation jusqu’à 60 jours, congés, lien de visio, e-mail de réception.
  Les plages par défaut (lundi et mercredi 18 h-20 h, samedi 10 h-12 h) sont des exemples à remplacer par les vraies disponibilités.
- **Rendez-vous réservés** : menu *Rendez-vous*. Mettre un rendez-vous à la corbeille libère le créneau (prévenir la personne).
- **E-mails** : confirmation à la personne (avec le lien de visio et un fichier agenda .ics) et notification à la praticienne. Installer une extension SMTP (WP Mail SMTP) chez l’hébergeur pour fiabiliser l’envoi.
- **Lien de visio** : la salle permanente indiquée dans les réglages (Google Meet, Zoom…), sinon une salle Jitsi Meet créée pour chaque rendez-vous.
- **RGPD** : rendez-vous effacés automatiquement 3 mois après la séance ; à mentionner dans les mentions légales.
- Le paiement en ligne n’est pas géré : la phrase « modalités de règlement » de l’e-mail est modifiable dans les réglages.

## Performance et accessibilité

Audit de décembre 2026 (Lighthouse mobile, axe-core en 1280 et 375 px) : performance 96 à 98 sur mobile, accessibilité 100, bonnes pratiques 100, aucune erreur axe (WCAG 2.2 AA).

- Polices hébergées dans le thème (`assets/fonts`, licence SIL OFL) et préchargées : aucun appel à Google.
- Marcheurs animés dans un calque séparé (`assets/images/marcheurs.svg`) : l’animation ne bloque plus le téléphone.
- Script emoji de WordPress désactivé.
- Contrastes au niveau AA (taupe `#80645f`, pied de page `#806863`).

## Reste à faire

- Remplacer la photo provisoire (page d'accueil) par la photo de Claude Lévy-Desruet.
- Ajouter l'extrait audio IDFM 98 (bloc Audio dans la page Qui suis-je).
- Compléter les mentions légales (SIRET, hébergeur, crédits).
- Chez l’hébergeur : activer la compression gzip/brotli et un cache de pages, PHP 8.2 ou plus.
- Remplacer l’icône provisoire (`assets/images/icone-*.png`) par une icône définitive dans Réglages > Général, si souhaité.
- Ajouter les deux avis Google encore incomplets (D.-M. S., J. D.) dans `patterns/temoignages.php`.

## Démo à partager

https://diemsy.github.io/conseil-conjugal/

Copie statique du site (GitHub Pages, branche `gh-pages`) : s'ouvre partout, y compris sur téléphone depuis une messagerie. Le formulaire n'envoie rien et les pages ne sont pas indexées par Google. Pour la mettre à jour, lancer le site en local puis :

```
python3 outils/export-statique.py
```

et publier le dossier `_site` sur la branche `gh-pages`.

## Démo WordPress avec administration (Playground)

À ouvrir sur ordinateur, dans Chrome ou Firefox (pas depuis une messagerie ni en navigation privée).

https://playground.wordpress.net/?storage=temp&blueprint-url=https://raw.githubusercontent.com/Diemsy/conseil-conjugal/main/blueprint-demo.json

Chaque ouverture crée un site neuf dans le navigateur (rien n'est conservé). Administration : `/wp-admin`, identifiants `admin` / `password`.
