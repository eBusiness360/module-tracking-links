<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_TrackingLinks
 */
declare(strict_types=1);

namespace Maxcode\TrackingLinks\Model\Config\Backend;

use Magento\Config\Model\Config\Backend\Serialized\ArraySerialized;
use Magento\Framework\Exception\LocalizedException;

/**
 * Enregistre le tableau des transporteurs après avoir vérifié chaque ligne.
 */
class Rules extends ArraySerialized
{
    /**
     * Refuse une ligne incomplète, une adresse qui n'est pas en http(s), sans {number}, ou une expression invalide.
     *
     * @return $this
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        $rows = $this->getValue();

        if (is_array($rows)) {
            foreach ($rows as $key => $row) {
                if ($key === '__empty' || !is_array($row)) {
                    continue;
                }
                $this->validateRow($row);
            }
        }

        return parent::beforeSave();
    }

    /**
     * Vérifie une ligne du tableau.
     *
     * @param array<string, mixed> $row Ligne saisie.
     *
     * @return void
     * @throws LocalizedException
     */
    private function validateRow(array $row): void
    {
        $match = trim((string) ($row['match'] ?? ''));
        $url = trim((string) ($row['url'] ?? ''));
        $pattern = trim((string) ($row['pattern'] ?? ''));

        if ($match === '') {
            throw new LocalizedException(__('Tracking links: the carrier name is required on every line.'));
        }
        if (preg_match('#^https?://#i', $url) !== 1 || !str_contains($url, '{number}')) {
            throw new LocalizedException(
                __('Tracking links: the URL for "%1" must start with http:// or https:// and contain {number}.', $match)
            );
        }
        if ($pattern !== '' && @preg_match('~' . str_replace('~', '\~', $pattern) . '~', '') === false) {
            throw new LocalizedException(
                __('Tracking links: the number format for "%1" is not a valid regular expression.', $match)
            );
        }
    }
}
