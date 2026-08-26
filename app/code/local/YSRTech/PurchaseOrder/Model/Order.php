<?php
/**
 * A purchase order raised against a supplier.
 *
 * Money is held in two currencies: the one the supplier invoices in, and the
 * store's base currency converted at the rate captured when the order was placed.
 * The rate is stored on the order so a later rate change cannot rewrite history.
 *
 * Landed cost is the extra spend that is not on any line: freight, duty, handling
 * and anything else. It is spread across the lines to give a true per unit cost.
 */
class YSRTech_PurchaseOrder_Model_Order extends Mage_Core_Model_Abstract
{
    const ACL_MENU    = 'catalog/ysrtech_purchaseorder/orders';
    const ACL_VIEW    = 'catalog/ysrtech_purchaseorder/orders/actions/view';
    const ACL_MANAGE  = 'catalog/ysrtech_purchaseorder/orders/actions/manage';
    const ACL_RECEIVE = 'catalog/ysrtech_purchaseorder/orders/actions/receive';

    /** Still being put together, nothing is committed to the supplier */
    const STATUS_DRAFT = 'draft';
    /** Sent to the supplier and expected to arrive */
    const STATUS_ORDERED = 'ordered';
    /** Some of it has arrived */
    const STATUS_PARTIAL = 'partial';
    /** Everything ordered has arrived */
    const STATUS_RECEIVED = 'received';
    /** Finished, whether or not everything turned up */
    const STATUS_CLOSED = 'closed';
    /** Abandoned before anything arrived */
    const STATUS_CANCELED = 'canceled';

    /** Spread the extra costs in proportion to line value */
    const ALLOCATE_VALUE = 'value';
    /** Spread the extra costs evenly per unit */
    const ALLOCATE_QTY = 'qty';

    protected $_items;

    protected function _construct()
    {
        $this->_init('ysrtech_purchaseorder/order');
    }

    /**
     * @return array
     */
    public static function getStatuses()
    {
        $helper = Mage::helper('ysrtech_purchaseorder');

        return array(
            self::STATUS_DRAFT    => $helper->__('Draft'),
            self::STATUS_ORDERED  => $helper->__('Ordered'),
            self::STATUS_PARTIAL  => $helper->__('Partly received'),
            self::STATUS_RECEIVED => $helper->__('Received'),
            self::STATUS_CLOSED   => $helper->__('Closed'),
            self::STATUS_CANCELED => $helper->__('Canceled'),
        );
    }

    /**
     * @return string
     */
    public function getStatusLabel()
    {
        $statuses = self::getStatuses();

        return isset($statuses[$this->getStatus()]) ? $statuses[$this->getStatus()] : $this->getStatus();
    }

    /**
     * Only a draft can still be edited freely
     *
     * @return bool
     */
    public function canEdit()
    {
        return in_array($this->getStatus(), array(self::STATUS_DRAFT));
    }

    /**
     * @return bool
     */
    public function canReceive()
    {
        return in_array($this->getStatus(), array(self::STATUS_ORDERED, self::STATUS_PARTIAL));
    }

    /**
     * @return bool
     */
    public function canCancel()
    {
        return in_array($this->getStatus(), array(self::STATUS_DRAFT, self::STATUS_ORDERED))
            && $this->getQtyReceivedTotal() <= 0;
    }

    /**
     * @return YSRTech_PurchaseOrder_Model_Mysql4_Item_Collection
     */
    public function getItemsCollection()
    {
        if ($this->_items === null) {
            $this->_items = Mage::getResourceModel('ysrtech_purchaseorder/item_collection')
                ->addFieldToFilter('po_id', $this->getId())
                ->setOrder('position', 'ASC');
        }

        return $this->_items;
    }

    /**
     * @return float
     */
    public function getQtyOrderedTotal()
    {
        $qty = 0;
        foreach ($this->getItemsCollection() as $item) {
            $qty += (float)$item->getQtyOrdered();
        }
        return $qty;
    }

    /**
     * @return float
     */
    public function getQtyReceivedTotal()
    {
        $qty = 0;
        foreach ($this->getItemsCollection() as $item) {
            $qty += (float)$item->getQtyReceived();
        }
        return $qty;
    }

