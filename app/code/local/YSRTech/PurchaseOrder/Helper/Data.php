<?php
class YSRTech_PurchaseOrder_Helper_Data extends Mage_Core_Helper_Abstract
{
    /** Prefix for purchase order numbers */
    const INCREMENT_PREFIX = 'PO';

    /**
     * The next purchase order number, as PO-000001
     *
     * Numbers come from the table itself rather than an eav increment, so the
     * module stays independent of the eav entity setup.
     *
     * @return string
     */
    public function generateIncrementId()
    {
        $resource = Mage::getSingleton('core/resource');
        $read = $resource->getConnection('core_read');
        $table = $resource->getTableName('ysrtech_purchaseorder/order');

        $last = $read->fetchOne(
            $read->select()
                ->from($table, new Zend_Db_Expr('MAX(CAST(SUBSTRING(increment_id, ?) AS UNSIGNED))'))
                ->where('increment_id LIKE ?', self::INCREMENT_PREFIX . '-%'),
            strlen(self::INCREMENT_PREFIX) + 2
        );

        return sprintf('%s-%06d', self::INCREMENT_PREFIX, (int)$last + 1);
    }

    /**
     * What one unit of the supplier's currency is worth in the store's base currency
     *
     * Falls back to 1 for a same currency order, and to whatever Magento's currency
     * rates hold otherwise. The caller is free to overwrite it: the rate that
     * matters is the one agreed on the day, not today's table.
     *
     * @param string $currencyCode
     * @return float
     */
    public function getSuggestedRate($currencyCode)
    {
        $base = Mage::app()->getStore()->getBaseCurrencyCode();

        if (!$currencyCode || $currencyCode === $base) {
            return 1.0;
        }

        try {
            $rates = Mage::getModel('directory/currency')->load($currencyCode)->getAnyRate($base);
            if ($rates) {
                return (float)$rates;
            }
        } catch (Exception $e) {
            Mage::logException($e);
        }

        return 1.0;
    }

    /**
     * Format an amount in the currency the order is written in
     *
     * @param float $amount
     * @param string $currencyCode
     * @return string
     */
    public function formatCurrency($amount, $currencyCode)
    {
        try {
            return Mage::app()->getLocale()->currency($currencyCode)->toCurrency((float)$amount);
        } catch (Exception $e) {
            return number_format((float)$amount, 2);
        }
    }

    /**
     * @return array
     */
    public function getCurrencyOptions()
    {
        $options = array();
        foreach (Mage::app()->getLocale()->getOptionCurrencies() as $currency) {
            $options[$currency['value']] = $currency['value'] . ' - ' . $currency['label'];
        }
        return $options;
    }
}
