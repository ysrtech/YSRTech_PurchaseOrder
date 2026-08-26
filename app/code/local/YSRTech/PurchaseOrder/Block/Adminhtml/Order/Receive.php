<?php
class YSRTech_PurchaseOrder_Block_Adminhtml_Order_Receive extends Mage_Adminhtml_Block_Template
{
    protected function _construct()
    {
        parent::_construct();
        $this->setTemplate('ysrtech/purchaseorder/order/receive.phtml');
    }

    public function getOrder()
    {
        return Mage::registry('current_purchase_order');
    }

    /**
     * Only lines with something still to come
     *
     * @return array
     */
    public function getOutstandingItems()
    {
        $items = array();

        foreach ($this->getOrder()->getItemsCollection() as $item) {
            $outstanding = (float)$item->getQtyOrdered() - (float)$item->getQtyReceived() - (float)$item->getQtyCanceled();
            if ($outstanding > 0) {
                $item->setOutstanding($outstanding);
                $items[] = $item;
            }
        }

        return $items;
    }

    public function getPostUrl()
    {
        return $this->getUrl('*/*/receivePost', array('po_id' => $this->getOrder()->getId()));
    }

    public function getBackUrl()
    {
        return $this->getUrl('*/*/edit', array('po_id' => $this->getOrder()->getId()));
    }

    public function formatQty($qty)
    {
        $formatted = rtrim(rtrim(number_format((float)$qty, 4, '.', ''), '0'), '.');
        return $formatted === '' || $formatted === '-' ? '0' : $formatted;
    }
}
