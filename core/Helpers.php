<?php

namespace Core;

class Helpers {
    /**
     * Sanitize output
     */
    public static function e($string) {
        return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Redirect to a URL
     */
    public static function redirect($path) {
        header('Location: ' . SITE_URL . $path);
        exit;
    }

    /**
     * Format currency
     */
    public static function formatCurrency($amount, $currency = 'CDF') {
        if ($currency === 'USD') {
            return '$' . number_format($amount, 2);
        }
        return number_format($amount, 0, '.', ' ') . ' FC';
    }

    /**
     * Generate QR code URL (using a public API for now, e.g., QRServer)
     */
    public static function qrCode($data, $size = '150x150') {
        return "https://api.qrserver.com/v1/create-qr-code/?size={$size}&data=" . urlencode($data);
    }

    /**
     * Generate a URL-friendly slug
     */
    public static function slugify($text) {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        $text = strtolower($text);
        if (empty($text)) return 'n-a';
        return $text;
    }
}
