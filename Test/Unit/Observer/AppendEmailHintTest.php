<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_TrackingLinks
 */
declare(strict_types=1);

namespace Maxcode\TrackingLinks\Test\Unit\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Escaper;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Block\Order\Email\Shipment\Items;
use Magento\Sales\Model\Order\Shipment;
use Magento\Sales\Model\Order\Shipment\Track;
use Maxcode\TrackingLinks\Model\TrackingLink;
use Maxcode\TrackingLinks\Model\TrackLinkProvider;
use Maxcode\TrackingLinks\Observer\AppendEmailHint;
use PHPUnit\Framework\TestCase;

class AppendEmailHintTest extends TestCase
{
    private const NATIVE = '<table class="shipment-track"><tbody><tr><td>X</td></tr></tbody></table>';

    public function testHintIsAddedAsARowOfTheBlockWithoutAnyStyle(): void
    {
        $html = $this->render(self::NATIVE, ['Postcode <44000>', 'Postcode <44000>']);

        $this->assertSame(
            '<table class="shipment-track"><tbody><tr><td>X</td></tr>'
            . '<tr><td colspan="2">Postcode &lt;44000&gt;</td></tr></tbody></table>',
            $html
        );
    }

    public function testThemeThatAlreadyShowsTheHintIsLeftAlone(): void
    {
        $themed = '<table><tbody><tr><td style="color:#fff">Postcode 44000</td></tr></tbody></table>';

        $this->assertSame($themed, $this->render($themed, ['Postcode 44000']));
    }

    public function testNoHintLeavesTheBlockUnchanged(): void
    {
        $this->assertSame(self::NATIVE, $this->render(self::NATIVE, ['', null]));
    }

    public function testTemplateWithoutTableGetsAParagraph(): void
    {
        $this->assertSame('<div>X</div><p>Postcode</p>', $this->render('<div>X</div>', ['Postcode']));
    }

    public function testEmptyBlockStaysEmpty(): void
    {
        $this->assertSame('', $this->render('', ['Postcode']));
    }

    public function testOtherBlocksAreIgnored(): void
    {
        $this->assertSame(self::NATIVE, $this->render(self::NATIVE, ['Postcode'], 'another.block'));
    }

    /**
     * @param array<int, string|null> $hints Message de chaque numéro de suivi (null : aucune règle).
     */
    private function render(string $html, array $hints, string $name = 'sales.order.email.shipment.track'): string
    {
        $tracks = [];
        $links = [];
        foreach ($hints as $hint) {
            $tracks[] = $this->createMock(Track::class);
            $links[] = $hint === null ? null : new TrackingLink('https://tracking.test/1', '', $hint);
        }

        $shipment = $this->createMock(Shipment::class);
        $shipment->method('getTracksCollection')->willReturn($tracks);
        $block = $this->createMock(Items::class);
        $block->method('getNameInLayout')->willReturn($name);
        $block->method('getShipment')->willReturn($shipment);
        $provider = $this->createMock(TrackLinkProvider::class);
        $provider->method('forTrack')->willReturnOnConsecutiveCalls(...$links);
        $escaper = $this->createMock(Escaper::class);
        $escaper->method('escapeHtml')->willReturnCallback(static fn ($value) => htmlspecialchars((string) $value));

        $transport = new DataObject(['html' => $html]);
        $observer = new Observer(['event' => new Event(['block' => $block, 'transport' => $transport])]);
        $observer->setData('block', $block);
        $observer->setData('transport', $transport);

        (new AppendEmailHint($provider, $escaper))->execute($observer);

        return (string) $transport->getData('html');
    }
}
