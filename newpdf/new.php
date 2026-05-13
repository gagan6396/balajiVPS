<?php

session_start();

$user_account_type = $_SESSION['account_type'] ?? filter_input(INPUT_POST, 'account_type', FILTER_SANITIZE_SPECIAL_CHARS);

$is_commercial = strtolower(trim($user_account_type)) === 'commercial';




include '../connect.php';

// Include mPDF library
require_once __DIR__ . '/vendor/autoload.php';

$user_id = $_SESSION['user_id'] ?? filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

$order_id = filter_input(INPUT_GET, 'order_id', FILTER_SANITIZE_STRING) ?? filter_input(INPUT_POST, 'order_id', FILTER_SANITIZE_SPECIAL_CHARS);
if (!$user_id) {
    die("Invalid user ID");
    exit;
}
if (!$order_id) {
    die("Invalid order ID");
}

// Name*************
// $user_id = $_SESSION['user_id'];

$user_query = mysqli_query($conn, "SELECT * FROM signup WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_query);

$user_account_type = $user['account_type'];




mysqli_begin_transaction($conn);

try {
    /* 1️⃣ Check if invoice already exists for this order */
    $checkStmt = mysqli_prepare(
        $conn,
        "SELECT invoice_no FROM orders WHERE order_id = ?"
    );
    mysqli_stmt_bind_param($checkStmt, "s", $order_id);
    mysqli_stmt_execute($checkStmt);
    $invoice_result = mysqli_stmt_get_result($checkStmt);
    $invoice_row = mysqli_fetch_assoc($invoice_result);

    if (!empty($invoice_row['invoice_no'])) {
        // Invoice already generated
        $invoiceNo = $invoice_row['invoice_no'];

    } else {
        /* 2️⃣ Lock & get last invoice */
        $lockQuery = "
            SELECT invoice_no 
            FROM orders 
            WHERE invoice_no IS NOT NULL
            ORDER BY id DESC 
            LIMIT 1 
            FOR UPDATE
        ";
        $lockResult = mysqli_query($conn, $lockQuery);
        $lastRow = mysqli_fetch_assoc($lockResult);

       $lastInvoice = !empty($lastRow['invoice_no']) ? $lastRow['invoice_no'] : 'JSB/002526/2000';

        /* 3️⃣ Increase year (last part) */
        $parts = explode('/', $lastInvoice);
        $parts[2] = (int)$parts[2] + 1;
        $invoiceNo = implode('/', $parts);

        /* 4️⃣ Save invoice number for THIS order */
        $updateStmt = mysqli_prepare(
            $conn,
            "UPDATE orders SET invoice_no = ? WHERE order_id = ?"
        );
        mysqli_stmt_bind_param($updateStmt, "ss", $invoiceNo, $order_id);
        mysqli_stmt_execute($updateStmt);
    }

    mysqli_commit($conn);

} catch (Exception $e) {
    mysqli_rollback($conn);
    throw $e;
}



// Get order details
$stmt_order = $conn->prepare("SELECT * FROM orders WHERE order_id = ? AND user_id = ?");
$stmt_order->bind_param("si", $order_id, $user_id);
$stmt_order->execute();
$result_order = $stmt_order->get_result();

if ($result_order->num_rows === 0) {
    die("Order not found or access denied");
}

$order = $result_order->fetch_assoc();
$stmt_order->close();

//Get order items
$stmt_items = $conn->prepare("
    SELECT oi.*, p.product_name AS product_name, p.id
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmt_items->bind_param("s", $order_id);
$stmt_items->execute();
$result_items = $stmt_items->get_result();

$subtotal = 0;
$newsubtotal = 0;
$order_items = [];

$coinApplied = $order['coin'] ?? 0;
$couponDiscount = $order['discount'] ?? 0;
$totalDeduction = $coinApplied + $couponDiscount;

while ($item = $result_items->fetch_assoc()) {
    $itemTotal = $item['quantity'] * $item['price'];
    $subtotal += $itemTotal;
    $items[] = $item;
}

$order_items = [];

foreach ($items as $item) {
    $itemTotal = $item['quantity'] * $item['price'];
    
    // Correct ratio
    $ratio = $itemTotal / $subtotal;
    
    // ₹ value deduction
    $itemDeduction = $totalDeduction * $ratio;
    
    // Taxable value
    $taxable = $itemTotal - $itemDeduction;
    
    // Remove GST (assuming 18% total GST is already included)
    $ss = $taxable * (100/118);
    
    // Final amount (base amount without tax)
    $finalTotal = $ss;
    $newsubtotal += $finalTotal;
    
    $order_items[] = [
        'name' => $item['product_name'] ?? "Product (ID: {$item['product_id']})",
        'quantity' => $item['quantity'],
        'hsn' => $item['hsn_code'] ?? '9403',
        'price' => round($ss / $item['quantity'], 2),
        'total' => round($ss * $item['quantity'], 2),
    ];
}

$stmt_items->close();

// Calculate taxes AFTER getting the base subtotal
$shipping = $_SESSION['shipping'] ?? 0;

// Calculate grand total from original order (with coins and discounts applied)
$grandTotal = $subtotal + $shipping - $coinApplied - $couponDiscount;

// CGST and SGST calculation: Reverse calculation from grand total
// Grand Total includes 18% GST (9% CGST + 9% SGST)
// So: base amount = Grand Total / 1.18
// CGST = base amount * 0.09
// SGST = base amount * 0.09
$baseAmount = $grandTotal / 1.18;
$cgst = round($baseAmount * 0.09, 2);
$sgst = round($baseAmount * 0.09, 2);
$igst = 0;

// Recalculate newsubtotal to match (base amount without tax)
$newsubtotal = round($baseAmount, 2);

$customerName = $user['name'];

// Prepare order data for invoice
$invoiceData = [
    'order_id' => $order['invoice_no'],
    'customer_name' => $user['name'], // FROM signup table
    'customer_gstin' => $order['gstin'] ?? '07XXXXX1234X1ZX',
    'date' => date('d/m/Y', strtotime($order['created_at'])),
    'vehicle_no' => $order['vehicle_no'] ?? '',
    'eway_bill' => $order['eway_bill'] ?? '',
    'po_no' => $order['po_no'] ?? ''
];

// Convert images to base64
function getImageBase64($imagePath)
{
    if (file_exists($imagePath)) {
        $imageData = file_get_contents($imagePath);
        $base64 = base64_encode($imageData);
        $imageInfo = @getimagesize($imagePath);
        if ($imageInfo) {
            $mimeType = $imageInfo['mime'];
            return "data:$mimeType;base64,$base64";
        }
    }
    return null;
}

// Image paths - update these to your actual image locations
$logo1 = getImageBase64(__DIR__ . '/logou.webp');
$logo2 = getImageBase64(__DIR__ . '/logob.webp');
$logo3 = getImageBase64(__DIR__ . '/logog.webp');

// Create mPDF instance
$mpdf = new \Mpdf\Mpdf([
    'format' => 'A4',
    'margin_top' => 48,
    'margin_bottom' => 30,
    'margin_left' => 15,
    'margin_right' => 15,
    'margin_header' => 5,
    'margin_footer' => 5,
]);

// Set header (repeats on every page)
$header = '
<div style="font-family: \'Times New Roman\', serif;border-bottom: 2px solid #000">
    <table width="100%" style="; font-size: 9pt; margin-bottom: 5px; border-collapse: collapse;">
        <tr>
            <td width="50%" style="text-align: left; vertical-align: top; padding: 5px 0;">
                <strong>GSTIN:</strong> 05APQG2680M1ZW<br>
                <strong>UDYAM:</strong> UK-05-0085979
            </td>
            <td width="50%" style="text-align: right; vertical-align: top; padding: 5px 0;">
                <strong>Mob:</strong> 9412052185<br>
                9359065306<br>
                8979895185
            </td>
        </tr>
    </table>
    
    <div style="text-align: center; font-size: 22pt; font-weight: bold; margin: 8px 0; font-family: Georgia, serif;">
        Jay Shree Balaji Foam &amp; Furniture
    </div>
    
    <div style="text-align: center; font-size: 8pt; margin: 3px 0; text-transform: uppercase;">
        <strong>DEALS IN:</strong> Manufacturer, Wholesalers &amp; Distributors of High Class<br>
        Office Furniture, Plastic Moulded Furniture &amp; General Order Suppliers
    </div>
    
    <div style="text-align: center; font-size: 8pt; margin: 3px 0 8px 0;">
        Opposite Mall of DEHRADUN, Near Miyawala Underpass, Dehradun (UK)
    </div>
</div>
';

$mpdf->SetHTMLHeader($header);

// Set footer (repeats on every page)
$footer = '
<div style="text-align: center; font-size: 9pt; font-family: \'Times New Roman\', serif; padding-top: 5px;">
    Page {PAGENO} of {nbpg}
</div>
';

$mpdf->SetHTMLFooter($footer);

// Main invoice content
$html = '
<style>
    body { 
        font-family: "Times New Roman", serif; 
        font-size: 10pt; 
    }
    table { 
        border-collapse: collapse; 
        width: 100%; 
    }
    
    /* Invoice Details Section */
    .invoice-details { 
        border: 1px solid #000; 
        border-bottom: 2px solid #000;
        font-size: 10pt; 
        margin-bottom: 0; 
        width: 100%;
    }
    .invoice-details td { 
        padding: 10px; 
        vertical-align: top;
    }
    .detail-row { 
        margin: 8px 0; 
    }
    .detail-label { 
        display: inline-block; 
    }
    .detail-value { 
        border-bottom: 1px solid #000; 
        display: inline-block; 
        min-width: 250px; 
        padding: 0 5px;
    }
    
    /* Items Table */
    .items-table { 
        margin-top: 0;
        width: 100%;
    }
    .items-table th { 
        border: 1px solid #000; 
        padding: 10px 6px; 
        text-align: center; 
        font-weight: bold; 
        background-color: #fff; 
        font-size: 10pt;
    }
    .items-table td { 
        border: 1px solid #000; 
        padding: 8px 6px;
        font-size: 10pt;
    }
    
    /* Footer Section */
    .footer-section {
        border: 1px solid #000;
        border-top: 2px solid #000;
        margin-top: 0;
        width: 100%;
    }
    .footer-section td {
        padding: 10px;
        vertical-align: top;
    }
    
    .logo-container {
        text-align: center;
        padding: 5px;
        
    }
    .logo-box { 
        border: 1px solid #000; 
        border-radius: 5px;
        padding: 6px; 
        text-align: center; 
        width: 60px; 
        height: 60px; 
        display: inline-block; 
        vertical-align: middle; 
        margin: 0 2px; 
        display:inline-block;
    }
    .logo-box img {
        max-width: 60px;
        max-height: 70px;
    }
    
    .totals-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10pt;
    }
    .totals-table tr {
        height: 28px;
    }
    .totals-table td {
        padding: 8px 10px;
        border-bottom: 1px solid #000;
    }
    
    .bank-section {
        font-size: 8pt;
        margin-bottom: 10px;
        padding-bottom: 8px;
        border-bottom: 1px solid #000;
    }
    .bank-row {
        width: 100%;
    }
    .bank-row td {
        width: 50%;
        vertical-align: top;
        padding: 0 10px 0 0;
        line-height: 1.4;
        font-size: 8pt;
        border: none;
    }
    
    .vehicle-info { 
       font-size: 9pt; 
    margin-bottom: 8px;  /* Increased from 8px */
    margin-top: 8px; 
    }
    .terms { 
        font-size: 8pt; 
    }
    .terms ol { 
        margin: 0; 
        padding-left: 18px; 
    }
    .terms li { 
        margin: 2px 0; 
        line-height: 1.3; 
    }
        .signature-image {
    margin-bottom: 10px;
}

.signature-image img {
    width: 200px;        /* adjust as needed */
    height: auto;
}
    .eof {
        text-align: right;
        font-weight: bold;
        margin-bottom: 10px;
        font-size: 11pt;
    }
    .signature-section { 
        text-align: right; 
        font-size: 10pt; 
    }
    .signature-line {
        margin-top: 40px;
        display: inline-block;
        padding-top: 5px;
        min-width: 200px;
        border-top: 1px solid #000;
    }
</style>

<!-- Invoice Details Section -->
<table class="invoice-details">
    <tr>
        <td width="70%" style="border-right: 1px solid #000;">
            <div class="detail-row">
                <span class="detail-label" style="padding-bottom:5px;">Invoice No.</span>
                <span class="detail-value">' . htmlspecialchars($invoiceData['order_id']) . '</span>
            </div>
            <div class="detail-row">
                <span class="detail-label" style="padding-bottom:5px;">M/s</span>
                <span class="detail-value">
    ' . htmlspecialchars($invoiceData['customer_name']) . '
</span>
            </div>
            <div class="detail-row">
                <span class="detail-label" style="padding-bottom:5px;">GSTIN of Purchaser</span>
                <span class="detail-value">' . htmlspecialchars($invoiceData['customer_gstin']) . '</span>
            </div>
        </td>
        <td width="30%" style="text-align: right;">
            <div class="detail-row">
                <span class="detail-label">Date</span>
                <span class="detail-value" style="min-width: 120px;">' . htmlspecialchars($invoiceData['date']) . '</span>
            </div>
        </td>
    </tr>
</table>

<!-- Items Table -->
<table class="items-table">
    <thead>
        <tr>
            <th width="7%">Qty</th>
            <th width="48%">DESCRIPTION</th>
            <th width="12%">HSN</th>
            <th width="16%">RATE / Per pc.</th>
            <th width="17%">AMOUNT</th>
        </tr>
    </thead>
    <tbody>';

// Add order items
foreach ($order_items as $item) {
    $html .= '
        <tr>
            <td style="text-align: center;">' . htmlspecialchars($item['quantity']) . '</td>
            <td style="padding-left: 10px;">' . htmlspecialchars($item['name']) . '</td>
            <td style="text-align: center;">' . htmlspecialchars($item['hsn']) . '</td>
            <td style="text-align: right; padding-right: 10px;">' . number_format($item['price'], 2) . '</td>
            <td style="text-align: right; padding-right: 10px;">' . number_format($item['total'], 2) . '</td>
        </tr>';
}

// Add empty rows if needed
$empty_rows = max(0, 5 - count($order_items));
for ($i = 0; $i < $empty_rows; $i++) {
    $html .= '<tr style="height: 25px;">
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
    </tr>';
}

$html .= '
    </tbody>
</table>

<!-- Footer Section -->
<table class="footer-section" style="margin-top:-2px;">
    <!-- Top Row: Logos and Totals -->
    <tr style="border-bottom: 1px solid #000;">
        <td width="55%" style="border: 1px solid #000; vertical-align: middle;">
            <div class="logo-container">
             <table width="100%" style="border-collapse: collapse;">
             <tr>';

// Add logos if available
if ($logo1) {
    $html .= '<td width="33%" align="center" valign="top"> <div class="logo-box" style=" border: 1px solid #000; border-radius:5px; padding:5px;"><img src="' . $logo1 . '" alt="Logo 1" style="max-width:70px; height:auto;"> </div></td>';
}
if ($logo2) {
    $html .= '<td width="33%" align="center" valign="top" style="padding-top: 20px;">  <div class="logo-box" style=" border: 1px solid #000; border-radius:5px; padding:5px;"><img src="' . $logo2 . '" alt="Logo 2" style="max-width:80px; height:auto; "></div></td>';
}
if ($logo3) {
    $html .= '<td width="33%" align="center" valign="top" style="padding-top: 30px;"> <div class="logo-box" style=" border: 1px solid #000; border-radius:5px; padding:5px;"> <img src="' . $logo3 . '" alt="Logo 3" style="max-width:90px; height:auto;"> </div></td>';
}

$html .= '   
            </tr>
            </table>
            </div>
        </td>
        <td width="45%" style="padding: 0;">
            <table class="totals-table">
                <tr>
                    <td width="63%">TOTAL</td>
                    <td width="37%" style="text-align: right; border-left: 1px solid #000; border-right: 1px solid #000;">' . number_format($newsubtotal, 2) . '</td>
                </tr>
                <tr>
                    <td>CGST@_9%</td>
                    <td style="text-align: right; border-left: 1px solid #000; border-right: 1px solid #000;">' . number_format($cgst, 2) . '</td>
                </tr>
                <tr>
                    <td>SGST@_9%</td>
                    <td style="text-align: right; border-left: 1px solid #000; border-right: 1px solid #000;">' . number_format($sgst, 2) . '</td>
                </tr>
                <tr>
                    <td>IGST@__%</td>
                    <td style="text-align: right; border-left: 1px solid #000; border-right: 1px solid #000;">' . number_format($igst, 2) . '</td>
                </tr>
                
                <tr>
                    <td style="font-weight: bold; font-size: 11pt; border-bottom:1px solid #000;">GRAND TOTAL</td>
                    <td style="text-align: right; font-weight: bold;border-bottom:1px solid #000; font-size: 11pt; border: 1px solid #000; border-bottom: none;">' . number_format($grandTotal, 2) . '</td>
                </tr>
            </table>
        </td>
    </tr>
    
    <!-- Bottom Row: Bank Details and Signature -->
    <tr>
        <td width="55%" style="border: 1px solid #000;">
            <!-- Bank Details -->
            <div class="bank-section">
                <table class="bank-row">
                    <tr>
                        <td>
                            <div style="margin-bottom: 2px;"><strong>Bank Details:</strong></div>
                            <div style="margin-bottom: 2px;"><strong>Bank Name:</strong> PNB, Nathanpur, Dehradun</div>
                            <div style="margin-bottom: 2px;"><strong>A/c No.:</strong> 3713002100315620</div>
                            <div><strong>IFSC Code:</strong>PUNB0995800</div>
                        </td>
                        <td>
                            <div style="margin-bottom: 2px;"><strong>Bank Details:</strong></div>
                            <div style="margin-bottom: 2px;"><strong>Bank Name:</strong> SBI, Jogiwala Mafi, Dehradun</div>
                            <div style="margin-bottom: 2px;"><strong>A/c No.:</strong> 31710274293</div>
                            <div><strong>IFSC Code:</strong>SBIN0016158</div>
                        </td>
                    </tr>
                </table>
            </div>
            
            <!-- Vehicle Info -->
            <div class="vehicle-info">
            <br>
                <div style="margin-bottom: 5px;"><strong>Vehicle No.:</strong> ' . ($invoiceData['vehicle_no'] ?: '________________') . '</div>
                <div style="margin-bottom: 5px;"><strong>E-way Bill:</strong> ' . ($invoiceData['eway_bill'] ?: '________________') . '</div>
                <div style="margin-bottom: 5px;"><strong>P.O. No.:</strong> ' . ($invoiceData['po_no'] ?: '________________') . '</div>
            </div><br>
            
            <!-- Terms -->
            <div class="terms">
                <ol>
                    <li>Goods once sold will not be taken back.</li>
                    <li>Subject to Dehra Dun Jurisdiction</li>
                    <li>Interest will be charged @18% P.A. on all bills not paid on due date</li>
                </ol>
            </div>
        </td>
        
        <!-- Signature Section -->
        <td width="45%" style="border-right: 1px solid #000; padding-top:30px;  border-bottom: 1px solid #000;">
        <div class="signature-image">
    <img src="sign.jpg" alt="Signature">
</div>
            <div class="eof" >E &amp; O E</div>
            <div class="signature-section">
                <div>For <strong>Jay Shree Balaji Foam &amp; Furniture</strong></div>
                <div class="signature-line">Authorised Signatory</div>
            </div>
        </td>
    </tr>
</table>
';

// Write HTML to PDF
$mpdf->WriteHTML($html);

// Output PDF
$cleanOrderId = str_replace('/', '_', $order['invoice_no']);
$mpdf->Output('invoice_' . $cleanOrderId . '.pdf', 'D'); // 'I' = inline, 'D' = download
?>