<?php
class YSRTech_PurchaseOrder_Adminhtml_Purchaseorder_OrderController extends Mage_Adminhtml_Controller_Action
{
    protected function _isAllowed()
    {
        $action = strtolower($this->getRequest()->getActionName());

        switch ($action) {
            case 'receive':
            case 'receivepost':
                $resource = YSRTech_PurchaseOrder_Model_Order::ACL_RECEIVE;
                break;
            case 'new':
            case 'edit':
            case 'save':
            case 'place':
            case 'cancel':
            case 'close':
                $resource = YSRTech_PurchaseOrder_Model_Order::ACL_MANAGE;
                break;
            default:
                $resource = YSRTech_PurchaseOrder_Model_Order::ACL_VIEW;
                break;
        }

        return Mage::getSingleton('admin/session')->isAllowed($resource);
    }

    protected function _initAction()
    {
        $this->loadLayout()
            ->_setActiveMenu('catalog')
            ->_title($this->__('Catalog'))
            ->_title($this->__('Purchase Orders'));

        return $this;
    }

    /**
     * @return YSRTech_PurchaseOrder_Model_Order|false
     */
    protected function _initOrder($required = true)
    {
        $order = Mage::getModel('ysrtech_purchaseorder/order');

        if ($id = $this->getRequest()->getParam('po_id')) {
            $order->load($id);
            if (!$order->getId()) {
                Mage::getSingleton('adminhtml/session')->addError($this->__('That purchase order no longer exists.'));
                $this->_redirect('*/*');
                return false;
            }
        } elseif ($required) {
            $this->_redirect('*/*');
            return false;
        }

        Mage::register('current_purchase_order', $order);

        return $order;
    }

    public function indexAction()
    {
        $this->_initAction()->renderLayout();
    }

    public function gridAction()
    {
        $this->loadLayout()->getResponse()->setBody(
            $this->getLayout()->createBlock('ysrtech_purchaseorder/adminhtml_order_grid')->toHtml()
        );
    }

    public function newAction()
    {
        $this->_forward('edit');
    }

    public function editAction()
    {
        if ($this->_initOrder(false) === false) {
            return;
        }

        $this->_initAction()->renderLayout();
    }

    public function saveAction()
    {
        $session = Mage::getSingleton('adminhtml/session');
        $data = $this->getRequest()->getPost();
        $id = $this->getRequest()->getParam('po_id');

        if (!$data) {
            $this->_redirect('*/*');
            return;
        }

        try {
            $order = Mage::getModel('ysrtech_purchaseorder/order');
            if ($id) {
                $order->load($id);
                if (!$order->getId()) {
                    Mage::throwException($this->__('That purchase order no longer exists.'));
                }
                if (!$order->canEdit()) {
                    Mage::throwException($this->__('A %s order can no longer be edited.', $order->getStatusLabel()));
                }
            }

            if (empty($data['supplier_id'])) {
                Mage::throwException($this->__('Please choose a supplier.'));
            }

            $supplier = Mage::getModel('ysrtech_purchaseorder/supplier')->load($data['supplier_id']);
            if (!$supplier->getId()) {
                Mage::throwException($this->__('That supplier no longer exists.'));
            }

            if (empty($data['currency_code'])) {
                $data['currency_code'] = $supplier->getCurrencyCode();
            }
            if (!isset($data['exchange_rate']) || (float)$data['exchange_rate'] <= 0) {
                $data['exchange_rate'] = Mage::helper('ysrtech_purchaseorder')->getSuggestedRate($data['currency_code']);
            }

            $isNew = !$order->getId();
            $order->addData($data);

            if ($isNew) {
                $order->setCreatedBy($this->_adminUsername());
                if (empty($data['expected_at']) && $supplier->getLeadTimeDays()) {
                    $order->setExpectedAt(Mage::getSingleton('core/date')->date(
                        'Y-m-d', strtotime('+' . (int)$supplier->getLeadTimeDays() . ' days')
                    ));
                }
            }

            $order->save();

            $this->_applyItemEdits($order, $data);
            $added = $this->_addPastedLines($order, isset($data['add_lines']) ? $data['add_lines'] : '');

            $order->setItems(null);
            $fresh = Mage::getModel('ysrtech_purchaseorder/order')->load($order->getId());
            $fresh->collectTotals();
            $fresh->saveItems();
            $fresh->save();

            $session->addSuccess($this->__('Purchase order %s has been saved.', $fresh->getIncrementId()));
            foreach ($added['errors'] as $error) {
                $session->addNotice($error);
            }
            if ($added['added']) {
                $session->addSuccess($this->__('%s line(s) added.', $added['added']));
            }
            $session->setPurchaseOrderFormData(null);

            $this->_redirect('*/*/edit', array('po_id' => $fresh->getId()));
            return;
        } catch (Exception $e) {
            Mage::logException($e);
            $session->addError($e->getMessage());
            $session->setPurchaseOrderFormData($data);
            $this->_redirect($id ? '*/*/edit' : '*/*/new', array('po_id' => $id));
            return;
        }
    }

