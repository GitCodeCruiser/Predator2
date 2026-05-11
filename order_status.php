<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once "lib/Env.inc.php";
require_once "lib/DBMgr.inc.php";
require_once "lib/DataTable.inc.php";

header('Access-Control-Allow-Origin: https://www.pompeii3.com');
header('Content-Type: application/json');

$env = new Env();
$db = new DBMgr($env);
$db->connect();

function getStatusByLocationId($trackingHistory)
{
    // Define the status levels
    $confirmedStatus = [0];
    $preparationStatus = [3, 11, 12, 15, 49, 51, 66, 76, 86, 89];
    $assemblyStatus = [1, 2, 5, 6, 8, 20, 31, 33, 35, 37, 50, 52, 65, 78, 87, 92, 93];
    $finalPolishStatus = [7, 14, 72, 91, 94, 95];
    $shippedStatus = [13];
    $canceledStatus = [28];
    $awaitingItemStatus = [67];
    $awaitingPaymentStatus = [90];

    // Initialize the highest status found
    $highestStatus = "Unknown Status";
    $highestStatusLevel = 0;

    foreach ($trackingHistory as $tracking) {
        $locationFromId = $tracking['location_from_id'];
        $locationToId = $tracking['location_to_id'];

        // Ignore movements from a location to itself
        if ($locationFromId === $locationToId && !in_array($locationToId, $confirmedStatus)) {
            continue;
        }


        $currentStatusLevel = 0;
        $currentStatus = "";

        // Determine the status level and name based on the location
        if (in_array($locationToId, $confirmedStatus)) {
            $currentStatusLevel = 1;
            $currentStatus = "Confirmed";
        } elseif (in_array($locationToId, $preparationStatus)) {
            $currentStatusLevel = 4;
            $currentStatus = "Preparation";
        } elseif (in_array($locationToId, $assemblyStatus)) {
            $currentStatusLevel = 5;
            $currentStatus = "Assembly";
        } elseif (in_array($locationToId, $finalPolishStatus)) {
            $currentStatusLevel = 6;
            $currentStatus = "Final polish & QC";
        } elseif (in_array($locationToId, $shippedStatus)) {
            return "Shipped";
        } elseif (in_array($locationToId, $canceledStatus)) {
            return "Canceled";
        } elseif (in_array($locationToId, $awaitingItemStatus)) {
            $currentStatusLevel = 2;
            $currentStatus = "Awaiting Item";
        } elseif (in_array($locationToId, $awaitingPaymentStatus)) {
            $currentStatusLevel = 3;
            $currentStatus = "Awaiting Payment";
        } else {
            // Encountered an unknown location, skip updating the status
            continue;
        }

        // Maintain the highest status level achieved
        if ($currentStatusLevel > $highestStatusLevel) {
            $highestStatusLevel = $currentStatusLevel;
            $highestStatus = $currentStatus;
        }
    }



    return $highestStatus;
}

function calculatePercentage($status, $trackingHistory)
{
    // Initialize percentage and daysDiff
    $percentage = 0;
    $daysDiff = 0;


    // Calculate days difference based on the last update in tracking history
    if (!empty($trackingHistory)) {
        $lastTrackingUpdate = end($trackingHistory);
        $currentDate = date('Y-m-d');
        $createdDate = $lastTrackingUpdate['created'];
        $daysDiff = (strtotime($currentDate) - strtotime($createdDate)) / (60 * 60 * 24); // Days difference
    }

    switch ($status) {
        case "Confirmed":
            $percentage = ceil(min(1 + $daysDiff, 10)); // 1% for each day, capped at 10%
            break;
        case "Preparation":
            $percentage = ceil(min(10 + (2 * $daysDiff), 30)); // 10% + 2% for each day, capped at 30%
            break;
        case "Assembly":
            $percentage = ceil(min(30 + (5 * $daysDiff), 90)); // 30% + 5% for each day, capped at 90%
            break;
        case "Final polish & QC":
            $percentage = 95; // Fixed 95% for "Final polish & QC"
            break;
        case "Shipped":
            $percentage = 100; // 100% for shipped
            break;
        default:
            $percentage = 0; // Default for unknown status or no tracking information
            break;
    }

    return $percentage;
}

