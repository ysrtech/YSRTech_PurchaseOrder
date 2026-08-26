<?php
/**
 * Shows an amount in the currency its own order was written in
 */
class YSRTech_PurchaseOrder_Block_Adminhtml_Order_Grid_Renderer_Money
    extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    public function render(Varien_Object $row)
    {
        $amount = (float)$row->getData($this->getColumn()->getIndex());
        $currency = $row->getCurrencyCode() ?: Mage::app()->getStore()->getBaseCurrencyCode();

        return Mage::helper('ysrtech_purchaseorder')->formatCurrency($amount, $currency);
    }
}
