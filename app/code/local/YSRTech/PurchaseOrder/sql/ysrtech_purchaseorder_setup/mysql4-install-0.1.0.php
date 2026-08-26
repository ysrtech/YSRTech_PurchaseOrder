<?php
/**
 * Purchase orders: suppliers, orders, order lines, and the receiving history.
 *
 * Costs are held twice: once in the currency the supplier invoices in, and once
 * converted to the store's base currency at the rate captured when the order was
 * placed, so a later rate change cannot rewrite history.
 */

$installer = $this;
$installer->startSetup();

$installer->run("

DROP TABLE IF EXISTS `{$installer->getTable('ysrtech_purchaseorder/receipt_item')}`;
DROP TABLE IF EXISTS `{$installer->getTable('ysrtech_purchaseorder/receipt')}`;
DROP TABLE IF EXISTS `{$installer->getTable('ysrtech_purchaseorder/item')}`;
DROP TABLE IF EXISTS `{$installer->getTable('ysrtech_purchaseorder/order')}`;
DROP TABLE IF EXISTS `{$installer->getTable('ysrtech_purchaseorder/supplier')}`;

CREATE TABLE `{$installer->getTable('ysrtech_purchaseorder/supplier')}` (
    `supplier_id`     int(11) unsigned NOT NULL auto_increment,
    `code`            varchar(64) NOT NULL,
    `name`            varchar(255) NOT NULL,
    `contact_name`    varchar(255),
    `email`           varchar(255),
    `phone`           varchar(64),
    `street`          varchar(500),
    `city`            varchar(255),
    `region`          varchar(255),
    `postcode`        varchar(64),
    `country_id`      varchar(4),
    `currency_code`   varchar(3) NOT NULL default 'USD',
    `lead_time_days`  smallint(5) unsigned,
    `payment_terms`   varchar(255),
    `notes`           text,
    `is_active`       tinyint(1) NOT NULL default 1,
    `created_at`      datetime,
    `updated_at`      datetime,
    PRIMARY KEY (`supplier_id`),
    UNIQUE KEY `UNQ_YSRTECH_PO_SUPPLIER_CODE` (`code`),
    KEY `IDX_YSRTECH_PO_SUPPLIER_NAME` (`name`),
    KEY `IDX_YSRTECH_PO_SUPPLIER_ACTIVE` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE `{$installer->getTable('ysrtech_purchaseorder/order')}` (
    `po_id`               int(11) unsigned NOT NULL auto_increment,
    `increment_id`        varchar(50) NOT NULL,
    `supplier_id`         int(11) unsigned NOT NULL,
    `status`              varchar(32) NOT NULL default 'draft',
    `currency_code`       varchar(3) NOT NULL,
    `base_currency_code`  varchar(3) NOT NULL,
    `exchange_rate`       decimal(20,10) NOT NULL default 1,
    `ordered_at`          datetime,
    `expected_at`         date,
    `reference`           varchar(255),
    `notes`               text,
    `allocation_method`   varchar(16) NOT NULL default 'value',
    `subtotal`            decimal(20,4) NOT NULL default 0,
    `freight_cost`        decimal(20,4) NOT NULL default 0,
    `duty_cost`           decimal(20,4) NOT NULL default 0,
    `handling_cost`       decimal(20,4) NOT NULL default 0,
    `other_cost`          decimal(20,4) NOT NULL default 0,
    `grand_total`         decimal(20,4) NOT NULL default 0,
    `base_subtotal`       decimal(20,4) NOT NULL default 0,
    `base_grand_total`    decimal(20,4) NOT NULL default 0,
    `created_by`          varchar(255),
    `created_at`          datetime,
    `updated_at`          datetime,
    `closed_at`           datetime,
    PRIMARY KEY (`po_id`),
    UNIQUE KEY `UNQ_YSRTECH_PO_ORDER_INCREMENT` (`increment_id`),
    KEY `IDX_YSRTECH_PO_ORDER_SUPPLIER` (`supplier_id`),
    KEY `IDX_YSRTECH_PO_ORDER_STATUS` (`status`),
    KEY `IDX_YSRTECH_PO_ORDER_EXPECTED` (`expected_at`),
    CONSTRAINT `FK_YSRTECH_PO_ORDER_SUPPLIER` FOREIGN KEY (`supplier_id`)
        REFERENCES `{$installer->getTable('ysrtech_purchaseorder/supplier')}` (`supplier_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE `{$installer->getTable('ysrtech_purchaseorder/item')}` (
    `item_id`               int(11) unsigned NOT NULL auto_increment,
    `po_id`                 int(11) unsigned NOT NULL,
    `product_id`            int(11) unsigned,
    `sku`                   varchar(255) NOT NULL,
    `name`                  varchar(255),
    `qty_ordered`           decimal(12,4) NOT NULL default 0,
    `qty_received`          decimal(12,4) NOT NULL default 0,
    `qty_canceled`          decimal(12,4) NOT NULL default 0,
    `unit_cost`             decimal(20,4) NOT NULL default 0,
    `row_total`             decimal(20,4) NOT NULL default 0,
    `landed_unit_cost`      decimal(20,4) NOT NULL default 0,
    `base_unit_cost`        decimal(20,4) NOT NULL default 0,
    `base_landed_unit_cost` decimal(20,4) NOT NULL default 0,
    `position`              smallint(5) unsigned NOT NULL default 0,
    `notes`                 varchar(500),
    PRIMARY KEY (`item_id`),
    KEY `IDX_YSRTECH_PO_ITEM_PO` (`po_id`),
    KEY `IDX_YSRTECH_PO_ITEM_PRODUCT` (`product_id`),
    KEY `IDX_YSRTECH_PO_ITEM_SKU` (`sku`),
    CONSTRAINT `FK_YSRTECH_PO_ITEM_ORDER` FOREIGN KEY (`po_id`)
        REFERENCES `{$installer->getTable('ysrtech_purchaseorder/order')}` (`po_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE `{$installer->getTable('ysrtech_purchaseorder/receipt')}` (
    `po_receipt_id`      int(11) unsigned NOT NULL auto_increment,
    `po_id`              int(11) unsigned NOT NULL,
    `stock_receipt_id`   int(11) unsigned,
    `received_at`        datetime,
    `received_by`        varchar(255),
    `notes`              text,
    PRIMARY KEY (`po_receipt_id`),
    KEY `IDX_YSRTECH_PO_RECEIPT_PO` (`po_id`),
    KEY `IDX_YSRTECH_PO_RECEIPT_STOCK` (`stock_receipt_id`),
    CONSTRAINT `FK_YSRTECH_PO_RECEIPT_ORDER` FOREIGN KEY (`po_id`)
        REFERENCES `{$installer->getTable('ysrtech_purchaseorder/order')}` (`po_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE `{$installer->getTable('ysrtech_purchaseorder/receipt_item')}` (
    `receipt_item_id` int(11) unsigned NOT NULL auto_increment,
    `po_receipt_id`   int(11) unsigned NOT NULL,
    `po_item_id`      int(11) unsigned NOT NULL,
    `qty`             decimal(12,4) NOT NULL default 0,
    PRIMARY KEY (`receipt_item_id`),
    KEY `IDX_YSRTECH_PO_RECEIPT_ITEM_RECEIPT` (`po_receipt_id`),
    KEY `IDX_YSRTECH_PO_RECEIPT_ITEM_ITEM` (`po_item_id`),
    CONSTRAINT `FK_YSRTECH_PO_RECEIPT_ITEM_RECEIPT` FOREIGN KEY (`po_receipt_id`)
        REFERENCES `{$installer->getTable('ysrtech_purchaseorder/receipt')}` (`po_receipt_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `FK_YSRTECH_PO_RECEIPT_ITEM_ITEM` FOREIGN KEY (`po_item_id`)
        REFERENCES `{$installer->getTable('ysrtech_purchaseorder/item')}` (`item_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

");

$installer->endSetup();
