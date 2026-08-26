<?php
class YSRTech_PurchaseOrder_Block_Adminhtml_Reorder extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_blockGroup = 'ysrtech_purchaseorder';
        $this->_controller = 'adminhtml_reorder';
        $this->_headerText = Mage::helper('ysrtech_purchaseorder')->__('Reorder Suggestions');

        parent::__construct();
        $this->_removeButton('add');
    }
}
