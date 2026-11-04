<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_TrackingLinks
 */
declare(strict_types=1);

namespace Maxcode\TrackingLinks\Model;

/**
 * Lien de suivi d'un colis sur le site du transporteur.
 */
class TrackingLink
{
    /**
     * @param string $url   Adresse de suivi (http ou https).
     * @param string $label Nom du transporteur affiché sur le bouton (peut être vide).
     * @param string $hint  Message pour le client, déjà traduit (peut être vide).
     */
    public function __construct(
        public readonly string $url,
        public readonly string $label = '',
        public readonly string $hint = ''
    ) {
    }
}
