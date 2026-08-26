<?php
class YSRTech_PurchaseOrder_Model_Mysql4_Order extends Mage_Core_Model_Mysql4_Abstract
{
    protected function _construct()
    {
        $this->_init('ysrtech_purchaseorder/order', 'po_id');
    }
}
