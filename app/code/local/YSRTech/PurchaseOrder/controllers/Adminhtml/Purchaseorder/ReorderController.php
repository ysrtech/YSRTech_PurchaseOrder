<?php
class YSRTech_PurchaseOrder_Adminhtml_Purchaseorder_ReorderController extends Mage_Adminhtml_Controller_Action
{
    protected function _isAllowed()
    {
        return Mage::getSingleton('admin/session')->isAllowed(YSRTech_PurchaseOrder_Model_Order::ACL_VIEW);
    }

    public function indexAction()
    {
        $this->loadLayout()
            ->_setActiveMenu('catalog')
            ->_title($this->__('Catalog'))
            ->_title($this->__('Reorder Suggestions'))
            ->renderLayout();
    }

    public function gridAction()
    {
        $this->loadLayout()->getResponse()->setBody(
            $this->getLayout()->createBlock('ysrtech_purchaseorder/adminhtml_reorder_grid')->toHtml()
        );
    }
}
