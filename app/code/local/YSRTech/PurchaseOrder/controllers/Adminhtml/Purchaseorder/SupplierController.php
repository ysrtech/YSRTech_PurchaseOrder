<?php
class YSRTech_PurchaseOrder_Adminhtml_Purchaseorder_SupplierController extends Mage_Adminhtml_Controller_Action
{
    protected function _isAllowed()
    {
        $action = strtolower($this->getRequest()->getActionName());

        $manage = array('new', 'edit', 'save', 'delete');
        $resource = in_array($action, $manage)
            ? YSRTech_PurchaseOrder_Model_Supplier::ACL_MANAGE
            : YSRTech_PurchaseOrder_Model_Supplier::ACL_VIEW;

        return Mage::getSingleton('admin/session')->isAllowed($resource);
    }

    protected function _initAction()
    {
        $this->loadLayout()
            ->_setActiveMenu('catalog')
            ->_title($this->__('Catalog'))
            ->_title($this->__('Suppliers'));

        return $this;
    }

    public function indexAction()
    {
        $this->_initAction()->renderLayout();
    }

    public function gridAction()
    {
        $this->loadLayout()->getResponse()->setBody(
            $this->getLayout()->createBlock('ysrtech_purchaseorder/adminhtml_supplier_grid')->toHtml()
        );
    }

    public function newAction()
    {
        $this->_forward('edit');
    }

    public function editAction()
    {
        $supplier = Mage::getModel('ysrtech_purchaseorder/supplier');

        if ($id = $this->getRequest()->getParam('supplier_id')) {
            $supplier->load($id);
            if (!$supplier->getId()) {
                Mage::getSingleton('adminhtml/session')->addError($this->__('That supplier no longer exists.'));
                $this->_redirect('*/*');
                return;
            }
        }

        Mage::register('current_supplier', $supplier);
        $this->_initAction()->renderLayout();
    }

    public function saveAction()
    {
        $session = Mage::getSingleton('adminhtml/session');
        $data = $this->getRequest()->getPost();

        if (!$data) {
            $this->_redirect('*/*');
            return;
        }

        $supplier = Mage::getModel('ysrtech_purchaseorder/supplier');
        $id = $this->getRequest()->getParam('supplier_id');

        try {
            if ($id) {
                $supplier->load($id);
                if (!$supplier->getId()) {
                    Mage::throwException($this->__('That supplier no longer exists.'));
                }
            }

            if (trim((string)$data['name']) === '') {
                Mage::throwException($this->__('A supplier needs a name.'));
            }

            $supplier->addData($data)->save();

            $session->addSuccess($this->__('Supplier "%s" has been saved.', $supplier->getName()));
            $session->setSupplierFormData(null);

            if ($this->getRequest()->getParam('back')) {
                $this->_redirect('*/*/edit', array('supplier_id' => $supplier->getId()));
                return;
            }
        } catch (Exception $e) {
            $session->addError($e->getMessage());
            $session->setSupplierFormData($data);
            $this->_redirect('*/*/edit', array('supplier_id' => $id));
            return;
        }

        $this->_redirect('*/*');
    }

    public function deleteAction()
    {
        $session = Mage::getSingleton('adminhtml/session');
        $id = $this->getRequest()->getParam('supplier_id');

        try {
            $supplier = Mage::getModel('ysrtech_purchaseorder/supplier')->load($id);
            if (!$supplier->getId()) {
                Mage::throwException($this->__('That supplier no longer exists.'));
            }
            $supplier->delete();
            $session->addSuccess($this->__('The supplier has been deleted.'));
        } catch (Exception $e) {
            $session->addError($e->getMessage());
            $this->_redirect('*/*/edit', array('supplier_id' => $id));
            return;
        }

        $this->_redirect('*/*');
    }
}
