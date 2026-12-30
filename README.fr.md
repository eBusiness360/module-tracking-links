<div align="center">

[English](README.md) · **Français**

# Maxcode Tracking Links pour Magento 2

**Envoyez vos clients sur la page de suivi du transporteur, même quand le numéro a été saisi à la main. Gratuit, sans surcharge du cœur, quelques lignes de configuration.**

![Licence : CLUF gratuit](https://img.shields.io/badge/licence-CLUF%20gratuit-1E4FA3)
![Magento 2.4](https://img.shields.io/badge/Magento-2.4.x-F26322)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4)
![Packagist](https://img.shields.io/packagist/v/maxcode/module-tracking-links?color=0F1E4D)

![La page de suivi avec un bouton « Suivre mon colis » vers le transporteur](docs/images/tracking-page.png)

</div>

## Le problème

Quand une expédition est créée avec un transporteur que Magento ne connaît pas (transporteur
« personnalisé » : le nom du transporteur et le numéro de suivi sont saisis à la main), Magento n'a
rien vers quoi renvoyer. L'e-mail d'expédition mène à une page qui ne fait que répéter le nom du
transporteur et le numéro, et dans le compte client le numéro est affiché en **texte simple**.

## Ce que fait le module

- **E-mail d'expédition :** le lien « numéro de suivi » mène directement à la page de suivi du transporteur.
- **Page de suivi** (`shipping/tracking/popup`, aussi atteinte depuis les anciens e-mails) : un bouton
  *Suivre mon colis chez …* au-dessus du détail.
- **Compte client et commande d'un invité > Livraisons :** le numéro de suivi devient un lien, avec une
  indication facultative du type *saisissez le code postal de livraison*.
- **Un tableau de transporteurs** dans la configuration : le nom à repérer, l'adresse avec `{number}`
  (et `{postcode}`), un format de numéro facultatif, un message facultatif. Au niveau défaut, site ou vue
  boutique. Réglages préremplis pour GEODIS, GLS et Chronopost.
- **Repli sûr :** aucune ligne ne correspond, ou le numéro n'a pas le bon format, et le client garde la
  page de suivi de Magento. Rien ne casse.
- **Contrôlé à l'enregistrement :** l'adresse doit être en http(s) et contenir `{number}` ; l'expression
  régulière doit être valide.
- **Aucune surcharge du cœur, aucun JavaScript, aucun CSS propre** en vitrine (voir *Pour les développeurs*).
- **Traduit** en anglais et en français. **Tests unitaires** inclus.

## Installation

```bash
bin/magento maintenance:enable
composer require "maxcode/module-tracking-links:*"
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy fr_FR en_US
bin/magento cache:flush
bin/magento maintenance:disable
```

- **Mise à jour** : les mêmes commandes, avec `composer update "maxcode/*"` à la place de la ligne `composer require`.
- Remplacez `fr_FR en_US` par les langues de votre boutique et de son administration.
- Mode développeur : sautez `setup:di:compile` et `setup:static-content:deploy`.

Le déploiement des fichiers statiques ne sert qu'à la petite feuille de style du tableau d'administration.

Prérequis : Magento Open Source ou Adobe Commerce 2.4.x, PHP 8.2 ou plus récent.
Testé sur Magento Open Source 2.4.8-p5 avec PHP 8.4.

## Configuration

Allez dans **Boutiques > Configuration > Ventes > Paramètres d'expédition > Tracking links.** Une ligne par transporteur :

| Colonne | Rôle |
|---|---|
| Nom | texte recherché dans le titre du transporteur de l'expédition (casse et accents ignorés) |
| Nom du bouton | libellé montré au client (« Suivre mon colis chez GLS ») |
| URL | adresse de suivi ; `{number}` est remplacé par le numéro de suivi, `{postcode}` par le code postal de livraison |
| Format du numéro | expression régulière facultative ; un numéro qui ne correspond pas retombe sur la page de suivi de Magento |
| Message | indication facultative, par exemple *Saisissez le code postal de livraison sur la page du transporteur* |

La première ligne dont le nom est contenu dans le titre du transporteur (et dont le format de numéro
correspond, s'il est donné) est utilisée.

![Le tableau des transporteurs dans la configuration](docs/images/config-table.png)

> **À savoir.** Les transporteurs qui demandent le code postal (GEODIS, par exemple) ne le prennent pas
> dans l'adresse : le client le saisit sur la page du transporteur. Utilisez le message pour le dire.
> Les adresses des pages de suivi appartiennent aux transporteurs : vérifiez-les de temps en temps.

## Pour les développeurs

| Élément | Rôle |
|---|---|
| `Model/LinkResolver` | choisit la ligne pour un titre de transporteur et un numéro, construit l'adresse |
| `Model/TrackLinkProvider` | donne le lien d'un suivi Magento (titre, transporteur, code postal de livraison, vue boutique) |
| `Plugin/EmailTrackingUrl` | `afterGetUrl` sur `Magento\Sales\Block\DataProviders\Email\Shipment\TrackingUrl` (lien de l'e-mail d'expédition) |
| `Observer/AppendEmailHint` | ajoute l'indication au bloc de suivi de l'e-mail d'expédition |
| `view/frontend/layout/shipping_tracking_popup.xml` | le bouton, devant le détail du suivi |
| `view/frontend/templates/shipping/items.phtml` | la liste des livraisons du compte, rattachée au bloc `shipment_items` par `sales_order_shipment` et `sales_guest_shipment` |

**Aucun CSS propre en vitrine.** Le module emploie les classes natives de Magento (`action track`,
`action primary`, `order-tracking`, `actions-toolbar`, `table-wrapper`…) et ajoute des points d'accroche
facultatifs : `.maxcode-tracking-link` (le lien du numéro), `.maxcode-tracking-links__hint` (l'indication)
et `.maxcode-tracking-links__button` (le bouton de la page de suivi). Ce que votre thème fait pour les
classes natives s'applique ; ne stylez les points d'accroche que pour vous en distinguer. Seul le tableau
d'administration a une feuille de style.

**Gabarit copié.** `items.phtml` est une copie de `Magento_Shipping::items.phtml`. Si votre thème ou un autre
module surcharge le même gabarit de bloc, le sien l'emporte et le lien n'apparaît pas dans le compte :
reportez dans le vôtre les quelques lignes qui diffèrent (la branche `isCustom()` et les liens). Après une
mise à jour de Magento, comparez la copie avec le nouveau gabarit du cœur.

**Thèmes sans RequireJS (Breeze).** Magento ouvre « Suivre cette livraison », « Suivre toutes les expéditions » et
« Suivre votre commande » dans une fenêtre avec son composant `popupWindow`. Breeze ne le fournit pas : ces
liens (`href="#"`) ne font rien. Le gabarit de ce module emploie de vrais liens (`target="_blank"`) pour ceux
dont il s'occupe ; les deux autres viennent de `Magento_Shipping::tracking/link.phtml`, qu'un thème Breeze
doit surcharger de la même façon.

**E-mail.** Le lien du numéro de suivi de l'e-mail d'expédition est réécrit sans toucher au gabarit, et
l'indication (par exemple le code postal à saisir) est ajoutée en ligne du tableau de suivi, sans style
propre. Pour la présenter autrement, lisez l'argument de bloc `maxcode_tracking_links` dans votre
`Magento_Sales::email/shipment/track.phtml` : si le gabarit affiche l'indication telle quelle (avec
`escapeHtml`), le module ne l'ajoute pas une seconde fois.

Pour ne plus utiliser le module : `bin/magento module:disable Maxcode_TrackingLinks`, et les pages et liens de
Magento reviennent. Rien n'est écrit en base en dehors de la configuration.

## Journal des modifications

Voir [CHANGELOG.md](CHANGELOG.md).

## Licence et support

Gratuit pour un nombre illimité d'installations Magento que vous possédez ou exploitez. Vous recevez le
code source complet et pouvez l'adapter à vos besoins ; la redistribution n'est pas autorisée. Voir
[LICENSE](LICENSE) (CLUF des modules gratuits).

Fourni en l'état, **sans engagement de support ni de mise à jour**. Pour vos questions et les prestations
payantes : [ebusiness360.fr](https://www.ebusiness360.fr/contact/).
