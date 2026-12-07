# Changelog — Maxcode_TrackingLinks

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versionnage [SemVer](https://semver.org/lang/fr/).

## [1.1.4] - 2026-12-07

### Ajouté
- E-mail d'expédition : le message du transporteur (« code postal à saisir ») s'affiche aussi sans gabarit de thème adapté. C'est une ligne du tableau de suivi, sans style propre : elle prend la couleur du bloc. Un thème qui affiche déjà le message n'est pas modifié.

### Corrigé
- Reconnaissance du transporteur : les accents sont ignorés, dans le titre de l'expédition comme dans le nom de la règle. Un titre « Transport Géodis » ne donnait aucun lien avec la règle « geodis ».

## [1.1.3] - 2026-12-02 — Maxcode Core installé avec le module

### Modifié
- `maxcode/module-core` (^1.0.11) est requis par composer et `Maxcode_Core` figure dans la `sequence` du module : Maxcode Core est toujours installé avec lui.

## [1.1.2] - 2026-11-04

### Modifié
- Documentation : capture du tableau des transporteurs dans la configuration (README en anglais et en français).

## [1.1.1] - 2026-11-04

### Corrigé
- Compte client > Livraisons de la commande : « Suivre cette livraison » et les numéros de suivi non personnalisés ne faisaient rien avec un thème sans RequireJS (Breeze n'a pas le composant « popupWindow » de Magento). Ce sont maintenant de vrais liens qui ouvrent la page de suivi dans un nouvel onglet.

## [1.1.0] - 2026-11-03

### Ajouté
- Compte client > Livraisons de la commande (et consultation d'une commande par un invité) : le numéro de suivi d'un transporteur saisi à la main devient un lien vers le site du transporteur quand une règle s'applique, avec le message « code postal à saisir ». Magento l'affichait en texte simple.

## [1.0.0] - 2026-11-03 — Première version

### Ajouté
- Le lien « numéro de suivi » de l'e-mail d'expédition mène à la page de suivi du transporteur quand une règle de la configuration s'applique (au lieu de la page de suivi de Magento, qui n'affiche que le nom du transporteur et le numéro pour un transporteur saisi à la main).
- Bouton « Suivre mon colis chez … » sur la page de suivi de la boutique (compte client, anciens e-mails).
- Tableau des transporteurs dans Boutiques > Configuration > Ventes > Paramètres d'expédition > Tracking links : nom reconnu, adresse de suivi (`{number}`, `{postcode}`), format du numéro, message au client. Réglages par défaut, site ou vue boutique.
- Message « code postal à saisir » avec le code postal de livraison (transporteur qui le demande, comme GEODIS), exposé au gabarit de l'e-mail par l'argument de bloc `maxcode_tracking_links`.
- Transporteurs préréglés : GEODIS, GLS, Chronopost.
- Contrôle à l'enregistrement : adresse en http(s) contenant `{number}`, expression régulière valide.
