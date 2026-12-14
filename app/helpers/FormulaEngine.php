<?php
/**
 * Developer Note
 * Page Name: FormulaEngine.php
 * Folder: acc/app/helpers/
 */

class FormulaEngine {
    /**
     * Safely evaluates a dynamic formula.
     * Supports token format: "{detail_id}" e.g., "{5} + {10}"
     */
    public static function evaluate($expression, $variables) {
        if (empty($expression)) {
            return 0.00;
        }

        // 1. Substitute {ID} tokens with values from variables array
        // Pattern matches {digits}
        $expression = preg_replace_callback('/\{(\d+)\}/', function($matches) use ($variables) {
            $id = $matches[1];
            return isset($variables[$id]) ? (float)$variables[$id] : 0;
        }, $expression);

        // 2. Strip anything that is NOT a number or math operator
        $safeExpression = preg_replace('/[^0-9\+\-\*\/\.\s\(\)]/', '', $expression);

        if (empty(trim($safeExpression))) {
            return 0.00;
        }

        try {
            $result = eval('return ' . $safeExpression . ';');
            return round((float) $result, 2);
        } catch (Throwable $e) {
            return 0.00;
        }
    }
}