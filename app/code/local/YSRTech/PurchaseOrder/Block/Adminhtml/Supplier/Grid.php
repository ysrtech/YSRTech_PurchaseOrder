<?php
class YSRTech_PurchaseOrder_Block_Adminhtml_Supplier_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    protected function _construct()
    {
        parent::_construct();
        $this->setId('ysrtech_po_supplier_grid');
        $this->setUseAjax(true);
        $this->setDefaultSort('name');
        $this->setDefaultDir('ASC');
        $this->setSaveParametersInSession(true);
    }

    protected function _prepareCollection()
    {
        $this->setCollection(Mage::getResourceModel('ysrtech_purchaseorder/supplier_collection'));
        return parent::_prepareCollection();
    }

    protected function _prepareColumns()
    {
        $this->addColumn('code', array(
            'header' => $this->__('Code'), 'index' => 'code', 'width' => '110px',
        ));
        $this->addColumn('name', array(
            'header' => $this->__('Name'), 'index' => 'name',
        ));
        $this->addColumn('contact_name', array(
            'header' => $this->__('Contact'), 'index' => 'contact_name', 'width' => '150px',
        ));
        $this->addColumn('email', array(
            'header' => $this->__('Email'), 'index' => 'email', 'width' => '180px',
        ));
        $this->addColumn('country_id', array(
            'header'  => $this->__('Country'), 'index' => 'country_id', 'width' => '110px',
            'type'    => 'country',
        ));
        $this->addColumn('currency_code', array(
            'header' => $this->__('Currency'), 'index' => 'currency_code', 'width' => '80px',
        ));
        $this->addColumn('lead_time_days', array(
            'header' => $this->__('Lead Time (days)'), 'index' => 'lead_time_days', 'type' => 'number', 'width' => '110px',
        ));
        $this->addColumn('is_active', array(
            'header'  => $this->__('Active'), 'index' => 'is_active', 'type' => 'options', 'width' => '80px',
            'options' => array(1 => $this->__('Yes'), 0 => $this->__('No')),
        ));

        return parent::_prepareColumns();
    }

    public function getRowUrl($row)
    {
        return $this->getUrl('*/purchaseorder_supplier/edit', array('supplier_id' => $row->getId()));
    }

    public function getGridUrl()
    {
        return $this->getUrl('*/purchaseorder_supplier/grid', array('_current' => true));
    }
}
