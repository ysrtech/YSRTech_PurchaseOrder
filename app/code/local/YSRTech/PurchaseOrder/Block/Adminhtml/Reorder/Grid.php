<?php
/**
 * Products at or below their notify level, with what is already on the way.
 *
 * The suggestion is what it would take to get back to the notify level, less
 * anything already on order, so a product with a purchase order out against it
 * stops being suggested again.
 */
class YSRTech_PurchaseOrder_Block_Adminhtml_Reorder_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    protected function _construct()
    {
        parent::_construct();
        $this->setId('ysrtech_po_reorder_grid');
        $this->setUseAjax(true);
        $this->setDefaultSort('shortfall');
        $this->setDefaultDir('DESC');
        $this->setSaveParametersInSession(true);
    }

    protected function _prepareCollection()
    {
        $collection = Mage::getResourceModel('catalog/product_collection')
            ->addAttributeToSelect('name')
            ->addAttributeToSelect('status')
            ->joinTable(
                'cataloginventory/stock_item',
                'product_id=entity_id',
                array('qty' => 'qty', 'notify_qty' => 'notify_stock_qty', 'use_config_notify' => 'use_config_notify_stock_qty'),
                null,
                'inner'
            );

        $this->setCollection($collection);

        return parent::_prepareCollection();
    }

    /**
     * The stock figures and the suggestion are worked out per row after loading,
     * then the rows that need nothing are dropped
     */
    protected function _afterLoadCollection()
    {
        parent::_afterLoadCollection();

        $configNotify = (float)Mage::getStoreConfig(Mage_CatalogInventory_Model_Stock_Item::XML_PATH_NOTIFY_STOCK_QTY);
        $onOrder = Mage::getSingleton('ysrtech_purchaseorder/onorder');

        foreach ($this->getCollection() as $key => $product) {
            $threshold = $product->getUseConfigNotify() ? $configNotify : (float)$product->getNotifyQty();
            $available = (float)$product->getQty();
            $expected = $onOrder->getForProduct($product->getId());
            $shortfall = max(0, $threshold - $available - $expected);

            $product->setThreshold($threshold);
            $product->setAvailable($available);
            $product->setOnOrder($expected);
            $product->setShortfall($shortfall);
            $product->setSuggested($shortfall);

            if ($threshold <= 0 || $shortfall <= 0) {
                $this->getCollection()->removeItemByKey($key);
            }
        }

        return $this;
    }

    protected function _prepareColumns()
    {
        $this->addColumn('sku', array('header' => $this->__('Sku'), 'index' => 'sku', 'width' => '150px'));
        $this->addColumn('name', array('header' => $this->__('Product'), 'index' => 'name'));
        $this->addColumn('available', array(
            'header' => $this->__('Qty Available'), 'index' => 'available', 'type' => 'number',
            'filter' => false, 'sortable' => false, 'width' => '110px',
        ));
        $this->addColumn('threshold', array(
            'header' => $this->__('Notify Level'), 'index' => 'threshold', 'type' => 'number',
            'filter' => false, 'sortable' => false, 'width' => '100px',
        ));
        $this->addColumn('on_order', array(
            'header' => $this->__('Already On Order'), 'index' => 'on_order', 'type' => 'number',
            'filter' => false, 'sortable' => false, 'width' => '120px',
        ));
        $this->addColumn('suggested', array(
            'header' => $this->__('Suggested Qty'), 'index' => 'suggested', 'type' => 'number',
            'filter' => false, 'sortable' => false, 'width' => '110px',
        ));

        return parent::_prepareColumns();
    }

    public function getRowUrl($row)
    {
        return '';
    }

    public function getGridUrl()
    {
        return $this->getUrl('*/purchaseorder_reorder/grid', array('_current' => true));
    }
}