// Check the request method
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $env->log_msg("Received GET parameters: " . print_r($_GET, true));

    // Counter to track the number of inputs provided
    $inputCount = 0;

    if (isset($_GET['order']) && $_GET['order'] !== '') $inputCount++;
    if (isset($_GET['rma']) && $_GET['rma'] !== '') $inputCount++;
    if (isset($_GET['email']) && $_GET['email'] !== '') $inputCount++;
    if (isset($_GET['phone']) && $_GET['phone'] !== '') $inputCount++;

    // Check if more than one input is provided
    if ($inputCount > 1) {
        echo json_encode(['error' => 'Only one input parameter allowed.']);
        exit();
    }

    $type = isset($_GET['type']) ? $_GET['type'] : null;
    $query = isset($_GET['query']) ? $_GET['query'] : null;

    if (!$type || !$query) {
        echo json_encode(['error' => 'Invalid input or input type.']);
        exit();
    }

    // Validate and sanitize input based on the type
    switch ($type) {
        case 'order':
            $query = filter_var($query, FILTER_SANITIZE_STRING);
            if (!preg_match("/^[a-zA-Z0-9\-]+$/", $query)) {
                echo json_encode(['error' => 'Invalid order number format.']);
                exit();
            }
            break;

        case 'rma':
            $query = filter_var($query, FILTER_SANITIZE_NUMBER_INT);
            if (!preg_match("/^\d{5}$/", $query)) {
                echo json_encode(['error' => 'Invalid RMA format.']);
                exit();
            }
            break;

        case 'phone':
            $query = filter_var($query, FILTER_SANITIZE_NUMBER_INT);
            if (!preg_match("/^\d{10}$/", $query)) {
                echo json_encode(['error' => 'Invalid phone number format.']);
                exit();
            }
            break;

        case 'email':
            $query = filter_var($query, FILTER_SANITIZE_EMAIL);
            if (!filter_var($query, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['error' => 'Invalid email format.']);
                exit();
            }
            break;

        default:
            echo json_encode(['error' => 'Unknown input type.']);
            exit();
    }

    // Search the database for the given type and query
    try {
        if ($type == "order") {
            $order_input = trim($query);
            $inputLength = strlen($query);
            if ($inputLength == 8) {
                $sql = 'SELECT order_id, id, client_order_identifier, shipping_method, shipping_class, tracking_number, estimated_ship_date, shipping_firstname, shipping_lastname FROM orders WHERE order_id = "' . $order_input . '" ORDER BY invoice_date DESC LIMIT 1';
            } else {
                $sql = 'SELECT order_id, id, client_order_identifier, shipping_method, shipping_class, tracking_number, estimated_ship_date, shipping_firstname, shipping_lastname FROM orders WHERE client_order_identifier = "' . $order_input . '" ORDER BY invoice_date DESC LIMIT 1';
            }

        } elseif ($type == "phone") {
            $sql = 'SELECT order_id, id, client_order_identifier, shipping_method, shipping_class, tracking_number, estimated_ship_date, shipping_firstname, shipping_lastname FROM orders WHERE REPLACE(REPLACE(REPLACE(REPLACE(shipping_phone, "(", ""), ")", ""), "-", ""), " ", "") LIKE "%' . $query . '%" ORDER BY invoice_date DESC LIMIT 1';
        } elseif ($type == "email") {
            $sql = 'SELECT order_id, id, client_order_identifier, shipping_method, shipping_class, tracking_number, estimated_ship_date, shipping_firstname, shipping_lastname FROM orders WHERE m_email like "%' . $query . '%" ORDER BY invoice_date DESC LIMIT 1';
        }

        $output = $db->query_one($sql, MYSQL_ASSOC);
        $output = array_filter($output);
    } catch (Exception $e) {
        $env->log_msg('Error executing query: ' . $e->getMessage());
        echo json_encode(['error' => ucfirst($type) . ' not found']);
        exit();
    }

    if (!empty($output)) {
        try {
            $timestamp = $output['estimated_ship_date'];
            $dateTime = new DateTime($timestamp);
            // Added for Christmas 2024
            //$formattedDate = $dateTime->format('Y-m-d');
            //if ($dateTime <= new DateTime('2024-12-20')) {
            //    $formattedDate .= " (Arrives before Christmas)";
            //}
            //$output['estimated_ship_date'] = $formattedDate;
        $timestamp = $output['estimated_ship_date'];
        $dateTime = new DateTime($timestamp);

        // Replace the field entirely with the static message if the date is before or on December 20th
        //if ($dateTime <= new DateTime('2024-12-20')) {
        //    $output['estimated_ship_date'] = " Arrives before Christmas";
        //} else {
        //    // Remove ship-by date entirely for dates after December 20th
        //    unset($output['estimated_ship_date']);
        //}





            $output['estimated_ship_date'] = $dateTime->format('Y-m-d');

            $sql = 'SELECT sku, quantity FROM order_items WHERE order_table_id = ' . $output['id'];
            $env->log_msg('SQL for order_item: ' . $sql);
            $item_result = $db->query($sql, MYSQL_ASSOC);

            if (!empty($item_result)) {
                $output['items'] = $item_result;
                $env->log_msg($output);
            }
        } catch (Exception $e) {
            $env->log_msg('Error executing second query: ' . $e->getMessage());
            echo json_encode(['error' => $e->getMessage()]);
            exit();
        }

        try {
            $sql = 'SELECT id FROM order_tracking WHERE order_id = ' . $output['order_id'];
            $env->log_msg('SQL for tracking_id: ' . $sql);
            $tracking_id_result = $db->query_one($sql, MYSQL_ASSOC);

            if (!empty($tracking_id_result)) {
                $tracking_id = $tracking_id_result['id'];
                $sql = 'SELECT location_from_id, location_to_id, created FROM order_tracking_history WHERE tracking_id = ' . $tracking_id . ' ORDER BY created ASC';
                $env->log_msg('SQL for tracking_history: ' . $sql);
                $tracking_result = $db->query($sql, MYSQL_ASSOC);

                if (!empty($tracking_result)) {
                    $output['tracking'] = $tracking_result;
                    $trackingHistory = $tracking_result;

                    $env->log_msg('Tracking result found: ' . print_r($tracking_result, true));

                    $lastTrackingLocation = end($tracking_result);
                    $locationToId = $lastTrackingLocation['location_to_id'];

                    $status = getStatusByLocationId($trackingHistory);
                    $percentage = calculatePercentage($status, $trackingHistory);

                    // We never want to display to the user a lower percent complete than we did previously.
                    // So lookup the previously saved percent complete and make sure.
                    $env->log_msg("status: $status");
                    $percentage_to_display = $percentage;
                    $sql = "select * from order_status where order_id =  " . $output['order_id'];
                    $env->log_msg($sql);
                    $order_status = $db->query_one($sql, MYSQL_ASSOC);
                    if (!$order_status) {
                        $sql = sprintf("insert into order_status set order_id = %d, percent_complete= %d", $output["order_id"], (int) $percentage);
                        $order_status_id = $db->insert($sql);
                    }
                    else {
                        $env->log_msg("got order status");
                        $order_status_id = $order_status["id"];
                        $env->log_msg("calculated: $percentage%   saved: " . $order_status["percent_complete"] . "%");
                         if ($percentage < $order_status["percent_complete"]) {
                             $percentage_to_display = $order_status["percent_complete"];
                         }
                         else {
                             $sql = sprintf("update order_status set percent_complete= %d where id=%d",
                                    (int) $percentage,
                                    $order_status_id
                                );
                              $db->update($sql);
                         }
                    }

                    $output['status'] = $status;
                    $output['percentage'] = $percentage_to_display;
                } else {
                    $status = "Confirmed";
                    $percentage = "0";
                    $env->log_msg('No tracking result found');
                }

                if (!empty($output['tracking_number'])) {
                    $status = "Shipped";
                    $percentage = "100";

                    $trackingNumberLength = strlen($output['tracking_number']);
                    $trackingLink = "";

                    switch ($trackingNumberLength) {
                        case 13:
                        case 22:
                            $trackingLink = "https://tools.usps.com/go/TrackConfirmAction?qtc_tLabels1=" . $output['tracking_number'];
                            break;
                        case 12:
                            $trackingLink = "https://www.fedex.com/fedextrack/?trknbr=" . $output['tracking_number'];
                            break;
                        case 18:
                            $trackingLink = "https://wwwapps.ups.com/WebTracking/track?track=yes&trackNums=" . $output['tracking_number'] . "&requester=ST/trackdetails";
                            break;
                    }

                    if (!empty($trackingLink)) {
                        $trackingLink = "<a href=\"" . htmlspecialchars($trackingLink) . "\" target=\"_blank\">Track Shipment</a>";
                    }
                    $output['trackingLink'] = $trackingLink;
                }

                echo json_encode($output);
            } else {
                $status = "Confirmed";
                $percentage = "0";
                $env->log_msg('No tracking ID found for order_id: ' . $output['order_id']);
            }
        } catch (Exception $e) {
            $env->log_msg('Error executing second query: ' . $e->getMessage());
            echo json_encode(['error' => $e->getMessage()]);
            exit();
        }
    } else {
        echo json_encode(['error' => ucfirst($type) . ' not found']);
        exit();
    }
} else {

    header('HTTP/1.1 405 Method Not Allowed');
    header('Allow: GET');
    echo json_encode(['error' => 'Method not allowed. Only GET requests are permitted.']);
    exit();
}