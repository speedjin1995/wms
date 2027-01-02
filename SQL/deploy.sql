-- 09/01/2026 --
CREATE TABLE `grades` (
  `id` int(11) NOT NULL,
  `units` varchar(5) NOT NULL,
  `customer` int(5) NOT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

ALTER TABLE `grades` ADD PRIMARY KEY (`id`);

ALTER TABLE `grades` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `products` ADD `pricing_type` VARCHAR(10) NULL AFTER `remark`;

CREATE TABLE `product_customers` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `pricing_type` varchar(10) DEFAULT NULL,
  `price` varchar(50) DEFAULT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

ALTER TABLE `product_customers` ADD PRIMARY KEY (`id`);

ALTER TABLE `product_customers` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- 11/01/2026 --
ALTER TABLE `users` CHANGE `baudrate` `baudrate` VARCHAR(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NULL;

ALTER TABLE `users` CHANGE `databits` `databits` VARCHAR(5) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NULL;

ALTER TABLE `users` CHANGE `parity` `parity` VARCHAR(5) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NULL;

ALTER TABLE `users` CHANGE `stopbits` `stopbits` VARCHAR(5) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NULL;

-- 12/01/2026 --
ALTER TABLE `companies` ADD `parent` INT(11) NULL AFTER `products`;

CREATE TABLE `product_grades` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `grade_id` int(11) NOT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

ALTER TABLE `product_grades` ADD PRIMARY KEY (`id`);

ALTER TABLE `product_grades` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `customers` ADD `parent` INT(11) NULL AFTER `pic`;

ALTER TABLE `supplies` ADD `parent` INT(11) NULL AFTER `pic`;

-- 16/01/2026 --
ALTER TABLE `companies` ADD `packages` TEXT NOT NULL DEFAULT '[]' AFTER `products`;

-- 18/01/2026 --
ALTER TABLE `wholesales` ADD `delete_reason` TEXT NULL AFTER `deleted`;

-- 02/02/2026 --
ALTER TABLE `wholesales` ADD `modified_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `end_time`, ADD `modified_by` VARCHAR(10) NULL AFTER `modified_at`;

CREATE TABLE `wholesales_log` (
  `id` int(10) NOT NULL,
  `wholesale_id` int(10) NOT NULL,
  `serial_no` varchar(30) DEFAULT NULL,
  `po_no` varchar(50) DEFAULT NULL,
  `security_bills` varchar(15) DEFAULT NULL,
  `status` varchar(10) DEFAULT NULL,
  `customer` varchar(10) DEFAULT NULL,
  `supplier` varchar(10) DEFAULT NULL,
  `product` varchar(50) DEFAULT NULL,
  `package` text DEFAULT NULL,
  `vehicle_no` varchar(15) DEFAULT NULL,
  `driver` text DEFAULT NULL,
  `driver_ic` text DEFAULT NULL,
  `other_customer` varchar(100) DEFAULT NULL,
  `other_supplier` varchar(100) DEFAULT NULL,
  `units` varchar(10) DEFAULT NULL,
  `weight_details` text DEFAULT '[]',
  `reject_details` text DEFAULT '[]',
  `total_item` varchar(10) NOT NULL DEFAULT '0',
  `total_weight` varchar(10) NOT NULL DEFAULT '0.0',
  `total_reject` varchar(10) NOT NULL DEFAULT '0.0',
  `total_price` varchar(10) NOT NULL DEFAULT '0.00',
  `remark` text DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `created_by` varchar(30) DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `checked_by` varchar(30) DEFAULT NULL,
  `company` int(5) DEFAULT NULL,
  `weighted_by` varchar(30) DEFAULT NULL,
  `indicator` varchar(30) DEFAULT NULL,
  `deleted` int(3) NOT NULL DEFAULT 0,
  `delete_reason` text DEFAULT NULL,
  `action_id` varchar(5) NOT NULL,
  `action_by` varchar(15) NOT NULL,
  `event_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

ALTER TABLE `wholesales_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `wholesales_log` MODIFY `id` int(10) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WHOLESALES` AFTER INSERT ON `wholesales` FOR EACH ROW INSERT INTO wholesales_log (
    wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, remark, created_datetime, created_by, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WHOLESALES` BEFORE UPDATE ON `wholesales` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO wholesales_log (
        wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, remark, created_datetime, created_by, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

CREATE TABLE `Weight_Log` (
  `id` int(11) NOT NULL,
  `weight_id` int(11) NOT NULL,
  `transaction_id` varchar(100) NOT NULL,
  `transaction_status` varchar(100) NOT NULL,
  `weight_type` varchar(100) NOT NULL,
  `customer_type` varchar(100) DEFAULT NULL,
  `transaction_date` datetime NOT NULL,
  `lorry_plate_no1` varchar(100) DEFAULT NULL,
  `lorry_plate_no2` varchar(100) DEFAULT NULL,
  `supplier_weight` varchar(100) DEFAULT NULL,
  `order_weight` varchar(100) DEFAULT NULL,
  `plant_code` varchar(50) DEFAULT NULL,
  `plant_name` varchar(50) DEFAULT NULL,
  `site_code` varchar(50) DEFAULT NULL,
  `site_name` varchar(100) DEFAULT NULL,
  `agent_code` varchar(50) DEFAULT NULL,
  `agent_name` varchar(50) DEFAULT NULL,
  `customer_code` varchar(50) DEFAULT NULL,
  `customer_name` varchar(50) DEFAULT NULL,
  `supplier_code` varchar(50) DEFAULT NULL,
  `supplier_name` varchar(50) DEFAULT NULL,
  `product_code` varchar(50) DEFAULT NULL,
  `product_name` varchar(50) DEFAULT NULL,
  `product_description` varchar(150) DEFAULT NULL,
  `ex_del` varchar(5) DEFAULT 'EX',
  `raw_mat_code` varchar(50) DEFAULT NULL,
  `raw_mat_name` varchar(100) DEFAULT NULL,
  `container_no` varchar(50) DEFAULT NULL,
  `invoice_no` varchar(50) DEFAULT NULL,
  `seal_no` varchar(50) DEFAULT NULL,
  `container_no2` varchar(50) DEFAULT NULL,
  `seal_no2` varchar(50) DEFAULT NULL,
  `purchase_order` varchar(50) DEFAULT NULL,
  `delivery_no` varchar(50) DEFAULT NULL,
  `transporter_code` varchar(50) DEFAULT NULL,
  `transporter` varchar(50) DEFAULT NULL,
  `driver_name` varchar(100) DEFAULT NULL,
  `driver_code` varchar(100) DEFAULT NULL,
  `destination_code` varchar(50) DEFAULT NULL,
  `destination` varchar(100) DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `gross_weight1` varchar(100) DEFAULT NULL,
  `gross_weight1_date` datetime DEFAULT NULL,
  `gross_weight_by1` varchar(50) DEFAULT NULL,
  `tare_weight1` varchar(100) DEFAULT NULL,
  `tare_weight1_date` datetime DEFAULT NULL,
  `tare_weight_by1` varchar(50) DEFAULT NULL,
  `nett_weight1` varchar(100) NOT NULL,
  `lorry_no2_weight` varchar(100) DEFAULT NULL,
  `empty_container2_weight` varchar(100) DEFAULT NULL,
  `replacement_container` varchar(100) DEFAULT NULL,
  `gross_weight2` varchar(100) DEFAULT NULL,
  `gross_weight2_date` datetime DEFAULT NULL,
  `gross_weight_by2` varchar(50) DEFAULT NULL,
  `tare_weight2` varchar(100) DEFAULT NULL,
  `tare_weight2_date` datetime DEFAULT NULL,
  `tare_weight_by2` varchar(50) DEFAULT NULL,
  `nett_weight2` varchar(100) DEFAULT NULL,
  `reduce_weight` varchar(100) NOT NULL DEFAULT '0',
  `final_weight` varchar(150) DEFAULT NULL,
  `weight_different` varchar(100) DEFAULT NULL,
  `weight_different_perc` varchar(50) DEFAULT NULL,
  `is_complete` varchar(100) NOT NULL DEFAULT 'N',
  `is_cancel` varchar(100) NOT NULL DEFAULT 'N',
  `is_approved` varchar(3) NOT NULL DEFAULT 'Y',
  `manual_weight` varchar(100) NOT NULL DEFAULT 'N',
  `indicator_id` varchar(100) DEFAULT NULL,
  `weighbridge_id` varchar(100) DEFAULT NULL,
  `created_date` datetime NOT NULL DEFAULT current_timestamp(),
  `indicator_id_2` varchar(50) DEFAULT NULL,
  `unit_price` varchar(10) DEFAULT NULL,
  `sub_total` varchar(10) NOT NULL DEFAULT '0.00',
  `sst` varchar(10) NOT NULL DEFAULT '0.00',
  `total_price` varchar(10) NOT NULL DEFAULT '0.00',
  `load_drum` varchar(4) DEFAULT NULL,
  `no_of_drum` int(100) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 0,
  `approved_by` int(5) DEFAULT NULL,
  `approved_reason` text DEFAULT NULL,
  `cancelled_reason` text DEFAULT NULL,
  `company` int(10) NOT NULL,
  `records_type` varchar(30) NOT NULL DEFAULT 'weighbridge',
  `action_id` varchar(5) NOT NULL,
  `action_by` varchar(15) NOT NULL,
  `event_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `Weight_Log` ADD PRIMARY KEY (`id`);

ALTER TABLE `Weight_Log` MODIFY `id` int(10) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WEIGHT` AFTER INSERT ON `Weight` FOR EACH ROW INSERT INTO Weight_Log (
    weight_id, transaction_id, transaction_status, weight_type, customer_type, transaction_date, lorry_plate_no1, lorry_plate_no2, supplier_weight, order_weight, plant_code, plant_name, site_code, site_name, agent_code, agent_name, customer_code, customer_name, supplier_code, supplier_name, product_code, product_name, product_description, ex_del, raw_mat_code, raw_mat_name, container_no, invoice_no, seal_no, container_no2, seal_no2, purchase_order, delivery_no, transporter_code, transporter, driver_name, driver_code, destination_code, destination, remarks, gross_weight1, gross_weight1_date, gross_weight_by1, tare_weight1, tare_weight1_date, tare_weight_by1, nett_weight1, lorry_no2_weight, empty_container2_weight, replacement_container, gross_weight2, gross_weight2_date, gross_weight_by2, tare_weight2, tare_weight2_date, tare_weight_by2, nett_weight2, reduce_weight, final_weight, weight_different, weight_different_perc, is_complete, is_cancel, is_approved, manual_weight, indicator_id, weighbridge_id, created_date, indicator_id_2, unit_price, sub_total, sst, total_price, load_drum, no_of_drum, status, approved_by, approved_reason, cancelled_reason, company, records_type, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.transaction_id, NEW.transaction_status, NEW.weight_type, NEW.customer_type, NEW.transaction_date, NEW.lorry_plate_no1, NEW.lorry_plate_no2, NEW.supplier_weight, NEW.order_weight, NEW.plant_code, NEW.plant_name, NEW.site_code, NEW.site_name, NEW.agent_code, NEW.agent_name, NEW.customer_code, NEW.customer_name, NEW.supplier_code, NEW.supplier_name, NEW.product_code, NEW.product_name, NEW.product_description, NEW.ex_del, NEW.raw_mat_code, NEW.raw_mat_name, NEW.container_no, NEW.invoice_no, NEW.seal_no, NEW.container_no2, NEW.seal_no2, NEW.purchase_order, NEW.delivery_no, NEW.transporter_code, NEW.transporter, NEW.driver_name, NEW.driver_code, NEW.destination_code, NEW.destination, NEW.remarks, NEW.gross_weight1, NEW.gross_weight1_date, NEW.gross_weight_by1, NEW.tare_weight1, NEW.tare_weight1_date, NEW.tare_weight_by1, NEW.nett_weight1, NEW.lorry_no2_weight, NEW.empty_container2_weight, NEW.replacement_container, NEW.gross_weight2, NEW.gross_weight2_date, NEW.gross_weight_by2, NEW.tare_weight2, NEW.tare_weight2_date, NEW.tare_weight_by2, NEW.nett_weight2, NEW.reduce_weight, NEW.final_weight, NEW.weight_different, NEW.weight_different_perc, NEW.is_complete, NEW.is_cancel, NEW.is_approved, NEW.manual_weight, NEW.indicator_id, NEW.weighbridge_id, NEW.created_date, NEW.indicator_id_2, NEW.unit_price, NEW.sub_total, NEW.sst, NEW.total_price, NEW.load_drum, NEW.no_of_drum, NEW.status, NEW.approved_by, NEW.approved_reason, NEW.cancelled_reason, NEW.company, NEW.records_type, 1, NEW.created_by, NEW.created_date
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WEIGHT` BEFORE UPDATE ON `Weight` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.status = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO Weight_Log (
        weight_id, transaction_id, transaction_status, weight_type, customer_type, transaction_date, lorry_plate_no1, lorry_plate_no2, supplier_weight, order_weight, plant_code, plant_name, site_code, site_name, agent_code, agent_name, customer_code, customer_name, supplier_code, supplier_name, product_code, product_name, product_description, ex_del, raw_mat_code, raw_mat_name, container_no, invoice_no, seal_no, container_no2, seal_no2, purchase_order, delivery_no, transporter_code, transporter, driver_name, driver_code, destination_code, destination, remarks, gross_weight1, gross_weight1_date, gross_weight_by1, tare_weight1, tare_weight1_date, tare_weight_by1, nett_weight1, lorry_no2_weight, empty_container2_weight, replacement_container, gross_weight2, gross_weight2_date, gross_weight_by2, tare_weight2, tare_weight2_date, tare_weight_by2, nett_weight2, reduce_weight, final_weight, weight_different, weight_different_perc, is_complete, is_cancel, is_approved, manual_weight, indicator_id, weighbridge_id, created_date, indicator_id_2, unit_price, sub_total, sst, total_price, load_drum, no_of_drum, status, approved_by, approved_reason, cancelled_reason, company, records_type, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.transaction_id, NEW.transaction_status, NEW.weight_type, NEW.customer_type, NEW.transaction_date, NEW.lorry_plate_no1, NEW.lorry_plate_no2, NEW.supplier_weight, NEW.order_weight, NEW.plant_code, NEW.plant_name, NEW.site_code, NEW.site_name, NEW.agent_code, NEW.agent_name, NEW.customer_code, NEW.customer_name, NEW.supplier_code, NEW.supplier_name, NEW.product_code, NEW.product_name, NEW.product_description, NEW.ex_del, NEW.raw_mat_code, NEW.raw_mat_name, NEW.container_no, NEW.invoice_no, NEW.seal_no, NEW.container_no2, NEW.seal_no2, NEW.purchase_order, NEW.delivery_no, NEW.transporter_code, NEW.transporter, NEW.driver_name, NEW.driver_code, NEW.destination_code, NEW.destination, NEW.remarks, NEW.gross_weight1, NEW.gross_weight1_date, NEW.gross_weight_by1, NEW.tare_weight1, NEW.tare_weight1_date, NEW.tare_weight_by1, NEW.nett_weight1, NEW.lorry_no2_weight, NEW.empty_container2_weight, NEW.replacement_container, NEW.gross_weight2, NEW.gross_weight2_date, NEW.gross_weight_by2, NEW.tare_weight2, NEW.tare_weight2_date, NEW.tare_weight_by2, NEW.nett_weight2, NEW.reduce_weight, NEW.final_weight, NEW.weight_different, NEW.weight_different_perc, NEW.is_complete, NEW.is_cancel, NEW.is_approved, NEW.manual_weight, NEW.indicator_id, NEW.weighbridge_id, NEW.created_date, NEW.indicator_id_2, NEW.unit_price, NEW.sub_total, NEW.sst, NEW.total_price, NEW.load_drum, NEW.no_of_drum, NEW.status, NEW.approved_by, NEW.approved_reason, NEW.cancelled_reason, NEW.company, NEW.records_type, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

-- 05/02/2026 --
ALTER TABLE `vehicles` ADD `vehicle_weight` VARCHAR(50) NULL AFTER `veh_number`;

-- 07/02/2026 --
ALTER TABLE `users` ADD `allow_edit` VARCHAR(1) NOT NULL DEFAULT 'Y' AFTER `stopbits`, ADD `allow_delete` VARCHAR(1) NOT NULL DEFAULT 'Y' AFTER `allow_edit`;

ALTER TABLE `users` ADD `languages` VARCHAR(5) NOT NULL DEFAULT 'en' AFTER `allow_delete`;

ALTER TABLE `message_resource` ADD `ja` TEXT NULL AFTER `ne`, ADD `company` INT(11) NOT NULL AFTER `ja`;

-- 27/02/2026 --
ALTER TABLE `grades` CHANGE `units` `units` VARCHAR(15) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL;

-- 05/04/2026 --
ALTER TABLE `companies` ADD `company_logo` INT(11) NULL AFTER `sst`;

CREATE TABLE `files` (
  `id` int(11) NOT NULL,
  `filename` text NOT NULL,
  `filepath` text NOT NULL,
  `method` varchar(50) NOT NULL,
  `company` int(11) NOT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

ALTER TABLE `files` ADD PRIMARY KEY (`id`);

ALTER TABLE `files` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

INSERT INTO `roles` (`id`, `role_code`, `role_name`, `deleted`) VALUES ('4', 'SADMIN', 'Super Admin', '0')

UPDATE `users` SET `role_code` = 'SADMIN' WHERE `users`.`id` = 2;

UPDATE `users` SET `role_code` = 'SADMIN' WHERE `users`.`id` = 40;

ALTER TABLE `companies` ADD `include_price` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `company_logo`, ADD `include_photo` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `include_price`, ADD `include_barcode` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `include_photo`;

ALTER TABLE `companies` ADD `photo_upload_mode` VARCHAR(50) NOT NULL DEFAULT 'local' AFTER `include_barcode`;

-- 08/04/2026 --
INSERT INTO `companies` (`id`, `reg_no`, `name`, `address`, `address2`, `address3`, `address4`, `phone`, `fax`, `email`, `products`, `packages`, `parent`, `sst`, `company_logo`, `include_price`, `include_photo`, `include_barcode`, `photo_upload_mode`, `deleted`) VALUES
(0, 'test', 'Synctronix WMS', 'test', NULL, NULL, NULL, '018-7894562', NULL, 'test@test.com', '[\"wholesale\",\"fruits\",\"industrial\",\"second_remarks\"]', '[\"M\",\"P\"]', NULL, 'N', NULL, 'Y', 'Y', 'Y', 'local', '0');

UPDATE `companies` SET `id` = 0 WHERE `name` = 'Synctronix WMS';

ALTER TABLE `companies` ADD `include_sec_remark` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `include_barcode`;

-- 10/04/2026 --
ALTER TABLE `product_grades` ADD `pricing_type` VARCHAR(10) NULL AFTER `grade_id`, ADD `price` VARCHAR(100) NULL AFTER `pricing_type`;

ALTER TABLE `customers` ADD `is_manual` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `customer`;

ALTER TABLE `supplies` ADD `is_manual` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `customer`;

ALTER TABLE `products` ADD `is_manual` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `customer`;

ALTER TABLE `drivers` ADD `is_manual` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `customer`;

ALTER TABLE `vehicles` ADD `is_manual` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `customer`;

ALTER TABLE `grades` ADD `is_manual` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `customer`;

CREATE TABLE `food_packaging` (
  `id` int(10) NOT NULL,
  `serial_no` varchar(30) NOT NULL,
  `po_no` varchar(50) DEFAULT NULL,
  `security_bills` varchar(15) DEFAULT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'SALES',
  `customer` varchar(10) DEFAULT NULL,
  `supplier` varchar(10) DEFAULT NULL,
  `product` varchar(50) DEFAULT NULL,
  `package` text DEFAULT NULL,
  `vehicle_no` varchar(15) NOT NULL,
  `driver` text DEFAULT NULL,
  `driver_ic` text DEFAULT NULL,
  `other_customer` varchar(100) DEFAULT NULL,
  `other_supplier` varchar(100) DEFAULT NULL,
  `units` varchar(10) DEFAULT NULL,
  `weight_details` text DEFAULT '[]',
  `reject_details` text DEFAULT '[]',
  `total_item` varchar(10) NOT NULL DEFAULT '0',
  `total_weight` varchar(10) NOT NULL DEFAULT '0.0',
  `total_reject` varchar(10) NOT NULL DEFAULT '0.0',
  `total_price` varchar(10) NOT NULL DEFAULT '0.00',
  `remark` text DEFAULT NULL,
  `remarks2` text DEFAULT NULL,
  `created_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(30) NOT NULL,
  `end_time` datetime DEFAULT NULL,
  `modified_at` datetime DEFAULT current_timestamp(),
  `modified_by` varchar(10) DEFAULT NULL,
  `checked_by` varchar(30) DEFAULT NULL,
  `company` int(5) DEFAULT NULL,
  `weighted_by` varchar(30) DEFAULT NULL,
  `indicator` varchar(30) DEFAULT NULL,
  `deleted` int(3) NOT NULL DEFAULT 0,
  `delete_reason` text DEFAULT NULL,
  `records_type` varchar(15) NOT NULL DEFAULT 'wholesales'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `food_packaging_log` (
  `id` int(10) NOT NULL,
  `food_packaging_id` int(10) NOT NULL,
  `serial_no` varchar(30) DEFAULT NULL,
  `po_no` varchar(50) DEFAULT NULL,
  `security_bills` varchar(15) DEFAULT NULL,
  `status` varchar(10) DEFAULT NULL,
  `customer` varchar(10) DEFAULT NULL,
  `supplier` varchar(10) DEFAULT NULL,
  `product` varchar(50) DEFAULT NULL,
  `package` text DEFAULT NULL,
  `vehicle_no` varchar(15) DEFAULT NULL,
  `driver` text DEFAULT NULL,
  `driver_ic` text DEFAULT NULL,
  `other_customer` varchar(100) DEFAULT NULL,
  `other_supplier` varchar(100) DEFAULT NULL,
  `units` varchar(10) DEFAULT NULL,
  `weight_details` text DEFAULT '[]',
  `reject_details` text DEFAULT '[]',
  `total_item` varchar(10) NOT NULL DEFAULT '0',
  `total_weight` varchar(10) NOT NULL DEFAULT '0.0',
  `total_reject` varchar(10) NOT NULL DEFAULT '0.0',
  `total_price` varchar(10) NOT NULL DEFAULT '0.00',
  `remark` text DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `created_by` varchar(30) DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `checked_by` varchar(30) DEFAULT NULL,
  `company` int(5) DEFAULT NULL,
  `weighted_by` varchar(30) DEFAULT NULL,
  `indicator` varchar(30) DEFAULT NULL,
  `deleted` int(3) NOT NULL DEFAULT 0,
  `delete_reason` text DEFAULT NULL,
  `action_id` varchar(5) NOT NULL,
  `action_by` varchar(15) NOT NULL,
  `event_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

DELIMITER $$
CREATE TRIGGER `TRG_INS_FOOD_PACKAGING` AFTER INSERT ON `food_packaging` FOR EACH ROW INSERT INTO food_packaging_log (
    food_packaging_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, remark, created_datetime, created_by, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$

CREATE TRIGGER `TRG_UPD_FOOD_PACKAGING` BEFORE UPDATE ON `food_packaging` FOR EACH ROW BEGIN
    DECLARE action_value INT;
    DECLARE action_by_value VARCHAR(255);

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- If modified_by is NULL, use 'SYSTEM'
    SET action_by_value = IFNULL(NEW.modified_by, 'SYSTEM');

    INSERT INTO food_packaging_log (
        food_packaging_id,
        serial_no,
        po_no,
        security_bills,
        status,
        customer,
        supplier,
        product,
        package,
        vehicle_no,
        driver,
        driver_ic,
        other_customer,
        other_supplier,
        units,
        weight_details,
        reject_details,
        total_item,
        total_weight,
        total_reject,
        total_price,
        remark,
        created_datetime,
        created_by,
        end_time,
        checked_by,
        company,
        weighted_by,
        indicator,
        deleted,
        delete_reason,
        action_id,
        action_by,
        event_date
    ) 
    VALUES (
        NEW.id,
        NEW.serial_no,
        NEW.po_no,
        NEW.security_bills,
        NEW.status,
        NEW.customer,
        NEW.supplier,
        NEW.product,
        NEW.package,
        NEW.vehicle_no,
        NEW.driver,
        NEW.driver_ic,
        NEW.other_customer,
        NEW.other_supplier,
        NEW.units,
        NEW.weight_details,
        NEW.reject_details,
        NEW.total_item,
        NEW.total_weight,
        NEW.total_reject,
        NEW.total_price,
        NEW.remark,
        NEW.created_datetime,
        NEW.created_by,
        NEW.end_time,
        NEW.checked_by,
        NEW.company,
        NEW.weighted_by,
        NEW.indicator,
        NEW.deleted,
        NEW.delete_reason,
        action_value,
        action_by_value,
        NOW()
    );
END
$$
DELIMITER ;

ALTER TABLE `food_packaging`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `food_packaging`
  MODIFY `id` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `food_packaging_log`
  ADD PRIMARY KEY (`id`);
  
ALTER TABLE `food_packaging_log`
  MODIFY `id` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `companies` ADD `pricing_mode` VARCHAR(15) NOT NULL DEFAULT 'Standard' AFTER `include_sec_remark`;

ALTER TABLE `companies` ADD `wholesale_mode` VARCHAR(15) NOT NULL DEFAULT 'Standard' AFTER `pricing_mode`;

-- 26/04/2026 (SKY)--
ALTER TABLE `customers` ADD `fax` VARCHAR(100) NULL AFTER `pic`;

ALTER TABLE `customers` ADD `billing_name` VARCHAR(100) NULL AFTER `fax`, ADD `billing_address` TEXT NULL AFTER `billing_name`, ADD `billing_address2` TEXT NULL AFTER `billing_address`, ADD `billing_address3` TEXT NULL AFTER `billing_address2`, ADD `billing_address4` TEXT NULL AFTER `billing_address3`, ADD `billing_state` INT(5) NULL AFTER `billing_address4`, ADD `billing_pic` VARCHAR(50) NULL AFTER `billing_state`, ADD `billing_phone` VARCHAR(50) NULL AFTER `billing_pic`, ADD `billing_fax` VARCHAR(50) NULL AFTER `billing_phone`;

ALTER TABLE `customers` CHANGE `reg_no` `reg_no` TEXT CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NULL DEFAULT NULL;

ALTER TABLE `supplies` ADD `fax` VARCHAR(100) NULL AFTER `pic`;

ALTER TABLE `supplies` ADD `billing_name` VARCHAR(100) NULL AFTER `fax`, ADD `billing_address` TEXT NULL AFTER `billing_name`, ADD `billing_address2` TEXT NULL AFTER `billing_address`, ADD `billing_address3` TEXT NULL AFTER `billing_address2`, ADD `billing_address4` TEXT NULL AFTER `billing_address3`, ADD `billing_state` INT(5) NULL AFTER `billing_address4`, ADD `billing_pic` VARCHAR(50) NULL AFTER `billing_state`, ADD `billing_phone` VARCHAR(50) NULL AFTER `billing_pic`, ADD `billing_fax` VARCHAR(50) NULL AFTER `billing_phone`;

ALTER TABLE `supplies` CHANGE `reg_no` `reg_no` TEXT CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NULL DEFAULT NULL;

-- 02/05/2026 --
ALTER TABLE `companies` ADD `pulp_and_paste_mode` VARCHAR(15) NOT NULL DEFAULT 'Portrait' AFTER `wholesale_mode`;

ALTER TABLE `companies` ADD `waste_mode` VARCHAR(15) NOT NULL DEFAULT 'Portrait' AFTER `pulp_and_paste_mode`;

ALTER TABLE `users` ADD `allow_add` VARCHAR(1) NOT NULL DEFAULT 'Y' AFTER `stopbits`;

ALTER TABLE `products` ADD `range_set` INT(1) NOT NULL DEFAULT '0' AFTER `is_manual`, ADD `ok_weight` VARCHAR(100) NULL AFTER `range_set`, ADD `ok_weight_unit` INT(11) NULL AFTER `ok_weight`, ADD `lo_weight` VARCHAR(100) NULL AFTER `ok_weight_unit`, ADD `lo_weight_unit` INT(11) NULL AFTER `lo_weight`, ADD `hi_weight` VARCHAR(100) NULL AFTER `lo_weight_unit`, ADD `hi_weight_unit` INT(11) NULL AFTER `hi_weight`;

-- 07/05/2026 --
CREATE TABLE `running_no_setup` (
  `id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `module` varchar(100) NOT NULL,
  `transaction_status` varchar(100) NOT NULL,
  `name` varchar(100) NOT NULL,
  `value` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 08/05/2026 --
CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `customer` int(11) NOT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `categories` ADD PRIMARY KEY (`id`);
ALTER TABLE `categories` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `packaging` (
  `id` int(11) NOT NULL,
  `packaging_name` varchar(100) NOT NULL,
  `customer` int(11) NOT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `packaging` ADD PRIMARY KEY (`id`);
ALTER TABLE `packaging` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

INSERT INTO `packaging` (`id`, `packaging_name`, `customer`, `deleted`) VALUES
(1, 'Box', 10, 0),
(2, 'KG', 10, 0);

ALTER TABLE `products` ADD `packaging` INT(11) NULL AFTER `hi_weight_unit`, ADD `category` INT(11) NULL AFTER `packaging`;

ALTER TABLE `products` ADD `product_image` TEXT NULL AFTER `category`;

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `receipt_no` varchar(100) DEFAULT NULL,
  `subtotal` varchar(100) DEFAULT NULL,
  `tax` varchar(50) DEFAULT NULL,
  `tax_amount` varchar(100) DEFAULT NULL,
  `discount` varchar(100) DEFAULT NULL,
  `total_price` varchar(100) DEFAULT NULL,
  `payment_method` varchar(30) DEFAULT NULL,
  `status` int(1) NOT NULL DEFAULT 0,
  `company` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_datetime` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `sales` ADD PRIMARY KEY (`id`);
  
ALTER TABLE `sales` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `sales_cart` (
  `id` int(11) NOT NULL,
  `sales_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `weight` varchar(100) NOT NULL,
  `price` varchar(100) NOT NULL,
  `total_price` VARCHAR(100) NOT NULL,
  `status` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `sales_cart` ADD PRIMARY KEY (`id`);

ALTER TABLE `sales_cart` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `purchases` (
  `id` int(11) NOT NULL,
  `purchase_no` varchar(100) NOT NULL,
  `total_price` varchar(50) NOT NULL,
  `status` int(1) NOT NULL DEFAULT 0,
  `company` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_datetime` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `purchases` ADD PRIMARY KEY (`id`);
  
ALTER TABLE `purchases` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `purchases_cart` (
  `id` int(11) NOT NULL,
  `purchase_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `weight` varchar(100) NOT NULL,
  `price` varchar(100) NOT NULL,
  `total_price` varchar(100) NOT NULL,
  `status` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `purchases_cart` ADD PRIMARY KEY (`id`);

ALTER TABLE `purchases_cart` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` varchar(100) NOT NULL,
  `status` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `inventory` ADD PRIMARY KEY (`id`);

ALTER TABLE `inventory` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `companies` ADD `packing_mode` VARCHAR(20) NOT NULL DEFAULT 'Food_Packaging' AFTER `waste_mode`;

-- 09/05/2026 --
ALTER TABLE `packaging` ADD `packaging_type` VARCHAR(30) NOT NULL DEFAULT 'original' AFTER `packaging_name`;

CREATE TABLE `statuses` (
  `id` int(11) NOT NULL,
  `module` varchar(100) NOT NULL,
  `status` varchar(100) NOT NULL,
  `prefix` VARCHAR(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `statuses` ADD PRIMARY KEY (`id`);

ALTER TABLE `statuses` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `running_no_setup` CHANGE `id` `id` INT(11) NOT NULL AUTO_INCREMENT, add PRIMARY KEY (`id`);

-- 10/05/2026 --
ALTER TABLE `sales` ADD `payments` TEXT NULL AFTER `payment_method`;

ALTER TABLE `companies` ADD `indicator` INT(11) NULL AFTER `photo_upload_mode`;

ALTER TABLE `sales` ADD `total_paid_amount` VARCHAR(100) NULL AFTER `payments`, ADD `change_amount` VARCHAR(100) NULL AFTER `total_payment_amount`;

ALTER TABLE `packaging` ADD `is_by_weight` VARCHAR(3) NOT NULL DEFAULT 'N' AFTER `packaging_type`;

-- 18/05/2026 --
ALTER TABLE `categories` ADD `module` VARCHAR(50) NOT NULL DEFAULT 'wholesale' AFTER `category_name`;

-- 22/05/2026 --
ALTER TABLE `products` ADD `state` TEXT NULL AFTER `product_image`;

CREATE TABLE `daily_sales_setup` (
  `id` int(11) NOT NULL,
  `module` varchar(50) NOT NULL,
  `state` text NOT NULL,
  `company` int(11) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_datetime` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `daily_sales_setup` ADD PRIMARY KEY (`id`);
  
ALTER TABLE `daily_sales_setup` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `daily_sales_setup_log` (
  `id` int(11) NOT NULL,
  `daily_sales_setup_id` int(11) NOT NULL,
  `module` varchar(50) NOT NULL,
  `state` text NOT NULL,
  `company` int(11) NOT NULL,
  `action_id` varchar(5) NOT NULL,
  `action_by` varchar(15) NOT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `daily_sales_setup_log` ADD PRIMARY KEY (`id`);
  
ALTER TABLE `daily_sales_setup_log` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_DSS` AFTER INSERT ON `daily_sales_setup` FOR EACH ROW 
  INSERT INTO daily_sales_setup_log (
    daily_sales_setup_id, module, state, company, action_id, action_by, event_date
  ) 
  VALUES (
    NEW.id, NEW.module, NEW.state, NEW.company, 1, NEW.created_by, NOW()
  )
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_DSS` BEFORE UPDATE ON `daily_sales_setup` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO daily_sales_setup_log (
      daily_sales_setup_id, module, state, company, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.module, NEW.state, NEW.company, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

ALTER TABLE `companies` ADD `enable_daily_sales_setup` VARCHAR(1) NULL DEFAULT 'N' AFTER `photo_upload_mode`, ADD `daily_sales_modules` TEXT NULL AFTER `enable_daily_sales_setup`;

-- 28/05/2026 --
ALTER TABLE `companies` CHANGE `email` `email` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL;

-- 04/06/2026 --
ALTER TABLE `products` ADD `purchasing_price` TEXT NULL AFTER `price`;
ALTER TABLE `product_customers` ADD `purchasing_price` TEXT NULL AFTER `price`;
ALTER TABLE `product_grades` ADD `purchasing_price` TEXT NULL AFTER `price`;

-- 05/06/2026 --
ALTER TABLE `products` ADD `purchasing_pricing_type` VARCHAR(10) NULL AFTER `price`;
ALTER TABLE `product_customers` ADD `purchasing_pricing_type` VARCHAR(10) NULL AFTER `price`;
ALTER TABLE `product_grades` ADD `purchasing_pricing_type` VARCHAR(10) NULL AFTER `price`;

-- 05/06/2026 (part 2) --
CREATE TABLE `shipment_types` (
  `id` int(11) NOT NULL,
  `shipment_type` varchar(100) NOT NULL,
  `customers` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_datetime` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `shipment_types` ADD PRIMARY KEY (`id`);

ALTER TABLE `shipment_types` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `shipment_types_log` (
  `id` int(11) NOT NULL,
  `shipment_type_id` int(11) NOT NULL,
  `shipment_type` varchar(100) NOT NULL,
  `customers` int(11) NOT NULL,
  `action_id` int(1) NOT NULL,
  `action_by` int(11) NOT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `shipment_types_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `shipment_types_log` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_SHIPMENT_TYPES` AFTER INSERT ON `shipment_types` FOR EACH ROW INSERT INTO shipment_types_log (
  shipment_type_id, shipment_type, customers, action_id, action_by, event_date
) 
VALUES (
  NEW.id, NEW.shipment_type, NEW.customers, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_SHIPMENT_TYPES` BEFORE UPDATE ON `shipment_types` FOR EACH ROW BEGIN
  DECLARE action_value INT;

  IF NEW.deleted = 1 THEN
      SET action_value = 3;
  ELSE
      SET action_value = 2;
  END IF;

  INSERT INTO shipment_types_log (
      shipment_type_id, shipment_type, customers, action_id, action_by, event_date
  ) 
  VALUES (
      NEW.id, NEW.shipment_type, NEW.customers, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

ALTER TABLE `locations` ADD `created_by` INT(11) NOT NULL AFTER `customer`, ADD `created_datetime` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` INT(11) NULL AFTER `created_datetime`, ADD `modified_date` DATETIME on update CURRENT_TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`;

CREATE TABLE `locations_log` (
  `id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `location` varchar(50) NOT NULL,
  `customers` int(11) NOT NULL,
  `action_id` int(1) NOT NULL,
  `action_by` int(11) NOT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

ALTER TABLE `locations_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `locations_log` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_LOCATIONS` AFTER INSERT ON `locations` FOR EACH ROW INSERT INTO locations_log (
  location_id, location, customers, action_id, action_by, event_date
) 
VALUES (
  NEW.id, NEW.locations, NEW.customer, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_LOCATIONS` BEFORE UPDATE ON `locations` FOR EACH ROW BEGIN
  DECLARE action_value INT;

  IF NEW.deleted = 1 THEN
      SET action_value = 3;
  ELSE
      SET action_value = 2;
  END IF;

  INSERT INTO locations_log (
      location_id, location, customers, action_id, action_by, event_date
  ) 
  VALUES (
      NEW.id, NEW.locations, NEW.customer, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

CREATE TABLE `production_lines` (
  `id` int(11) NOT NULL,
  `production_line` varchar(100) NOT NULL,
  `customers` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_datetime` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `production_lines` ADD PRIMARY KEY (`id`);

ALTER TABLE `production_lines` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `production_lines_log` (
  `id` int(11) NOT NULL,
  `production_line_id` int(11) NOT NULL,
  `production_line` varchar(100) NOT NULL,
  `customers` int(11) NOT NULL,
  `action_id` int(1) NOT NULL,
  `action_by` int(11) NOT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `production_lines_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `production_lines_log` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCTION_LINES` AFTER INSERT ON `production_lines` FOR EACH ROW INSERT INTO production_lines_log (
  production_line_id, production_line, customers, action_id, action_by, event_date
) 
VALUES (
  NEW.id, NEW.production_line, NEW.customers, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCTION_LINES` BEFORE UPDATE ON `production_lines` FOR EACH ROW BEGIN
  DECLARE action_value INT;

  IF NEW.deleted = 1 THEN
      SET action_value = 3;
  ELSE
      SET action_value = 2;
  END IF;

  INSERT INTO production_lines_log (
      production_line_id, production_line, customers, action_id, action_by, event_date
  ) 
  VALUES (
      NEW.id, NEW.production_line, NEW.customers, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

-- 06/06/2026 --
CREATE TABLE `grading` (
  `id` int(11) NOT NULL,
  `grading_no` varchar(100) NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime DEFAULT NULL,
  `product_category` int(11) DEFAULT NULL,
  `remark` text DEFAULT NULL,
  `customers` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_date` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_date` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `grading` ADD PRIMARY KEY (`id`);
ALTER TABLE `grading` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `grading_log` (
  `id` int(11) NOT NULL,
  `grading_id` int(11) NOT NULL,
  `grading_no` varchar(100) NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime DEFAULT NULL,
  `product_category` int(11) DEFAULT NULL,
  `remark` text DEFAULT NULL,
  `customers` int(11) NOT NULL,
  `action_id` int(1) NOT NULL,
  `action_by` int(11) NOT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `grading_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `grading_log` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_GRADING` AFTER INSERT ON `grading` FOR EACH ROW INSERT INTO grading_log (
  grading_id, grading_no, start_date, end_date, product_category, remark, customers, action_id, action_by, event_date
) 
VALUES (
  NEW.id, NEW.grading_no, NEW.start_date, NEW.end_date, NEW.product_category, NEW.remark, NEW.customers, 1, NEW.created_by, NEW.created_date
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_GRADING` BEFORE UPDATE ON `grading` FOR EACH ROW BEGIN
  DECLARE action_value INT;

  IF NEW.deleted = 1 THEN
      SET action_value = 3;
  ELSE
      SET action_value = 2;
  END IF;

  INSERT INTO grading_log (
      grading_id, grading_no, start_date, end_date, product_category, remark, customers, action_id, action_by, event_date
  ) 
  VALUES (
      NEW.id, NEW.grading_no, NEW.start_date, NEW.end_date, NEW.product_category, NEW.remark, NEW.customers, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

CREATE TABLE `grading_items` (
  `id` int(11) NOT NULL,
  `grading_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `wholesales_id` int(11) DEFAULT NULL,
  `from_grade` varchar(50) DEFAULT NULL,
  `to_grade` varchar(50) DEFAULT NULL,
  `gross_weight` varchar(100) DEFAULT NULL,
  `tare_weight` varchar(100) DEFAULT NULL,
  `nett_weight` varchar(100) DEFAULT NULL,
  `weighing_time` datetime NOT NULL,
  `photo_path` text DEFAULT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `grading_items` ADD PRIMARY KEY (`id`);

ALTER TABLE `grading_items` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- 06/06/2026 (part02) --
ALTER TABLE `shipment_types` CHANGE `customers` `customer` INT(11) NOT NULL;

ALTER TABLE `shipment_types_log` CHANGE `customers` `customer` INT(11) NOT NULL;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_SHIPMENT_TYPES` AFTER INSERT ON `shipment_types` FOR EACH ROW INSERT INTO shipment_types_log (
  shipment_type_id, shipment_type, customer, action_id, action_by, event_date
) 
VALUES (
  NEW.id, NEW.shipment_type, NEW.customer, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_SHIPMENT_TYPES` BEFORE UPDATE ON `shipment_types` FOR EACH ROW BEGIN
  DECLARE action_value INT;

  IF NEW.deleted = 1 THEN
      SET action_value = 3;
  ELSE
      SET action_value = 2;
  END IF;

  INSERT INTO shipment_types_log (
      shipment_type_id, shipment_type, customer, action_id, action_by, event_date
  ) 
  VALUES (
      NEW.id, NEW.shipment_type, NEW.customer, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

-- 06/06/2026 (part03) --
CREATE TABLE `raw_stock_balance` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `grade` varchar(100) NOT NULL,
  `balance` varchar(100) NOT NULL,
  `company` int(11) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_date` datetime DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modifed_date` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `raw_stock_balance` ADD PRIMARY KEY (`id`);

ALTER TABLE `raw_stock_balance` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `grading` ADD `delete_reason` TEXT NULL AFTER `deleted`;
ALTER TABLE `grading_log` CHANGE `customers` `company` INT(11) NOT NULL;
ALTER TABLE `grading_log` ADD `deleted` int(1) NOT NULL DEFAULT 0 AFTER `company`;
ALTER TABLE `grading_log` ADD `delete_reason` TEXT NULL AFTER `deleted`;

-- ALTER TABLE `grading` ADD `location` INT(11) NOT NULL AFTER `grading_no`, ADD `indicator` VARCHAR(50) NOT NULL DEFAULT "X722" AFTER `location`;
ALTER TABLE `grading_log` ADD `location` INT(11) NOT NULL AFTER `grading_no`, ADD `indicator` VARCHAR(50) NOT NULL DEFAULT "X722" AFTER `location`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_GRADING` AFTER INSERT ON `grading` FOR EACH ROW INSERT INTO grading_log (
  grading_id, grading_no, location, indicator, start_date, end_date, product_category, remark, company, deleted, delete_reason, action_id, action_by, event_date
) 
VALUES (
  NEW.id, NEW.grading_no, NEW.location, NEW.indicator, NEW.start_date, NEW.end_date, NEW.product_category, NEW.remark, NEW.company, NEW.deleted, NEW.delete_reason, 1, NEW.created_by, NEW.created_date
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_GRADING` BEFORE UPDATE ON `grading` FOR EACH ROW BEGIN
  DECLARE action_value INT;

  IF NEW.deleted = 1 THEN
      SET action_value = 3;
  ELSE
      SET action_value = 2;
  END IF;

  INSERT INTO grading_log (
      grading_id, grading_no, location, indicator, start_date, end_date, product_category, remark, company, deleted, delete_reason, action_id, action_by, event_date
  ) 
  VALUES (
      NEW.id, NEW.grading_no, NEW.location, NEW.indicator, NEW.start_date, NEW.end_date, NEW.product_category, NEW.remark, NEW.company, NEW.deleted, NEW.delete_reason, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

CREATE TABLE `packaging_batches` (
  `id` int(11) NOT NULL,
  `batch_no` varchar(50) NOT NULL,
  `packaging_date` datetime NOT NULL,
  `remarks` text DEFAULT NULL,
  `location` int(11) DEFAULT NULL,
  `production_line` int(11) DEFAULT NULL,
  `company` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_date` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_date` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0,
  `delete_reason` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `packaging_batches` ADD PRIMARY KEY (`id`);

ALTER TABLE `packaging_batches` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `packaging_batch_items` (
  `id` int(11) NOT NULL,
  `packaging_batch_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `grade` varchar(100) NOT NULL,
  `packaging_size` varchar(100) NOT NULL,
  `units_per_box` varchar(100) NOT NULL,
  `weight` varchar(100) NOT NULL,
  `packing_time` datetime NOT NULL,
  `photo_path` text DEFAULT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `packaging_batch_items` ADD PRIMARY KEY (`id`);

ALTER TABLE `packaging_batch_items` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `packaging_batch_logs` (
  `id` int(11) NOT NULL,
  `packaging_batch_id` int(11) NOT NULL,
  `batch_no` varchar(50) NOT NULL,
  `packaging_date` datetime NOT NULL,
  `remarks` text DEFAULT NULL,
  `location` int(11) DEFAULT NULL,
  `production_line` int(11) DEFAULT NULL,
  `company` int(11) NOT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0,
  `delete_reason` TEXT NULL,
  `action_id` int(1) NOT NULL,
  `action_by` int(11) NOT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `packaging_batch_logs` ADD PRIMARY KEY (`id`);

ALTER TABLE `packaging_batch_logs` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PACKAGING_BATCH` AFTER INSERT ON `packaging_batches` FOR EACH ROW INSERT INTO packaging_batch_logs (
  packaging_batch_id, batch_no, packaging_date, remarks, location, production_line, company, deleted, delete_reason, action_id, action_by, event_date
) 
VALUES (
  NEW.id, NEW.batch_no, NEW.packaging_date, NEW.remarks, NEW.location, NEW.production_line, NEW.company, NEW.deleted, NEW.delete_reason, 1, NEW.created_by, NEW.created_date
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PACKAGING_BATCH` BEFORE UPDATE ON `packaging_batches` FOR EACH ROW BEGIN
  DECLARE action_value INT;

  IF NEW.deleted = 1 THEN
      SET action_value = 3;
  ELSE
      SET action_value = 2;
  END IF;

  INSERT INTO packaging_batch_logs (
    packaging_batch_id, batch_no, packaging_date, remarks, location, production_line, company, deleted, delete_reason, action_id, action_by, event_date
  ) 
  VALUES (
    NEW.id, NEW.batch_no, NEW.packaging_date, NEW.remarks, NEW.location, NEW.production_line, NEW.company, NEW.deleted, NEW.delete_reason, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

-- 07/06/2026 --
ALTER TABLE `packaging` ADD `weight` VARCHAR(100) NULL AFTER `packaging_type`;

CREATE TABLE `stock_movements` (
  `id` int(11) NOT NULL,
  `movement_no` varchar(20) NOT NULL,
  `product_id` int(11) NOT NULL,
  `grade` varchar(100) NOT NULL,
  `company` int(11) NOT NULL,
  `module` varchar(50) NOT NULL,
  `source_id` int(11) NOT NULL,
  `movement_type` varchar(10) NOT NULL COMMENT 'ADD, MINUS, REVERSAL',
  `status` varchar(20) NOT NULL COMMENT 'RECEIVING, DISPATCH, INCOMING, OUTGOING, etc.',
  `quantity` varchar(100) NOT NULL,
  `balance_before` varchar(100) NOT NULL,
  `balance_after` varchar(100) NOT NULL,
  `customer` int(11) DEFAULT NULL,
  `supplier` int(11) DEFAULT NULL,
  `original_movement_id` int(11) DEFAULT NULL COMMENT 'Points to the reversed movement row',
  `edit_ref` varchar(20) DEFAULT NULL COMMENT 'Copied from movement_no of the original row on reversal+new entry pair',
  `created_by` int(11) DEFAULT NULL,
  `created_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `stock_movements` ADD PRIMARY KEY (`id`);
ALTER TABLE `stock_movements` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- Loading Module --
CREATE TABLE `stock_balances` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `grade` varchar(100) NOT NULL,
  `packaging_size` int(11) NOT NULL COMMENT 'FK to packaging.id',
  `box_quantity` int(11) NOT NULL DEFAULT 0,
  `company` int(11) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_date` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_date` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `stock_balances` ADD PRIMARY KEY (`id`);
ALTER TABLE `stock_balances` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `loading_orders` (
  `id` int(11) NOT NULL,
  `loading_no` varchar(50) NOT NULL,
  `loading_date` datetime NOT NULL,
  `remarks` text DEFAULT NULL,
  `shipment_type` int(11) NOT NULL,
  `company` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_date` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_date` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0,
  `delete_reason` text DEFAULT NULL,
  `status` VARCHAR(10) NOT NULL DEFAULT 'pending' 
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `loading_orders` ADD PRIMARY KEY (`id`);
ALTER TABLE `loading_orders` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `loading_order_items` (
  `id` int(11) NOT NULL,
  `loading_order_id` int(11) NOT NULL,
  `packaging_batch_item_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `grade` varchar(100) NOT NULL,
  `packaging_size` varchar(100) NOT NULL,
  `units_per_box` varchar(100) NOT NULL,
  `weight` varchar(100) NOT NULL,
  `loading_time` datetime NOT NULL,
  `photo_path` text DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `loading_order_items` ADD PRIMARY KEY (`id`);
ALTER TABLE `loading_order_items` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `loading_order_logs` (
  `id` int(11) NOT NULL,
  `loading_order_id` int(11) NOT NULL,
  `loading_no` varchar(50) NOT NULL,
  `loading_date` datetime NOT NULL,
  `remarks` text DEFAULT NULL,
  `shipment_type` int(11) NOT NULL,
  `company` int(11) NOT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0,
  `delete_reason` text DEFAULT NULL,
  `status` VARCHAR(10) NOT NULL DEFAULT 'pending',
  `action_id` int(1) NOT NULL COMMENT '1=INSERT, 2=UPDATE, 3=DELETE',
  `action_by` int(11) NOT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `loading_order_logs` ADD PRIMARY KEY (`id`);
ALTER TABLE `loading_order_logs` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_LOADING_ORDER` AFTER INSERT ON `loading_orders` FOR EACH ROW INSERT INTO loading_order_logs (
  loading_order_id, loading_no, loading_date, remarks, shipment_type, company, deleted, delete_reason, status, action_id, action_by, event_date
)
VALUES (
  NEW.id, NEW.loading_no, NEW.loading_date, NEW.remarks, NEW.shipment_type, NEW.company, NEW.deleted, NEW.delete_reason, NEW.status, 1, NEW.created_by, NEW.created_date
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_LOADING_ORDER` BEFORE UPDATE ON `loading_orders` FOR EACH ROW BEGIN
  DECLARE action_value INT;
  IF NEW.deleted = 1 THEN
    SET action_value = 3;
  ELSE
    SET action_value = 2;
  END IF;
  INSERT INTO loading_order_logs (
    loading_order_id, loading_no, loading_date, remarks, shipment_type, company, deleted, delete_reason, status, action_id, action_by, event_date
  )
  VALUES (
    NEW.id, NEW.loading_no, NEW.loading_date, NEW.remarks, NEW.shipment_type, NEW.company, NEW.deleted, NEW.delete_reason, NEW.status, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

ALTER TABLE `packaging_batches` ADD `status` VARCHAR(10) NOT NULL DEFAULT 'pending' AFTER `delete_reason`;
ALTER TABLE `packaging_batch_logs` ADD `status` VARCHAR(10) NOT NULL DEFAULT 'pending' AFTER `delete_reason`;
ALTER TABLE `packaging_batch_items` ADD `status` VARCHAR(10) NOT NULL DEFAULT 'pending' AFTER `deleted`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PACKAGING_BATCH` AFTER INSERT ON `packaging_batches` FOR EACH ROW INSERT INTO packaging_batch_logs (
  packaging_batch_id, batch_no, packaging_date, remarks, location, production_line, company, deleted, delete_reason, status, action_id, action_by, event_date
) 
VALUES (
  NEW.id, NEW.batch_no, NEW.packaging_date, NEW.remarks, NEW.location, NEW.production_line, NEW.company, NEW.deleted, NEW.delete_reason, NEW.status, 1, NEW.created_by, NEW.created_date
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PACKAGING_BATCH` BEFORE UPDATE ON `packaging_batches` FOR EACH ROW BEGIN
  DECLARE action_value INT;

  IF NEW.deleted = 1 THEN
      SET action_value = 3;
  ELSE
      SET action_value = 2;
  END IF;

  INSERT INTO packaging_batch_logs (
    packaging_batch_id, batch_no, packaging_date, remarks, location, production_line, company, deleted, delete_reason, status, action_id, action_by, event_date
  ) 
  VALUES (
    NEW.id, NEW.batch_no, NEW.packaging_date, NEW.remarks, NEW.location, NEW.production_line, NEW.company, NEW.deleted, NEW.delete_reason, NEW.status, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

-- 09/06/2026 --
CREATE TABLE `grading_stock_balance` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `grade` varchar(100) NOT NULL,
  `balance` varchar(100) NOT NULL,
  `company` int(11) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_date` datetime DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modifed_date` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `grading_stock_balance` ADD PRIMARY KEY (`id`);

ALTER TABLE `grading_stock_balance` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `stock_transfers` (
  `id` int(11) NOT NULL,
  `transfer_no` varchar(50) NOT NULL,
  `from_batch_id` int(11) NOT NULL,
  `to_batch_id` int(11) NOT NULL,
  `remarks` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'completed',
  `company` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_date` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_date` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0,
  `delete_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `stock_transfers` ADD PRIMARY KEY (`id`);
ALTER TABLE `stock_transfers` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `stock_transfer_items` (
  `id` int(11) NOT NULL,
  `stock_transfer_id` int(11) NOT NULL,
  `packaging_batch_item_id` int(11) NOT NULL,
  `from_batch_id` int(11) NOT NULL,
  `to_batch_id` int(11) NOT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `stock_transfer_items` ADD PRIMARY KEY (`id`);
ALTER TABLE `stock_transfer_items` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- 12/06/2026 --
ALTER TABLE `customers` ADD `pending_bins` INT(11) NOT NULL DEFAULT 0;

CREATE TABLE `customer_bin_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT(11) NOT NULL,
  `type` VARCHAR(3) NOT NULL,
  `qty` INT(11) NOT NULL,
  `remark` VARCHAR(255) NULL,
  `created_by` INT(11) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE `wholesales` ADD `pv_id` int(11) DEFAULT NULL AFTER `records_type`;
ALTER TABLE `wholesales_log` ADD `records_type` VARCHAR(15) NOT NULL DEFAULT 'wholesales' AFTER `delete_reason`;
ALTER TABLE `wholesales_log` ADD `pv_id` int(11) DEFAULT NULL AFTER `records_type`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WHOLESALES` AFTER INSERT ON `wholesales` FOR EACH ROW INSERT INTO wholesales_log (
    wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, remark, created_datetime, created_by, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WHOLESALES` BEFORE UPDATE ON `wholesales` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO wholesales_log (
        wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, remark, created_datetime, created_by, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

CREATE TABLE `payment_vouchers` (
  `id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `voucher_no` varchar(50) NOT NULL,
  `voucher_date` date NOT NULL,
  `invoice_no` varchar(50) DEFAULT NULL,
  `unit_price` varchar(50) DEFAULT NULL,
  `tax` varchar(50) DEFAULT NULL,
  `total_nett_weight` varchar(50) DEFAULT NULL,
  `total_amount` varchar(50) DEFAULT NULL,
  `deduction_amount` varchar(50) DEFAULT NULL,
  `addition_amount` varchar(50) DEFAULT NULL,
  `final_amount` varchar(50) DEFAULT NULL,
  `deduction_details` text DEFAULT NULL,
  `addition_details` text DEFAULT NULL,
  `company` int(11) NOT NULL,
  `created_date` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(30) NOT NULL,
  `modified_date` timestamp DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `modified_by` varchar(30) DEFAULT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0,
  `delete_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `payment_vouchers` ADD PRIMARY KEY (`id`);

ALTER TABLE `payment_vouchers`  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `payment_vouchers_log` (
  `id` int(11) NOT NULL,
  `payment_voucher_id` int(11) NOT NULL,
  `supplier_id` varchar(100) NOT NULL,
  `voucher_no` varchar(50) NOT NULL,
  `voucher_date` datetime NOT NULL,
  `invoice_no` varchar(100) NOT NULL,
  `unit_price` varchar(100) NOT NULL DEFAULT '0',
  `tax` varchar(3) NOT NULL DEFAULT '0',
  `total_nett_weight` varchar(100) DEFAULT NULL,
  `total_amount` varchar(100) DEFAULT NULL,
  `deduction_amount` varchar(100) DEFAULT NULL,
  `addition_amount` varchar(100) DEFAULT NULL,
  `final_amount` varchar(100) DEFAULT NULL,
  `deduction_details` text DEFAULT NULL,
  `addition_details` text DEFAULT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0,
  `delete_reason` text DEFAULT NULL,
  `company` int(11) NOT NULL,
  `action_id` int(11) NOT NULL,
  `action_by` varchar(50) NOT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `payment_vouchers_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `payment_vouchers_log`  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PAY` AFTER INSERT ON `payment_vouchers` FOR EACH ROW INSERT INTO payment_vouchers_log (
    payment_voucher_id, supplier_id, voucher_no,  voucher_date, invoice_no, unit_price, tax, total_nett_weight, total_amount, deduction_amount, addition_amount, final_amount, deduction_details, addition_details, deleted, delete_reason, company, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.supplier_id, NEW.voucher_no, NEW.voucher_date, NEW.invoice_no, NEW.unit_price, NEW.tax, NEW.total_nett_weight, NEW.total_amount, NEW.deduction_amount, NEW.addition_amount, NEW.final_amount, NEW.deduction_details, NEW.addition_details, NEW.deleted, NEW.delete_reason, NEW.company, 1, NEW.created_by, NEW.created_date
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PAY` BEFORE UPDATE ON `payment_vouchers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into payment_vouchers_log table
    INSERT INTO payment_vouchers_log (
        payment_voucher_id, supplier_id, voucher_no, voucher_date, invoice_no, unit_price, tax, total_nett_weight, total_amount, deduction_amount, addition_amount, final_amount, deduction_details, addition_details, deleted, delete_reason, company, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.supplier_id, NEW.voucher_no, NEW.voucher_date, NEW.invoice_no, NEW.unit_price, NEW.tax, NEW.total_nett_weight, NEW.total_amount, NEW.deduction_amount, NEW.addition_amount, NEW.final_amount, NEW.deduction_details, NEW.addition_details, NEW.deleted, NEW.delete_reason, NEW.company, action_value, NEW.modified_by, NEW.modified_date
    );
END
$$
DELIMITER ;

-- 13/06/2026 --
ALTER TABLE product_customers ADD COLUMN grade_id int(11) NULL AFTER customer_id;

ALTER TABLE `users` ADD `location` INT(11) NULL AFTER `allow_delete`;

ALTER TABLE `wholesales` ADD `location` INT(11) NULL AFTER `pv_id`;

ALTER TABLE `wholesales_log` ADD `location` INT(11) NULL AFTER `pv_id`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WHOLESALES` AFTER INSERT ON `wholesales` FOR EACH ROW INSERT INTO wholesales_log (
    wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, remark, created_datetime, created_by, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WHOLESALES` BEFORE UPDATE ON `wholesales` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO wholesales_log (
        wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, remark, created_datetime, created_by, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

-- 15/06/2026 --
ALTER TABLE `wholesales` ADD `start_time` DATETIME NOT NULL AFTER `created_by`;

UPDATE `wholesales` SET start_time = created_datetime;

ALTER TABLE `wholesales_log` ADD `start_time` DATETIME NOT NULL AFTER `created_by`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WHOLESALES` AFTER INSERT ON `wholesales` FOR EACH ROW INSERT INTO wholesales_log (
    wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WHOLESALES` BEFORE UPDATE ON `wholesales` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO wholesales_log (
        wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

CREATE TABLE `product_suppliers` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `grade_id` int(11) DEFAULT NULL,
  `purchasing_pricing_type` varchar(10) DEFAULT NULL,
  `purchasing_price` text DEFAULT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `product_suppliers` ADD PRIMARY KEY (`id`);

ALTER TABLE `product_suppliers` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `payment_vouchers` CHANGE `supplier_id` `entity_id` INT(11) NOT NULL;

ALTER TABLE `payment_vouchers` ADD `status` VARCHAR(100) NOT NULL AFTER `id`;

ALTER TABLE `payment_vouchers_log` CHANGE `supplier_id` `entity_id` INT(11) NOT NULL;

ALTER TABLE `payment_vouchers_log` ADD `status` VARCHAR(100) NOT NULL AFTER `payment_voucher_id`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PAY` AFTER INSERT ON `payment_vouchers` FOR EACH ROW INSERT INTO payment_vouchers_log (
    payment_voucher_id, status, entity_id, voucher_no,  voucher_date, invoice_no, unit_price, tax, total_nett_weight, total_amount, deduction_amount, addition_amount, final_amount, deduction_details, addition_details, deleted, delete_reason, company, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.status, NEW.entity_id, NEW.voucher_no, NEW.voucher_date, NEW.invoice_no, NEW.unit_price, NEW.tax, NEW.total_nett_weight, NEW.total_amount, NEW.deduction_amount, NEW.addition_amount, NEW.final_amount, NEW.deduction_details, NEW.addition_details, NEW.deleted, NEW.delete_reason, NEW.company, 1, NEW.created_by, NEW.created_date
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PAY` BEFORE UPDATE ON `payment_vouchers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into payment_vouchers_log table
    INSERT INTO payment_vouchers_log (
        payment_voucher_id, status, entity_id, voucher_no, voucher_date, invoice_no, unit_price, tax, total_nett_weight, total_amount, deduction_amount, addition_amount, final_amount, deduction_details, addition_details, deleted, delete_reason, company, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.status, NEW.entity_id, NEW.voucher_no, NEW.voucher_date, NEW.invoice_no, NEW.unit_price, NEW.tax, NEW.total_nett_weight, NEW.total_amount, NEW.deduction_amount, NEW.addition_amount, NEW.final_amount, NEW.deduction_details, NEW.addition_details, NEW.deleted, NEW.delete_reason, NEW.company, action_value, NEW.modified_by, NEW.modified_date
    );
END
$$
DELIMITER ;

-- 17/06/2026 --
ALTER TABLE `payment_vouchers` ADD `nett_amount` VARCHAR(100) NULL AFTER `total_nett_weight`, ADD `tax_amount` VARCHAR(100) NULL AFTER `nett_amount`;
ALTER TABLE `payment_vouchers` CHANGE `invoice_no` `invoice_no` VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL;

ALTER TABLE `payment_vouchers_log` ADD `nett_amount` VARCHAR(100) NULL AFTER `total_nett_weight`, ADD `tax_amount` VARCHAR(100) NULL AFTER `nett_amount`;

ALTER TABLE `payment_vouchers_log` CHANGE `invoice_no` `invoice_no` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PAY` AFTER INSERT ON `payment_vouchers` FOR EACH ROW INSERT INTO payment_vouchers_log (
    payment_voucher_id, status, entity_id, voucher_no,  voucher_date, invoice_no, unit_price, tax, total_nett_weight, nett_amount, tax_amount, total_amount, deduction_amount, addition_amount, final_amount, deduction_details, addition_details, deleted, delete_reason, company, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.status, NEW.entity_id, NEW.voucher_no, NEW.voucher_date, NEW.invoice_no, NEW.unit_price, NEW.tax, NEW.total_nett_weight, NEW.nett_amount, NEW.tax_amount, NEW.total_amount, NEW.deduction_amount, NEW.addition_amount, NEW.final_amount, NEW.deduction_details, NEW.addition_details, NEW.deleted, NEW.delete_reason, NEW.company, 1, NEW.created_by, NEW.created_date
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PAY` BEFORE UPDATE ON `payment_vouchers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into payment_vouchers_log table
    INSERT INTO payment_vouchers_log (
        payment_voucher_id, status, entity_id, voucher_no, voucher_date, invoice_no, unit_price, tax, total_nett_weight, nett_amount, tax_amount,total_amount, deduction_amount, addition_amount, final_amount, deduction_details, addition_details, deleted, delete_reason, company, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.status, NEW.entity_id, NEW.voucher_no, NEW.voucher_date, NEW.invoice_no, NEW.unit_price, NEW.tax, NEW.total_nett_weight, NEW.nett_amount, NEW.tax_amount, NEW.total_amount, NEW.deduction_amount, NEW.addition_amount, NEW.final_amount, NEW.deduction_details, NEW.addition_details, NEW.deleted, NEW.delete_reason, NEW.company, action_value, NEW.modified_by, NEW.modified_date
    );
END
$$
DELIMITER ;

-- 19/06/2026 --
ALTER TABLE `products` ADD `created_by` INT(11) NULL AFTER `state`, ADD `created_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` INT(11) NULL AFTER `created_datetime`, ADD `modified_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`;

CREATE TABLE `products_log` (
  `id` int(10) NOT NULL,
  `product_id` int(10) NOT NULL,
  `product_code` text DEFAULT NULL,
  `product_name` text NOT NULL,
  `product_sn` varchar(30) DEFAULT NULL,
  `batch_no` varchar(30) DEFAULT NULL,
  `parts_no` varchar(30) DEFAULT NULL,
  `uom` int(5) DEFAULT NULL,
  `remark` text DEFAULT NULL,
  `pricing_type` varchar(10) DEFAULT NULL,
  `price` text DEFAULT '0.00',
  `purchasing_pricing_type` varchar(10) DEFAULT NULL,
  `purchasing_price` text DEFAULT '0.00',
  `weight` varchar(10) DEFAULT NULL,
  `customer` int(5) NOT NULL,
  `is_manual` varchar(1) NOT NULL DEFAULT 'N',
  `range_set` int(1) NOT NULL DEFAULT 0,
  `ok_weight` varchar(100) DEFAULT NULL,
  `ok_weight_unit` int(11) DEFAULT NULL,
  `lo_weight` varchar(100) DEFAULT NULL,
  `lo_weight_unit` int(11) DEFAULT NULL,
  `hi_weight` varchar(100) DEFAULT NULL,
  `hi_weight_unit` int(11) DEFAULT NULL,
  `packaging` int(11) DEFAULT NULL,
  `category` int(11) DEFAULT NULL,
  `product_image` text DEFAULT NULL,
  `state` text DEFAULT NULL,
  `action_id` int(1) DEFAULT NULL,
  `action_by` int(11) DEFAULT NULL,
  `event_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

ALTER TABLE `products_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `products_log` MODIFY `id` int(10) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCTS` AFTER INSERT ON `products` FOR EACH ROW INSERT INTO products_log (
    product_id, product_code, product_name, product_sn, batch_no, parts_no, uom, remark, pricing_type, price, purchasing_pricing_type, purchasing_price, weight, customer, is_manual, range_set, ok_weight, ok_weight_unit, lo_weight, lo_weight_unit, hi_weight, hi_weight_unit, packaging, category, product_image, state, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.product_code, NEW.product_name, NEW.product_sn, NEW.batch_no, NEW.parts_no, NEW.uom, NEW.remark, NEW.pricing_type, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_price, NEW.weight, NEW.customer, NEW.is_manual, NEW.range_set, NEW.ok_weight, NEW.ok_weight_unit, NEW.lo_weight, NEW.lo_weight_unit, NEW.hi_weight, NEW.hi_weight_unit, NEW.packaging, NEW.category, NEW.product_image, NEW.state, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCTS` BEFORE UPDATE ON `products` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into products_log table
    INSERT INTO products_log (
      product_id, product_code, product_name, product_sn, batch_no, parts_no, uom, remark, pricing_type, price, purchasing_pricing_type, purchasing_price, weight, customer, is_manual, range_set, ok_weight, ok_weight_unit, lo_weight, lo_weight_unit, hi_weight, hi_weight_unit, packaging, category, product_image, state, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.product_code, NEW.product_name, NEW.product_sn, NEW.batch_no, NEW.parts_no, NEW.uom, NEW.remark, NEW.pricing_type, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_price, NEW.weight, NEW.customer, NEW.is_manual, NEW.range_set, NEW.ok_weight, NEW.ok_weight_unit, NEW.lo_weight, NEW.lo_weight_unit, NEW.hi_weight, NEW.hi_weight_unit, NEW.packaging, NEW.category, NEW.product_image, NEW.state, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `product_grades` ADD `created_by` INT(11) NULL AFTER `purchasing_price`, ADD `created_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` INT(11) NULL AFTER `created_datetime`, ADD `modified_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`;

CREATE TABLE `product_grades_log` (
  `id` int(11) NOT NULL,
  `product_grade_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `grade_id` int(11) NOT NULL,
  `pricing_type` varchar(10) DEFAULT NULL,
  `price` varchar(100) DEFAULT NULL,
  `purchasing_pricing_type` varchar(10) DEFAULT NULL,
  `purchasing_price` varchar(100) DEFAULT NULL,
  `deleted` int(1) DEFAULT 0,
  `action_id` int(1) DEFAULT NULL,
  `action_by` int(11) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `product_grades_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `product_grades_log` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCT_GRADES` AFTER INSERT ON `product_grades` FOR EACH ROW INSERT INTO product_grades_log (
    product_grade_id, product_id, grade_id, pricing_type, price, purchasing_pricing_type, purchasing_price, deleted, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.product_id, NEW.grade_id, NEW.pricing_type, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_price, NEW.deleted, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCT_GRADES` BEFORE UPDATE ON `product_grades` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Skip if bulk soft-delete flag is set
    IF @skip_grade_log IS NULL THEN
      -- Check if deleted = 1, set action_id to 3, otherwise set to 2
      IF NEW.deleted = 1 THEN
          SET action_value = 3;
      ELSE
          SET action_value = 2;
      END IF;

      -- Insert into product_grades_log table
      INSERT INTO product_grades_log (
        product_grade_id, product_id, grade_id, pricing_type, price, purchasing_pricing_type, purchasing_price, deleted, action_id, action_by, event_date
      ) 
      VALUES (
          NEW.id, NEW.product_id, NEW.grade_id, NEW.pricing_type, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_price, NEW.deleted, action_value, NEW.modified_by, NEW.modified_datetime
      );
    END IF;
END
$$
DELIMITER ;

ALTER TABLE `product_customers` ADD `created_by` INT(11) NULL AFTER `purchasing_price`, ADD `created_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` INT(11) NULL AFTER `created_datetime`, ADD `modified_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`;

CREATE TABLE `product_customers_log` (
  `id` int(11) NOT NULL,
  `product_customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `grade_id` int(11) DEFAULT NULL,
  `pricing_type` varchar(10) DEFAULT NULL,
  `price` varchar(100) DEFAULT NULL,
  `purchasing_pricing_type` varchar(10) DEFAULT NULL,
  `purchasing_price` varchar(100) DEFAULT NULL,
  `deleted` int(1) DEFAULT 0,
  `action_id` int(1) DEFAULT NULL,
  `action_by` int(11) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `product_customers_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `product_customers_log` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCT_CUSTOMERS` AFTER INSERT ON `product_customers` FOR EACH ROW INSERT INTO product_customers_log (
    product_customer_id, product_id, customer_id, grade_id, pricing_type, price, purchasing_pricing_type, purchasing_price, deleted, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.product_id, NEW.customer_id, NEW.grade_id, NEW.pricing_type, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_price, NEW.deleted, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCT_CUSTOMERS` BEFORE UPDATE ON `product_customers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Skip if bulk soft-delete flag is set
    IF @skip_customer_log IS NULL THEN
      -- Check if deleted = 1, set action_id to 3, otherwise set to 2
      IF NEW.deleted = 1 THEN
          SET action_value = 3;
      ELSE
          SET action_value = 2;
      END IF;

      -- Insert into product_customers_log table
      INSERT INTO product_customers_log (
        product_customer_id, product_id, customer_id, grade_id, pricing_type, price, purchasing_pricing_type, purchasing_price, deleted, action_id, action_by, event_date
      ) 
      VALUES (
          NEW.id, NEW.product_id, NEW.customer_id, NEW.grade_id, NEW.pricing_type, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_price, NEW.deleted, action_value, NEW.modified_by, NEW.modified_datetime
      );
    END IF;
END
$$
DELIMITER ;

ALTER TABLE `product_suppliers` ADD `created_by` INT(11) NULL AFTER `purchasing_price`, ADD `created_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` INT(11) NULL AFTER `created_datetime`, ADD `modified_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`;

CREATE TABLE `product_suppliers_log` (
  `id` int(11) NOT NULL,
  `product_supplier_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `grade_id` int(11) DEFAULT NULL,
  `purchasing_pricing_type` varchar(10) DEFAULT NULL,
  `purchasing_price` varchar(100) DEFAULT NULL,
  `deleted` int(1) DEFAULT 0,
  `action_id` int(1) DEFAULT NULL,
  `action_by` int(11) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `product_suppliers_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `product_suppliers_log` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCT_SUPPLIERS` AFTER INSERT ON `product_suppliers` FOR EACH ROW INSERT INTO product_suppliers_log (
    product_supplier_id, product_id, supplier_id, grade_id, purchasing_pricing_type, purchasing_price, deleted, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.product_id, NEW.supplier_id, NEW.grade_id, NEW.purchasing_pricing_type, NEW.purchasing_price, NEW.deleted, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCT_SUPPLIERS` BEFORE UPDATE ON `product_suppliers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Skip if bulk soft-delete flag is set
    IF @skip_supplier_log IS NULL THEN
        -- Check if deleted = 1, set action_id to 3, otherwise set to 2
        IF NEW.deleted = 1 THEN
            SET action_value = 3;
        ELSE
            SET action_value = 2;
        END IF;

        -- Insert into product_suppliers_log table
        INSERT INTO product_suppliers_log (
          product_supplier_id, product_id, supplier_id, grade_id, purchasing_pricing_type, purchasing_price, deleted, action_id, action_by, event_date
        ) 
        VALUES (
            NEW.id, NEW.product_id, NEW.supplier_id, NEW.grade_id, NEW.purchasing_pricing_type, NEW.purchasing_price, NEW.deleted, action_value, NEW.modified_by, NEW.modified_datetime
        );
    END IF;
END
$$
DELIMITER ;

-- 21/06/2026 --
ALTER TABLE `users` ADD `email` VARCHAR(255) NULL AFTER `salt`;
ALTER TABLE `users` ADD `reset_token` VARCHAR(100) NULL AFTER `email`;
ALTER TABLE `users` ADD `reset_expires` DATETIME NULL AFTER `reset_token`;

-- 23/06/2026 --
ALTER TABLE `wholesales` ADD `category` INT(11) NULL AFTER `location`;

ALTER TABLE `wholesales_log` ADD `category` INT(11) NULL AFTER `location`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WHOLESALES` AFTER INSERT ON `wholesales` FOR EACH ROW INSERT INTO wholesales_log (
    wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, category, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, NEW.category, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WHOLESALES` BEFORE UPDATE ON `wholesales` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO wholesales_log (
        wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, category, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, NEW.category, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

-- 24/06/2026 --
CREATE TABLE `serial_running_no` (
  `id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `module` varchar(100) NOT NULL,
  `transaction_status` varchar(100) NOT NULL,
  `name` varchar(100) NOT NULL,
  `value` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `serial_running_no` ADD PRIMARY KEY (`id`);

ALTER TABLE `serial_running_no` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- 25/06/2026 --
ALTER TABLE `states` ADD `customer` INT(11) NOT NULL AFTER `states`, ADD `created_by` VARCHAR(50) NOT NULL AFTER `customer`, ADD `created_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` VARCHAR(50) NULL AFTER `created_datetime`, ADD `modified_datetime` DATETIME on update CURRENT_TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`, ADD `deleted` INT(1) NOT NULL DEFAULT '0' AFTER `modified_datetime`;

CREATE TABLE `states_log` (
  `id` int(11) NOT NULL,
  `state_id` int(11) NOT NULL,
  `states` varchar(50) NOT NULL,
  `customer` int(11) NOT NULL,
  `action_id` int(1) NOT NULL,
  `action_by` varchar(50) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `states_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `states_log` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_STATES` AFTER INSERT ON `states` FOR EACH ROW INSERT INTO states_log (
    state_id, states, customer, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.states, NEW.customer, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_STATES` BEFORE UPDATE ON `states` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into states_log table
    INSERT INTO states_log (
      state_id, states, customer, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.states, NEW.customer, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `currency` CHANGE `id` `id` INT(5) NOT NULL AUTO_INCREMENT;
ALTER TABLE `currency` CHANGE `description` `description` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;
ALTER TABLE `currency` CHANGE `rate` `rate` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT '1';
ALTER TABLE `currency` ADD `customer` INT(11) NOT NULL AFTER `rate`, ADD `created_by` VARCHAR(50) NULL AFTER `customer`, ADD `created_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` VARCHAR(50) NULL AFTER `created_datetime`, ADD `modified_datetime` DATETIME on update CURRENT_TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`;

CREATE TABLE `currency_log` (
  `id` int(11) NOT NULL,
  `currency_id` int(11) NOT NULL,
  `currency` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `rate` varchar(10) DEFAULT NULL DEFAULT '1',
  `customer` int(11) NOT NULL,
  `action_id` int(1) NOT NULL,
  `action_by` varchar(50) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `currency_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `currency_log`  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_CURRENCY` AFTER INSERT ON `currency` FOR EACH ROW INSERT INTO currency_log (
    currency_id, currency, description, rate, customer, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.currency, NEW.description, NEW.rate, NEW.customer, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_CURRENCY` BEFORE UPDATE ON `currency` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into currency_log table
    INSERT INTO currency_log (
      currency_id, currency, description, rate, customer, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.currency, NEW.description, NEW.rate, NEW.customer, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `customers` ADD `currency` INT(11) NULL AFTER `billing_fax`;

ALTER TABLE `customers` ADD `created_by` VARCHAR(50) NULL AFTER `pending_bins`, ADD `created_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` VARCHAR(50) NULL AFTER `created_datetime`, ADD `modified_datetime` DATETIME on update CURRENT_TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`;

CREATE TABLE `customers_log` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `customer_code` varchar(10) DEFAULT NULL,
  `reg_no` text DEFAULT NULL,
  `customer_name` text DEFAULT NULL,
  `customer_address` text DEFAULT NULL,
  `customer_address2` text DEFAULT NULL,
  `customer_address3` text DEFAULT NULL,
  `customer_address4` text DEFAULT NULL,
  `states` int(5) DEFAULT NULL,
  `customer_phone` varchar(15) DEFAULT NULL,
  `pic` varchar(30) DEFAULT NULL,
  `fax` varchar(100) DEFAULT NULL,
  `billing_name` varchar(100) DEFAULT NULL,
  `billing_address` text DEFAULT NULL,
  `billing_address2` text DEFAULT NULL,
  `billing_address3` text DEFAULT NULL,
  `billing_address4` text DEFAULT NULL,
  `billing_state` int(5) DEFAULT NULL,
  `billing_pic` varchar(50) DEFAULT NULL,
  `billing_phone` varchar(50) DEFAULT NULL,
  `billing_fax` varchar(50) DEFAULT NULL,
  `currency` int(11) DEFAULT NULL,
  `parent` int(11) DEFAULT NULL,
  `customer` int(5) DEFAULT NULL,
  `is_manual` varchar(1) DEFAULT NULL,
  `pending_bins` int(11) DEFAULT NULL,
  `action_id` int(1) NOT NULL,
  `action_by` varchar(50) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `customers_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `customers_log` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_CUSTOMER` AFTER INSERT ON `customers` FOR EACH ROW INSERT INTO customers_log (
    customer_id, customer_code, reg_no, customer_name, customer_address, customer_address2, customer_address3, customer_address4, states, customer_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, currency, parent, customer, is_manual, pending_bins, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.customer_code, NEW.reg_no, NEW.customer_name, NEW.customer_address, NEW.customer_address2, NEW.customer_address3, NEW.customer_address4, NEW.states, NEW.customer_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.currency, NEW.parent, NEW.customer, NEW.is_manual, NEW.pending_bins, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_CUSTOMER` BEFORE UPDATE ON `customers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into customers_log table
    INSERT INTO customers_log (
      customer_id, customer_code, reg_no, customer_name, customer_address, customer_address2, customer_address3, customer_address4, states, customer_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, currency, parent, customer, is_manual, pending_bins, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.customer_code, NEW.reg_no, NEW.customer_name, NEW.customer_address, NEW.customer_address2, NEW.customer_address3, NEW.customer_address4, NEW.states, NEW.customer_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.currency, NEW.parent, NEW.customer, NEW.is_manual, NEW.pending_bins, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `supplies` ADD `currency` INT(11) NULL AFTER `billing_fax`;

ALTER TABLE `supplies` ADD `created_by` VARCHAR(50) NULL AFTER `deleted`, ADD `created_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` VARCHAR(50) NULL AFTER `created_datetime`, ADD `modified_datetime` DATETIME on update CURRENT_TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`;

CREATE TABLE `supplies_log` (
  `id` int(10) NOT NULL,
  `supplier_id` int(10) NOT NULL,
  `supplier_code` varchar(10) DEFAULT NULL,
  `reg_no` text DEFAULT NULL,
  `supplier_name` text NOT NULL,
  `supplier_address` text DEFAULT NULL,
  `supplier_address2` text DEFAULT NULL,
  `supplier_address3` text DEFAULT NULL,
  `supplier_address4` text DEFAULT NULL,
  `states` int(5) DEFAULT NULL,
  `supplier_phone` varchar(15) DEFAULT NULL,
  `pic` varchar(30) DEFAULT NULL,
  `fax` varchar(100) DEFAULT NULL,
  `billing_name` varchar(100) DEFAULT NULL,
  `billing_address` text DEFAULT NULL,
  `billing_address2` text DEFAULT NULL,
  `billing_address3` text DEFAULT NULL,
  `billing_address4` text DEFAULT NULL,
  `billing_state` int(5) DEFAULT NULL,
  `billing_pic` varchar(50) DEFAULT NULL,
  `billing_phone` varchar(50) DEFAULT NULL,
  `billing_fax` varchar(50) DEFAULT NULL,
  `currency` int(11) DEFAULT NULL,
  `parent` int(11) DEFAULT NULL,
  `customer` int(5) NOT NULL,
  `is_manual` varchar(1) NOT NULL DEFAULT 'N',
  `action_id` int(1) NOT NULL,
  `action_by` varchar(50) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

ALTER TABLE `supplies_log` ADD PRIMARY KEY (`id`);
  
ALTER TABLE `supplies_log` MODIFY `id` int(10) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_SUPPLIER` AFTER INSERT ON `supplies` FOR EACH ROW INSERT INTO supplies_log (
    supplier_id, supplier_code, reg_no, supplier_name, supplier_address, supplier_address2, supplier_address3, supplier_address4, states, supplier_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, billing_state, billing_pic, billing_phone, billing_fax, currency, parent, customer, is_manual, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.supplier_code, NEW.reg_no, NEW.supplier_name, NEW.supplier_address, NEW.supplier_address2, NEW.supplier_address3, NEW.supplier_address4, NEW.states, NEW.supplier_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.billing_state, NEW.billing_pic, NEW.billing_phone, NEW.billing_fax, NEW.currency, NEW.parent, NEW.customer, NEW.is_manual, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_SUPPLIER` BEFORE UPDATE ON `supplies` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into supplies_log table
    INSERT INTO supplies_log (
      supplier_id, supplier_code, reg_no, supplier_name, supplier_address, supplier_address2, supplier_address3, supplier_address4, states, supplier_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, billing_state, billing_pic, billing_phone, billing_fax, currency, parent, customer, is_manual, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.supplier_code, NEW.reg_no, NEW.supplier_name, NEW.supplier_address, NEW.supplier_address2, NEW.supplier_address3, NEW.supplier_address4, NEW.states, NEW.supplier_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.billing_state, NEW.billing_pic, NEW.billing_phone, NEW.billing_fax, NEW.currency, NEW.parent, NEW.customer, NEW.is_manual, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

CREATE TABLE `bin_type` (
  `id` int(11) NOT NULL,
  `bin_type` varchar(100) NOT NULL,
  `customer` int(11) NOT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0,
  `created_by` varchar(50) DEFAULT NULL,
  `created_datetime` datetime DEFAULT current_timestamp(),
  `modified_by` varchar(50) DEFAULT NULL,
  `modified_datetime` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `bin_type` ADD PRIMARY KEY (`id`);

ALTER TABLE `bin_type` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `bin_type_log` (
  `id` int(11) NOT NULL,
  `bin_type_id` int(11) NOT NULL,
  `bin_type` varchar(100) NOT NULL,
  `customer` int(11) NOT NULL,
  `action_id` int(1) NOT NULL,
  `action_by` varchar(50) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `bin_type_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `bin_type_log` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_BIN_TYPE` AFTER INSERT ON `bin_type` FOR EACH ROW INSERT INTO bin_type_log (
    bin_type_id, bin_type, customer, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.bin_type, NEW.customer, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_BIN_TYPE` BEFORE UPDATE ON `bin_type` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into bin_type_log table
    INSERT INTO bin_type_log (
      bin_type_id, bin_type, customer, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.bin_type, NEW.customer, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `categories` ADD `created_by` VARCHAR(50) NULL AFTER `deleted`, ADD `created_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` VARCHAR(50) NULL AFTER `created_datetime`, ADD `modified_datetime` DATETIME on update CURRENT_TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`;

CREATE TABLE `categories_log` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) DEFAULT NULL,
  `module` varchar(50) DEFAULT NULL,
  `customer` int(11) NOT NULL,
  `action_id` int(1) DEFAULT NULL,
  `action_by` varchar(50) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `categories_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `categories_log` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_CATEGORY` AFTER INSERT ON `categories` FOR EACH ROW INSERT INTO categories_log (
    category_id, category_name, module, customer, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.category_name, NEW.module, NEW.customer, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_CATEGORY` BEFORE UPDATE ON `categories` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into categories_log table
    INSERT INTO categories_log (
      category_id, category_name, module, customer, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.category_name, NEW.module, NEW.customer, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `drivers` ADD `created_by` VARCHAR(50) NULL AFTER `deleted`, ADD `created_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` VARCHAR(50) NULL AFTER `created_datetime`, ADD `modified_datetime` DATETIME on update CURRENT_TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`;

CREATE TABLE `drivers_log` (
  `id` int(11) NOT NULL,
  `driver_id` int(11) NOT NULL,
  `driver_code` varchar(10) DEFAULT NULL,
  `driver_name` varchar(30) NOT NULL,
  `driver_ic` varchar(30) DEFAULT NULL,
  `customer` int(10) DEFAULT NULL,
  `is_manual` varchar(1) NOT NULL DEFAULT 'N',
  `action_id` int(1) DEFAULT NULL,
  `action_by` varchar(50) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `drivers_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `drivers_log`  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_DRIVER` AFTER INSERT ON `drivers` FOR EACH ROW INSERT INTO drivers_log (
    driver_id, driver_code, driver_name, driver_ic, customer, is_manual, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.driver_code, NEW.driver_name, NEW.driver_ic, NEW.customer, NEW.is_manual, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_DRIVER` BEFORE UPDATE ON `drivers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into drivers_log table
    INSERT INTO drivers_log (
      driver_id, driver_code, driver_name, driver_ic, customer, is_manual, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.driver_code, NEW.driver_name, NEW.driver_ic, NEW.customer, NEW.is_manual, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `vehicles` ADD `created_by` VARCHAR(50) NULL AFTER `deleted`, ADD `created_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` VARCHAR(50) NULL AFTER `created_datetime`, ADD `modified_datetime` DATETIME on update CURRENT_TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`;

CREATE TABLE `vehicles_log` (
  `id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `veh_number` varchar(10) NOT NULL,
  `vehicle_weight` varchar(50) DEFAULT NULL,
  `driver` int(10) DEFAULT NULL,
  `attandence_1` varchar(50) DEFAULT NULL,
  `attandence_2` varchar(50) DEFAULT NULL,
  `customer` int(10) DEFAULT NULL,
  `is_manual` varchar(1) NOT NULL DEFAULT 'N',
  `action_id` int(1) DEFAULT NULL,
  `action_by` varchar(50) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `vehicles_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `vehicles_log`  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_VEH` AFTER INSERT ON `vehicles` FOR EACH ROW INSERT INTO vehicles_log (
    vehicle_id, veh_number, vehicle_weight, driver, attandence_1, attandence_2, customer, is_manual, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.veh_number, NEW.vehicle_weight, NEW.driver, NEW.attandence_1, NEW.attandence_2, NEW.customer, NEW.is_manual, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_VEH` BEFORE UPDATE ON `vehicles` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into vehicles_log table
    INSERT INTO vehicles_log (
      vehicle_id, veh_number, vehicle_weight, driver, attandence_1, attandence_2, customer, is_manual, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.veh_number, NEW.vehicle_weight, NEW.driver, NEW.attandence_1, NEW.attandence_2, NEW.customer, NEW.is_manual, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `grades` ADD `created_by` VARCHAR(50) NULL AFTER `deleted`, ADD `created_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` VARCHAR(50) NULL AFTER `created_datetime`, ADD `modified_datetime` DATETIME on update CURRENT_TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`;

CREATE TABLE `grades_log` (
  `id` int(11) NOT NULL,
  `grade_id` int(11) NOT NULL,
  `units` varchar(15) NOT NULL,
  `customer` int(5) NOT NULL,
  `is_manual` varchar(1) NOT NULL DEFAULT 'N',
  `action_id` int(1) DEFAULT NULL,
  `action_by` varchar(50) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `grades_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `grades_log`  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_GRADE` AFTER INSERT ON `grades` FOR EACH ROW INSERT INTO grades_log (
    grade_id, units, customer, is_manual, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.units, NEW.customer, NEW.is_manual, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_GRADE` BEFORE UPDATE ON `grades` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into grades_log table
    INSERT INTO grades_log (
      grade_id, units, customer, is_manual, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.units, NEW.customer, NEW.is_manual, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `packaging` ADD `created_by` VARCHAR(50) NULL AFTER `deleted`, ADD `created_datetime` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_by`, ADD `modified_by` VARCHAR(50) NULL AFTER `created_datetime`, ADD `modified_datetime` DATETIME on update CURRENT_TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER `modified_by`;

CREATE TABLE `packaging_log` (
  `id` int(11) NOT NULL,
  `packaging_id` int(11) NOT NULL,
  `packaging_name` varchar(100) NOT NULL,
  `packaging_type` varchar(30) NOT NULL DEFAULT 'original',
  `weight` varchar(100) DEFAULT NULL,
  `is_by_weight` varchar(3) NOT NULL DEFAULT 'N',
  `customer` int(11) NOT NULL,
  `action_id` int(1) DEFAULT NULL,
  `action_by` varchar(50) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `packaging_log` ADD PRIMARY KEY (`id`);

ALTER TABLE `packaging_log`  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PACKAGING` AFTER INSERT ON `packaging` FOR EACH ROW INSERT INTO packaging_log (
    packaging_id, packaging_name, packaging_type, weight, is_by_weight, customer, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.packaging_name, NEW.packaging_type, NEW.weight, NEW.is_by_weight, NEW.customer, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PACKAGING` BEFORE UPDATE ON `packaging` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into packaging_log table
    INSERT INTO packaging_log (
      packaging_id, packaging_name, packaging_type, weight, is_by_weight, customer, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.packaging_name, NEW.packaging_type, NEW.weight, NEW.is_by_weight, NEW.customer, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `customers` MODIFY `pending_bins` TEXT DEFAULT NULL;

ALTER TABLE `customers_log` MODIFY `pending_bins` TEXT DEFAULT NULL;

ALTER TABLE `customer_bin_logs` ADD `bin_type` INT(11) DEFAULT NULL;

ALTER TABLE `companies` ADD `allow_manual_post` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `include_invoice`;

ALTER TABLE `wholesales` ADD `pv_unit_price` VARCHAR(100) NULL AFTER `total_price`;

ALTER TABLE `wholesales_log` ADD `pv_unit_price` VARCHAR(100) NULL AFTER `total_price`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WHOLESALES` AFTER INSERT ON `wholesales` FOR EACH ROW INSERT INTO wholesales_log (
    wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, category, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, NEW.category, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WHOLESALES` BEFORE UPDATE ON `wholesales` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO wholesales_log (
        wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, category, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, NEW.category, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

-- 29/06/2026 --
INSERT INTO currency (
    currency,
    description,
    rate,
    customer
)
SELECT
    'MYR',
    'Malaysian Ringgit',
    '1',
    c.id
FROM companies c
WHERE NOT EXISTS (
    SELECT 1
    FROM currency cur
    WHERE cur.customer = c.id
      AND cur.currency = 'MYR'
      AND cur.deleted = 0
)
AND c.deleted = 0
;

-- 03/07/2026 --
ALTER TABLE `currency` ADD `is_default` INT(1) NULL DEFAULT '0' AFTER `rate`;

ALTER TABLE `currency_log` ADD `is_default` INT(1) NULL DEFAULT '0' AFTER `rate`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_CURRENCY` AFTER INSERT ON `currency` FOR EACH ROW INSERT INTO currency_log (
    currency_id, currency, description, rate, is_default, customer, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.currency, NEW.description, NEW.rate, NEW.is_default, NEW.customer, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_CURRENCY` BEFORE UPDATE ON `currency` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into currency_log table
    INSERT INTO currency_log (
      currency_id, currency, description, rate, is_default, customer, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.currency, NEW.description, NEW.rate, NEW.is_default, NEW.customer, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

-- 08/07/2026 --
ALTER TABLE `packaging_batch_items` ADD `gross` VARCHAR(100) NOT NULL DEFAULT '0.00' AFTER `units_per_box`;

ALTER TABLE `packaging_batch_items` ADD `tare` VARCHAR(100) NOT NULL DEFAULT '0.00' AFTER `weight`;

-- 12/07/2026 --
ALTER TABLE `packaging_batch_items` ADD `label` VARCHAR(100) NULL AFTER `packaging_size`;

-- 14/07/2026 --
ALTER TABLE `companies` ADD `include_integration` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `include_sec_remark`, ADD `integration_list` TEXT NULL AFTER `include_integration`;

-- 21/07/2026 --
ALTER TABLE `companies` ADD `grading_mode` VARCHAR(20) NOT NULL DEFAULT 'Standard' AFTER `packing_mode`, ADD `batch_packaging_mode` VARCHAR(20) NOT NULL DEFAULT 'Standard' AFTER `grading_mode`;

-- 03/08/2026 --
ALTER TABLE `wholesales` ADD `payment_method` VARCHAR(100) NULL AFTER `category`;

ALTER TABLE `wholesales_log` ADD `payment_method` VARCHAR(100) NULL AFTER `category`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WHOLESALES` AFTER INSERT ON `wholesales` FOR EACH ROW INSERT INTO wholesales_log (
    wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, category, payment_method, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, NEW.category, NEW.payment_method, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WHOLESALES` BEFORE UPDATE ON `wholesales` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO wholesales_log (
        wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, category, payment_method, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, NEW.category,NEW.payment_method, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

ALTER TABLE `companies` ADD `include_payment` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `include_integration`;

-- 05/08/2026 --
ALTER TABLE `products` ADD `pricing_currency` INT(11) NULL AFTER `pricing_type`;
ALTER TABLE `products` ADD `purchasing_pricing_currency` INT(11) NULL AFTER `purchasing_pricing_type`;
ALTER TABLE `products_log` ADD `pricing_currency` INT(11) NULL AFTER `pricing_type`;
ALTER TABLE `products_log` ADD `purchasing_pricing_currency` INT(11) NULL AFTER `purchasing_pricing_type`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCTS` AFTER INSERT ON `products` FOR EACH ROW INSERT INTO products_log (
    product_id, product_code, product_name, product_sn, batch_no, parts_no, uom, remark, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, weight, customer, is_manual, range_set, ok_weight, ok_weight_unit, lo_weight, lo_weight_unit, hi_weight, hi_weight_unit, packaging, category, product_image, state, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.product_code, NEW.product_name, NEW.product_sn, NEW.batch_no, NEW.parts_no, NEW.uom, NEW.remark, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.weight, NEW.customer, NEW.is_manual, NEW.range_set, NEW.ok_weight, NEW.ok_weight_unit, NEW.lo_weight, NEW.lo_weight_unit, NEW.hi_weight, NEW.hi_weight_unit, NEW.packaging, NEW.category, NEW.product_image, NEW.state, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCTS` BEFORE UPDATE ON `products` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into products_log table
    INSERT INTO products_log (
      product_id, product_code, product_name, product_sn, batch_no, parts_no, uom, remark, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, weight, customer, is_manual, range_set, ok_weight, ok_weight_unit, lo_weight, lo_weight_unit, hi_weight, hi_weight_unit, packaging, category, product_image, state, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.product_code, NEW.product_name, NEW.product_sn, NEW.batch_no, NEW.parts_no, NEW.uom, NEW.remark, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.weight, NEW.customer, NEW.is_manual, NEW.range_set, NEW.ok_weight, NEW.ok_weight_unit, NEW.lo_weight, NEW.lo_weight_unit, NEW.hi_weight, NEW.hi_weight_unit, NEW.packaging, NEW.category, NEW.product_image, NEW.state, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `product_customers` ADD `pricing_currency` INT(11) NULL AFTER `pricing_type`;
ALTER TABLE `product_customers` ADD `purchasing_pricing_currency` INT(11) NULL AFTER `purchasing_pricing_type`;
ALTER TABLE `product_customers_log` ADD `pricing_currency` INT(11) NULL AFTER `pricing_type`;
ALTER TABLE `product_customers_log` ADD `purchasing_pricing_currency` INT(11) NULL AFTER `purchasing_pricing_type`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCT_CUSTOMERS` AFTER INSERT ON `product_customers` FOR EACH ROW INSERT INTO product_customers_log (
    product_customer_id, product_id, customer_id, grade_id, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, deleted, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.product_id, NEW.customer_id, NEW.grade_id, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.deleted, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCT_CUSTOMERS` BEFORE UPDATE ON `product_customers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Skip if bulk soft-delete flag is set
    IF @skip_customer_log IS NULL THEN
      -- Check if deleted = 1, set action_id to 3, otherwise set to 2
      IF NEW.deleted = 1 THEN
          SET action_value = 3;
      ELSE
          SET action_value = 2;
      END IF;

      -- Insert into product_customers_log table
      INSERT INTO product_customers_log (
        product_customer_id, product_id, customer_id, grade_id, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, deleted, action_id, action_by, event_date
      ) 
      VALUES (
          NEW.id, NEW.product_id, NEW.customer_id, NEW.grade_id, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.deleted, action_value, NEW.modified_by, NEW.modified_datetime
      );
    END IF;
END
$$
DELIMITER ;

ALTER TABLE `product_suppliers` ADD `purchasing_pricing_currency` INT(11) NULL AFTER `purchasing_pricing_type`;
ALTER TABLE `product_suppliers_log` ADD `purchasing_pricing_currency` INT(11) NULL AFTER `purchasing_pricing_type`;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCT_SUPPLIERS` AFTER INSERT ON `product_suppliers` FOR EACH ROW INSERT INTO product_suppliers_log (
    product_supplier_id, product_id, supplier_id, grade_id, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, deleted, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.product_id, NEW.supplier_id, NEW.grade_id, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.deleted, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCT_SUPPLIERS` BEFORE UPDATE ON `product_suppliers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Skip if bulk soft-delete flag is set
    IF @skip_supplier_log IS NULL THEN
        -- Check if deleted = 1, set action_id to 3, otherwise set to 2
        IF NEW.deleted = 1 THEN
            SET action_value = 3;
        ELSE
            SET action_value = 2;
        END IF;

        -- Insert into product_suppliers_log table
        INSERT INTO product_suppliers_log (
          product_supplier_id, product_id, supplier_id, grade_id, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, deleted, action_id, action_by, event_date
        ) 
        VALUES (
            NEW.id, NEW.product_id, NEW.supplier_id, NEW.grade_id, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.deleted, action_value, NEW.modified_by, NEW.modified_datetime
        );
    END IF;
END
$$
DELIMITER ;

ALTER TABLE `product_grades` ADD `pricing_currency` INT(11) NULL AFTER `pricing_type`;
ALTER TABLE `product_grades` ADD `purchasing_pricing_currency` INT(11) NULL AFTER `purchasing_pricing_type`;
ALTER TABLE `product_grades_log` ADD `pricing_currency` INT(11) NULL AFTER `pricing_type`;
ALTER TABLE `product_grades_log` ADD `purchasing_pricing_currency` INT(11) NULL AFTER `purchasing_pricing_type`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCT_GRADES` AFTER INSERT ON `product_grades` FOR EACH ROW INSERT INTO product_grades_log (
    product_grade_id, product_id, grade_id, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, deleted, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.product_id, NEW.grade_id, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.deleted, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCT_GRADES` BEFORE UPDATE ON `product_grades` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Skip if bulk soft-delete flag is set
    IF @skip_grade_log IS NULL THEN
      -- Check if deleted = 1, set action_id to 3, otherwise set to 2
      IF NEW.deleted = 1 THEN
          SET action_value = 3;
      ELSE
          SET action_value = 2;
      END IF;

      -- Insert into product_grades_log table
      INSERT INTO product_grades_log (
        product_grade_id, product_id, grade_id, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, deleted, action_id, action_by, event_date
      ) 
      VALUES (
          NEW.id, NEW.product_id, NEW.grade_id, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.deleted, action_value, NEW.modified_by, NEW.modified_datetime
      );
    END IF;
END
$$
DELIMITER ;

-- 09/08/2026 --
ALTER TABLE `customers` ADD `customer_type` VARCHAR(10) NOT NULL DEFAULT 'Normal' AFTER `pending_bins`;
ALTER TABLE `customers_log` ADD `customer_type` VARCHAR(10) NOT NULL DEFAULT 'Normal' AFTER `pending_bins`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_CUSTOMER` AFTER INSERT ON `customers` FOR EACH ROW INSERT INTO customers_log (
    customer_id, customer_code, reg_no, customer_name, customer_address, customer_address2, customer_address3, customer_address4, states, customer_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, currency, parent, customer, is_manual, pending_bins, customer_type, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.customer_code, NEW.reg_no, NEW.customer_name, NEW.customer_address, NEW.customer_address2, NEW.customer_address3, NEW.customer_address4, NEW.states, NEW.customer_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.currency, NEW.parent, NEW.customer, NEW.is_manual, NEW.pending_bins, NEW.customer_type, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_CUSTOMER` BEFORE UPDATE ON `customers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into customers_log table
    INSERT INTO customers_log (
      customer_id, customer_code, reg_no, customer_name, customer_address, customer_address2, customer_address3, customer_address4, states, customer_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, currency, parent, customer, is_manual, pending_bins, customer_type, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.customer_code, NEW.reg_no, NEW.customer_name, NEW.customer_address, NEW.customer_address2, NEW.customer_address3, NEW.customer_address4, NEW.states, NEW.customer_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.currency, NEW.parent, NEW.customer, NEW.is_manual, NEW.pending_bins, NEW.customer_type, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `supplies` ADD `supplier_type` VARCHAR(10) NOT NULL DEFAULT 'Normal' AFTER `currency`;
ALTER TABLE `supplies_log` ADD `supplier_type` VARCHAR(10) NOT NULL DEFAULT 'Normal' AFTER `currency`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_SUPPLIER` AFTER INSERT ON `supplies` FOR EACH ROW INSERT INTO supplies_log (
    supplier_id, supplier_code, reg_no, supplier_name, supplier_address, supplier_address2, supplier_address3, supplier_address4, states, supplier_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, billing_state, billing_pic, billing_phone, billing_fax, currency, supplier_type, parent, customer, is_manual, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.supplier_code, NEW.reg_no, NEW.supplier_name, NEW.supplier_address, NEW.supplier_address2, NEW.supplier_address3, NEW.supplier_address4, NEW.states, NEW.supplier_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.billing_state, NEW.billing_pic, NEW.billing_phone, NEW.billing_fax, NEW.currency, NEW.supplier_type, NEW.parent, NEW.customer, NEW.is_manual, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_SUPPLIER` BEFORE UPDATE ON `supplies` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into supplies_log table
    INSERT INTO supplies_log (
      supplier_id, supplier_code, reg_no, supplier_name, supplier_address, supplier_address2, supplier_address3, supplier_address4, states, supplier_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, billing_state, billing_pic, billing_phone, billing_fax, currency, supplier_type, parent, customer, is_manual, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.supplier_code, NEW.reg_no, NEW.supplier_name, NEW.supplier_address, NEW.supplier_address2, NEW.supplier_address3, NEW.supplier_address4, NEW.states, NEW.supplier_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.billing_state, NEW.billing_pic, NEW.billing_phone, NEW.billing_fax, NEW.currency, NEW.supplier_type, NEW.parent, NEW.customer, NEW.is_manual, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `product_grades` ADD `type` VARCHAR(10) NOT NULL DEFAULT 'Local' AFTER `grade_id`;
ALTER TABLE `product_grades_log` ADD `type` VARCHAR(10) NOT NULL DEFAULT 'Local' AFTER `grade_id`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCT_GRADES` AFTER INSERT ON `product_grades` FOR EACH ROW INSERT INTO product_grades_log (
    product_grade_id, product_id, grade_id, type, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, deleted, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.product_id, NEW.grade_id, NEW.type, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.deleted, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCT_GRADES` BEFORE UPDATE ON `product_grades` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Skip if bulk soft-delete flag is set
    IF @skip_grade_log IS NULL THEN
      -- Check if deleted = 1, set action_id to 3, otherwise set to 2
      IF NEW.deleted = 1 THEN
          SET action_value = 3;
      ELSE
          SET action_value = 2;
      END IF;

      -- Insert into product_grades_log table
      INSERT INTO product_grades_log (
        product_grade_id, product_id, grade_id, type, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, deleted, action_id, action_by, event_date
      ) 
      VALUES (
          NEW.id, NEW.product_id, NEW.grade_id, NEW.type, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.deleted, action_value, NEW.modified_by, NEW.modified_datetime
      );
    END IF;
END
$$
DELIMITER ;

ALTER TABLE `product_suppliers` ADD `type` VARCHAR(10) NOT NULL DEFAULT 'Local' AFTER `grade_id`;
ALTER TABLE `product_suppliers_log` ADD `type` VARCHAR(10) NOT NULL DEFAULT 'Local' AFTER `grade_id`;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCT_SUPPLIERS` AFTER INSERT ON `product_suppliers` FOR EACH ROW INSERT INTO product_suppliers_log (
    product_supplier_id, product_id, supplier_id, grade_id, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, deleted, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.product_id, NEW.supplier_id, NEW.grade_id, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.deleted, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCT_SUPPLIERS` BEFORE UPDATE ON `product_suppliers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Skip if bulk soft-delete flag is set
    IF @skip_supplier_log IS NULL THEN
        -- Check if deleted = 1, set action_id to 3, otherwise set to 2
        IF NEW.deleted = 1 THEN
            SET action_value = 3;
        ELSE
            SET action_value = 2;
        END IF;

        -- Insert into product_suppliers_log table
        INSERT INTO product_suppliers_log (
          product_supplier_id, product_id, supplier_id, grade_id, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, deleted, action_id, action_by, event_date
        ) 
        VALUES (
            NEW.id, NEW.product_id, NEW.supplier_id, NEW.grade_id, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.deleted, action_value, NEW.modified_by, NEW.modified_datetime
        );
    END IF;
END
$$
DELIMITER ;

ALTER TABLE `product_customers` ADD `type` VARCHAR(10) NOT NULL DEFAULT 'Local' AFTER `grade_id`;
ALTER TABLE `product_customers_log` ADD `type` VARCHAR(10) NOT NULL DEFAULT 'Local' AFTER `grade_id`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCT_CUSTOMERS` AFTER INSERT ON `product_customers` FOR EACH ROW INSERT INTO product_customers_log (
    product_customer_id, product_id, customer_id, grade_id, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, deleted, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.product_id, NEW.customer_id, NEW.grade_id, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.deleted, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCT_CUSTOMERS` BEFORE UPDATE ON `product_customers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Skip if bulk soft-delete flag is set
    IF @skip_customer_log IS NULL THEN
      -- Check if deleted = 1, set action_id to 3, otherwise set to 2
      IF NEW.deleted = 1 THEN
          SET action_value = 3;
      ELSE
          SET action_value = 2;
      END IF;

      -- Insert into product_customers_log table
      INSERT INTO product_customers_log (
        product_customer_id, product_id, customer_id, grade_id, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, deleted, action_id, action_by, event_date
      ) 
      VALUES (
          NEW.id, NEW.product_id, NEW.customer_id, NEW.grade_id, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.deleted, action_value, NEW.modified_by, NEW.modified_datetime
      );
    END IF;
END
$$
DELIMITER ;

ALTER TABLE `packaging_batches` ADD `type` VARCHAR(10) NOT NULL DEFAULT 'Local' AFTER `production_line`;
ALTER TABLE `packaging_batch_logs` ADD `type` VARCHAR(10) NOT NULL DEFAULT 'Local' AFTER `production_line`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PACKAGING_BATCH` AFTER INSERT ON `packaging_batches` FOR EACH ROW INSERT INTO packaging_batch_logs (
  packaging_batch_id, batch_no, packaging_date, remarks, location, production_line, type, company, deleted, delete_reason, status, action_id, action_by, event_date
) 
VALUES (
  NEW.id, NEW.batch_no, NEW.packaging_date, NEW.remarks, NEW.location, NEW.production_line, NEW.type, NEW.company, NEW.deleted, NEW.delete_reason, NEW.status, 1, NEW.created_by, NEW.created_date
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PACKAGING_BATCH` BEFORE UPDATE ON `packaging_batches` FOR EACH ROW BEGIN
  DECLARE action_value INT;

  IF NEW.deleted = 1 THEN
      SET action_value = 3;
  ELSE
      SET action_value = 2;
  END IF;

  INSERT INTO packaging_batch_logs (
    packaging_batch_id, batch_no, packaging_date, remarks, location, production_line, type, company, deleted, delete_reason, status, action_id, action_by, event_date
  ) 
  VALUES (
    NEW.id, NEW.batch_no, NEW.packaging_date, NEW.remarks, NEW.location, NEW.production_line, NEW.type, NEW.company, NEW.deleted, NEW.delete_reason, NEW.status, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

-- 15/08/2026 --
CREATE TABLE `integration_configs` (
  `id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `integration_type` varchar(30) NOT NULL,
  `module` varchar(20) NOT NULL,
  `status` varchar(20) NOT NULL,
  `name` varchar(30) NOT NULL,
  `description` text DEFAULT NULL,
  `config_json` longtext NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_datetime` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `integration_configs` ADD PRIMARY KEY (`id`);

ALTER TABLE `integration_configs` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- 21/08/2026 --
ALTER TABLE `companies` ADD COLUMN `running_no_type` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=simple sequential, 1=per entity monthly reset' AFTER indicator;

CREATE TABLE `running_no_entity` (
  `id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `module` varchar(30) NOT NULL,
  `transaction_status` varchar(30) NOT NULL,
  `entity_id` int(11) NOT NULL,
  `prefix` varchar(10) NOT NULL,
  `value` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `running_no_entity` ADD PRIMARY KEY (`id`); 

ALTER TABLE `running_no_entity` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `statuses` ADD `entity_type` VARCHAR(10) NOT NULL AFTER `status`;

UPDATE statuses SET entity_type = 'Customer' WHERE status IN ('OUTGOING', 'DISPATCH', 'STOCK-BAL', 'NITROGEN', 'REJECT', 'Dispatch', 'SALES');

UPDATE statuses SET entity_type = 'Supplier' WHERE status IN ('INCOMING', 'RECEIVING', 'Receiving', 'PURCHASE');

ALTER TABLE `customers` ADD `invoice_code` VARCHAR(10) NULL AFTER `customer_type`;

ALTER TABLE `customers_log` ADD `invoice_code` VARCHAR(10) NULL AFTER `customer_type`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_CUSTOMER` AFTER INSERT ON `customers` FOR EACH ROW INSERT INTO customers_log (
    customer_id, customer_code, reg_no, customer_name, customer_address, customer_address2, customer_address3, customer_address4, states, customer_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, currency, parent, customer, is_manual, pending_bins, customer_type, invoice_code, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.customer_code, NEW.reg_no, NEW.customer_name, NEW.customer_address, NEW.customer_address2, NEW.customer_address3, NEW.customer_address4, NEW.states, NEW.customer_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.currency, NEW.parent, NEW.customer, NEW.is_manual, NEW.pending_bins, NEW.customer_type, NEW.invoice_code, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_CUSTOMER` BEFORE UPDATE ON `customers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into customers_log table
    INSERT INTO customers_log (
      customer_id, customer_code, reg_no, customer_name, customer_address, customer_address2, customer_address3, customer_address4, states, customer_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, currency, parent, customer, is_manual, pending_bins, customer_type, invoice_code, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.customer_code, NEW.reg_no, NEW.customer_name, NEW.customer_address, NEW.customer_address2, NEW.customer_address3, NEW.customer_address4, NEW.states, NEW.customer_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.currency, NEW.parent, NEW.customer, NEW.is_manual, NEW.pending_bins, NEW.customer_type, NEW.invoice_code, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `supplies` ADD `invoice_code` VARCHAR(10) NULL AFTER `supplier_type`;

ALTER TABLE `supplies_log` ADD `invoice_code` VARCHAR(10) NULL AFTER `supplier_type`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_SUPPLIER` AFTER INSERT ON `supplies` FOR EACH ROW INSERT INTO supplies_log (
    supplier_id, supplier_code, reg_no, supplier_name, supplier_address, supplier_address2, supplier_address3, supplier_address4, states, supplier_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, billing_state, billing_pic, billing_phone, billing_fax, currency, supplier_type, invoice_code, parent, customer, is_manual, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.supplier_code, NEW.reg_no, NEW.supplier_name, NEW.supplier_address, NEW.supplier_address2, NEW.supplier_address3, NEW.supplier_address4, NEW.states, NEW.supplier_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.billing_state, NEW.billing_pic, NEW.billing_phone, NEW.billing_fax, NEW.currency, NEW.supplier_type, NEW.invoice_code, NEW.parent, NEW.customer, NEW.is_manual, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_SUPPLIER` BEFORE UPDATE ON `supplies` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into supplies_log table
    INSERT INTO supplies_log (
      supplier_id, supplier_code, reg_no, supplier_name, supplier_address, supplier_address2, supplier_address3, supplier_address4, states, supplier_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, billing_state, billing_pic, billing_phone, billing_fax, currency, supplier_type, invoice_code, parent, customer, is_manual, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.supplier_code, NEW.reg_no, NEW.supplier_name, NEW.supplier_address, NEW.supplier_address2, NEW.supplier_address3, NEW.supplier_address4, NEW.states, NEW.supplier_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.billing_state, NEW.billing_pic, NEW.billing_phone, NEW.billing_fax, NEW.currency, NEW.supplier_type, NEW.invoice_code, NEW.parent, NEW.customer, NEW.is_manual, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

-- 27/08/2026 --
ALTER TABLE `companies` ADD `include_pcs_basket` VARCHAR(1) NOT NULL DEFAULT 'N' AFTER `include_invoice`;

-- 28/08/2026 --
ALTER TABLE `users` ADD `allow_price` VARCHAR(1) NOT NULL DEFAULT 'Y' AFTER `allow_delete`;

ALTER TABLE `users` ADD `module_access` TEXT NULL AFTER `allow_price`;

-- 31/08/2026 --
ALTER TABLE `companies` ADD `column_setup` LONGTEXT NULL AFTER `running_no_type`;

ALTER TABLE `products` ADD `colour` VARCHAR(10) NULL AFTER `state`;

ALTER TABLE `products_log` ADD `colour` VARCHAR(10) NULL AFTER `state`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCTS` AFTER INSERT ON `products` FOR EACH ROW INSERT INTO products_log (
    product_id, product_code, product_name, product_sn, batch_no, parts_no, uom, remark, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, weight, customer, is_manual, range_set, ok_weight, ok_weight_unit, lo_weight, lo_weight_unit, hi_weight, hi_weight_unit, packaging, category, product_image, state, colour, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.product_code, NEW.product_name, NEW.product_sn, NEW.batch_no, NEW.parts_no, NEW.uom, NEW.remark, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.weight, NEW.customer, NEW.is_manual, NEW.range_set, NEW.ok_weight, NEW.ok_weight_unit, NEW.lo_weight, NEW.lo_weight_unit, NEW.hi_weight, NEW.hi_weight_unit, NEW.packaging, NEW.category, NEW.product_image, NEW.state, NEW.colour, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCTS` BEFORE UPDATE ON `products` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into products_log table
    INSERT INTO products_log (
      product_id, product_code, product_name, product_sn, batch_no, parts_no, uom, remark, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, weight, customer, is_manual, range_set, ok_weight, ok_weight_unit, lo_weight, lo_weight_unit, hi_weight, hi_weight_unit, packaging, category, product_image, state, colour, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.product_code, NEW.product_name, NEW.product_sn, NEW.batch_no, NEW.parts_no, NEW.uom, NEW.remark, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.weight, NEW.customer, NEW.is_manual, NEW.range_set, NEW.ok_weight, NEW.ok_weight_unit, NEW.lo_weight, NEW.lo_weight_unit, NEW.hi_weight, NEW.hi_weight_unit, NEW.packaging, NEW.category, NEW.product_image, NEW.state, NEW.colour, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

-- 01/09/2026 --
ALTER TABLE `wholesales` 
ADD `empty_baskets_weight` DECIMAL(10,2) NULL AFTER `payment_method`,
ADD `basket_count` INT NULL AFTER `empty_baskets_weight`,
ADD `avg_basket_weight` DECIMAL(10,2) NULL AFTER `basket_count`;

ALTER TABLE `wholesales_log` 
ADD `empty_baskets_weight` DECIMAL(10,2) NULL AFTER `payment_method`,
ADD `basket_count` INT NULL AFTER `empty_baskets_weight`,
ADD `avg_basket_weight` DECIMAL(10,2) NULL AFTER `basket_count`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WHOLESALES` AFTER INSERT ON `wholesales` FOR EACH ROW INSERT INTO wholesales_log (
    wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, category, payment_method, empty_baskets_weight, basket_count, avg_basket_weight, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, NEW.category, NEW.payment_method, NEW.empty_baskets_weight, NEW.basket_count, NEW.avg_basket_weight, 1, NEW.created_by, NOW()
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WHOLESALES` BEFORE UPDATE ON `wholesales` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO wholesales_log (
        wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, category, payment_method, empty_baskets_weight, basket_count, avg_basket_weight, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, NEW.category, NEW.payment_method, NEW.empty_baskets_weight, NEW.basket_count, NEW.avg_basket_weight, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

CREATE TABLE `company_features` (
  `id` int(11) NOT NULL,
  `company` int(11) NOT NULL,
  `feature` varchar(50) NOT NULL,
  `value` varchar(1) NOT NULL DEFAULT 'N',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `company_features` ADD PRIMARY KEY (`id`);

ALTER TABLE `company_features` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- First, clean up duplicate rows (keep the earliest one)
TRUNCATE TABLE company_features;

-- Insert features for all companies from existing columns
INSERT INTO company_features (company, feature, value)
SELECT id, 'include_price', COALESCE(include_price, 'N') FROM companies
UNION ALL
SELECT id, 'include_photo', COALESCE(include_photo, 'N') FROM companies
UNION ALL
SELECT id, 'include_barcode', COALESCE(include_barcode, 'N') FROM companies
UNION ALL
SELECT id, 'include_sec_remark', COALESCE(include_sec_remark, 'N') FROM companies
UNION ALL
SELECT id, 'include_sec_validation', COALESCE(include_sec_validation, 'N') FROM companies
UNION ALL
SELECT id, 'include_invoice', COALESCE(include_invoice, 'N') FROM companies
UNION ALL
SELECT id, 'include_payment', COALESCE(include_payment, 'N') FROM companies
UNION ALL
SELECT id, 'include_pcs_basket', COALESCE(include_pcs_basket, 'N') FROM companies
UNION ALL
SELECT id, 'allow_manual_post', COALESCE(allow_manual_post, 'N') FROM companies
UNION ALL
SELECT id, 'include_integration', COALESCE(include_integration, 'N') FROM companies;

-- 02/09/2026 --
ALTER TABLE `packaging_batch_items` ADD `supplier_id` INT(11) NULL AFTER `packaging_batch_id`;

ALTER TABLE `packaging_batches` ADD `label_remark` TEXT NULL AFTER `remarks`;

ALTER TABLE `packaging_batch_logs` ADD `label_remark` TEXT NULL AFTER `remarks`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PACKAGING_BATCH` AFTER INSERT ON `packaging_batches` FOR EACH ROW INSERT INTO packaging_batch_logs (
  packaging_batch_id, batch_no, packaging_date, remarks, label_remark, location, production_line, type, company, deleted, delete_reason, status, action_id, action_by, event_date
) 
VALUES (
  NEW.id, NEW.batch_no, NEW.packaging_date, NEW.remarks, NEW.label_remark, NEW.location, NEW.production_line, NEW.type, NEW.company, NEW.deleted, NEW.delete_reason, NEW.status, 1, NEW.created_by, NEW.created_date
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PACKAGING_BATCH` BEFORE UPDATE ON `packaging_batches` FOR EACH ROW BEGIN
  DECLARE action_value INT;

  IF NEW.deleted = 1 THEN
      SET action_value = 3;
  ELSE
      SET action_value = 2;
  END IF;

  INSERT INTO packaging_batch_logs (
    packaging_batch_id, batch_no, packaging_date, remarks, label_remark, location, production_line, type, company, deleted, delete_reason, status, action_id, action_by, event_date
  ) 
  VALUES (
    NEW.id, NEW.batch_no, NEW.packaging_date, NEW.remarks, NEW.label_remark, NEW.location, NEW.production_line, NEW.type, NEW.company, NEW.deleted, NEW.delete_reason, NEW.status, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

CREATE TABLE `stock_adjustment_daily` (
  `id` int(11) NOT NULL,
  `adjustment_date` datetime NOT NULL,
  `product` int(11) NOT NULL,
  `grade` int(11) NOT NULL,
  `adjustment` varchar(10) NOT NULL DEFAULT 0,
  `company` int(11) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `stock_adjustment_daily` ADD PRIMARY KEY (`id`);

ALTER TABLE `stock_adjustment_daily` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `stock_adjustment_daily` ADD COLUMN `balance_before` varchar(10) NOT NULL DEFAULT 0 AFTER `grade`;

-- 20/09/2026 --
CREATE TABLE `stock_adjustments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `adjustment_no` varchar(50) NOT NULL,
  `adjustment_date` date NOT NULL,
  `remark` text DEFAULT NULL,
  `total_items` int(11) DEFAULT 0,
  `total_qty` varchar(20) DEFAULT '0',
  `total_cost` varchar(20) DEFAULT '0',
  `company` int(11) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime DEFAULT CURRENT_TIMESTAMP,
  `modified_by` int(11) DEFAULT NULL,
  `modified_datetime` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `stock_adjustment_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `stk_adjustment_id` int(11) NOT NULL,
  `adjustment_no` varchar(50) NOT NULL,
  `adjustment_date` date NOT NULL,
  `remark` text DEFAULT NULL,
  `total_items` int(11) DEFAULT 0,
  `total_qty` varchar(20) DEFAULT '0',
  `total_cost` varchar(20) DEFAULT '0',
  `company` int(11) NOT NULL,
  `action_id` varchar(5) NOT NULL,
  `action_by` varchar(15) NOT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_STK_ADJ` AFTER INSERT ON `stock_adjustments` FOR EACH ROW 
  INSERT INTO stock_adjustment_log (
    stk_adjustment_id, adjustment_no, adjustment_date, remark, total_items, total_qty, total_cost, company, action_id, action_by, event_date
  ) 
  VALUES (
    NEW.id, NEW.adjustment_no, NEW.adjustment_date, NEW.remark, NEW.total_items, NEW.total_qty, NEW.total_cost, NEW.company, 1, NEW.created_by, NOW()
  )
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_STK_ADJ` BEFORE UPDATE ON `stock_adjustments` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO stock_adjustment_log (
        stk_adjustment_id, adjustment_no, adjustment_date, remark, total_items, total_qty, total_cost, company, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.adjustment_no, NEW.adjustment_date, NEW.remark, NEW.total_items, NEW.total_qty, NEW.total_cost, NEW.company, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

CREATE TABLE `stock_adjustment_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `adjustment_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `grade` varchar(50) DEFAULT NULL,
  `quantity_before` varchar(20) DEFAULT '0',
  `adjustment_qty` varchar(20) DEFAULT '0',
  `quantity_after` varchar(20) DEFAULT '0',
  `unit_cost` varchar(20) DEFAULT '0',
  `total_cost` varchar(20) DEFAULT '0',
  `reason` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `modified_by` int(11) DEFAULT NULL,
  `created_datetime` datetime DEFAULT CURRENT_TIMESTAMP,
  `modified_datetime` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `stock_adjustment_item_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `item_id` int(11) NOT NULL,
  `adjustment_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `grade` varchar(50) DEFAULT NULL,
  `quantity_before` varchar(20) DEFAULT '0',
  `adjustment_qty` varchar(20) DEFAULT '0',
  `quantity_after` varchar(20) DEFAULT '0',
  `unit_cost` varchar(20) DEFAULT '0',
  `total_cost` varchar(20) DEFAULT '0',
  `reason` varchar(255) DEFAULT NULL,
  `action_id` varchar(5) NOT NULL,
  `action_by` varchar(15) NOT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_STK_ADJ_ITEM` AFTER INSERT ON `stock_adjustment_items` FOR EACH ROW 
  INSERT INTO stock_adjustment_item_log (
    item_id, adjustment_id, product_id, grade, quantity_before, adjustment_qty, quantity_after, unit_cost, total_cost, reason, action_id, action_by, event_date
  ) 
  VALUES (
    NEW.id, NEW.adjustment_id, NEW.product_id, NEW.grade, NEW.quantity_before, NEW.adjustment_qty, NEW.quantity_after, NEW.unit_cost, NEW.total_cost, NEW.reason, 1, NEW.created_by, NOW()
  )
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_STK_ADJ_ITEM` BEFORE UPDATE ON `stock_adjustment_items` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO stock_adjustment_item_log (
        item_id, adjustment_id, product_id, grade, quantity_before, adjustment_qty, quantity_after, unit_cost, total_cost, reason, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.adjustment_id, NEW.product_id, NEW.grade, NEW.quantity_before, NEW.adjustment_qty, NEW.quantity_after, NEW.unit_cost, NEW.total_cost, NEW.reason, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

-- 21/09/2026 --
ALTER TABLE `customers` ADD `ssm` VARCHAR(30) NULL AFTER `reg_no`, ADD `ssm_file` TEXT NULL AFTER `ssm`, ADD `ic_no` VARCHAR(20) NULL AFTER `ssm_file`;
ALTER TABLE `customers` ADD `ctos_report_no` VARCHAR(100) NULL AFTER `ic_no`;
ALTER TABLE `customers_log` ADD `ssm` VARCHAR(30) NULL AFTER `reg_no`, ADD `ssm_file` TEXT NULL AFTER `ssm`, ADD `ic_no` VARCHAR(20) NULL AFTER `ssm_file`;
ALTER TABLE `customers_log` ADD `ctos_report_no` VARCHAR(100) NULL AFTER `ic_no`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_CUSTOMER` AFTER INSERT ON `customers` FOR EACH ROW INSERT INTO customers_log (
    customer_id, customer_code, reg_no, ssm, ssm_file, ic_no, ctos_report_no, customer_name, customer_address, customer_address2, customer_address3, customer_address4, states, customer_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, currency, parent, customer, is_manual, pending_bins, customer_type, invoice_code, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.customer_code, NEW.reg_no, NEW.ssm, NEW.ssm_file, NEW.ic_no, NEW.ctos_report_no, NEW.customer_name, NEW.customer_address, NEW.customer_address2, NEW.customer_address3, NEW.customer_address4, NEW.states, NEW.customer_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.currency, NEW.parent, NEW.customer, NEW.is_manual, NEW.pending_bins, NEW.customer_type, NEW.invoice_code, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_CUSTOMER` BEFORE UPDATE ON `customers` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into customers_log table
    INSERT INTO customers_log (
        customer_id, customer_code, reg_no, ssm, ssm_file, ic_no, ctos_report_no, customer_name, customer_address, customer_address2, customer_address3, customer_address4, states, customer_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, currency, parent, customer, is_manual, pending_bins, customer_type, invoice_code, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.customer_code, NEW.reg_no, NEW.ssm, NEW.ssm_file, NEW.ic_no, NEW.ctos_report_no, NEW.customer_name, NEW.customer_address, NEW.customer_address2, NEW.customer_address3, NEW.customer_address4, NEW.states, NEW.customer_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.currency, NEW.parent, NEW.customer, NEW.is_manual, NEW.pending_bins, NEW.customer_type, NEW.invoice_code, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

ALTER TABLE `supplies` ADD `ssm` VARCHAR(30) NULL AFTER `reg_no`, ADD `ssm_file` TEXT NULL AFTER `ssm`, ADD `ic_no` VARCHAR(20) NULL AFTER `ssm_file`;
ALTER TABLE `supplies` ADD `ctos_report_no` VARCHAR(100) NULL AFTER `ic_no`;
ALTER TABLE `supplies_log` ADD `ssm` VARCHAR(30) NULL AFTER `reg_no`, ADD `ssm_file` TEXT NULL AFTER `ssm`, ADD `ic_no` VARCHAR(20) NULL AFTER `ssm_file`;
ALTER TABLE `supplies_log` ADD `ctos_report_no` VARCHAR(100) NULL AFTER `ic_no`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_SUPPLIER` AFTER INSERT ON `supplies` FOR EACH ROW INSERT INTO supplies_log (
    supplier_id, supplier_code, reg_no, ssm, ssm_file, ic_no, ctos_report_no, supplier_name, supplier_address, supplier_address2, supplier_address3, supplier_address4, states, supplier_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, billing_state, billing_pic, billing_phone, billing_fax, currency, supplier_type, invoice_code, parent, customer, is_manual, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.supplier_code, NEW.reg_no, NEW.ssm, NEW.ssm_file, NEW.ic_no, NEW.ctos_report_no, NEW.supplier_name, NEW.supplier_address, NEW.supplier_address2, NEW.supplier_address3, NEW.supplier_address4, NEW.states, NEW.supplier_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.billing_state, NEW.billing_pic, NEW.billing_phone, NEW.billing_fax, NEW.currency, NEW.supplier_type, NEW.invoice_code, NEW.parent, NEW.customer, NEW.is_manual, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_SUPPLIER` BEFORE UPDATE ON `supplies` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into supplies_log table
    INSERT INTO supplies_log (
      supplier_id, supplier_code, reg_no, ssm, ssm_file, ic_no, ctos_report_no, supplier_name, supplier_address, supplier_address2, supplier_address3, supplier_address4, states, supplier_phone, pic, fax, billing_name, billing_address, billing_address2, billing_address3, billing_address4, billing_state, billing_pic, billing_phone, billing_fax, currency, supplier_type, invoice_code, parent, customer, is_manual, action_id, action_by, event_date
    ) 
    VALUES (
      NEW.id, NEW.supplier_code, NEW.reg_no, NEW.ssm, NEW.ssm_file, NEW.ic_no, NEW.ctos_report_no, NEW.supplier_name, NEW.supplier_address, NEW.supplier_address2, NEW.supplier_address3, NEW.supplier_address4, NEW.states, NEW.supplier_phone, NEW.pic, NEW.fax, NEW.billing_name, NEW.billing_address, NEW.billing_address2, NEW.billing_address3, NEW.billing_address4, NEW.billing_state, NEW.billing_pic, NEW.billing_phone, NEW.billing_fax, NEW.currency, NEW.supplier_type, NEW.invoice_code, NEW.parent, NEW.customer, NEW.is_manual, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

-- 22/09/2026 --
ALTER TABLE `stock_adjustments` ADD `type` VARCHAR(10) NOT NULL AFTER `adjustment_date`;
ALTER TABLE `stock_adjustment_log` ADD `type` VARCHAR(10) NOT NULL AFTER `adjustment_date`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_STK_ADJ` AFTER INSERT ON `stock_adjustments` FOR EACH ROW 
  INSERT INTO stock_adjustment_log (
    stk_adjustment_id, adjustment_no, adjustment_date, type, remark, total_items, total_qty, total_cost, company, action_id, action_by, event_date
  ) 
  VALUES (
    NEW.id, NEW.adjustment_no, NEW.adjustment_date, NEW.type, NEW.remark, NEW.total_items, NEW.total_qty, NEW.total_cost, NEW.company, 1, NEW.created_by, NOW()
  )
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_STK_ADJ` BEFORE UPDATE ON `stock_adjustments` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO stock_adjustment_log (
        stk_adjustment_id, adjustment_no, adjustment_date, type, remark, total_items, total_qty, total_cost, company, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.adjustment_no, NEW.adjustment_date, NEW.type, NEW.remark, NEW.total_items, NEW.total_qty, NEW.total_cost, NEW.company, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

ALTER TABLE `raw_stock_balance` ADD `type` VARCHAR(10) DEFAULT 'Local' AFTER `grade`;

ALTER TABLE `stock_movements` ADD `type` VARCHAR(10) DEFAULT 'Local' AFTER `grade`;

ALTER TABLE `wholesales` ADD `type` VARCHAR(10) DEFAULT 'Local' AFTER `supplier`;

ALTER TABLE `wholesales_log` ADD `type` VARCHAR(10) DEFAULT 'Local' AFTER `supplier`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WHOLESALES` AFTER INSERT ON `wholesales` FOR EACH ROW INSERT INTO wholesales_log (
    wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, type, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, category, payment_method, empty_baskets_weight, basket_count, avg_basket_weight, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.type, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, NEW.category, NEW.payment_method, NEW.empty_baskets_weight, NEW.basket_count, NEW.avg_basket_weight, 1, NEW.created_by, NOW()
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WHOLESALES` BEFORE UPDATE ON `wholesales` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO wholesales_log (
        wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, type, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, location, category, payment_method, empty_baskets_weight, basket_count, avg_basket_weight, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.type, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.location, NEW.category, NEW.payment_method, NEW.empty_baskets_weight, NEW.basket_count, NEW.avg_basket_weight, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

UPDATE raw_stock_balance SET type = 'Local';

UPDATE stock_movements SET type = 'Local';

-- 04/10/2026 -- 
CREATE TABLE `repacking` (
  `id` int(11) NOT NULL,
  `repacking_no` varchar(20) NOT NULL,
  `repacking_date` date NOT NULL,
  `source_category` int(11) DEFAULT NULL,
  `target_category` int(11) DEFAULT NULL,
  `source_product` int(11) NOT NULL,
  `source_grade` int(11) DEFAULT NULL,
  `source_weight` decimal(12,2) NOT NULL,
  `type` varchar(10) NOT NULL DEFAULT 'Local',
  `company` int(11) NOT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_datetime` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `repacking` ADD PRIMARY KEY (`id`), ADD UNIQUE KEY `repacking_no` (`repacking_no`), ADD KEY `company` (`company`);

ALTER TABLE `repacking` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `repacking_items` (
  `id` int(11) NOT NULL,
  `repacking_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `grade_id` int(11) DEFAULT NULL,
  `weight` decimal(12,2) NOT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `modified_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `repacking_items` ADD PRIMARY KEY (`id`), ADD KEY `repacking_id` (`repacking_id`);

ALTER TABLE `repacking_items` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

CREATE TABLE `repacking_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `repacking_id` int(11) NOT NULL,
  `repacking_no` varchar(20) NOT NULL,
  `repacking_date` date NOT NULL,
  `source_category` int(11) DEFAULT NULL,
  `target_category` int(11) DEFAULT NULL,
  `source_product` int(11) NOT NULL,
  `source_grade` int(11) DEFAULT NULL,
  `source_weight` decimal(12,2) NOT NULL,
  `type` varchar(10) NOT NULL,
  `company` int(11) NOT NULL,
  `action_id` varchar(5) NOT NULL,
  `action_by` varchar(15) NOT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_REPACKING` AFTER INSERT ON `repacking` FOR EACH ROW
BEGIN
    INSERT INTO repacking_log (
        repacking_id, repacking_no, repacking_date, source_category, target_category, source_product, source_grade, source_weight, type, company, action_id, action_by, event_date
    ) VALUES (
        NEW.id, NEW.repacking_no, NEW.repacking_date, NEW.source_category, NEW.target_category, NEW.source_product, NEW.source_grade, NEW.source_weight, NEW.type, NEW.company, 1, NEW.created_by, NOW()
    );

    -- Picked up by the item triggers of the same save
    SET @repacking_log_id = LAST_INSERT_ID();
END
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_REPACKING` BEFORE UPDATE ON `repacking` FOR EACH ROW
BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO repacking_log (
        repacking_id, repacking_no, repacking_date, source_category, target_category, source_product, source_grade, source_weight, type, company, action_id, action_by, event_date
    ) VALUES (
        NEW.id, NEW.repacking_no, NEW.repacking_date, NEW.source_category, NEW.target_category, NEW.source_product, NEW.source_grade, NEW.source_weight, NEW.type, NEW.company, action_value, NEW.modified_by, NOW()
    );

    -- Picked up by the item triggers of the same save
    SET @repacking_log_id = LAST_INSERT_ID();
END
$$
DELIMITER ;

CREATE TABLE `repacking_items_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `item_id` int(11) NOT NULL,
  `repacking_id` int(11) NOT NULL,
  `repacking_log_id` int(11) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `grade_id` int(11) DEFAULT NULL,
  `weight` decimal(12,2) NOT NULL,
  `action_id` varchar(5) NOT NULL,
  `action_by` varchar(15) NOT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `repacking_log_id` (`repacking_log_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_REPACKING_ITEM` AFTER INSERT ON `repacking_items` FOR EACH ROW
INSERT INTO repacking_items_log (
    item_id, repacking_id, repacking_log_id, product_id, grade_id, weight, action_id, action_by, event_date
) VALUES (
    NEW.id, NEW.repacking_id, @repacking_log_id, NEW.product_id, NEW.grade_id, NEW.weight, 1, NEW.created_by, NOW()
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_REPACKING_ITEM` BEFORE UPDATE ON `repacking_items` FOR EACH ROW
BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO repacking_items_log (
        item_id, repacking_id, repacking_log_id, product_id, grade_id, weight, action_id, action_by, event_date
    ) VALUES (
        NEW.id, NEW.repacking_id, @repacking_log_id, NEW.product_id, NEW.grade_id, NEW.weight, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

-- 17/10/2026 --
UPDATE message_resource SET en='Target Product', zh='目标产品', my='Produk Sasaran', ne='இலக்கு தயாரிப்பு', ja='対象製品' WHERE message_key_code='target_products_packed_code';
UPDATE message_resource SET en='Product', zh='产品', my='Produk', ne='தயாரிப்பு', ja='製品' WHERE message_key_code='product_bulk_code';

ALTER TABLE `companies` ADD `stock_level` VARCHAR(10) NOT NULL DEFAULT 'GRADE' AFTER `photo_upload_mode`;
ALTER TABLE `grading_stock_balance` ADD `type` VARCHAR(20) NOT NULL DEFAULT 'Local' AFTER `grade`;
ALTER TABLE `grading` ADD `type` VARCHAR(20) NOT NULL DEFAULT 'Local' AFTER `location`;
ALTER TABLE `grading_log` ADD `type` VARCHAR(20) NOT NULL DEFAULT 'Local' AFTER `indicator`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_GRADING` AFTER INSERT ON `grading` FOR EACH ROW INSERT INTO grading_log (
  grading_id, grading_no, location, indicator, type, start_date, end_date, product_category, remark, company, deleted, delete_reason, action_id, action_by, event_date
)
VALUES (
  NEW.id, NEW.grading_no, NEW.location, NEW.indicator, NEW.type, NEW.start_date, NEW.end_date, NEW.product_category, NEW.remark, NEW.company, NEW.deleted, NEW.delete_reason, 1, NEW.created_by, NEW.created_date
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_GRADING` BEFORE UPDATE ON `grading` FOR EACH ROW BEGIN
  DECLARE action_value INT;

  IF NEW.deleted = 1 THEN
      SET action_value = 3;
  ELSE
      SET action_value = 2;
  END IF;

  INSERT INTO grading_log (
      grading_id, grading_no, location, indicator, type, start_date, end_date, product_category, remark, company, deleted, delete_reason, action_id, action_by, event_date
  )
  VALUES (
      NEW.id, NEW.grading_no, NEW.location, NEW.indicator, NEW.type, NEW.start_date, NEW.end_date, NEW.product_category, NEW.remark, NEW.company, NEW.deleted, NEW.delete_reason, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

ALTER TABLE `repacking` ADD `graded_posted` TINYINT(1) NOT NULL DEFAULT 0 AFTER `type`;

-- Stock movement source table (raw vs graded) so reversals never mix the two
ALTER TABLE `stock_movements` ADD `stock_table` VARCHAR(10) NULL AFTER `type`;
UPDATE `stock_movements` SET `stock_table` = 'raw' WHERE `module` = 'wholesales' AND `stock_table` IS NULL;
UPDATE `stock_movements` SET `stock_table` = 'graded' WHERE `module` IN ('grading', 'packaging') AND `stock_table` IS NULL;

-- 18/10/2026 --
ALTER TABLE `stock_adjustments` ADD `stock_table` VARCHAR(10) NOT NULL DEFAULT 'raw' AFTER `type`, ADD `stock_level` VARCHAR(10) NOT NULL DEFAULT 'GRADE' AFTER `stock_table`;
ALTER TABLE `stock_adjustment_log` ADD `stock_table` VARCHAR(10) NOT NULL DEFAULT 'raw' AFTER `type`, ADD `stock_level` VARCHAR(10) NOT NULL DEFAULT 'GRADE' AFTER `stock_table`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_STK_ADJ` AFTER INSERT ON `stock_adjustments` FOR EACH ROW 
  INSERT INTO stock_adjustment_log (
    stk_adjustment_id, adjustment_no, adjustment_date, type, stock_table, stock_level, remark, total_items, total_qty, total_cost, company, action_id, action_by, event_date
  ) 
  VALUES (
    NEW.id, NEW.adjustment_no, NEW.adjustment_date, NEW.type, NEW.stock_table, NEW.stock_level, NEW.remark, NEW.total_items, NEW.total_qty, NEW.total_cost, NEW.company, 1, NEW.created_by, NOW()
  )
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_STK_ADJ` BEFORE UPDATE ON `stock_adjustments` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO stock_adjustment_log (
        stk_adjustment_id, adjustment_no, adjustment_date, type, stock_table, stock_level, remark, total_items, total_qty, total_cost, company, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.adjustment_no, NEW.adjustment_date, NEW.type, NEW.stock_table, NEW.stock_level, NEW.remark, NEW.total_items, NEW.total_qty, NEW.total_cost, NEW.company, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

-- 27/10/2026 --
CREATE TABLE `delivery_orders` (
  `id` int(11) NOT NULL,
  `do_no` varchar(50) NOT NULL,
  `do_date` date NOT NULL,
  `remark` text DEFAULT NULL,
  `company` int(11) NOT NULL,
  `deleted` int(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_datetime` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `delivery_orders` ADD PRIMARY KEY (`id`), ADD KEY `company_do_no` (`company`, `do_no`);

ALTER TABLE `delivery_orders` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `wholesales` ADD `do_id` INT(11) NULL AFTER `pv_id`, ADD KEY `do_id` (`do_id`);

ALTER TABLE `wholesales_log` ADD `do_id` INT(11) NULL AFTER `pv_id`;

CREATE TABLE `delivery_order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `do_id` int(11) NOT NULL,
  `company` int(11) NOT NULL,
  `supplier` int(11) NOT NULL,
  `category` int(11) DEFAULT NULL,
  `product` int(11) NOT NULL,
  `grade_id` int(11) NOT NULL,
  `weight_details` text DEFAULT NULL,
  `total_do_weight` decimal(12,2) NOT NULL DEFAULT 0,
  `total_received_weight` decimal(12,2) NOT NULL DEFAULT 0,
  `deleted` int(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_datetime` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `do_id` (`do_id`, `company`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WHOLESALES` AFTER INSERT ON `wholesales` FOR EACH ROW INSERT INTO wholesales_log (
    wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, type, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, do_id, location, category, payment_method, empty_baskets_weight, basket_count, avg_basket_weight, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.type, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.do_id, NEW.location, NEW.category, NEW.payment_method, NEW.empty_baskets_weight, NEW.basket_count, NEW.avg_basket_weight, 1, NEW.created_by, NOW()
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WHOLESALES` BEFORE UPDATE ON `wholesales` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO wholesales_log (
        wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, type, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, do_id, location, category, payment_method, empty_baskets_weight, basket_count, avg_basket_weight, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.type, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.do_id, NEW.location, NEW.category, NEW.payment_method, NEW.empty_baskets_weight, NEW.basket_count, NEW.avg_basket_weight, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

ALTER TABLE `products` ADD `do_weight_tolerance` DECIMAL(10,2) NOT NULL DEFAULT 0.80 AFTER `colour`;
ALTER TABLE `products` ADD `do_weight_tolerance_type` VARCHAR(10) NOT NULL DEFAULT 'KG' AFTER `do_weight_tolerance`;
ALTER TABLE `products_log` ADD `do_weight_tolerance` DECIMAL(10,2) NULL AFTER `colour`;
ALTER TABLE `products_log` ADD `do_weight_tolerance_type` VARCHAR(10) NULL AFTER `do_weight_tolerance`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCTS` AFTER INSERT ON `products` FOR EACH ROW INSERT INTO products_log (
    product_id, product_code, product_name, product_sn, batch_no, parts_no, uom, remark, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, weight, customer, is_manual, range_set, ok_weight, ok_weight_unit, lo_weight, lo_weight_unit, hi_weight, hi_weight_unit, packaging, category, product_image, state, colour, do_weight_tolerance, do_weight_tolerance_type, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.product_code, NEW.product_name, NEW.product_sn, NEW.batch_no, NEW.parts_no, NEW.uom, NEW.remark, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.weight, NEW.customer, NEW.is_manual, NEW.range_set, NEW.ok_weight, NEW.ok_weight_unit, NEW.lo_weight, NEW.lo_weight_unit, NEW.hi_weight, NEW.hi_weight_unit, NEW.packaging, NEW.category, NEW.product_image, NEW.state, NEW.colour, NEW.do_weight_tolerance, NEW.do_weight_tolerance_type, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCTS` BEFORE UPDATE ON `products` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into products_log table
    INSERT INTO products_log (
      product_id, product_code, product_name, product_sn, batch_no, parts_no, uom, remark, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, weight, customer, is_manual, range_set, ok_weight, ok_weight_unit, lo_weight, lo_weight_unit, hi_weight, hi_weight_unit, packaging, category, product_image, state, colour, do_weight_tolerance, do_weight_tolerance_type, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.product_code, NEW.product_name, NEW.product_sn, NEW.batch_no, NEW.parts_no, NEW.uom, NEW.remark, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.weight, NEW.customer, NEW.is_manual, NEW.range_set, NEW.ok_weight, NEW.ok_weight_unit, NEW.lo_weight, NEW.lo_weight_unit, NEW.hi_weight, NEW.hi_weight_unit, NEW.packaging, NEW.category, NEW.product_image, NEW.state, NEW.colour, NEW.do_weight_tolerance, NEW.do_weight_tolerance_type, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

-- 29/10/2026 --
ALTER TABLE `products` ADD `do_weight_tolerance_minus` DECIMAL(10,2) NOT NULL DEFAULT 0.80 AFTER `do_weight_tolerance`;
ALTER TABLE `products` MODIFY `do_weight_tolerance` DECIMAL(10,2) NOT NULL DEFAULT 0;
ALTER TABLE `products` MODIFY `do_weight_tolerance_minus` DECIMAL(10,2) NOT NULL DEFAULT 0;
ALTER TABLE `products_log` ADD `do_weight_tolerance_minus` DECIMAL(10,2) NULL AFTER `do_weight_tolerance`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PRODUCTS` AFTER INSERT ON `products` FOR EACH ROW INSERT INTO products_log (
    product_id, product_code, product_name, product_sn, batch_no, parts_no, uom, remark, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, weight, customer, is_manual, range_set, ok_weight, ok_weight_unit, lo_weight, lo_weight_unit, hi_weight, hi_weight_unit, packaging, category, product_image, state, colour, do_weight_tolerance, do_weight_tolerance_minus, do_weight_tolerance_type, action_id, action_by, event_date
)
VALUES (
    NEW.id, NEW.product_code, NEW.product_name, NEW.product_sn, NEW.batch_no, NEW.parts_no, NEW.uom, NEW.remark, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.weight, NEW.customer, NEW.is_manual, NEW.range_set, NEW.ok_weight, NEW.ok_weight_unit, NEW.lo_weight, NEW.lo_weight_unit, NEW.hi_weight, NEW.hi_weight_unit, NEW.packaging, NEW.category, NEW.product_image, NEW.state, NEW.colour, NEW.do_weight_tolerance, NEW.do_weight_tolerance_minus, NEW.do_weight_tolerance_type, 1, NEW.created_by, NEW.created_datetime
)
$$
DELIMITER ;
DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PRODUCTS` BEFORE UPDATE ON `products` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    -- Check if deleted = 1, set action_id to 3, otherwise set to 2
    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    -- Insert into products_log table
    INSERT INTO products_log (
      product_id, product_code, product_name, product_sn, batch_no, parts_no, uom, remark, pricing_type, pricing_currency, price, purchasing_pricing_type, purchasing_pricing_currency, purchasing_price, weight, customer, is_manual, range_set, ok_weight, ok_weight_unit, lo_weight, lo_weight_unit, hi_weight, hi_weight_unit, packaging, category, product_image, state, colour, do_weight_tolerance, do_weight_tolerance_minus, do_weight_tolerance_type, action_id, action_by, event_date
    )
    VALUES (
        NEW.id, NEW.product_code, NEW.product_name, NEW.product_sn, NEW.batch_no, NEW.parts_no, NEW.uom, NEW.remark, NEW.pricing_type, NEW.pricing_currency, NEW.price, NEW.purchasing_pricing_type, NEW.purchasing_pricing_currency, NEW.purchasing_price, NEW.weight, NEW.customer, NEW.is_manual, NEW.range_set, NEW.ok_weight, NEW.ok_weight_unit, NEW.lo_weight, NEW.lo_weight_unit, NEW.hi_weight, NEW.hi_weight_unit, NEW.packaging, NEW.category, NEW.product_image, NEW.state, NEW.colour, NEW.do_weight_tolerance, NEW.do_weight_tolerance_minus, NEW.do_weight_tolerance_type, action_value, NEW.modified_by, NEW.modified_datetime
    );
END
$$
DELIMITER ;

-- 29/10/2026 (part 2) --
-- API connector: outside REST/SOAP APIs defined as data. Credentials company = 0 is the platform default; a tenant row overrides it.
DROP TABLE IF EXISTS `api_integrations`;

CREATE TABLE `api_connectors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `protocol` enum('rest','soap','graphql') NOT NULL DEFAULT 'rest',
  `base_url` varchar(500) NOT NULL,
  `default_headers` text DEFAULT NULL COMMENT 'JSON',
  `timeout_ms` int(11) NOT NULL DEFAULT 30000,
  `connect_timeout_ms` int(11) NOT NULL DEFAULT 10000,
  `retry_max` tinyint(4) NOT NULL DEFAULT 0,
  `retry_base_ms` int(11) NOT NULL DEFAULT 500,
  `breaker_threshold` int(11) NOT NULL DEFAULT 5,
  `breaker_cooldown_s` int(11) NOT NULL DEFAULT 60,
  `allow_http` tinyint(1) NOT NULL DEFAULT 0,
  `tenant_configurable` tinyint(1) NOT NULL DEFAULT 0,
  `options` text DEFAULT NULL COMMENT 'JSON: allow_private',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_code` (`code`, `deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `api_connector_operations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `connector_id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `http_method` enum('GET','POST','PUT','PATCH','DELETE') NOT NULL DEFAULT 'GET',
  `path_template` varchar(500) NOT NULL DEFAULT '',
  `soap_operation` varchar(100) DEFAULT NULL,
  `soap_action` varchar(255) DEFAULT NULL,
  `retry_safe` tinyint(1) NOT NULL DEFAULT 0,
  `timeout_ms` int(11) DEFAULT NULL,
  `exposed` tinyint(1) NOT NULL DEFAULT 0,
  `request_spec` text DEFAULT NULL COMMENT 'JSON mapping',
  `response_spec` text DEFAULT NULL COMMENT 'JSON mapping',
  `error_spec` text DEFAULT NULL COMMENT 'JSON mapping',
  `options` text DEFAULT NULL COMMENT 'JSON: headers, body_format',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_connector_code` (`connector_id`, `code`, `deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `api_connector_credentials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `connector_id` int(11) NOT NULL,
  `company` int(11) NOT NULL DEFAULT 0,
  `auth_type` enum('none','api_key','bearer','basic','header','oauth2_cc','ws_security','mtls') NOT NULL DEFAULT 'none',
  `auth_config` text DEFAULT NULL COMMENT 'JSON, non-secret',
  `secret` text DEFAULT NULL COMMENT 'AES-256-GCM encrypted JSON',
  `key_version` smallint(6) DEFAULT NULL,
  `secret_hint` varchar(10) DEFAULT NULL,
  `options` text DEFAULT NULL COMMENT 'JSON',
  `token_cipher` text DEFAULT NULL COMMENT 'OAuth token cache, encrypted',
  `token_expires_at` datetime DEFAULT NULL,
  `breaker_state` enum('closed','open','half_open') NOT NULL DEFAULT 'closed',
  `breaker_failures` int(11) NOT NULL DEFAULT 0,
  `breaker_opened_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_connector_company` (`connector_id`, `company`, `deleted_at`),
  KEY `idx_company` (`company`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `api_call_logs` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `call_id` char(16) NOT NULL,
  `company` int(11) NOT NULL DEFAULT 0,
  `user_id` int(11) DEFAULT NULL,
  `connector_id` int(11) NOT NULL,
  `operation_id` int(11) DEFAULT NULL,
  `ok` tinyint(1) NOT NULL DEFAULT 0,
  `error_code` varchar(30) DEFAULT NULL,
  `http_status` smallint(6) DEFAULT NULL,
  `attempts` tinyint(4) NOT NULL DEFAULT 1,
  `latency_ms` int(11) NOT NULL DEFAULT 0,
  `req_bytes` int(11) NOT NULL DEFAULT 0,
  `resp_bytes` int(11) NOT NULL DEFAULT 0,
  `request_body` text DEFAULT NULL,
  `response_body` text DEFAULT NULL,
  `request_at` datetime DEFAULT NULL,
  `response_at` datetime DEFAULT NULL,
  `error_message` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_connector_created` (`connector_id`, `created_at`),
  KEY `idx_company_created` (`company`, `created_at`),
  KEY `idx_error_created` (`error_code`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 01/11/2026 --
ALTER TABLE `api_connector_credentials` MODIFY `auth_type` enum('none','api_key','bearer','basic','header','oauth2_cc','ws_security','mtls','jwt') NOT NULL DEFAULT 'none';

ALTER TABLE `api_connectors` ADD COLUMN `tenant_auth_type` varchar(20) DEFAULT NULL COMMENT "api_key, bearer, basic, header or jwt" AFTER `tenant_configurable`, ADD COLUMN `tenant_auth_config` text DEFAULT NULL COMMENT "JSON preset, vendor only" AFTER `tenant_auth_type`;

ALTER TABLE `api_call_logs` MODIFY `request_body` longtext DEFAULT NULL, MODIFY `response_body` longtext DEFAULT NULL;

-- 19/11/2026 --
ALTER TABLE stock_movements
  ADD KEY idx_company_product_grade (company, product_id, grade),
  ADD KEY idx_company_created (company, created_date),
  ADD KEY idx_module_source (module, source_id),
  ADD KEY idx_original_movement (original_movement_id);

ALTER TABLE stock_balances
  ADD KEY idx_company_deleted_product (company, deleted, product_id, grade);
ALTER TABLE raw_stock_balance
  ADD KEY idx_company_deleted_product (company, deleted, product_id, grade);
ALTER TABLE grading_stock_balance
  ADD KEY idx_company_deleted_product (company, deleted, product_id, grade);

ALTER TABLE packaging_batches
  ADD KEY idx_company_deleted_date (company, deleted, packaging_date),
  ADD KEY idx_company_batchno (company, batch_no);
ALTER TABLE packaging_batch_items
  ADD KEY idx_batch_deleted (packaging_batch_id, deleted),
  ADD KEY idx_product_grade (product_id, grade),
  ADD KEY idx_supplier (supplier_id);

ALTER TABLE grading
  ADD KEY idx_company_deleted_date (company, deleted, start_date),
  ADD KEY idx_company_gradingno (company, grading_no);
ALTER TABLE grading_items
  ADD KEY idx_grading_deleted (grading_id, deleted),
  ADD KEY idx_wholesales (wholesales_id);

ALTER TABLE loading_orders
  ADD KEY idx_company_deleted_date (company, deleted, loading_date);
ALTER TABLE loading_order_items
  ADD KEY idx_order_deleted (loading_order_id, deleted),
  ADD KEY idx_pbi (packaging_batch_item_id);

ALTER TABLE delivery_orders
  ADD KEY idx_company_deleted_date (company, deleted, do_date);
ALTER TABLE payment_vouchers
  ADD KEY idx_company_deleted_date (company, deleted, voucher_date),
  ADD KEY idx_entity (entity_id);
ALTER TABLE repacking_items ADD KEY idx_repacking_deleted (repacking_id, deleted);
ALTER TABLE stock_adjustments
  ADD KEY idx_company_deleted_date (company, deleted, adjustment_date);
ALTER TABLE stock_adjustment_items ADD KEY idx_adj_deleted (adjustment_id, deleted);
ALTER TABLE stock_transfers ADD KEY idx_company_deleted (company, deleted, created_date);
ALTER TABLE stock_transfer_items ADD KEY idx_transfer (stock_transfer_id, deleted);

ALTER TABLE products          ADD KEY idx_customer_deleted (customer, deleted);
ALTER TABLE product_suppliers ADD KEY idx_product_deleted (product_id, deleted), ADD KEY idx_supplier (supplier_id);
ALTER TABLE product_customers ADD KEY idx_product_deleted (product_id, deleted), ADD KEY idx_customer (customer_id);
ALTER TABLE categories        ADD KEY idx_customer_deleted (customer, deleted);
ALTER TABLE locations         ADD KEY idx_customer_deleted (customer, deleted);
ALTER TABLE drivers           ADD KEY idx_customer_deleted (customer, deleted);
ALTER TABLE bin_type          ADD KEY idx_customer_deleted (customer, deleted);

-- 21/11/2026 --
CREATE TABLE `processing_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` varchar(100) NOT NULL,
  `description` text NULL,
  `customer` int(11) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_datetime` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0,
  KEY idx_customer_deleted (customer, deleted)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `processing_types_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `processing_type_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text NULL,
  `customer` int(11) NOT NULL,
  `action_id` int(1) NOT NULL,
  `action_by` int(11) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PROCESSING_TYPES` AFTER INSERT ON `processing_types` FOR EACH ROW INSERT INTO processing_types_log (
  processing_type_id, name, description, customer, action_id, action_by, event_date
)
VALUES (
  NEW.id, NEW.name, NEW.description, NEW.customer, 1, NEW.created_by, NOW()
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PROCESSING_TYPES` BEFORE UPDATE ON `processing_types` FOR EACH ROW BEGIN
  DECLARE action_value INT;

  IF NEW.deleted = 1 THEN
      SET action_value = 3;
  ELSE
      SET action_value = 2;
  END IF;

  INSERT INTO processing_types_log (
      processing_type_id, name, description, customer, action_id, action_by, event_date
  )
  VALUES (
      NEW.id, NEW.name, NEW.description, NEW.customer, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

ALTER TABLE `wholesales` ADD `processing_type` INT(11) NULL AFTER `payment_method`;
ALTER TABLE `wholesales_log` ADD `processing_type` INT(11) NULL AFTER `payment_method`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WHOLESALES` AFTER INSERT ON `wholesales` FOR EACH ROW INSERT INTO wholesales_log (
    wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, type, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, do_id, location, category, payment_method, processing_type, empty_baskets_weight, basket_count, avg_basket_weight, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.type, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.do_id, NEW.location, NEW.category, NEW.payment_method, NEW.processing_type, NEW.empty_baskets_weight, NEW.basket_count, NEW.avg_basket_weight, 1, NEW.created_by, NOW()
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WHOLESALES` BEFORE UPDATE ON `wholesales` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO wholesales_log (
        wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, type, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, total_item, total_weight, total_reject, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, do_id, location, category, payment_method, processing_type, empty_baskets_weight, basket_count, avg_basket_weight, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.type, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.do_id, NEW.location, NEW.category, NEW.payment_method, NEW.processing_type, NEW.empty_baskets_weight, NEW.basket_count, NEW.avg_basket_weight, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

INSERT INTO `statuses` (`module`, `status`, `entity_type`, `prefix`)
SELECT 'wholesale', 'PROCESSING', 'Supplier', 'PC' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `statuses` WHERE `module` = 'wholesale' AND `status` = 'PROCESSING');

-- 24/11/2026 --
ALTER TABLE `wholesales` ADD `weight_out_details` TEXT NULL DEFAULT '[]' AFTER `reject_details`, ADD `total_weight_out` VARCHAR(10) NOT NULL DEFAULT '0.0' AFTER `total_reject`;
ALTER TABLE `wholesales_log` ADD `weight_out_details` TEXT NULL DEFAULT '[]' AFTER `reject_details`, ADD `total_weight_out` VARCHAR(10) NOT NULL DEFAULT '0.0' AFTER `total_reject`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WHOLESALES` AFTER INSERT ON `wholesales` FOR EACH ROW INSERT INTO wholesales_log (
    wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, type, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, weight_out_details, total_item, total_weight, total_reject, total_weight_out, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, do_id, location, category, payment_method, processing_type, empty_baskets_weight, basket_count, avg_basket_weight, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.type, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.weight_out_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_weight_out, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.do_id, NEW.location, NEW.category, NEW.payment_method, NEW.processing_type, NEW.empty_baskets_weight, NEW.basket_count, NEW.avg_basket_weight, 1, NEW.created_by, NOW()
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WHOLESALES` BEFORE UPDATE ON `wholesales` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO wholesales_log (
        wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, type, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, weight_out_details, total_item, total_weight, total_reject, total_weight_out, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, do_id, location, category, payment_method, processing_type, empty_baskets_weight, basket_count, avg_basket_weight, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.type, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.weight_out_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_weight_out, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.do_id, NEW.location, NEW.category, NEW.payment_method, NEW.processing_type, NEW.empty_baskets_weight, NEW.basket_count, NEW.avg_basket_weight, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

-- 28/11/2026 --
ALTER TABLE `company_features` ADD `misc_value` VARCHAR(100) NULL AFTER `value`;

-- 01/12/2026 -- 
CREATE TABLE `company_subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_id` int(11) NOT NULL,
  `tier` varchar(1) NOT NULL,
  `billing_cycle` varchar(10) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `list_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `final_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `remark` varchar(255) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_at` datetime DEFAULT NULL,
  `deleted` varchar(1) NOT NULL DEFAULT '0',
  `void_reason` varchar(255) DEFAULT NULL,
  `voided_by` int(11) DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_company_end` (`company_id`,`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `company_subscription_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subscription_id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `paid_date` date NOT NULL,
  `method` varchar(20) NOT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `remark` varchar(255) DEFAULT NULL,
  `recorded_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `deleted` varchar(1) NOT NULL DEFAULT '0',
  `void_reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_subscription` (`subscription_id`),
  KEY `idx_company` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `company_subscription_suspensions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_id` int(11) NOT NULL,
  `suspended_at` datetime NOT NULL,
  `suspended_by` int(11) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `lifted_at` datetime DEFAULT NULL,
  `lifted_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_company_lifted` (`company_id`,`lifted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 03/12/2026 --
ALTER TABLE `wholesales` ADD `basket_details` TEXT NULL AFTER `avg_basket_weight`;
ALTER TABLE `wholesales_log` ADD `basket_details` TEXT NULL AFTER `avg_basket_weight`;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_WHOLESALES` AFTER INSERT ON `wholesales` FOR EACH ROW INSERT INTO wholesales_log (
    wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, type, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, weight_out_details, total_item, total_weight, total_reject, total_weight_out, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, do_id, location, category, payment_method, processing_type, empty_baskets_weight, basket_count, avg_basket_weight, basket_details, action_id, action_by, event_date
) 
VALUES (
    NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.type, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.weight_out_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_weight_out, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.do_id, NEW.location, NEW.category, NEW.payment_method, NEW.processing_type, NEW.empty_baskets_weight, NEW.basket_count, NEW.avg_basket_weight, NEW.basket_details, 1, NEW.created_by, NOW()
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_WHOLESALES` BEFORE UPDATE ON `wholesales` FOR EACH ROW BEGIN
    DECLARE action_value INT;

    IF NEW.deleted = 1 THEN
        SET action_value = 3;
    ELSE
        SET action_value = 2;
    END IF;

    INSERT INTO wholesales_log (
        wholesale_id, serial_no, po_no, security_bills, status, customer, supplier, type, product, package, vehicle_no, driver, driver_ic, other_customer, other_supplier, units, weight_details, reject_details, weight_out_details, total_item, total_weight, total_reject, total_weight_out, total_price, pv_unit_price, remark, created_datetime, created_by, start_time, end_time, checked_by, company, weighted_by, indicator, deleted, delete_reason, records_type, pv_id, do_id, location, category, payment_method, processing_type, empty_baskets_weight, basket_count, avg_basket_weight, basket_details, action_id, action_by, event_date
    ) 
    VALUES (
        NEW.id, NEW.serial_no, NEW.po_no, NEW.security_bills, NEW.status, NEW.customer, NEW.supplier, NEW.type, NEW.product, NEW.package, NEW.vehicle_no, NEW.driver, NEW.driver_ic, NEW.other_customer, NEW.other_supplier, NEW.units, NEW.weight_details, NEW.reject_details, NEW.weight_out_details, NEW.total_item, NEW.total_weight, NEW.total_reject, NEW.total_weight_out, NEW.total_price, NEW.pv_unit_price, NEW.remark, NEW.created_datetime, NEW.created_by, NEW.start_time, NEW.end_time, NEW.checked_by, NEW.company, NEW.weighted_by, NEW.indicator, NEW.deleted, NEW.delete_reason, NEW.records_type, NEW.pv_id, NEW.do_id, NEW.location, NEW.category, NEW.payment_method, NEW.processing_type, NEW.empty_baskets_weight, NEW.basket_count, NEW.avg_basket_weight, NEW.basket_details, action_value, NEW.modified_by, NOW()
    );
END
$$
DELIMITER ;

-- 06/12/2026 --
CREATE TABLE `payment_methods` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` varchar(100) NOT NULL,
  `customer` int(11) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(11) DEFAULT NULL,
  `modified_datetime` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted` int(1) NOT NULL DEFAULT 0,
  KEY idx_customer_deleted (customer, deleted)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `payment_methods_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `payment_method_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `customer` int(11) NOT NULL,
  `action_id` int(1) NOT NULL,
  `action_by` int(11) DEFAULT NULL,
  `event_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_INS_PAYMENT_METHODS` AFTER INSERT ON `payment_methods` FOR EACH ROW INSERT INTO payment_methods_log (
  payment_method_id, name, customer, action_id, action_by, event_date
)
VALUES (
  NEW.id, NEW.name, NEW.customer, 1, NEW.created_by, NOW()
)
$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE TRIGGER `TRG_UPD_PAYMENT_METHODS` BEFORE UPDATE ON `payment_methods` FOR EACH ROW BEGIN
  DECLARE action_value INT;

  IF NEW.deleted = 1 THEN
      SET action_value = 3;
  ELSE
      SET action_value = 2;
  END IF;

  INSERT INTO payment_methods_log (
      payment_method_id, name, customer, action_id, action_by, event_date
  )
  VALUES (
      NEW.id, NEW.name, NEW.customer, action_value, NEW.modified_by, NOW()
  );
END
$$
DELIMITER ;

SET SESSION group_concat_max_len = 1000000;
SELECT GROUP_CONCAT(CONCAT('(', QUOTE(pm.name), ',', c.id, ')')) INTO @pmRows
FROM companies c
CROSS JOIN (SELECT 'Cash' AS name UNION ALL SELECT 'Bank Transfer') pm
WHERE NOT EXISTS (
  SELECT 1 FROM payment_methods x WHERE x.customer = c.id AND x.name = pm.name AND x.deleted = 0
);
SET @pmSql = IF(@pmRows IS NULL, 'DO 0', CONCAT('INSERT INTO payment_methods (name, customer) VALUES ', @pmRows));
PREPARE pmStmt FROM @pmSql;
EXECUTE pmStmt;
DEALLOCATE PREPARE pmStmt;

UPDATE wholesales w
JOIN payment_methods pm ON pm.customer = w.company AND pm.name = w.payment_method AND pm.deleted = 0
SET w.payment_method = pm.id, w.modified_at = w.modified_at;

UPDATE wholesales SET payment_method = NULL, modified_at = modified_at WHERE payment_method = 'null' OR payment_method = '';

-- 25/12/2026 --
UPDATE integration_configs
SET config_json = JSON_SET(config_json,
  '$.columns.PaymentMode', JSON_OBJECT('source', 'computed', 'field', 'payment_mode'),
  '$.columns.CashPayment', JSON_OBJECT('source', 'computed', 'field', 'cash_payment'))
WHERE deleted = 0
  AND JSON_UNQUOTE(JSON_EXTRACT(config_json, '$.doc_type')) IN ('cash_sale', 'cash_purchase')
  AND JSON_UNQUOTE(JSON_EXTRACT(config_json, '$.columns.PaymentMode.source')) = 'static'
  AND JSON_UNQUOTE(JSON_EXTRACT(config_json, '$.columns.PaymentMode.value')) = ''
  AND JSON_UNQUOTE(JSON_EXTRACT(config_json, '$.columns.CashPayment.source')) = 'static'
  AND JSON_UNQUOTE(JSON_EXTRACT(config_json, '$.columns.CashPayment.value')) = '';

-- 01/01/2027 --
UPDATE `stock_movements` SET `stock_table` = 'raw' WHERE `module` IN ('wholesales', 'repacking') AND `stock_table` IS NULL;

-- Stock movement numbering. Pause movement writers until all use the new allocator.
ALTER TABLE stock_movements ADD INDEX IF NOT EXISTS idx_movement_no (movement_no);
CREATE TABLE IF NOT EXISTS stock_movement_sequences (
    movement_day CHAR(8) PRIMARY KEY,
    last_number BIGINT UNSIGNED NOT NULL
) ENGINE=InnoDB;

INSERT INTO stock_movement_sequences (movement_day, last_number)
SELECT SUBSTRING(movement_no, 3, 8), MAX(CAST(SUBSTRING(movement_no, 11) AS UNSIGNED))
FROM stock_movements
WHERE movement_no REGEXP '^SM[0-9]{12,18}$'
GROUP BY SUBSTRING(movement_no, 3, 8)
ON DUPLICATE KEY UPDATE last_number = GREATEST(last_number, VALUES(last_number));
