<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_TrackingLinks
 */
declare(strict_types=1);

namespace Maxcode\TrackingLinks\ViewModel;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Sales\Model\Order\Shipment\Track;
use Maxcode\TrackingLinks\Model\TrackingLink;
use Maxcode\TrackingLinks\Model\TrackLinkProvider;

/**
 * Lien de suivi d'un numéro dans la liste des livraisons du compte client (et de la consultation d'une commande invité).
 */
class AccountLinks implements ArgumentInterface
{
    /**
     * @param TrackLinkProvider $trackLinkProvider Lien de suivi d'un numéro d'expédition.
     */
    public function __construct(private readonly TrackLinkProvider $trackLinkProvider)
    {
    }

    /**
     * Lien vers le site du transporteur, ou null si aucune règle ne s'applique au numéro.
     *
     * @param Track $track Numéro de suivi d'une expédition.
     *
     * @return TrackingLink|null
     */
    public function getLink(Track $track): ?TrackingLink
    {
        return $this->trackLinkProvider->forTrack($track);
    }
}
