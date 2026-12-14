<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/CpfRuleModel.php';

class CpfCalculator
{
    private CpfRuleModel $ruleModel;

    public function __construct()
    {
        $this->ruleModel = new CpfRuleModel();
    }

    /**
     * Calculates Government Contribution based on Employee Contribution.
     * * Logic:
     * 1. Derive Salary = Employee Amount / (Emp% / 100)
     * 2. Govt Amount = Derived Salary * (Govt% / 100)
     */
    public function calculateGovtShare(float $employeeAmount, string $billDate): array
    {
        if ($employeeAmount <= 0) {
            return ['govt_amount' => 0.00, 'rule_used' => null];
        }

        $rule = $this->ruleModel->getActiveRule($billDate);

        if (!$rule) {
            // Fallback or Error: If no rule exists for this date, return 0 to prevent crash
            // Ideally, you should ensure a rule always exists (e.g., from 1900-01-01)
            return ['govt_amount' => 0.00, 'rule_used' => null];
        }

        $empPercent  = (float)$rule['employee_percent'];
        $govtPercent = (float)$rule['government_percent'];

        if ($empPercent <= 0) {
             return ['govt_amount' => 0.00, 'rule_used' => $rule];
        }

        // Step 1: Derive Salary
        // Example: 5000 / (10/100) = 50,000
        $derivedSalary = $employeeAmount / ($empPercent / 100);

        // Step 2: Calculate Govt Share
        // Example: 50,000 * (14/100) = 7,000
        $govtAmount = $derivedSalary * ($govtPercent / 100);

        return [
            'govt_amount' => round($govtAmount, 2),
            'rule_used'   => $rule
        ];
    }
}