<?php 
    include 'db.php'; 


    $exchangeRate = null;
    $exchangeUrl = "https://open.er-api.com/v6/latest/USD";
    $exchangeResponse = @file_get_contents($exchangeUrl);

    if ($exchangeResponse !== false) {
        $exchangeData = json_decode($exchangeResponse, true);
        if (isset($exchangeData['rates']['MYR'])) {
            $exchangeRate = $exchangeData['rates']['MYR'];
        }
    }
    $easyparcelApiKey = "EP-TUXKMkCpw";
    $customerPostcodes = [
        'Najiha'   => '68100',
        'Nabila'   => '68000', 
        'Naqiela'  => '43200',
        'Zulhilmi' => '43000',
        'Amira'    => '48000', 
    ];
    $postparam = [
        'api'  => $easyparcelApiKey,
        'bulk' => []
    ];

    $today = date('Y-m-d');

    $reqIndex = 1;
    foreach ($customerPostcodes as $name => $postcode) {
        $postparam['bulk'][] = [
            'pick_code'     => '68100',   
            'pick_state'    => 'sgr',
            'pick_country'  => 'MY',
            'send_code'     => $postcode,
            'send_state'    => 'sgr',
            'send_country'  => 'MY',
            'weight'        => '1',      
            'width'         => '0',
            'length'        => '0',
            'height'        => '0',
            'date_coll'     => $today,
            'REQ_ID'        => 'CUST' . $reqIndex,
        ];
        $reqIndex++;
    }

    $shippingByName = []; 
    $domain = "https://connect.easyparcel.my/?ac=EPRateCheckingBulk";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $domain);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postparam));
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $epReturn = curl_exec($ch);
    curl_close($ch);

    $epData = json_decode($epReturn, true);


    if ($epData && isset($epData['result']) && is_array($epData['result'])) {
        $i = 0;
        foreach ($customerPostcodes as $name => $postcode) {
            if (isset($epData['result'][$i]['rates'][0]['price'])) {
                $shippingByName[$name] = $epData['result'][$i]['rates'][0]['price'];
            }
            $i++;
        }
    }

    $sql = "
        SELECT 
            customers.customer_name,
            books.book_title,
            orders.order_date
        FROM orders
        JOIN customers ON orders.customer_id = customers.customer_id
        JOIN books ON orders.book_id = books.book_id
    ";
    $result = $conn->query($sql);
?> 

<!DOCTYPE html> 
<html lang="en"> 
<head> 
    <meta charset="UTF-8"> 
    <title>Bookstore Orders</title> 
    <style> 
        body { 
            font-family: Arial, sans-serif; 
            margin: 40px; 
        } 
        h2 { 
            margin-bottom: 20px; 
        } 
        table { 
            border-collapse: collapse; 
            width: 80%; 
        } 
        th, td { 
            border: 1px solid #ccc; 
            padding: 10px; 
            text-align: left; 
        } 
        th { 
            background-color: #f2f2f2; 
        } 
        tr:nth-child(even) { 
            background-color: #fafafa; 
        } 
        tr:hover { 
            background-color: #f0f8ff; 
        } 
    </style> 
</head> 
<body> 

<h2>Bookstore Orders</h2> 

<table> 
    <tr> 
        <th>Customer Name</th> 
        <th>Book Title</th> 
        <th>Order Date</th> 
        <th>Shipping Cost (MYR)</th> 
        <th>Exchange Rate (USD → MYR)</th> 
    </tr> 

    <?php 
    if ($result && $result->num_rows > 0) { 
        while($row = $result->fetch_assoc()) { 
            $name = $row['customer_name'];

            if (isset($shippingByName[$name])) {
                $shippingText = "RM " . number_format($shippingByName[$name], 2);
            } else {
                $shippingText = "N/A";
            }

            if ($exchangeRate !== null) {
                $rateText = number_format($exchangeRate, 4);
            } else {
                $rateText = "N/A";
            }

            echo "<tr>
                    <td>" . htmlspecialchars($row['customer_name']) . "</td> 
                    <td>" . htmlspecialchars($row['book_title']) . "</td> 
                    <td>" . htmlspecialchars($row['order_date']) . "</td> 
                    <td>$shippingText</td> 
                    <td>$rateText</td> 
                  </tr>"; 
        } 
    } else { 
        echo "<tr><td colspan='5'>No records found</td></tr>"; 
    } 
    ?> 

</table> 

</body> 
</html>

