<?php
class YSRTech_PurchaseOrder_Model_Source_Supplier
{
    public function toOptionArray($withEmpty = false)
    {
        $options = array();
        if ($withEmpty) {
            $options[] = array('value' => '', 'label' => Mage::helper('ysrtech_purchaseorder')->__('-- Please select --'));
        }

        $collection = Mage::getResourceModel('ysrtech_purchaseorder/supplier_collection')
            ->addFieldToFilter('is_active', 1)
            ->setOrder('name', 'ASC');

        foreach ($collection as $supplier) {
            $options[] = array('value' => $supplier->getId(), 'label' => $supplier->getLabel());
        }

        return $options;
    }

    public function toOptionHash()
    {
        $hash = array();
        foreach (Mage::getResourceModel('ysrtech_purchaseorder/supplier_collection') as $supplier) {
            $hash[$supplier->getId()] = $supplier->getName();
        }
        return $hash;
    }
}
