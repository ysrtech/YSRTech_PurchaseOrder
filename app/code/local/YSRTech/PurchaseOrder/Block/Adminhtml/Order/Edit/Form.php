<?php
class YSRTech_PurchaseOrder_Block_Adminhtml_Order_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    protected function _prepareForm()
    {
        $helper = Mage::helper('ysrtech_purchaseorder');
        $order = Mage::registry('current_purchase_order');
        $readOnly = $order->getId() && !$order->canEdit();

        $data = $order->getData();
        if ($stored = Mage::getSingleton('adminhtml/session')->getPurchaseOrderFormData(true)) {
            $data = array_merge($data, $stored);
        }
        if (!$order->getId()) {
            $data += array(
                'exchange_rate'     => 1,
                'allocation_method' => YSRTech_PurchaseOrder_Model_Order::ALLOCATE_VALUE,
            );
        }

        $form = new Varien_Data_Form(array(
            'id'     => 'edit_form',
            'action' => $this->getUrl('*/purchaseorder_order/save', array('po_id' => $order->getId())),
            'method' => 'post',
        ));

        $main = $form->addFieldset('main', array('legend' => $helper->__('Order')));

        $main->addField('supplier_id', 'select', array(
            'name' => 'supplier_id', 'label' => $helper->__('Supplier'), 'required' => true,
            'values' => Mage::getModel('ysrtech_purchaseorder/source_supplier')->toOptionArray(true),
            'disabled' => $readOnly,
        ));
        $main->addField('currency_code', 'select', array(
            'name' => 'currency_code', 'label' => $helper->__('Order Currency'), 'required' => true,
            'values' => $this->_currencyValues(),
            'note' => $helper->__('Defaults to what the supplier invoices in.'),
            'disabled' => $readOnly,
        ));
        $main->addField('exchange_rate', 'text', array(
            'name' => 'exchange_rate', 'label' => $helper->__('Exchange Rate'), 'required' => true,
            'note' => $helper->__('How much one unit of the order currency is worth in %s. Kept on the order, so a later rate change cannot rewrite what this cost.',
                Mage::app()->getStore()->getBaseCurrencyCode()),
            'disabled' => $readOnly,
        ));
        $main->addField('expected_at', 'date', array(
            'name' => 'expected_at', 'label' => $helper->__('Expected'),
            'image' => $this->getSkinUrl('images/grid-cal.gif'),
            'format' => Mage::app()->getLocale()->getDateFormat(Mage_Core_Model_Locale::FORMAT_TYPE_SHORT),
            'disabled' => $readOnly,
        ));
        $main->addField('reference', 'text', array(
            'name' => 'reference', 'label' => $helper->__('Supplier Reference'),
            'note' => $helper->__("The supplier's own order number, if they gave you one."),
            'disabled' => $readOnly,
        ));
        $main->addField('notes', 'textarea', array(
            'name' => 'notes', 'label' => $helper->__('Notes'), 'style' => 'height:6em;', 'disabled' => $readOnly,
        ));

        $costs = $form->addFieldset('costs', array('legend' => $helper->__('Costs on top of the lines')));
        foreach (array(
            'freight_cost'  => $helper->__('Freight'),
            'duty_cost'     => $helper->__('Duty'),
            'handling_cost' => $helper->__('Handling'),
            'other_cost'    => $helper->__('Other'),
        ) as $field => $label) {
            $costs->addField($field, 'text', array(
                'name' => $field, 'label' => $label, 'class' => 'validate-number', 'disabled' => $readOnly,
            ));
        }
        $costs->addField('allocation_method', 'select', array(
            'name' => 'allocation_method', 'label' => $helper->__('Spread Those Costs'),
            'values' => Mage::getModel('ysrtech_purchaseorder/source_allocation')->toOptionArray(),
            'note' => $helper->__('How freight, duty and the rest are shared across the lines to give a landed cost per unit.'),
            'disabled' => $readOnly,
        ));

        // The lines belong inside the form element, otherwise their quantity,
        // cost and add boxes are never posted
        $lines = $form->addFieldset('lines', array('legend' => $helper->__('Lines')));
        $lines->addField('items_html', 'note', array(
            'text' => $this->getLayout()->createBlock('ysrtech_purchaseorder/adminhtml_order_items')->toHtml(),
        ));

        $form->setUseContainer(true);
        $form->setValues($data);
        $this->setForm($form);

        return parent::_prepareForm();
    }

    protected function _currencyValues()
    {
        $values = array();
        foreach (Mage::helper('ysrtech_purchaseorder')->getCurrencyOptions() as $code => $label) {
            $values[] = array('value' => $code, 'label' => $label);
        }
        return $values;
    }
}
