<?php
class YSRTech_PurchaseOrder_Model_Source_Allocation
{
    public function toOptionArray()
    {
        $helper = Mage::helper('ysrtech_purchaseorder');

        return array(
            array('value' => YSRTech_PurchaseOrder_Model_Order::ALLOCATE_VALUE,
                  'label' => $helper->__('By line value (a costlier line carries more of it)')),
            array('value' => YSRTech_PurchaseOrder_Model_Order::ALLOCATE_QTY,
                  'label' => $helper->__('By quantity (every unit carries the same)')),
        );
    }
}
