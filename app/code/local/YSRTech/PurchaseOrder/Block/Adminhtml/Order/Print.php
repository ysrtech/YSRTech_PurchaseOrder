<?php
/**
 * A plain page to print or send to the supplier
 */
class YSRTech_PurchaseOrder_Block_Adminhtml_Order_Print extends Mage_Adminhtml_Block_Template
{
    protected function _construct()
    {
        parent::_construct();
        $this->setTemplate('ysrtech/purchaseorder/order/print.phtml');
    }

    public function getOrder()
    {
        return Mage::registry('current_purchase_order');
    }

    public function getSupplier()
    {
        return Mage::getModel('ysrtech_purchaseorder/supplier')->load($this->getOrder()->getSupplierId());
    }

    public function getItems()
    {
        return $this->getOrder()->getItemsCollection()->getItems();
    }

    public function formatMoney($amount)
    {
        return Mage::helper('ysrtech_purchaseorder')->formatCurrency($amount, $this->getOrder()->getCurrencyCode());
    }

    public function formatQty($qty)
    {
        $formatted = rtrim(rtrim(number_format((float)$qty, 4, '.', ''), '0'), '.');
        return $formatted === '' || $formatted === '-' ? '0' : $formatted;
    }

    /**
     * @return string
     */
    public function getStoreName()
    {
        return Mage::getStoreConfig('general/store_information/name') ?: Mage::app()->getStore()->getFrontendName();
    }
}
