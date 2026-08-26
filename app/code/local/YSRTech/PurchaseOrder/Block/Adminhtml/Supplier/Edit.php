<?php
class YSRTech_PurchaseOrder_Block_Adminhtml_Supplier_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_objectId = 'supplier_id';
        $this->_blockGroup = 'ysrtech_purchaseorder';
        $this->_controller = 'adminhtml_supplier';

        parent::__construct();

        if (!Mage::getSingleton('admin/session')->isAllowed(YSRTech_PurchaseOrder_Model_Supplier::ACL_MANAGE)) {
            $this->_removeButton('save');
            $this->_removeButton('delete');
            $this->_removeButton('saveandcontinue');
            return;
        }

        $this->_addButton('saveandcontinue', array(
            'label'   => $this->__('Save and Continue Edit'),
            'onclick' => 'saveAndContinueEdit()',
            'class'   => 'save',
        ), -100);

        $supplier = Mage::registry('current_supplier');
        if (!$supplier || !$supplier->getId()) {
            $this->_removeButton('delete');
        }
    }

    public function getHeaderText()
    {
        $supplier = Mage::registry('current_supplier');

        return $supplier && $supplier->getId()
            ? $this->__('Supplier "%s"', $this->escapeHtml($supplier->getName()))
            : $this->__('New Supplier');
    }

    protected function _prepareLayout()
    {
        parent::_prepareLayout();

        $this->_formScripts[] = "
            function saveAndContinueEdit() {
                editForm.submit($('edit_form').action + 'back/edit/');
            }
        ";

        return $this;
    }
}
