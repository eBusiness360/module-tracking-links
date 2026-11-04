<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_TrackingLinks
 */
declare(strict_types=1);

namespace Maxcode\TrackingLinks\Test\Unit\Plugin;

use Magento\Sales\Block\DataProviders\Email\Shipment\TrackingUrl;
use Magento\Sales\Model\Order\Shipment\Track;
use Maxcode\TrackingLinks\Model\TrackingLink;
use Maxcode\TrackingLinks\Model\TrackLinkProvider;
use Maxcode\TrackingLinks\Plugin\EmailTrackingUrl;
use PHPUnit\Framework\TestCase;

class EmailTrackingUrlTest extends TestCase
{
    public function testCarrierLinkReplacesTheShopTrackingPage(): void
    {
        $provider = $this->createMock(TrackLinkProvider::class);
        $provider->method('forTrack')->willReturn(new TrackingLink('https://tracking.test/1XAB12'));

        $url = (new EmailTrackingUrl($provider))->afterGetUrl(
            $this->createMock(TrackingUrl::class),
            'https://shop.test/shipping/tracking/popup',
            $this->createMock(Track::class)
        );

        $this->assertSame('https://tracking.test/1XAB12', $url);
    }

    public function testShopTrackingPageIsKeptWhenNoRuleMatches(): void
    {
        $provider = $this->createMock(TrackLinkProvider::class);
        $provider->method('forTrack')->willReturn(null);

        $url = (new EmailTrackingUrl($provider))->afterGetUrl(
            $this->createMock(TrackingUrl::class),
            'https://shop.test/shipping/tracking/popup',
            $this->createMock(Track::class)
        );

        $this->assertSame('https://shop.test/shipping/tracking/popup', $url);
    }
}