    /**
     * Apply the qty / cost boxes and the remove ticks from the lines table
     */
    protected function _applyItemEdits($order, array $data)
    {
        $remove = isset($data['remove_items']) ? (array)$data['remove_items'] : array();

        if (!empty($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $itemId => $values) {
                if (in_array($itemId, $remove)) {
                    continue;
                }
                $item = Mage::getModel('ysrtech_purchaseorder/item')->load($itemId);
                if (!$item->getId() || $item->getPoId() != $order->getId()) {
                    continue;
                }
                if (isset($values['qty_ordered'])) {
                    $item->setQtyOrdered(max(0, (float)$values['qty_ordered']));
                }
                if (isset($values['unit_cost'])) {
                    $item->setUnitCost(max(0, (float)$values['unit_cost']));
                }
                $item->save();
            }
        }

        foreach ($remove as $itemId) {
            $item = Mage::getModel('ysrtech_purchaseorder/item')->load($itemId);
            if ($item->getId() && $item->getPoId() == $order->getId() && (float)$item->getQtyReceived() <= 0) {
                $item->delete();
            }
        }
    }

    /**
     * Turn pasted "sku, qty, cost" lines into order lines
     *
     * @return array
     */
    protected function _addPastedLines($order, $text)
    {
        $result = array('added' => 0, 'errors' => array());
        $text = trim((string)$text);

        if ($text === '') {
            return $result;
        }

        $position = count($order->getItemsCollection()->getItems());

        foreach (preg_split('/\r\n|\r|\n/', $text) as $lineNo => $raw) {
            $raw = trim($raw);
            if ($raw === '') {
                continue;
            }

            $parts = array_map('trim', preg_split('/\s*[,;\t]\s*/', $raw));
            $sku = $parts[0];
            $qty = isset($parts[1]) ? (float)$parts[1] : 0;
            $cost = isset($parts[2]) ? (float)$parts[2] : 0;

            if ($sku === '') {
                continue;
            }
            if ($qty <= 0) {
                $result['errors'][] = $this->__('"%s" was skipped: quantity must be more than zero.', $sku);
                continue;
            }

            $product = Mage::getModel('catalog/product');
            $productId = $product->getIdBySku($sku);

            if (!$productId) {
                $result['errors'][] = $this->__('"%s" was skipped: no product with that sku.', $sku);
                continue;
            }

            $product->load($productId);

            if (!$cost) {
                $cost = (float)$product->getCost();
            }

            Mage::getModel('ysrtech_purchaseorder/item')
                ->setPoId($order->getId())
                ->setProductId($productId)
                ->setSku($product->getSku())
                ->setName($product->getName())
                ->setQtyOrdered($qty)
                ->setUnitCost($cost)
                ->setPosition($position++)
                ->save();

            $result['added']++;
        }

        return $result;
    }

