<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/BillModel.php';
require_once __DIR__ . '/../models/ChequeRuleModel.php';
require_once __DIR__ . '/../models/ChequeModel.php';
require_once __DIR__ . '/../models/VoucherModel.php';
require_once __DIR__ . '/../models/FundSplitModel.php';
require_once __DIR__ . '/../models/BankModel.php';
require_once __DIR__ . '/../models/ChequeBookModel.php';
require_once __DIR__ . '/../models/FundModel.php';
require_once __DIR__ . '/../models/PayeeModel.php';
require_once __DIR__ . '/../models/HeadDetailModel.php'; // Required for CPF Mapping
require_once __DIR__ . '/VoucherGeneratorService.php';

class ChequeGeneratorService
{
    public function generate(int $billId): void
    {
        $billModel   = new BillModel();
        $ruleModel   = new ChequeRuleModel();
        $chequeModel = new ChequeModel();
        $voucherGen  = new VoucherGeneratorService();
        $fundSplit   = new FundSplitModel();
        $payeeModel  = new PayeeModel();
        $voucherModel= new VoucherModel();

        // 1. Fetch bill
        $bill = $billModel->getBillById($billId);
        if (!$bill) {
            throw new RuntimeException('Bill not found');
        }
        
        $billDate = $bill['bill_date'] ?? date('Y-m-d');

        // 2. Remove old auto cheques
        $chequeModel->deleteAutoByBill($billId);

        // 3. Bill amounts
        $amountRows = $billModel->getBillAmounts($billId);
        if (!$amountRows) return;

        $amountMap = [];
        foreach ($amountRows as $row) {
            $amountMap[(int)$row['detail_id']] = (float)$row['amount'];
        }

        // 4. Rules
        $rules = $ruleModel->getByHead((int)$bill['head_id']);
        if (!$rules) return;

        // 5. Resolve system defaults
        $bankModel   = new BankModel();
        $bookModel   = new ChequeBookModel();
        $fundModel   = new FundModel();

        $bank = $bankModel->getDefault();
        if (!$bank) throw new RuntimeException('Default Bank not set.');

        $chequeBook = $bookModel->getActiveByBank((int)$bank['bank_id']);
        if (!$chequeBook) throw new RuntimeException('No active Chequebook found.');

        // --- CPF MANUAL MAPPING LOGIC ---
        $headDetailModel = new HeadDetailModel(Database::getConnection());
        $headDetails = $headDetailModel->getDetailsByHead((int)$bill['head_id']);
        $empToGovtMap = [];
        
        foreach ($headDetails as $d) {
            if (!empty($d['calculation_rule'])) {
                $ruleJson = json_decode($d['calculation_rule'], true);
                if (($ruleJson['type'] ?? '') === 'CPF_GOVT' && !empty($ruleJson['source_detail_id'])) {
                    $empToGovtMap[(int)$ruleJson['source_detail_id']] = (int)$d['detail_id'];
                }
            }
        }

        // DYNAMIC FUND MAPPING
        $allFunds = $fundModel->getAll();
        $fundMap  = [];
        foreach($allFunds as $f) {
            $fundMap[strtoupper($f['fund_name'])] = (int)$f['fund_id'];
        }

        $govtFundId  = $fundMap['સરકાર'] ?? 0;
        $corpFundId  = $fundMap['કોર્પોરેશન'] ?? 0;
        $otherFundId = $fundMap['અન્ય'] ?? 0; // નવું 'અન્ય' ફંડ

        // 6. Group aggregation
        $groups = [];
        $currentVoucherNo = $voucherModel->getNextNumber((int)$bill['financial_year_id']);
        
        // --- TAG REPLACEMENT LOGIC ---
        $gujMonths = [
            1 => 'જાન્યુઆરી', 2 => 'ફેબ્રુઆરી', 3 => 'માર્ચ', 4 => 'એપ્રિલ', 
            5 => 'મે', 6 => 'જૂન', 7 => 'જુલાઈ', 8 => 'ઓગસ્ટ', 
            9 => 'સપ્ટેમ્બર', 10 => 'ઓક્ટોબર', 11 => 'નવેમ્બર', 12 => 'ડિસેમ્બર'
        ];
        $currentMonthNum = (int)date('n', strtotime($billDate));
        $prevMonthNum = $currentMonthNum === 1 ? 12 : $currentMonthNum - 1;
        
        $currentMonthGuj = $gujMonths[$currentMonthNum];
        $prevMonthGuj = $gujMonths[$prevMonthNum];
        $currentYear = date('Y', strtotime($billDate));
        $currentMonthEng = strtoupper(date('M', strtotime($billDate)));
        $billNo = $bill['bill_number'] ?? $bill['bill_id'];

        $replaceTags = function($text) use ($currentMonthGuj, $prevMonthGuj, $currentYear, $currentMonthEng, $billNo) {
            if (empty($text)) return '';
            $text = str_replace('{PREV_MONTH_GUJ}', $prevMonthGuj, $text);
            $text = str_replace('{MONTH_GUJ}', $currentMonthGuj, $text);
            $text = str_replace('{MONTH}', $currentMonthEng, $text);
            $text = str_replace('{YEAR}', $currentYear, $text);
            $text = str_replace('{BILL_NO}', (string)$billNo, $text);
            return $text;
        };

        foreach ($rules as $r) {
            if ((int)$r['generate_cheque'] !== 1) continue;

            $srcAmt = $amountMap[(int)$r['detail_id']] ?? 0;
            if ($srcAmt <= 0) continue;

            // Amount logic
            if ($r['calculation_type'] === 'FORMULA' && $r['amount_formula'] === 'CPF_OPTION_2') {
                $govtAmt = 0.0;

                // A) Check for the manual Government Share saved in the bill
                if (isset($empToGovtMap[(int)$r['detail_id']])) {
                    $govtDetailId = $empToGovtMap[(int)$r['detail_id']];
                    if (isset($amountMap[$govtDetailId])) {
                        $govtAmt = (float)$amountMap[$govtDetailId];
                    }
                }

                // B) Fallback to calculation if not found
                if ($govtAmt <= 0) {
                    static $cpfCalc = null;
                    if ($cpfCalc === null) {
                        require_once __DIR__ . '/CpfCalculator.php';
                        $cpfCalc = new CpfCalculator();
                    }
                    $result = $cpfCalc->calculateGovtShare((float)$srcAmt, $billDate);
                    $govtAmt = $result['govt_amount'];
                }

                $amt = $srcAmt + $govtAmt;
            } else {
                $amt = $srcAmt;
            }

            $group = $r['cheque_group'];
            $payeeIds = $r['payee_id'] ?? '';
            $payeeNamesArr = $payeeModel->getNamesByIds($payeeIds);
            $payeeNameStr = !empty($payeeNamesArr) ? implode(' & ', $payeeNamesArr) : 'Unknown Payee';

            if (!isset($groups[$group])) {
                $groups[$group] = [
                    'amount'    => 0,
                    'payee'     => $payeeNameStr,
                    'fund_rule' => $r['fund_rule'],
                    'narration' => $replaceTags($r['narration_template'] ?? ''),
                    'voucher_details' => $replaceTags($r['voucher_details'] ?? '')
                ];
            }
            $groups[$group]['amount'] += $amt;
        }

        // 7. Create cheques + fund split + voucher
        foreach ($groups as $group => $data) {
            if ($data['amount'] <= 0) continue;

            $chequeModel->create([
                'bill_id'           => $billId,
                'head_id'           => $bill['head_id'],
                'financial_year_id' => $bill['financial_year_id'],
                'cheque_group'      => $group,
                'bank_id'           => $bank['bank_id'],
                'cheque_book_id'    => $chequeBook['cheque_book_id'],
                'cheque_number'     => '',
                'cheque_date'       => $billDate,
                'payee_name'        => $data['payee'],
                'cheque_description'=> $data['narration'] ?? '', 
                'amount'            => round($data['amount'], 2),
                'status'            => 'PENDING',
                'is_auto'           => 1
            ]);

            $cheque = $chequeModel->getLastInserted();
            $fundSplit->deleteByCheque((int)$cheque['cheque_id']);
            $ruleKey = strtoupper($data['fund_rule'] ?? '');

            if (isset($fundMap[$ruleKey])) {
                $fundSplit->create($cheque['cheque_id'], $fundMap[$ruleKey], 100, $data['amount']);
            } elseif ($ruleKey === 'GOVT') {
                $fundSplit->create($cheque['cheque_id'], $govtFundId, 100, $data['amount']);
            } elseif ($ruleKey === 'CORP') {
                $fundSplit->create($cheque['cheque_id'], $corpFundId, 100, $data['amount']);
            } elseif ($ruleKey === 'OTHER' || $ruleKey === 'અન્ય') {
                // 'અન્ય' અથવા 'OTHER' માટે નવું ફંડ વાપરો
                $fundSplit->create($cheque['cheque_id'], $otherFundId, 100, $data['amount']);
            } else {
                // જો કશું જ સેટ ના હોય તો ડિફોલ્ટ 80-20 સ્પ્લિટ 
                $fundSplit->create($cheque['cheque_id'], $govtFundId, 80, ($data['amount'] * 0.8));
                $fundSplit->create($cheque['cheque_id'], $corpFundId, 20, ($data['amount'] * 0.2));
            }

           // Pass the voucher details template to the Voucher Generator
            $cheque['voucher_details_template'] = $data['voucher_details'] ?? '';
            $voucherGen->generateForCheque($cheque, $currentVoucherNo);
            $currentVoucherNo++;
        }
    }
}