    /**
     * @return float
     */
    public function getQtyOutstandingTotal()
    {
        $qty = 0;
        foreach ($this->getItemsCollection() as $item) {
            $qty += max(0, (float)$item->getQtyOrdered() - (float)$item->getQtyReceived() - (float)$item->getQtyCanceled());
        }
        return $qty;
    }

    /**
     * Recalculate the totals and the per unit landed costs from the current lines
     *
     * @return $this
     */
    public function collectTotals()
    {
        $items = $this->getItemsCollection();

        $subtotal = 0;
        $qtyTotal = 0;
        foreach ($items as $item) {
            $rowTotal = (float)$item->getQtyOrdered() * (float)$item->getUnitCost();
            $item->setRowTotal($rowTotal);
            $subtotal += $rowTotal;
            $qtyTotal += (float)$item->getQtyOrdered();
        }

        $extra = (float)$this->getFreightCost() + (float)$this->getDutyCost()
            + (float)$this->getHandlingCost() + (float)$this->getOtherCost();

        $rate = (float)$this->getExchangeRate();
        if ($rate <= 0) {
            $rate = 1.0;
        }

        foreach ($items as $item) {
            $qty = (float)$item->getQtyOrdered();
            $share = 0;

            if ($extra > 0 && $qty > 0) {
                if ($this->getAllocationMethod() === self::ALLOCATE_QTY) {
                    $share = $qtyTotal > 0 ? $extra * ($qty / $qtyTotal) : 0;
                } else {
                    $share = $subtotal > 0 ? $extra * ((float)$item->getRowTotal() / $subtotal) : 0;
                }
            }

            $landedUnit = $qty > 0 ? ((float)$item->getRowTotal() + $share) / $qty : 0;

            $item->setLandedUnitCost($landedUnit);
            $item->setBaseUnitCost((float)$item->getUnitCost() * $rate);
            $item->setBaseLandedUnitCost($landedUnit * $rate);
        }

        $this->setSubtotal($subtotal);
        $this->setGrandTotal($subtotal + $extra);
        $this->setBaseSubtotal($subtotal * $rate);
        $this->setBaseGrandTotal(($subtotal + $extra) * $rate);

        return $this;
    }

    /**
     * Save the lines along with the recalculated totals
     *
     * @return $this
     */
    public function saveItems()
    {
        foreach ($this->getItemsCollection() as $item) {
            $item->setPoId($this->getId())->save();
        }

        return $this;
    }

    /**
     * Move the status on to match how much has been received
     *
     * @return $this
     */
    public function refreshStatus()
    {
        if (in_array($this->getStatus(), array(self::STATUS_DRAFT, self::STATUS_CANCELED, self::STATUS_CLOSED))) {
            return $this;
        }

        $received = $this->getQtyReceivedTotal();
        $outstanding = $this->getQtyOutstandingTotal();

        if ($received > 0 && $outstanding <= 0) {
            $this->setStatus(self::STATUS_RECEIVED);
        } elseif ($received > 0) {
            $this->setStatus(self::STATUS_PARTIAL);
        } else {
            $this->setStatus(self::STATUS_ORDERED);
        }

        return $this;
    }

    protected function _beforeSave()
    {
        $now = Mage::getSingleton('core/date')->gmtDate();

        if (!$this->getId()) {
            $this->setCreatedAt($now);
        }
        $this->setUpdatedAt($now);

        if (!$this->getIncrementId()) {
            $this->setIncrementId(Mage::helper('ysrtech_purchaseorder')->generateIncrementId());
        }

        if (!$this->getBaseCurrencyCode()) {
            $this->setBaseCurrencyCode(Mage::app()->getStore()->getBaseCurrencyCode());
        }

        if (!$this->getExchangeRate()) {
            $this->setExchangeRate(1);
        }

        if (!$this->getAllocationMethod()) {
            $this->setAllocationMethod(self::ALLOCATE_VALUE);
        }

        if (!$this->getStatus()) {
            $this->setStatus(self::STATUS_DRAFT);
        }

        return parent::_beforeSave();
    }
}
