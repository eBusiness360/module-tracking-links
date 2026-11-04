<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_TrackingLinks
 */
declare(strict_types=1);

namespace Maxcode\TrackingLinks\Plugin;

use Magento\Sales\Block\DataProviders\Email\Shipment\TrackingUrl;
use Magento\Sales\Model\Order\Shipment\Track;
use Maxcode\TrackingLinks\Model\TrackLinkProvider;

/**
 * Le numéro de suivi de l'e-mail d'expédition mène au site du transporteur quand une règle s'applique,
 * sinon à la page de suivi de Magento.
 */
class EmailTrackingUrl
{
    /**
     * @param TrackLinkProvider $linkProvider Résolution du lien de suivi.
     */
    public function __construct(private readonly TrackLinkProvider $linkProvider)
    {
    }

    /**
     * Adresse du lien « numéro de suivi ».
     *
     * @param TrackingUrl $subject Fournisseur d'adresse de l'e-mail.
     * @param string      $result  Adresse de la page de suivi de Magento.
     * @param Track       $track   Numéro de suivi.
     *
     * @return string
     */
    public function afterGetUrl(TrackingUrl $subject, string $result, Track $track): string
    {
        $link = $this->linkProvider->forTrack($track);

        return $link ? $link->url : $result;
    }
}
