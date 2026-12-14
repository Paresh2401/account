<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/VoucherModel.php';
require_once __DIR__ . '/../models/ChequeModel.php';

class VoucherController
{
    /**
     * View & Edit voucher by cheque
     * URL: /vouchers/edit?cheque_id=ID
     */
    public function edit(): void
    {
        Auth::check();

        if (empty($_GET['cheque_id'])) {
            $_SESSION['error'] = 'Invalid voucher reference';
            header('Location: ' . BASE_URL . '/cheques/pending');
            exit;
        }

        $chequeId = (int)$_GET['cheque_id'];

        $voucherModel = new VoucherModel();
        $chequeModel  = new ChequeModel();

        $voucher = $voucherModel->getByCheque($chequeId);
        if (!$voucher) {
            $_SESSION['error'] = 'Voucher not found';
            header('Location: ' . BASE_URL . '/cheques/pending');
            exit;
        }

        $cheque = $chequeModel->getById($chequeId);

        require __DIR__ . '/../views/vouchers/edit.php';
    }

    /**
     * Update voucher manually
     * POST: voucher_number, voucher_date, voucher_details
     */
    public function update(): void
    {
        Auth::check();

        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            $_SESSION['error'] = 'Invalid security token';
            header('Location: ' . BASE_URL . '/cheques/pending');
            exit;
        }

        if (empty($_POST['voucher_id'])) {
            $_SESSION['error'] = 'Invalid voucher update request';
            header('Location: ' . BASE_URL . '/cheques/pending');
            exit;
        }

        $data = [
            'voucher_id'      => (int)$_POST['voucher_id'],
            'voucher_number'  => trim($_POST['voucher_number']),
            'voucher_date'    => $_POST['voucher_date'],
            'voucher_details' => trim($_POST['voucher_details'])
        ];

        if ($data['voucher_number'] === '') {
            $_SESSION['error'] = 'Voucher number is required';
            header('Location: ' . $_SERVER['HTTP_REFERER']);
            exit;
        }

        $voucherModel = new VoucherModel();
        $voucherModel->updateManual($data);

        $_SESSION['success'] = 'Voucher updated successfully';
        header('Location: ' . BASE_URL . '/cheques/pending');
        exit;
    }
}
