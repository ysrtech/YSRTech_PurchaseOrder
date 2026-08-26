<?php
/**
 * The lines on a purchase order, and the box for adding more by sku
 */
class YSRTech_PurchaseOrder_Block_Adminhtml_Order_Items extends Mage_Adminhtml_Block_Template
{
    protected function _construct()
    {
        parent::_construct();
        $this->setTemplate('ysrtech/purchaseorder/order/items.phtml');
    }

    /**
     * @return YSRTech_PurchaseOrder_Model_Order
     */
    public function getOrder()
    {
        return Mage::registry('current_purchase_order');
    }

    /**
     * @return array
     */
    public function getItems()
    {
        $order = $this->getOrder();

        return $order->getId() ? $order->getItemsCollection()->getItems() : array();
    }

    /**
     * @return bool
     */
    public function isEditable()
    {
        $order = $this->getOrder();

        return Mage::getSingleton('admin/session')->isAllowed(YSRTech_PurchaseOrder_Model_Order::ACL_MANAGE)
            && (!$order->getId() || $order->canEdit());
    }

    /**
     * @return string
     */
    public function getCurrencyCode()
    {
        $order = $this->getOrder();

        return $order->getCurrencyCode() ?: Mage::app()->getStore()->getBaseCurrencyCode();
    }

    /**
     * @param float $amount
     * @return string
     */
    public function formatMoney($amount)
    {
        return Mage::helper('ysrtech_purchaseorder')->formatCurrency($amount, $this->getCurrencyCode());
    }

    /**
     * @param float $qty
     * @return string
     */
    public function formatQty($qty)
    {
        $formatted = rtrim(rtrim(number_format((float)$qty, 4, '.', ''), '0'), '.');
        return $formatted === '' || $formatted === '-' ? '0' : $formatted;
    }

    /**
     * @param Varien_Object $item
     * @return float
     */
    public function getOutstanding($item)
    {
        return max(0, (float)$item->getQtyOrdered() - (float)$item->getQtyReceived() - (float)$item->getQtyCanceled());
    }
}
