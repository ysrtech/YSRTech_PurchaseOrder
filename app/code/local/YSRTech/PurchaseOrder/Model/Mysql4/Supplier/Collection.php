<?php
class YSRTech_PurchaseOrder_Model_Mysql4_Supplier_Collection extends Mage_Core_Model_Mysql4_Collection_Abstract
{
    protected function _construct()
    {
        $this->_init('ysrtech_purchaseorder/supplier');
    }

    /**
     * @return array value/label pairs for a select
     */
    public function toOptionArray()
    {
        return $this->_toOptionArray('supplier_id', 'name');
    }
}
