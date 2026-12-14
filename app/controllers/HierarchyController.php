<?php
/**
 * Developer Note
 * Page Name: HierarchyController.php
 * Folder: acc/app/controllers/
 */

class HierarchyController {
    
    private $db;

    public function __construct() {
        global $db;
        $this->db = $db;
    }

    /**
     * Requirement 4: Accountant Support Page
     * Displays the complete hierarchical view of Heads and their Details.
     */
    public function index() {
        require_once __DIR__ . '/../models/HeadDetailModel.php';
        $model = new HeadDetailModel($this->db);
        
        // Fetch optimized hierarchical tree
        $hierarchy = $model->getAllHeadsWithDetailsHierarchical();
        
        require_once __DIR__ . '/../views/hierarchy/index.php';
    }
}