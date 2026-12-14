<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/VoucherModel.php';
require_once __DIR__ . '/../models/ChequeModel.php';
require_once __DIR__ . '/../models/BillModel.php';

class VoucherGeneratorService
{
    public function generateForCheque(array $cheque, int $voucherSeq): void
    {
        $voucherModel = new VoucherModel();
        $billModel    = new BillModel(); 

        $voucherModel->deleteAutoByCheque($cheque['cheque_id']);
        
        // Use the sequential number passed from ChequeGenerator
        $voucherNo = (string)$voucherSeq;

        // --- NEW MATRIX LOGIC ---

        // FIX: Fetch Bill Date specifically to ensure consistency everywhere
        $bill = $billModel->getBillById((int)$cheque['bill_id']);
        $billDate = $bill['bill_date'] ?? date('Y-m-d');
        
        // Use Bill Date for Voucher Number prefix (e.g. AUTO-20260224-...)
        $dateStr = date('Ymd', strtotime($billDate));
        $voucherNo = 'AUTO-' . $dateStr . '-' . $cheque['cheque_id'];

        // --- NEW MATRIX LOGIC ---
        // Fetch sub-invoices (names only)
        // --- NEW MATRIX LOGIC (With Amounts & Formulas) ---
        $subs = $billModel->getSubInvoices((int)$cheque['bill_id']);
        
        // Use the custom template from rules if available, otherwise default
        $hasCustomTemplate = !empty($cheque['voucher_details_template']);
        $detailsText = $hasCustomTemplate 
                        ? $cheque['voucher_details_template'] 
                        : "Auto voucher generated for group: {$cheque['cheque_group']}.";
        
        // ONLY append the Breakdown if the user did NOT save a custom template
        if (!$hasCustomTemplate && !empty($subs)) {
            // Need Rules to calculate correct amounts (e.g. CPF 14%)
            require_once __DIR__ . '/../models/ChequeRuleModel.php';
            $ruleModel = new ChequeRuleModel();
            $rules = $ruleModel->getByHead((int)$cheque['head_id']);

            $detailsText .= "\nBreakdown:";            
            foreach ($subs as $sb) {
                $subTotal = 0;
                
                if ($rules) {
                    foreach ($rules as $r) {
                        // Filter for this cheque's group
                        if ($r['cheque_group'] !== $cheque['cheque_group']) continue;
                        if ((int)$r['generate_cheque'] !== 1) continue;

                        $detailId = (int)$r['detail_id'];
                        $srcAmt = (float)($sb['amounts'][$detailId] ?? 0);

                        if ($srcAmt <= 0) continue;

                        // Apply Formula (Same logic as ChequeGenerator)
                        // Apply Formula (Dynamic CPF Logic)
                        if ($r['calculation_type'] === 'FORMULA' && $r['amount_formula'] === 'CPF_OPTION_2') {
                            static $vCpfCalc = null;
                            if ($vCpfCalc === null) {
                                require_once __DIR__ . '/CpfCalculator.php';
                                $vCpfCalc = new CpfCalculator();
                            }

                            // Calculate Govt Share based on the Bill Date
                            $result = $vCpfCalc->calculateGovtShare((float)$srcAmt, $billDate);
                            $amt = $srcAmt + $result['govt_amount'];
                        } else {
                            $amt = $srcAmt;
                        }

                        $subTotal += $amt;
                    }
                }

                if ($subTotal > 0) {
                    $detailsText .= "\n- " . $sb['name'] . ": " . number_format($subTotal, 2);
                }
            }
        }
        // ------------------------
        // ------------------------

        $voucherModel->create([
            'voucher_number'     => $voucherNo,
            'cheque_id'          => $cheque['cheque_id'],
            'head_id'            => $cheque['head_id'],
            'financial_year_id'  => $cheque['financial_year_id'],
            'voucher_date'       => $billDate, // <--- EXPLICIT BILL DATE
            'voucher_amount'     => $cheque['amount'],
            'voucher_details'    => $detailsText
        ]);
    }
}