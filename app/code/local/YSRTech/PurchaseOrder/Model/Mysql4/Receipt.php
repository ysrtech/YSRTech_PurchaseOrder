<?php
class YSRTech_PurchaseOrder_Model_Mysql4_Receipt extends Mage_Core_Model_Mysql4_Abstract
{
    protected function _construct()
    {
        $this->_init('ysrtech_purchaseorder/receipt', 'po_receipt_id');
    }
}
