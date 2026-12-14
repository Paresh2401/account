<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/MasterChequeGroupModel.php';
require_once __DIR__ . '/../helpers/Auth.php';

class MasterChequeGroupController {
    
    public function index(): void {
        Auth::check();
        $model = new MasterChequeGroupModel();
        $groups = $model->getAll();
        require __DIR__ . '/../views/master_cheque_groups/index.php';
    }

    public function store(): void {
        Auth::check();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = $_POST['group_name'] ?? '';
            if (!empty($name)) {
                (new MasterChequeGroupModel())->create($name);
                $_SESSION['success'] = "Group added successfully.";
            }
        }
        header('Location: ' . BASE_URL . '/master-cheque-groups');
    }

    public function edit(int $id): void {
        Auth::check();
        $group = (new MasterChequeGroupModel())->getById($id);
        if (!$group) {
            die("Group not found");
        }
        require __DIR__ . '/../views/master_cheque_groups/edit.php';
    }

    public function update(int $id): void {
        Auth::check();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = $_POST['group_name'] ?? '';
            if (!empty($name)) {
                (new MasterChequeGroupModel())->update($id, $name);
                $_SESSION['success'] = "Group updated successfully.";
            }
        }
        header('Location: ' . BASE_URL . '/master-cheque-groups');
    }

    public function delete(int $id): void {
        Auth::check();
        (new MasterChequeGroupModel())->delete($id);
        $_SESSION['success'] = "Group deleted successfully.";
        header('Location: ' . BASE_URL . '/master-cheque-groups');
    }
}