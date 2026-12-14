<?php
/**
 * Debug Script: Voucher Calculation Logic Tracer
 * Place in: acc_working/debug_voucher_calc.php
 */

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/services/CpfCalculator.php'; // Ensure this path is correct

try {
    $db = Database::getConnection();
} catch (Exception $e) {
    die("<h3>Database Error</h3>" . $e->getMessage());
}

$billId = $_GET['bill_id'] ?? null;

if (!$billId) {
    echo "<h3>Please provide a bill_id in the URL.</h3>";
    echo "<p>Example: <code>debug_voucher_calc.php?bill_id=123</code></p>";
    exit;
}

echo "<style>
    body { font-family: monospace; line-height: 1.4; padding: 20px; }
    .box { border: 1px solid #ccc; padding: 10px; margin-bottom: 20px; background: #f9f9f9; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .info { color: blue; }
</style>";

echo "<h1>Voucher Logic Debugger for Bill #$billId</h1>";

// 1. Fetch Bill & Head
$stmt = $db->prepare("SELECT bill_id, head_id, bill_date FROM bills WHERE bill_id = ?");
$stmt->execute([$billId]);
$bill = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$bill) die("<div class='error'>Bill not found!</div>");

$headId = (int)$bill['head_id'];
$billDate = $bill['bill_date'];
echo "<div class='box'>";
echo "<strong>Bill Date:</strong> $billDate<br>";
echo "<strong>Head ID:</strong> $headId<br>";
echo "</div>";

// 2. Fetch Rules (Simulating what VoucherGenerator sees)
// Note: We JOIN head_details to check calculation_type
$sqlRules = "SELECT 
                cr.rule_id, cr.detail_id, cr.cheque_group, cr.amount_formula, 
                hd.detail_name, hd.calculation_type 
             FROM cheque_rules cr
             JOIN head_details hd ON cr.detail_id = hd.detail_id
             WHERE cr.head_id = ? AND cr.is_active = 1";
$stmtRules = $db->prepare($sqlRules);
$stmtRules->execute([$headId]);
$rules = $stmtRules->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>1. Analyzing Cheque Rules for Head #$headId</h3>";
if (empty($rules)) {
    echo "<div class='error'>No Active Cheque Rules found for this Head!</div>";
} else {
    echo "<table border='1' cellpadding='5'><thead><tr><th>Rule ID</th><th>Detail</th><th>Group</th><th>Calc Type</th><th>Formula</th><th>Status</th></tr></thead><tbody>";
    foreach ($rules as $r) {
        $status = "";
        if ($r['calculation_type'] === 'FORMULA' && $r['amount_formula'] === 'CPF_OPTION_2') {
            $status = "<span class='success'>MATCHES CPF LOGIC</span>";
        } else {
            $status = "<span class='info'>Standard Rule</span>";
        }
        echo "<tr>
                <td>{$r['rule_id']}</td>
                <td>{$r['detail_name']} (ID: {$r['detail_id']})</td>
                <td>{$r['cheque_group']}</td>
                <td>{$r['calculation_type']}</td>
                <td>{$r['amount_formula']}</td>
                <td>$status</td>
              </tr>";
    }
    echo "</tbody></table>";
}

// 3. Fetch Sub-Bills (Matrix Data)
$stmtSubs = $db->prepare("SELECT * FROM bill_sub_invoices WHERE bill_id = ?");
$stmtSubs->execute([$billId]);
$subBills = $stmtSubs->fetchAll(PDO::FETCH_ASSOC);

// 4. Initialize CpfCalculator
$cpfCalc = new CpfCalculator();

echo "<h3>2. Simulating Calculation Loop</h3>";

foreach ($subBills as $sb) {
    echo "<div class='box'>";
    echo "<strong>Sub-Bill:</strong> " . htmlspecialchars($sb['name']) . "<br><br>";

    // Fetch Amounts for this sub-bill
    $stmtAmts = $db->prepare("SELECT detail_id, amount FROM bill_sub_invoice_amounts WHERE sub_id = ?");
    $stmtAmts->execute([$sb['sub_id']]);
    $rows = $stmtAmts->fetchAll(PDO::FETCH_ASSOC);
$rawAmounts = [];
foreach($rows as $r) {
    $rawAmounts[$r['detail_id']] = $r['amount'];
}

    $totalVoucherAmount = 0;

    foreach ($rules as $r) {
        $dId = $r['detail_id'];
        $srcAmt = (float)($rawAmounts[$dId] ?? 0);

        // Skip if 0
        if ($srcAmt <= 0) continue;

        echo "--- Processing Rule ID {$r['rule_id']} (Detail: {$r['detail_name']}) ---<br>";
        echo "&nbsp;&nbsp;Base Amount (from DB): " . number_format($srcAmt, 2) . "<br>";

        // CHECK LOGIC
        if ($r['calculation_type'] === 'FORMULA' && $r['amount_formula'] === 'CPF_OPTION_2') {
            echo "&nbsp;&nbsp;<span class='success'>[FORMULA DETECTED]</span> Requesting CpfCalculator...<br>";
            
            $calcResult = $cpfCalc->calculateGovtShare($srcAmt, $billDate);
            $govtShare = $calcResult['govt_amount'];
            
            echo "&nbsp;&nbsp;Calculated Govt Share: <strong>" . number_format($govtShare, 2) . "</strong><br>";
            
            $finalAmt = $srcAmt + $govtShare;
            echo "&nbsp;&nbsp;Final Logic: $srcAmt + $govtShare = <strong>" . number_format($finalAmt, 2) . "</strong><br>";
        } else {
            echo "&nbsp;&nbsp;<span class='info'>[STANDARD]</span> No Formula. Keeping Base Amount.<br>";
            $finalAmt = $srcAmt;
        }

        $totalVoucherAmount += $finalAmt;
        echo "<br>";
    }

    echo "<strong>Expected Voucher Sub-Total: " . number_format($totalVoucherAmount, 2) . "</strong>";
    echo "</div>";
}

echo "<h3>Analysis:</h3>";
echo "<ul>";
echo "<li>If you see <b>[FORMULA DETECTED]</b> and the calculation matches (2400), then the Logic is valid. The issue is in `preview.php` not using this same logic.</li>";
echo "<li>If you see <b>[STANDARD]</b> for your CPF row, check <code>head_details.calculation_type</code> (Must be FORMULA) and <code>cheque_rules.amount_formula</code> (Must be CPF_OPTION_2).</li>";
echo "<li>If <b>Base Amount is 0</b>, check if `bill_sub_invoice_amounts` actually has data for Detail ID 12.</li>";
echo "</ul>";
?>