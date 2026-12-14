<?php 
require __DIR__ . '/../../layouts/header.php'; 
require_once __DIR__ . '/../../../../app/helpers/NumberToGujarati.php'; 
require_once __DIR__ . '/../../../../app/services/CpfCalculator.php';
require_once __DIR__ . '/../../../../app/models/ChequeRuleModel.php';

function getAlpha($index) {
    $alphas = range('A', 'Z');
    return $alphas[$index] ?? $index + 1;
}

$cpfCalc = new CpfCalculator();
$ruleModel = new ChequeRuleModel();
?>

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="fa fa-print"></i> Batch Voucher Preview</h4>
        <p class="text-muted mb-0 small">Printing <?= count($vouchersToPrint) ?> Vouchers</p>
    </div>
    <div>
        <button onclick="window.close()" class="btn btn-outline-secondary shadow-sm me-2">Close</button>
        <button onclick="window.print()" class="btn btn-primary shadow-sm px-4"><i class="fa fa-print"></i> Print All</button>
    </div>
</div>

<?php foreach ($vouchersToPrint as $index => $voucher): ?>
    <?php
    $monthYear = date('F-Y', strtotime($voucher['expense_month']));
    $hasMultipleSubBills = count($voucher['sub_bills']) > 1;
    $headId = (int)$voucher['head_id'];
    $rules = $ruleModel->getByHead($headId);
    $billDate = $voucher['bill_date'] ?? date('Y-m-d'); 
    $voucherGroup = $voucher['cheque_group'] ?? ''; 
    ?>

    <div class="report-wrapper <?= ($index < count($vouchersToPrint) - 1) ? 'page-break' : '' ?>">
        <div class="sheet">
            <div class="header-top">
                <div class="text-center" style="margin-right: 150px;">
                    <div class="org-name">નગર પ્રાથમિક શિક્ષણ સમિતિ - જામનગર</div>
                    <div class="bill-type">સાદીલવાર ખર્ચનું બીલ : <?= $monthYear ?></div>
                </div>
                <div class="header-right">
                    <div>વાઉચર નંબર - <strong><?= htmlspecialchars($voucher['voucher_number']) ?></strong></div>
                    <div style="margin-top: 5px;">ચેક નંબર - <strong><?= htmlspecialchars($voucher['cheque_number'] ?? '') ?></strong></div>
                    <div style="margin-top: 5px;">તારીખ - <strong>___-<?= date('m-Y', strtotime($voucher['voucher_date'])) ?></strong></div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th width="10%">પેટા વાઉચરનો<br>અનુક્રમ નંબર</th>
                        <th width="75%">ખર્ચની વિગત અને ખાસ મંજુરીના જરૂર હોય એવા<br>સઘળા ખર્ચ માટેનો હુકમનો નંબર તથા તારીખ</th>
                        <th width="15%">રકમ</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td></td>
                        <td class="fw-bold">સદર - <?= htmlspecialchars($voucher['head_name']) ?></td>
                        <td></td>
                    </tr>

                    <?php if (!empty($voucher['sub_bills'])): ?>
                        <?php 
                        $grandTotal = 0;
                        foreach($voucher['sub_bills'] as $idx => $sb): 
                            $displayAmount = 0;
                            $ruleApplied = false;

                            if (!empty($rules)) {
                                foreach ($rules as $r) {
                                    if ($voucherGroup && $r['cheque_group'] !== $voucherGroup) continue;
                                    if ((int)$r['generate_cheque'] !== 1) continue;

                                    $detailId = (int)$r['detail_id'];
                                    $srcAmt = (float)($sb['amounts'][$detailId] ?? 0);

                                    if ($srcAmt <= 0) continue;
                                    $ruleApplied = true;

                                    if ($r['calculation_type'] === 'FORMULA' && $r['amount_formula'] === 'CPF_OPTION_2') {
                                        $res = $cpfCalc->calculateGovtShare($srcAmt, $billDate);
                                        $amt = $srcAmt + $res['govt_amount'];
                                    } else {
                                        $amt = $srcAmt;
                                    }
                                    $displayAmount += $amt;
                                }
                            }

                            if (!$ruleApplied && $displayAmount == 0) {
                                $displayAmount = (float)($sb['calculated_amount'] ?? 0);
                            }
                            $grandTotal += $displayAmount;
                        ?>
                        <tr>
                            <td class="text-center">
                                <?php if($hasMultipleSubBills): ?>
                                    <?= $voucher['voucher_number'] ?> (<?= getAlpha($idx) ?>)
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($sb['name']) ?></td>
                            <td class="text-right fw-bold"><?= number_format($displayAmount, 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td class="text-center">-</td>
                            <td><?= htmlspecialchars($voucher['bill_desc'] ?: 'General Expense') ?></td>
                            <td class="text-right"><?= number_format($voucher['voucher_amount'], 2) ?></td>
                        </tr>
                    <?php endif; ?>

                    <tr style="height: 60px;">
                        <td></td>
                        <td style="padding: 15px; font-size: 13px; vertical-align: top;">
                            <?= nl2br(htmlspecialchars($voucher['voucher_details'])) ?>
                        </td>
                        <td></td>
                    </tr>

                    <tr>
                        <td></td>
                        <td style="padding: 10px;">
                            <strong>અંકે રૂપિયા :</strong> <?= NumberToGujarati::convert($voucher['voucher_amount']) ?>
                        </td>
                        <td class="text-right fw-bold" style="padding: 10px;">
                            <?= number_format($voucher['voucher_amount'], 2) ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="cert-box">
                <div class="cert-item">
                    <span>1.</span>
                    <span>હું દાખલો આપું છું કે આબીલ નો ખર્ચ ન.પ્રા.શિ.સ. નું યોગ્ય રીતે ધ્યાનમાં લેવા છતાં કર્યા વગર છુટકો ન હતો અમે તે ખર્ચ ચુકવેલો છે.</span>
                </div>
                <div class="cert-item">
                    <span>2.</span>
                    <span>હું દાખલો આપું છું કે, સંજોગોના લીધે .......... સદર હેઠળ બજેટ ગ્રાન્ટના માસિક ખર્ચ ઉપરાંત ટુંકી મુદ્દત માટે વધારાનો ખર્ચ કરવો જરૂરી હતો એની મેં ખાતરી કરી છે અને જો વાર્ષિક ગ્રાન્ટ કરતા ખર્ચ વધારે થવાનો સંભવ હશે તો વધારાની ગ્રાન્ટ મેળવવામાં આવશે.</span>
                </div>
                <div class="cert-item">
                    <span>3.</span>
                    <span>હું દાખલો આપું છું કે બજેટ ગ્રાન્ટના પ્રમાણ કરતા કોઈ પણ વધારે ખર્ચ થયો નથી.</span>
                </div>
            </div>

            <div class="receipt-box">
                <div class="receipt-col">
                    <div class="line-item">તારીખ : <strong>____-<?= date('-m-Y', strtotime($voucher['voucher_date'])) ?></strong></div>
                    <div class="line-item">રકમ : <strong><?= number_format($voucher['voucher_amount'], 2) ?></strong></div>
                </div>
                <div class="receipt-col text-right">
                    <div class="line-item">પાર્ટીનું નામ : <strong><?= htmlspecialchars($voucher['payee_name']) ?></strong></div>
                    <div class="line-item">અંકે રૂપિયા : <?= NumberToGujarati::convert($voucher['voucher_amount']) ?></div>
                </div>
            </div>

            <div class="signatures">
                <div>હિસાબનીશ<br>નગર પ્રાથમિક શિક્ષણ સમિતિ<br>જામનગર</div>
                <div>શાસનાધિકારીશ્રી<br>નગર પ્રાથમિક શિક્ષણ સમિતિ<br>જામનગર</div>
            </div>

            <div class="footer-note">
                જરૂરી કાયમી તસલમાતોને પૂરી કરવા માટે હોય ત્યારે જ અને ખર્ચ ખરેખર ચૂકવેલો છે એ મજકુરે લગું પાડવો દાખલો 2 અથવા 3 છેકી નાખવો
            </div>
        </div>
    </div>
<?php endforeach; ?>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Gujarati:wght@400;600;700&display=swap');

    .report-wrapper {
        background-color: #525659;
        padding: 30px;
        display: flex;
        justify-content: center;
        margin-bottom: 20px;
    }

    .sheet {
        background: white;
        width: 210mm; 
        min-height: 297mm;
        padding: 15mm;
        box-shadow: 0 0 10px rgba(0,0,0,0.5);
        font-family: 'Noto Sans Gujarati', sans-serif;
        color: #000;
        box-sizing: border-box;
        position: relative;
    }

    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .fw-bold { font-weight: bold; }
    
    .header-top { position: relative; margin-bottom: 20px; }
    .org-name { font-size: 18px; font-weight: 700; margin-bottom: 5px; }
    .bill-type { font-size: 16px; font-weight: 600; text-decoration: underline; }
    .header-right { position: absolute; top: 0; right: 0; text-align: right; font-size: 13px; }

    table { width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 14px; }
    th, td { border: 1px solid #000; padding: 8px; vertical-align: top; }
    th { background-color: #f2f2f2; font-weight: bold; text-align: center; }

    .cert-box { font-size: 13px; line-height: 1.5; margin-bottom: 25px; }
    .cert-item { display: flex; gap: 10px; margin-bottom: 5px; }
    
    .receipt-box { display: flex; justify-content: space-between; margin-bottom: 40px; font-size: 14px; }
    .receipt-col { width: 48%; }
    .line-item { margin-bottom: 8px; }

    .signatures { display: flex; justify-content: space-between; margin-bottom: 20px; padding: 0 20px; text-align: center; font-weight: bold; font-size: 14px; }
    .footer-note { border-top: 1px solid #000; padding-top: 5px; font-size: 11px; text-align: center; }

    @media print {
        @page { size: A4 portrait; margin: 15mm; }
        
        body { margin: 0; padding: 0; }
        .no-print, header, footer, .navbar { display: none !important; }
        
        .report-wrapper { background: white; padding: 0; display: block; margin: 0; }
        .page-break { page-break-after: always; }
        
        .sheet {
            width: 100%; height: auto; 
            margin: 0; padding: 0; 
            box-shadow: none; 
            min-height: 0;
        }
    }
</style>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>