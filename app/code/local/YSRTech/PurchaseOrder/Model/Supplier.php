<?php
/**
 * A supplier the shop buys from.
 *
 * The currency here is what the supplier invoices in; a purchase order copies it
 * at the time it is raised rather than following the supplier if it later changes.
 */
class YSRTech_PurchaseOrder_Model_Supplier extends Mage_Core_Model_Abstract
{
    const ACL_MENU   = 'catalog/ysrtech_purchaseorder/suppliers';
    const ACL_VIEW   = 'catalog/ysrtech_purchaseorder/suppliers/actions/view';
    const ACL_MANAGE = 'catalog/ysrtech_purchaseorder/suppliers/actions/manage';

    protected function _construct()
    {
        $this->_init('ysrtech_purchaseorder/supplier');
    }

    protected function _beforeSave()
    {
        $now = Mage::getSingleton('core/date')->gmtDate();

        if (!$this->getId()) {
            $this->setCreatedAt($now);
        }
        $this->setUpdatedAt($now);

        if ($this->getIsActive() === null || $this->getIsActive() === '') {
            $this->setIsActive(1);
        }

        if (!$this->getCurrencyCode()) {
            $this->setCurrencyCode(Mage::app()->getStore()->getBaseCurrencyCode());
        }

        $this->setCode(trim((string)$this->getCode()));
        if ($this->getCode() === '') {
            $this->setCode($this->_generateCode($this->getName()));
        }

        return parent::_beforeSave();
    }

    /**
     * Refuse to delete a supplier that purchase orders still point at
     */
    protected function _beforeDelete()
    {
        $orders = Mage::getResourceModel('ysrtech_purchaseorder/order_collection')
            ->addFieldToFilter('supplier_id', $this->getId())
            ->getSize();

        if ($orders) {
            Mage::throwException(Mage::helper('ysrtech_purchaseorder')->__(
                'This supplier has %s purchase order(s) and cannot be deleted. Mark it inactive instead.',
                $orders
            ));
        }

        return parent::_beforeDelete();
    }

    /**
     * @return string
     */
    public function getLabel()
    {
        return $this->getName() . ($this->getCode() ? ' (' . $this->getCode() . ')' : '');
    }

    /**
     * A short code derived from the name, made unique if it collides
     *
     * @param string $name
     * @return string
     */
    protected function _generateCode($name)
    {
        $base = strtoupper(preg_replace('/[^a-zA-Z0-9]+/', '', (string)$name));
        $base = substr($base ?: 'SUPPLIER', 0, 12);

        $code = $base;
        $suffix = 1;
        while ($this->_codeTaken($code)) {
            $code = $base . '-' . (++$suffix);
        }

        return $code;
    }

    /**
     * @param string $code
     * @return bool
     */
    protected function _codeTaken($code)
    {
        $collection = Mage::getResourceModel('ysrtech_purchaseorder/supplier_collection')
            ->addFieldToFilter('code', $code);

        if ($this->getId()) {
            $collection->addFieldToFilter('supplier_id', array('neq' => $this->getId()));
        }

        return (bool)$collection->getSize();
    }
}
