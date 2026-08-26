<?php
class YSRTech_PurchaseOrder_Block_Adminhtml_Order_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    protected function _construct()
    {
        parent::_construct();
        $this->setId('ysrtech_po_order_grid');
        $this->setUseAjax(true);
        $this->setDefaultSort('po_id');
        $this->setDefaultDir('DESC');
        $this->setSaveParametersInSession(true);
    }

    protected function _prepareCollection()
    {
        $collection = Mage::getResourceModel('ysrtech_purchaseorder/order_collection')
            ->joinSupplier()
            ->addItemTotals();

        $this->setCollection($collection);

        return parent::_prepareCollection();
    }

    protected function _prepareColumns()
    {
        $this->addColumn('increment_id', array(
            'header' => $this->__('Order #'), 'index' => 'increment_id', 'width' => '110px',
            'filter_index' => 'main_table.increment_id',
        ));
        $this->addColumn('created_at', array(
            'header' => $this->__('Created'), 'index' => 'created_at', 'type' => 'datetime', 'width' => '140px',
            'filter_index' => 'main_table.created_at',
        ));
        $this->addColumn('supplier_name', array(
            'header' => $this->__('Supplier'), 'index' => 'supplier_name', 'filter_index' => 'supplier.name',
        ));
        $this->addColumn('status', array(
            'header' => $this->__('Status'), 'index' => 'status', 'type' => 'options', 'width' => '120px',
            'filter_index' => 'main_table.status',
            'options' => YSRTech_PurchaseOrder_Model_Order::getStatuses(),
        ));
        $this->addColumn('expected_at', array(
            'header' => $this->__('Expected'), 'index' => 'expected_at', 'type' => 'date', 'width' => '110px',
            'filter_index' => 'main_table.expected_at',
        ));
        $this->addColumn('line_count', array(
            'header' => $this->__('Lines'), 'index' => 'line_count', 'type' => 'number', 'width' => '70px',
            'filter' => false, 'sortable' => false,
        ));
        $this->addColumn('qty_ordered', array(
            'header' => $this->__('Qty Ordered'), 'index' => 'qty_ordered', 'type' => 'number', 'width' => '100px',
            'filter' => false, 'sortable' => false,
        ));
        $this->addColumn('qty_received', array(
            'header' => $this->__('Qty Received'), 'index' => 'qty_received', 'type' => 'number', 'width' => '100px',
            'filter' => false, 'sortable' => false,
        ));
        $this->addColumn('grand_total', array(
            'header' => $this->__('Total'), 'index' => 'grand_total', 'type' => 'number', 'width' => '110px',
            'filter_index' => 'main_table.grand_total',
            'renderer' => 'ysrtech_purchaseorder/adminhtml_order_grid_renderer_money',
        ));
        $this->addColumn('base_grand_total', array(
            'header' => $this->__('Total (base)'), 'index' => 'base_grand_total', 'type' => 'currency', 'width' => '110px',
            'currency_code' => Mage::app()->getStore()->getBaseCurrencyCode(),
            'filter_index' => 'main_table.base_grand_total',
        ));
        $this->addColumn('action', array(
            'header' => $this->__('Action'), 'type' => 'action', 'filter' => false, 'sortable' => false, 'width' => '60px',
            'actions' => array(array(
                'caption' => $this->__('Open'),
                'url'     => array('base' => '*/purchaseorder_order/edit'),
                'field'   => 'po_id',
            )),
        ));

        return parent::_prepareColumns();
    }

    public function getRowUrl($row)
    {
        return $this->getUrl('*/purchaseorder_order/edit', array('po_id' => $row->getPoId()));
    }

    public function getGridUrl()
    {
        return $this->getUrl('*/purchaseorder_order/grid', array('_current' => true));
    }
}
