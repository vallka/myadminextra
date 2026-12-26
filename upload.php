<?php

// Define the allowed referrer
$allowedReferrer = 'https://www.gellifique.co.uk/';

// Check the referrer and exit if it's not allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], $allowedReferrer) !== 0) {
    header('HTTP/1.0 403 Forbidden');
    exit;
}

// Include the PrestaShop configuration file
include(dirname(__FILE__).'/../../config/config.inc.php');

// Logged-in employees only (pass cookie set on every back-office page)
require_once dirname(__FILE__).'/../custom_reporting/access.php';
gq_require_access();

// Order states a 'shipment' file is allowed to set a tracking number for:
// 2 Payment accepted, 3 Processing in progress, 39 Processing - scanned,
// 20 Ready to ship - DPD, 40 Ready to ship - Royal Mail, 4 Shipped
define('SHIPMENT_ELIGIBLE_STATES', [2, 3, 39, 20, 40, 4]);

// Order states a 'delivery' file is allowed to move to Delivered from:
// 20 Ready to ship - DPD, 40 Ready to ship - Royal Mail, 4 Shipped
define('DELIVERY_ELIGIBLE_STATES', [20, 40, 4]);

define('STATE_DELIVERED', 5);

/**
 * Resolves a CSV order reference ("Reference 1" / "Customer Ref") to a PrestaShop id_order.
 */
function resolve_order_id($db, $order)
{
    $id = null;

    $parts = preg_split('/-|_| /', $order);
    if (count($parts) == 2) {
        $id = (int) trim($parts[0], ' #'); // '4034'
        print("pair:" . $id . $parts[1] . "\n");
    } elseif (preg_match('/[A-Z]{9}/', $order)) {
        $code = $order; // 'QLXFLFHOL'
        print("code:" . $code . "\n");

        $query = "SELECT id_order FROM " . _DB_PREFIX_ . "orders WHERE reference = '" . pSQL($code) . "'";
        $result = $db->executeS($query);
        print_r($result);

        $id = !empty($result) ? $result[0]['id_order'] : null;
    } elseif (preg_match('/#IN\d+/', $order)) {
        $invoice = substr($order, 3);
        print("invoice:" . $invoice . "\n");

        $query = "SELECT id_order FROM " . _DB_PREFIX_ . "orders WHERE invoice_number = " . (int) $invoice;
        $result = $db->executeS($query);
        print_r($result);

        $id = !empty($result) ? $result[0]['id_order'] : null;
    }

    return $id;
}

/**
 * Parses one 'shipment' CSV row.
 */
function parse_shipment_record($record)
{
    if ($record[5] == 'RoyalMail') {
        $tracking = $record[2];
    } else {
        $tracking = str_replace(' ', '', "{$record[2]}&{$record[4]}");
    }

    return [
        'order' => $record[0],
        'tracking' => $tracking,
        'voided' => ($record[8] == 'Y'),
        'printed' => ($record[9] == 'Y'),
    ];
}

/**
 * Parses one 'delivery' CSV row.
 */
function parse_delivery_record($record)
{
    $con = preg_replace('/\/.*$/', '', $record[6]);
    $tracking = str_replace(' ', '', "{$con}&{$record[8]}");

    $delivered = preg_match('/^(Delivered)|(Picked up)/i', $record[5])
        && !preg_match('/^(Delivered to requested DPD Pickup Shop)/i', $record[5]);

    return [
        'order' => $record[1],
        'tracking' => $tracking,
        'delivered' => (bool) $delivered,
    ];
}

/**
 * Sets the order's tracking number from a 'shipment' file row.
 * Never changes current_state.
 */
function process_shipment_row($db, $id, $tracking, $printed, $voided)
{
    $query = "SELECT shipping_number, current_state FROM " . _DB_PREFIX_ . "orders WHERE id_order = " . (int) $id;
    $result = $db->executeS($query);
    print_r($result);

    if (empty($result)) {
        return;
    }

    $order = $result[0];

    $canSetTracking = !$order['shipping_number']
        && $printed
        && !$voided
        && in_array((int) $order['current_state'], SHIPMENT_ELIGIBLE_STATES, true);

    if (!$canSetTracking) {
        return;
    }

    $db->execute("UPDATE " . _DB_PREFIX_ . "orders SET shipping_number='" . pSQL($tracking) . "' WHERE id_order=" . (int) $id);
    $db->execute("UPDATE " . _DB_PREFIX_ . "order_carrier SET tracking_number='" . pSQL($tracking) . "' WHERE id_order=" . (int) $id);
}

/**
 * Marks an order Delivered from a 'delivery' file row.
 * Never touches shipping_number, but only fires if the order has no tracking
 * number yet or its tracking number matches the one in the delivery file —
 * a safety check against matching the wrong order.
 */
function process_delivery_row($db, $id, $tracking, $delivered)
{
    if (!$delivered) {
        return;
    }

    $query = "SELECT shipping_number, current_state FROM " . _DB_PREFIX_ . "orders WHERE id_order = " . (int) $id;
    $result = $db->executeS($query);
    print_r($result);

    if (empty($result)) {
        return;
    }

    $order = $result[0];
    $currentState = (int) $order['current_state'];

    if (!in_array($currentState, DELIVERY_ELIGIBLE_STATES, true)) {
        return;
    }

    if ($order['shipping_number'] && $order['shipping_number'] != $tracking) {
        return;
    }

    $db->execute("UPDATE " . _DB_PREFIX_ . "orders SET current_state=" . STATE_DELIVERED . " WHERE id_order=" . (int) $id);
    $db->execute("insert into ps17_order_history (id_employee,id_order,id_order_state,date_add) values (0," . (int) $id . "," . STATE_DELIVERED . ",now())");
}

// Get the CSV file data from the $_FILES superglobal
$csvData = file_get_contents($_FILES['file']['tmp_name']);
$dataArray = str_getcsv($csvData, "\n");

$resultArray = [];
foreach ($dataArray as $dataRow) {
    $resultArray[] = str_getcsv($dataRow, ",");
}

$file_type = '';
if ($resultArray[0][0] == 'Reference 1' && $resultArray[0][1] == 'Shipment Date' && $resultArray[0][2] == 'Consignment') {
    $file_type = 'shipment';
} elseif ($resultArray[0][0] == 'Collection' && $resultArray[0][1] == 'Customer Ref' && $resultArray[0][2] == 'Account') {
    $file_type = 'delivery';
} else {
    echo "wrong file type";
    exit;
}

$db = Db::getInstance();

foreach ($resultArray as $record) {
    if ($record[0] == 'Reference 1' || $record[0] == 'Collection') {
        continue;
    }

    $row = $file_type == 'shipment' ? parse_shipment_record($record) : parse_delivery_record($record);

    print($row['order']);

    $id = resolve_order_id($db, $row['order']);

    if ($file_type == 'shipment') {
        echo "shipment:result:$id,{$row['tracking']}\n";
    } else {
        echo "delivery:result:$id,{$row['tracking']}:" . ($row['delivered'] ? 'true' : 'false') . "\n";
    }

    if (!$id) {
        continue;
    }

    if ($file_type == 'shipment') {
        process_shipment_row($db, $id, $row['tracking'], $row['printed'], $row['voided']);
    } else {
        process_delivery_row($db, $id, $row['tracking'], $row['delivered']);
    }
}
