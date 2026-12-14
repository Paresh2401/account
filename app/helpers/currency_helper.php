<?php
/**
 * Global Currency Helper
 * Formats numbers into the Indian Rupee system (e.g., 23,45,578.00)
 */

if (!function_exists('formatIndianAmount')) {
    function formatIndianAmount($amount) {
        // Handle null or non-numeric values gracefully
        if (!is_numeric($amount)) {
            return '0.00';
        }
        
        $amountParts = explode('.', sprintf('%0.2f', (float)$amount));
        $integerPart = $amountParts[0];
        $decimalPart = $amountParts[1];
        
        // Apply Indian comma formatting (Lakhs, Crores)
        $integerPart = preg_replace("/(\d+?)(?=(\d\d)+(\d)(?!\d))(\.\d+)?/i", "$1,", $integerPart);
        
        return $integerPart . '.' . $decimalPart;
    }
}