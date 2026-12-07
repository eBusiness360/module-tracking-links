<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_TrackingLinks
 */
declare(strict_types=1);

namespace Maxcode\TrackingLinks\Test\Unit\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Maxcode\TrackingLinks\Model\LinkResolver;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class LinkResolverTest extends TestCase
{
    private const RULES = [
        'a' => [
            'match' => 'carrier-one',
            'label' => 'CarrierOne',
            'url' => 'https://tracking.test/one/#/fr/{number}',
            'pattern' => '^1X[A-Z0-9]{4}$',
            'hint' => 'Enter the postcode',
        ],
        'b' => [
            'match' => 'carrier-two',
            'label' => '',
            'url' => 'https://tracking.test/two?q={number}&zip={postcode}',
            'pattern' => '',
            'hint' => '',
        ],
    ];

    /** @var ScopeConfigInterface&MockObject */
    private $scopeConfig;

    /** @var LoggerInterface&MockObject */
    private $logger;

    protected function setUp(): void
    {
        $this->scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
    }

    public function testMatchingCarrierAndNumberGivesTheLink(): void
    {
        $link = $this->createResolver(self::RULES)->resolve('Livraison par CARRIER-ONE', '1XAB12', '44000', 1);

        $this->assertNotNull($link);
        $this->assertSame('https://tracking.test/one/#/fr/1XAB12', $link->url);
        $this->assertSame('CarrierOne', $link->label);
        $this->assertSame('Enter the postcode : 44000', $link->hint);
    }

    public function testNumberOutsideTheExpectedFormatGivesNoLink(): void
    {
        $this->assertNull($this->createResolver(self::RULES)->resolve('carrier-one', '12', '44000', 1));
    }

    public function testSpacesInTheNumberAreRemovedAndValuesAreUrlEncoded(): void
    {
        $link = $this->createResolver(self::RULES)->resolve('carrier-two', ' AB 12/3 ', '4 4000', 1);

        $this->assertNotNull($link);
        $this->assertSame('https://tracking.test/two?q=AB12%2F3&zip=4%204000', $link->url);
        $this->assertSame('', $link->hint);
    }

    public function testUnknownCarrierGivesNoLink(): void
    {
        $this->assertNull($this->createResolver(self::RULES)->resolve('Other carrier', '1XAB12', null, 1));
    }

    public function testAccentsAreIgnoredOnBothSides(): void
    {
        $rules = [
            ['match' => 'geodis', 'url' => 'https://tracking.test/plain/{number}'],
            ['match' => 'Chronopôst', 'url' => 'https://tracking.test/accented/{number}'],
        ];
        $resolver = $this->createResolver($rules);

        $this->assertSame('https://tracking.test/plain/A1', $resolver->resolve('Transport Géodis', 'A1', null, 1)?->url);
        $this->assertSame('https://tracking.test/plain/A1', $resolver->resolve('TRANSPORT GÉODIS', 'A1', null, 1)?->url);
        // Accent saisi sous forme décomposée (« e » suivi de l'accent combinant).
        $this->assertSame('https://tracking.test/plain/A1', $resolver->resolve("Ge\u{0301}odis", 'A1', null, 1)?->url);
        $this->assertSame('https://tracking.test/accented/A1', $resolver->resolve('chronopost', 'A1', null, 1)?->url);
    }

    public function testTitleThatIsNotValidUtf8IsStillCompared(): void
    {
        $link = $this->createResolver(self::RULES)->resolve("carrier-two \xE9", 'A1', null, 1);

        $this->assertNotNull($link);
    }

    public function testDisabledModuleGivesNoLink(): void
    {
        $this->assertNull($this->createResolver(self::RULES, false)->resolve('carrier-one', '1XAB12', null, 1));
    }

    public function testUnsafeUrlAndBrokenRegularExpressionNeverProduceALink(): void
    {
        $rules = [
            ['match' => 'bad-url', 'url' => 'javascript:alert({number})', 'pattern' => '', 'hint' => '', 'label' => ''],
            ['match' => 'bad-regex', 'url' => 'https://tracking.test/{number}', 'pattern' => '([', 'hint' => '', 'label' => ''],
        ];
        $resolver = $this->createResolver($rules);

        $this->assertNull($resolver->resolve('bad-url', 'ABC', null, 1));
        $this->assertNull($resolver->resolve('bad-regex', 'ABC', null, 1));
    }

    public function testUnreadableConfigurationGivesNoLink(): void
    {
        $this->scopeConfig->method('isSetFlag')->willReturn(true);
        $this->scopeConfig->method('getValue')->willReturn('{not json');
        $resolver = new LinkResolver($this->scopeConfig, new Json(), $this->logger);

        $this->assertNull($resolver->resolve('carrier-one', '1XAB12', null, 1));
    }

    /**
     * @param array<mixed> $rules
     */
    private function createResolver(array $rules, bool $enabled = true): LinkResolver
    {
        $this->scopeConfig->method('isSetFlag')->willReturn($enabled);
        $this->scopeConfig->method('getValue')->willReturn(json_encode($rules));

        return new LinkResolver($this->scopeConfig, new Json(), $this->logger);
    }
}
