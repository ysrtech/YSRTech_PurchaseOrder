<?php
class YSRTech_PurchaseOrder_Model_Mysql4_Item extends Mage_Core_Model_Mysql4_Abstract
{
    protected function _construct()
    {
        $this->_init('ysrtech_purchaseorder/item', 'item_id');
    }
}