    /**
     * Draft -> ordered
     */
    public function placeAction()
    {
        $session = Mage::getSingleton('adminhtml/session');

        if (($order = $this->_initOrder()) === false) {
            return;
        }

        try {
            if ($order->getStatus() !== YSRTech_PurchaseOrder_Model_Order::STATUS_DRAFT) {
                Mage::throwException($this->__('Only a draft can be placed.'));
            }
            if (!count($order->getItemsCollection()->getItems())) {
                Mage::throwException($this->__('Add at least one line before placing the order.'));
            }

            $order->setStatus(YSRTech_PurchaseOrder_Model_Order::STATUS_ORDERED)
                ->setOrderedAt(Mage::getSingleton('core/date')->gmtDate())
                ->save();

            $session->addSuccess($this->__('Purchase order %s has been placed.', $order->getIncrementId()));
        } catch (Exception $e) {
            $session->addError($e->getMessage());
        }

        $this->_redirect('*/*/edit', array('po_id' => $this->getRequest()->getParam('po_id')));
    }

    public function cancelAction()
    {
        $session = Mage::getSingleton('adminhtml/session');

        if (($order = $this->_initOrder()) === false) {
            return;
        }

        try {
            if (!$order->canCancel()) {
                Mage::throwException($this->__('This order cannot be cancelled: stock has already been received against it.'));
            }
            $order->setStatus(YSRTech_PurchaseOrder_Model_Order::STATUS_CANCELED)->save();
            $session->addSuccess($this->__('Purchase order %s has been cancelled.', $order->getIncrementId()));
        } catch (Exception $e) {
            $session->addError($e->getMessage());
        }

        $this->_redirect('*/*/edit', array('po_id' => $this->getRequest()->getParam('po_id')));
    }

    public function closeAction()
    {
        $session = Mage::getSingleton('adminhtml/session');

        if (($order = $this->_initOrder()) === false) {
            return;
        }

        try {
            $order->setStatus(YSRTech_PurchaseOrder_Model_Order::STATUS_CLOSED)
                ->setClosedAt(Mage::getSingleton('core/date')->gmtDate())
                ->save();
            $session->addSuccess($this->__('Purchase order %s has been closed.', $order->getIncrementId()));
        } catch (Exception $e) {
            $session->addError($e->getMessage());
        }

        $this->_redirect('*/*/edit', array('po_id' => $this->getRequest()->getParam('po_id')));
    }

    /**
     * The receiving screen
     */
    public function receiveAction()
    {
        if (($order = $this->_initOrder()) === false) {
            return;
        }

        if (!$order->canReceive()) {
            Mage::getSingleton('adminhtml/session')->addError(
                $this->__('A %s order cannot be received against.', $order->getStatusLabel())
            );
            $this->_redirect('*/*/edit', array('po_id' => $order->getId()));
            return;
        }

        $this->_initAction()->renderLayout();
    }

    /**
     * Book the stock in, through the inventory module's own receipt and ledger
     */
    public function receivePostAction()
    {
        $session = Mage::getSingleton('adminhtml/session');

        if (!$this->getRequest()->isPost()) {
            $this->_redirect('*/*');
            return;
        }

        if (($order = $this->_initOrder()) === false) {
            return;
        }

        $quantities = (array)$this->getRequest()->getPost('receive', array());
        $notes = (string)$this->getRequest()->getPost('notes');

        try {
            $result = Mage::getModel('ysrtech_purchaseorder/receiver')->receive($order, $quantities, $notes);

            if (!$result['lines']) {
                $session->addNotice($this->__('Nothing was received: no quantities were entered.'));
            } else {
                $session->addSuccess($this->__(
                    '%s line(s) received, %s unit(s) added to stock. Inventory receipt %s was created.',
                    $result['lines'], $result['qty'], $result['receipt_increment']
                ));
            }
            foreach ($result['messages'] as $message) {
                $session->addNotice($message);
            }
        } catch (Exception $e) {
            Mage::logException($e);
            $session->addError($this->__('Receiving failed: %s', $e->getMessage()));
        }

        $this->_redirect('*/*/edit', array('po_id' => $order->getId()));
    }

    public function printAction()
    {
        if (($order = $this->_initOrder()) === false) {
            return;
        }

        // A bare page for printing or sending on, without the admin furniture
        $this->getResponse()->setBody(
            $this->getLayout()->createBlock('ysrtech_purchaseorder/adminhtml_order_print')->toHtml()
        );
    }

    /**
     * @return string
     */
    protected function _adminUsername()
    {
        $user = Mage::getSingleton('admin/session')->getUser();

        return $user ? $user->getUsername() : null;
    }
}
