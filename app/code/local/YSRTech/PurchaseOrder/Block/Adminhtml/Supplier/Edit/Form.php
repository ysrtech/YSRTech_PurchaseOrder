<?php
class YSRTech_PurchaseOrder_Block_Adminhtml_Supplier_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    protected function _prepareForm()
    {
        $helper = Mage::helper('ysrtech_purchaseorder');
        $supplier = Mage::registry('current_supplier');
        $data = $supplier ? $supplier->getData() : array();

        if ($stored = Mage::getSingleton('adminhtml/session')->getSupplierFormData(true)) {
            $data = array_merge($data, $stored);
        }

        if (!$supplier || !$supplier->getId()) {
            $data += array('is_active' => 1);
        }

        $form = new Varien_Data_Form(array(
            'id'     => 'edit_form',
            'action' => $this->getUrl('*/purchaseorder_supplier/save', array('supplier_id' => $supplier ? $supplier->getId() : null)),
            'method' => 'post',
        ));

        $main = $form->addFieldset('main', array('legend' => $helper->__('Supplier')));
        $main->addField('name', 'text', array(
            'name' => 'name', 'label' => $helper->__('Name'), 'required' => true,
        ));
        $main->addField('code', 'text', array(
            'name' => 'code', 'label' => $helper->__('Code'),
            'note' => $helper->__('Short reference used on purchase orders. Left empty, one is made from the name.'),
        ));
        $main->addField('is_active', 'select', array(
            'name' => 'is_active', 'label' => $helper->__('Active'),
            'values' => array(array('value' => 1, 'label' => $helper->__('Yes')), array('value' => 0, 'label' => $helper->__('No'))),
            'note' => $helper->__('An inactive supplier cannot be picked for a new purchase order.'),
        ));
        $main->addField('currency_code', 'select', array(
            'name' => 'currency_code', 'label' => $helper->__('Invoices In'), 'required' => true,
            'values' => $this->_currencyValues(),
            'note' => $helper->__('The currency this supplier bills in. A new order copies it, and keeps its own rate.'),
        ));
        $main->addField('lead_time_days', 'text', array(
            'name' => 'lead_time_days', 'label' => $helper->__('Lead Time (days)'), 'class' => 'validate-digits',
            'note' => $helper->__('Used to suggest an expected date when an order is raised.'),
        ));
        $main->addField('payment_terms', 'text', array(
            'name' => 'payment_terms', 'label' => $helper->__('Payment Terms'),
        ));

        $contact = $form->addFieldset('contact', array('legend' => $helper->__('Contact')));
        $contact->addField('contact_name', 'text', array('name' => 'contact_name', 'label' => $helper->__('Contact Name')));
        $contact->addField('email', 'text', array('name' => 'email', 'label' => $helper->__('Email'), 'class' => 'validate-email'));
        $contact->addField('phone', 'text', array('name' => 'phone', 'label' => $helper->__('Phone')));
        $contact->addField('street', 'textarea', array('name' => 'street', 'label' => $helper->__('Street'), 'style' => 'height:6em;'));
        $contact->addField('city', 'text', array('name' => 'city', 'label' => $helper->__('City')));
        $contact->addField('region', 'text', array('name' => 'region', 'label' => $helper->__('Region / State')));
        $contact->addField('postcode', 'text', array('name' => 'postcode', 'label' => $helper->__('Postcode')));
        $contact->addField('country_id', 'select', array(
            'name' => 'country_id', 'label' => $helper->__('Country'),
            'values' => Mage::getModel('adminhtml/system_config_source_country')->toOptionArray(),
        ));

        $notes = $form->addFieldset('notes_group', array('legend' => $helper->__('Notes')));
        $notes->addField('notes', 'textarea', array('name' => 'notes', 'label' => $helper->__('Notes'), 'style' => 'height:8em;'));

        $form->setUseContainer(true);
        $form->setValues($data);
        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * @return array
     */
    protected function _currencyValues()
    {
        $values = array();
        foreach (Mage::helper('ysrtech_purchaseorder')->getCurrencyOptions() as $code => $label) {
            $values[] = array('value' => $code, 'label' => $label);
        }
        return $values;
    }
}
