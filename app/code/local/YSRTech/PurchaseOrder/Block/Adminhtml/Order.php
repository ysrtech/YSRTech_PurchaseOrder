<?php
class YSRTech_PurchaseOrder_Block_Adminhtml_Order extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_blockGroup = 'ysrtech_purchaseorder';
        $this->_controller = 'adminhtml_order';
        $this->_headerText = Mage::helper('ysrtech_purchaseorder')->__('Purchase Orders');
        $this->_addButtonLabel = Mage::helper('ysrtech_purchaseorder')->__('Create Purchase Order');

        parent::__construct();

        if (!Mage::getSingleton('admin/session')->isAllowed(YSRTech_PurchaseOrder_Model_Order::ACL_MANAGE)) {
            $this->_removeButton('add');
        }
    }
}
