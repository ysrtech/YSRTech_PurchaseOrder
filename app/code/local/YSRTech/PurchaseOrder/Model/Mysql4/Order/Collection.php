<?php
class YSRTech_PurchaseOrder_Model_Mysql4_Order_Collection extends Mage_Core_Model_Mysql4_Collection_Abstract
{
    protected function _construct()
    {
        $this->_init('ysrtech_purchaseorder/order');
    }

    /**
     * Bring the supplier name in so the grid can show and filter on it
     *
     * @return $this
     */
    public function joinSupplier()
    {
        $from = $this->getSelect()->getPart(Zend_Db_Select::FROM);
        if (!isset($from['supplier'])) {
            $this->getSelect()->joinLeft(
                array('supplier' => $this->getTable('ysrtech_purchaseorder/supplier')),
                'supplier.supplier_id = main_table.supplier_id',
                array('supplier_name' => 'name', 'supplier_code' => 'code')
            );
        }
        return $this;
    }

    /**
     * Totals of what is still outstanding per order
     *
     * @return $this
     */
    public function addItemTotals()
    {
        $this->getSelect()->joinLeft(
            array('po_item' => $this->getTable('ysrtech_purchaseorder/item')),
            'po_item.po_id = main_table.po_id',
            array(
                'qty_ordered'  => new Zend_Db_Expr('SUM(po_item.qty_ordered)'),
                'qty_received' => new Zend_Db_Expr('SUM(po_item.qty_received)'),
                'line_count'   => new Zend_Db_Expr('COUNT(po_item.item_id)'),
            )
        )->group('main_table.po_id');

        return $this;
    }
}
