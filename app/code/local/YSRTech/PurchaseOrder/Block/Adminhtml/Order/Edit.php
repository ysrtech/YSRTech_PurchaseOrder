<?php
/**
 * The purchase order screen: header, lines, and whatever actions the status allows
 */
class YSRTech_PurchaseOrder_Block_Adminhtml_Order_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_objectId = 'po_id';
        $this->_blockGroup = 'ysrtech_purchaseorder';
        $this->_controller = 'adminhtml_order';

        parent::__construct();

        $helper = Mage::helper('ysrtech_purchaseorder');
        $session = Mage::getSingleton('admin/session');
        $order = $this->getOrder();

        $this->_removeButton('delete');

        $canManage = $session->isAllowed(YSRTech_PurchaseOrder_Model_Order::ACL_MANAGE);
        $canReceive = $session->isAllowed(YSRTech_PurchaseOrder_Model_Order::ACL_RECEIVE);

        if (!$canManage || ($order->getId() && !$order->canEdit())) {
            $this->_removeButton('save');
            $this->_removeButton('reset');
        }

        if ($order->getId()) {
            $this->_addButton('print', array(
                'label'   => $helper->__('Print'),
                'onclick' => "window.open('" . $this->getUrl('*/*/print', array('po_id' => $order->getId())) . "')",
            ), 5);

            if ($canManage && $order->getStatus() === YSRTech_PurchaseOrder_Model_Order::STATUS_DRAFT) {
                $this->_addButton('place', array(
                    'label'   => $helper->__('Place Order'),
                    'class'   => 'save',
                    'onclick' => "if (confirm('" . $this->jsQuoteEscape($helper->__('Placing the order locks its lines and starts expecting the stock. Continue?')) . "')) "
                        . "setLocation('" . $this->getUrl('*/*/place', array('po_id' => $order->getId())) . "')",
                ), 10);
            }

            if ($canReceive && $order->canReceive()) {
                $this->_addButton('receive', array(
                    'label'   => $helper->__('Receive Stock'),
                    'class'   => 'save',
                    'onclick' => "setLocation('" . $this->getUrl('*/*/receive', array('po_id' => $order->getId())) . "')",
                ), 20);
            }

            if ($canManage && $order->canCancel()) {
                $this->_addButton('cancel_order', array(
                    'label'   => $helper->__('Cancel Order'),
                    'class'   => 'delete',
                    'onclick' => "if (confirm('" . $this->jsQuoteEscape($helper->__('Cancel this purchase order? Nothing has been received against it.')) . "')) "
                        . "setLocation('" . $this->getUrl('*/*/cancel', array('po_id' => $order->getId())) . "')",
                ), 30);
            }

            if ($canManage && in_array($order->getStatus(), array(
                    YSRTech_PurchaseOrder_Model_Order::STATUS_PARTIAL,
                    YSRTech_PurchaseOrder_Model_Order::STATUS_RECEIVED))) {
                $this->_addButton('close_order', array(
                    'label'   => $helper->__('Close Order'),
                    'onclick' => "if (confirm('" . $this->jsQuoteEscape($helper->__('Close this order? Anything still outstanding will stop being expected.')) . "')) "
                        . "setLocation('" . $this->getUrl('*/*/close', array('po_id' => $order->getId())) . "')",
                ), 40);
            }
        }
    }

    /**
     * @return YSRTech_PurchaseOrder_Model_Order
     */
    public function getOrder()
    {
        return Mage::registry('current_purchase_order');
    }

    public function getHeaderText()
    {
        $order = $this->getOrder();
        $helper = Mage::helper('ysrtech_purchaseorder');

        if (!$order->getId()) {
            return $helper->__('New Purchase Order');
        }

        return $helper->__('Purchase Order %s (%s)', $order->getIncrementId(), $order->getStatusLabel());
    }

}
