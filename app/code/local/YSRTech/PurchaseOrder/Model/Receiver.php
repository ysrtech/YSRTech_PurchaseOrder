<?php
/**
 * Books stock in against a purchase order.
 *
 * Stock is never touched directly here. Receiving creates an inventory receipt in
 * GlobalThinking_Inventory and lets that module's own observer write the ledger
 * entries, so a purchase order receipt is indistinguishable from any other in the
 * inventory history, and the running balance stays correct.
 */
class YSRTech_PurchaseOrder_Model_Receiver
{
    /** Tag written on the stock backup taken before each item changes */
    const BACKUP_ACTION = 'po_receive';

    /** What the inventory receipt records itself as being for */
    const RECEIPT_REFERENCE_TYPE = 'purchase_order';

    /**
     * @param YSRTech_PurchaseOrder_Model_Order $order
     * @param array $quantities po item id => qty being received now
     * @param string $notes
     * @return array
     * @throws Mage_Core_Exception
     */
    public function receive($order, array $quantities, $notes = '')
    {
        $helper = Mage::helper('ysrtech_purchaseorder');

        if (!$order->getId()) {
            Mage::throwException($helper->__('That purchase order no longer exists.'));
        }
        if (!$order->canReceive()) {
            Mage::throwException($helper->__('A %s order cannot be received against.', $order->getStatusLabel()));
        }

        $wanted = $this->_collectWanted($order, $quantities);

        $result = array('lines' => 0, 'qty' => 0, 'messages' => array(), 'receipt_increment' => null);

        if (!$wanted) {
            return $result;
        }

        // The header everything hangs off, so the inventory Receipts screen shows it
        $stockReceipt = Mage::getModel('globalthinking_inventory/stock_receipt')
            ->setName($helper->__('Purchase order %s', $order->getIncrementId()))
            ->setComment($notes)
            ->setReferenceType(self::RECEIPT_REFERENCE_TYPE)
            ->setReferenceId($order->getIncrementId())
            ->save();

        $poReceipt = Mage::getModel('ysrtech_purchaseorder/receipt')
            ->setPoId($order->getId())
            ->setStockReceiptId($stockReceipt->getId())
            ->setReceivedAt(Mage::getSingleton('core/date')->gmtDate())
            ->setReceivedBy($this->_adminUsername())
            ->setNotes($notes)
            ->save();

        $inventoryHelper = Mage::helper('globalthinking_inventory');

        foreach ($wanted as $row) {
            /* @var $item YSRTech_PurchaseOrder_Model_Item */
            $item = $row['item'];
            $qty = $row['qty'];

            try {
                $stockItem = Mage::getModel('globalthinking_inventory/stock_item')->loadByProduct($item->getProductId());

                if (!$stockItem->getId()) {
                    $result['messages'][] = $helper->__('%s has no stock record and was skipped.', $item->getSku());
                    continue;
                }

                // Same safety net the inventory mass actions use
                $inventoryHelper->backupStockItem($stockItem, self::BACKUP_ACTION);

                // Tag the transaction the stock save is about to produce
                $inventoryHelper->getStockTransaction()
                    ->setParentType('globalthinking_inventory/stock_receipt')
                    ->setParentId($stockReceipt->getId());

                $stockItem->setQty((float)$stockItem->getQty() + $qty)->save();

                Mage::getModel('ysrtech_purchaseorder/receipt_item')
                    ->setPoReceiptId($poReceipt->getId())
                    ->setPoItemId($item->getId())
                    ->setQty($qty)
                    ->save();

                $item->setQtyReceived((float)$item->getQtyReceived() + $qty)->save();

                if ($row['over']) {
                    $result['messages'][] = $helper->__(
                        '%s: %s received against %s still outstanding. The extra was booked in anyway.',
                        $item->getSku(), $this->_fmt($qty), $this->_fmt($row['outstanding'])
                    );
                }

                $result['lines']++;
                $result['qty'] += $qty;
            } catch (Exception $e) {
                Mage::logException($e);
                $result['messages'][] = $helper->__('%s could not be received: %s', $item->getSku(), $e->getMessage());
            }
        }

        $order->setItems(null);
        $fresh = Mage::getModel('ysrtech_purchaseorder/order')->load($order->getId());
        $fresh->refreshStatus()->save();

        $result['receipt_increment'] = $stockReceipt->getIncrementId();

        return $result;
    }

    /**
     * Work out which lines are actually being received, and by how much
     *
     * @return array
     */
    protected function _collectWanted($order, array $quantities)
    {
        $wanted = array();

        foreach ($order->getItemsCollection() as $item) {
            $qty = isset($quantities[$item->getId()]) ? (float)$quantities[$item->getId()] : 0;

            if ($qty <= 0) {
                continue;
            }

            $outstanding = max(0, (float)$item->getQtyOrdered() - (float)$item->getQtyReceived() - (float)$item->getQtyCanceled());

            $wanted[] = array(
                'item'        => $item,
                'qty'         => $qty,
                'outstanding' => $outstanding,
                'over'        => $qty > $outstanding,
            );
        }

        return $wanted;
    }

    /**
     * @param float $qty
     * @return string
     */
    protected function _fmt($qty)
    {
        return rtrim(rtrim(number_format((float)$qty, 4, '.', ''), '0'), '.') ?: '0';
    }

    /**
     * @return string|null
     */
    protected function _adminUsername()
    {
        $user = Mage::getSingleton('admin/session')->getUser();

        return $user ? $user->getUsername() : null;
    }
}
