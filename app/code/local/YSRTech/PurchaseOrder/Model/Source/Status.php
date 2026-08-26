<?php
class YSRTech_PurchaseOrder_Model_Source_Status
{
    public function toOptionArray()
    {
        $options = array();
        foreach (YSRTech_PurchaseOrder_Model_Order::getStatuses() as $value => $label) {
            $options[] = array('value' => $value, 'label' => $label);
        }
        return $options;
    }

    public function toOptionHash()
    {
        return YSRTech_PurchaseOrder_Model_Order::getStatuses();
    }
}
