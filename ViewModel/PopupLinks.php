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
use Magento\Framework\View\Element\BlockInterface;
use Maxcode\TrackingLinks\Model\LinkResolver;
use Maxcode\TrackingLinks\Model\TrackingLink;

/**
 * Liens vers le site du transporteur à afficher sur la page de suivi de Magento (shipping/tracking/popup).
 */
class PopupLinks implements ArgumentInterface
{
    /**
     * @param LinkResolver $linkResolver Résolution des règles.
     */
    public function __construct(private readonly LinkResolver $linkResolver)
    {
    }

    /**
     * Un lien par numéro de suivi reconnu.
     *
     * @param BlockInterface|null $popup Bloc de la page de suivi (celui qui connaît les numéros).
     *
     * @return TrackingLink[]
     */
    public function getLinks(?BlockInterface $popup): array
    {
        if ($popup === null || !method_exists($popup, 'getTrackingInfo')) {
            return [];
        }

        $links = [];
        foreach ((array) $popup->getTrackingInfo() as $tracks) {
            foreach ((array) $tracks as $track) {
                [$carrier, $number] = is_object($track)
                    ? [(string) $track->getCarrierTitle(), (string) $track->getTracking()]
                    : [(string) ($track['title'] ?? ''), (string) ($track['number'] ?? '')];

                $link = $this->linkResolver->resolve($carrier, $number);
                if ($link) {
                    $links[] = $link;
                }
            }
        }

        return $links;
    }
}
