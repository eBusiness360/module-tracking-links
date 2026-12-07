<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_TrackingLinks
 */
declare(strict_types=1);

namespace Maxcode\TrackingLinks\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

/**
 * Cherche, d'après le nom du transporteur et le numéro de suivi, l'adresse de suivi sur son site.
 *
 * Les règles viennent de la configuration (Boutiques > Configuration > Ventes > Paramètres d'expédition).
 * La première règle dont le nom est contenu dans le titre de l'expédition ET dont le format de numéro
 * (s'il est renseigné) correspond l'emporte. Aucune règle ne correspond : pas de lien, Magento garde sa page de suivi.
 */
class LinkResolver
{
    public const CONFIG_ENABLED = 'shipping/maxcode_tracking_links/enabled';
    public const CONFIG_RULES = 'shipping/maxcode_tracking_links/rules';

    /** @var array<string, array<int, array<string, string>>> */
    private array $rulesByStore = [];

    /**
     * @param ScopeConfigInterface $scopeConfig Configuration.
     * @param SerializerInterface  $serializer  Décodage des règles enregistrées.
     * @param LoggerInterface      $logger      Journal.
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly SerializerInterface $serializer,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Lien de suivi d'un colis, ou null quand aucune règle ne s'applique.
     *
     * @param string      $carrierText Titre (et code) du transporteur saisis sur l'expédition.
     * @param string      $number      Numéro de suivi.
     * @param string|null $postcode    Code postal de livraison, s'il est connu.
     * @param int|null    $storeId     Vue boutique (la vue courante si null).
     *
     * @return TrackingLink|null
     */
    public function resolve(
        string $carrierText,
        string $number,
        ?string $postcode = null,
        ?int $storeId = null
    ): ?TrackingLink {
        $number = (string) preg_replace('/\s+/', '', $number);
        if ($number === '' || !$this->scopeConfig->isSetFlag(self::CONFIG_ENABLED, ScopeInterface::SCOPE_STORE, $storeId)) {
            return null;
        }

        $title = $this->removeAccents($carrierText);
        foreach ($this->getRules($storeId) as $rule) {
            if (mb_stripos($title, $this->removeAccents($rule['match'])) === false
                || !$this->matchesFormat($rule['pattern'], $number)
            ) {
                continue;
            }

            return new TrackingLink(
                str_replace(
                    ['{number}', '{postcode}'],
                    [rawurlencode($number), rawurlencode((string) $postcode)],
                    $rule['url']
                ),
                $rule['label'],
                $this->buildHint($rule['hint'], (string) $postcode)
            );
        }

        return null;
    }

    /**
     * Texte sans accents, pour que « Géodis » et « Geodis » soient reconnus l'un comme l'autre.
     *
     * @param string $text Titre du transporteur ou nom d'une règle.
     *
     * @return string Le texte inchangé s'il n'est pas en UTF-8 valide.
     */
    private function removeAccents(string $text): string
    {
        $decomposed = \Normalizer::normalize($text, \Normalizer::FORM_D);
        if ($decomposed === false) {
            return $text;
        }

        return (string) preg_replace('/[\x{0300}-\x{036F}]/u', '', $decomposed);
    }

    /**
     * Le format de numéro est-il respecté ? (sans format : toujours)
     *
     * @param string $pattern Expression régulière sans délimiteurs.
     * @param string $number  Numéro de suivi.
     *
     * @return bool
     */
    public function matchesFormat(string $pattern, string $number): bool
    {
        if ($pattern === '') {
            return true;
        }

        $result = @preg_match('~' . str_replace('~', '\~', $pattern) . '~', $number);
        if ($result === false) {
            $this->logger->warning('Maxcode_TrackingLinks: expression régulière invalide : ' . $pattern);
        }

        return $result === 1;
    }

    /**
     * Message pour le client : le texte saisi, traduit, complété par le code postal à saisir.
     *
     * @param string $hint     Texte de la règle.
     * @param string $postcode Code postal de livraison ou chaîne vide.
     *
     * @return string
     */
    private function buildHint(string $hint, string $postcode): string
    {
        if ($hint === '') {
            return '';
        }

        $hint = (string) __($hint);
        if ($postcode === '') {
            return str_replace('{postcode}', '', $hint);
        }

        return str_contains($hint, '{postcode}') ? str_replace('{postcode}', $postcode, $hint) : $hint . ' : ' . $postcode;
    }

    /**
     * Règles valides de la vue boutique, dans l'ordre de saisie.
     *
     * @param int|null $storeId Vue boutique.
     *
     * @return array<int, array<string, string>>
     */
    private function getRules(?int $storeId): array
    {
        $key = (string) $storeId;
        if (isset($this->rulesByStore[$key])) {
            return $this->rulesByStore[$key];
        }

        $raw = $this->scopeConfig->getValue(self::CONFIG_RULES, ScopeInterface::SCOPE_STORE, $storeId);
        if (is_string($raw) && $raw !== '') {
            try {
                $raw = $this->serializer->unserialize($raw);
            } catch (\Throwable $exception) {
                $this->logger->warning('Maxcode_TrackingLinks: règles illisibles : ' . $exception->getMessage());
                $raw = [];
            }
        }

        $rules = [];
        foreach (is_array($raw) ? $raw : [] as $row) {
            $rule = [
                'match' => trim((string) ($row['match'] ?? '')),
                'label' => trim((string) ($row['label'] ?? '')),
                'url' => trim((string) ($row['url'] ?? '')),
                'pattern' => trim((string) ($row['pattern'] ?? '')),
                'hint' => trim((string) ($row['hint'] ?? '')),
            ];
            if ($rule['match'] !== '' && preg_match('#^https?://#i', $rule['url']) === 1) {
                $rules[] = $rule;
            }
        }

        return $this->rulesByStore[$key] = $rules;
    }
}
