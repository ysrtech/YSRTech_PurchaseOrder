<?php
/**
 * How much of each product is on order but not yet received.
 *
 * Counted from lines on orders that are placed and not finished, so a draft does
 * not raise expectations and a closed order stops doing so.
 */
class YSRTech_PurchaseOrder_Model_Onorder
{
    protected static $_map;

    /**
     * product id => qty still expected
     *
     * @param bool $refresh
     * @return array
     */
    public function getMap($refresh = false)
    {
        if (self::$_map === null || $refresh) {
            $resource = Mage::getSingleton('core/resource');
            $read = $resource->getConnection('core_read');

            $select = $read->select()
                ->from(
                    array('item' => $resource->getTableName('ysrtech_purchaseorder/item')),
                    array(
                        'product_id' => 'item.product_id',
                        'qty' => new Zend_Db_Expr('SUM(GREATEST(0, item.qty_ordered - item.qty_received - item.qty_canceled))'),
                    )
                )
                ->join(
                    array('po' => $resource->getTableName('ysrtech_purchaseorder/order')),
                    'po.po_id = item.po_id',
                    array()
                )
                ->where('po.status IN (?)', array(
                    YSRTech_PurchaseOrder_Model_Order::STATUS_ORDERED,
                    YSRTech_PurchaseOrder_Model_Order::STATUS_PARTIAL,
                ))
                ->where('item.product_id IS NOT NULL')
                ->group('item.product_id');

            self::$_map = $read->fetchPairs($select);
        }

        return self::$_map;
    }

    /**
     * @param int $productId
     * @return float
     */
    public function getForProduct($productId)
    {
        $map = $this->getMap();

        return isset($map[$productId]) ? (float)$map[$productId] : 0.0;
    }
}
