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
 * Données du lien de suivi pour le gabarit de l'e-mail d'expédition (message « code postal à saisir »)
 * et pour la page de suivi du site.
 */
class TrackingLinks implements ArgumentInterface
{
    /**
     * @param TrackLinkProvider $linkProvider Résolution du lien de suivi.
     */
    public function __construct(private readonly TrackLinkProvider $linkProvider)
    {
    }

    /**
     * Lien de suivi d'un numéro d'expédition, ou null.
     *
     * @param Track $track Numéro de suivi.
     *
     * @return TrackingLink|null
     */
    public function resolve(Track $track): ?TrackingLink
    {
        return $this->linkProvider->forTrack($track);
    }
}
