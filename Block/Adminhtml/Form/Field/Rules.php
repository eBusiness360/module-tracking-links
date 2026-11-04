<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_TrackingLinks
 */
declare(strict_types=1);

namespace Maxcode\TrackingLinks\Block\Adminhtml\Form\Field;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;

/**
 * Tableau des transporteurs : nom reconnu, adresse de suivi, format du numéro, message au client.
 *
 * Les colonnes n'ont pas de largeur fixe : des champs larges font déborder la page entière et écrasent la colonne
 * des libellés de la configuration. Le défilement horizontal reste dans le tableau (voir css/config.css).
 */
class Rules extends AbstractFieldArray
{
    /**
     * Colonnes du tableau.
     *
     * @return void
     */
    protected function _prepareToRender()
    {
        $this->addColumn('match', [
            'label' => __('Carrier name contains'),
            'class' => 'required-entry',
        ]);
        $this->addColumn('label', [
            'label' => __('Name on the button'),
        ]);
        $this->addColumn('url', [
            'label' => __('Tracking URL'),
            'class' => 'required-entry',
        ]);
        $this->addColumn('pattern', [
            'label' => __('Number format (regular expression)'),
        ]);
        $this->addColumn('hint', [
            'label' => __('Message for the customer'),
        ]);

        $this->_addAfter = false;
        $this->_addButtonLabel = (string) __('Add a carrier');
    }
}
