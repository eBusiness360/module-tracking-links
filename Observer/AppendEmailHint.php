<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_TrackingLinks
 */
declare(strict_types=1);

namespace Maxcode\TrackingLinks\Observer;

use Magento\Framework\Escaper;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Block\Order\Email\Shipment\Items;
use Maxcode\TrackingLinks\Model\TrackLinkProvider;

/**
 * Ajoute le message du transporteur (« code postal à saisir ») au bloc de suivi de l'e-mail d'expédition.
 *
 * Aucun style : le message est une ligne du tableau et prend la couleur que le thème donne au bloc.
 * Un gabarit de thème qui affiche déjà le message n'est pas modifié.
 */
class AppendEmailHint implements ObserverInterface
{
    private const BLOCK_NAME = 'sales.order.email.shipment.track';

    /**
     * @param TrackLinkProvider $linkProvider Résolution du lien de suivi.
     * @param Escaper           $escaper      Échappement du message.
     */
    public function __construct(
        private readonly TrackLinkProvider $linkProvider,
        private readonly Escaper $escaper
    ) {
    }

    /**
     * Complète le HTML rendu du bloc de suivi.
     *
     * @param Observer $observer Événement « view_block_abstract_to_html_after ».
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $block = $observer->getData('block');
        if (!$block instanceof Items || $block->getNameInLayout() !== self::BLOCK_NAME) {
            return;
        }

        $transport = $observer->getData('transport');
        $html = (string) $transport->getData('html');
        $shipment = trim($html) === '' ? null : $block->getShipment();
        if (!$shipment) {
            return;
        }

        $hints = [];
        foreach ($shipment->getTracksCollection() as $track) {
            $link = $this->linkProvider->forTrack($track);
            if ($link === null || $link->hint === '') {
                continue;
            }

            $hint = (string) $this->escaper->escapeHtml($link->hint);
            if (!str_contains($html, $hint)) {
                $hints[$hint] = $hint;
            }
        }

        if ($hints) {
            $transport->setData('html', $this->insert($html, array_values($hints)));
        }
    }

    /**
     * Place les messages à la fin du tableau de suivi, ou après le bloc si le gabarit n'a pas de tableau.
     *
     * @param string   $html  HTML du bloc.
     * @param string[] $hints Messages déjà échappés.
     *
     * @return string
     */
    private function insert(string $html, array $hints): string
    {
        $position = strripos($html, '</tbody>');
        if ($position === false) {
            return $html . '<p>' . implode('</p><p>', $hints) . '</p>';
        }

        $rows = '<tr><td colspan="2">' . implode('</td></tr><tr><td colspan="2">', $hints) . '</td></tr>';

        return substr_replace($html, $rows, $position, 0);
    }
}
