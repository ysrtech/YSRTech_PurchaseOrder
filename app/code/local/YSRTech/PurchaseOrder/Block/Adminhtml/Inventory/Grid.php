<?php
/**
 * Adds an On Order column to the inventory items grid.
 *
 * Rewritten rather than edited in place so the purchase order module stays a
 * separate drop-in; without it installed the inventory grid is untouched.
 */
class YSRTech_PurchaseOrder_Block_Adminhtml_Inventory_Grid
    extends GlobalThinking_Inventory_Block_Adminhtml_Inventory_Grid
{
    protected function _prepareColumns()
    {
        // Registered before the parent builds its columns, so that the sort the
        // parent runs at the end can place this one after Qty on Hand
        $this->addColumnAfter('qty_on_order', array(
            'header'   => $this->__('On Order'),
            'getter'   => array($this, 'getQtyOnOrder'),
            'index'    => 'qty_on_order',
            'type'     => 'number',
            'filter'   => false,
            'sortable' => false,
            'width'    => '90px',
        ), 'qty_on_hand');

        return parent::_prepareColumns();
    }

    /**
     * @param Varien_Object $row
     * @return float
     */
    public function getQtyOnOrder($row)
    {
        return Mage::getSingleton('ysrtech_purchaseorder/onorder')->getForProduct($row->getId());
    }
}
