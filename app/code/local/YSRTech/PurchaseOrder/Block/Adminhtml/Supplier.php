<?php
class YSRTech_PurchaseOrder_Block_Adminhtml_Supplier extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_blockGroup = 'ysrtech_purchaseorder';
        $this->_controller = 'adminhtml_supplier';
        $this->_headerText = Mage::helper('ysrtech_purchaseorder')->__('Suppliers');
        $this->_addButtonLabel = Mage::helper('ysrtech_purchaseorder')->__('Add Supplier');

        parent::__construct();

        if (!Mage::getSingleton('admin/session')->isAllowed(YSRTech_PurchaseOrder_Model_Supplier::ACL_MANAGE)) {
            $this->_removeButton('add');
        }
    }
}
