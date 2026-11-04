<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_TrackingLinks
 */
declare(strict_types=1);

namespace Maxcode\TrackingLinks\Model;

use Magento\Sales\Model\Order\Shipment\Track;

/**
 * Lien de suivi d'un numéro enregistré sur une expédition (e-mail d'expédition).
 */
class TrackLinkProvider
{
    /**
     * @param LinkResolver $linkResolver Résolution des règles.
     */
    public function __construct(private readonly LinkResolver $linkResolver)
    {
    }

    /**
     * Lien de suivi du numéro, avec le code postal de livraison de l'expédition.
     *
     * @param Track $track Numéro de suivi d'une expédition.
     *
     * @return TrackingLink|null
     */
    public function forTrack(Track $track): ?TrackingLink
    {
        $postcode = null;
        $storeId = null;

        try {
            $shipment = $track->getShipment();
            $storeId = $shipment->getStoreId() === null ? null : (int) $shipment->getStoreId();
            $address = $shipment->getShippingAddress();
            $postcode = $address ? (string) $address->getPostcode() : null;
        } catch (\Throwable) {
            // Sans expédition lisible : lien sans code postal, avec la vue courante.
        }

        return $this->linkResolver->resolve(
            trim((string) $track->getTitle() . ' ' . (string) $track->getCarrierCode()),
            (string) $track->getTrackNumber(),
            $postcode,
            $storeId
        );
    }
}
