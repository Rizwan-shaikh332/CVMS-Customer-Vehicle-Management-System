<?php
/**
 * Validation Helper Functions
 */

class Validator {
    
    /**
     * Validate email format
     */
    public static function isValidEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Validate phone number (Indian format with country code)
     */
    public static function isValidPhone($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        return strlen($phone) >= 10 && strlen($phone) <= 13;
    }
    
    /**
     * Validate file upload
     */
    public static function isValidImageFile($file) {
        $allowed = ['image/jpeg', 'image/png', 'image/jpg'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        if (!isset($file['error']) || is_array($file['error'])) {
            return false;
        }
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        
        if ($file['size'] > $maxSize) {
            return false;
        }
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        return in_array($mimeType, $allowed);
    }
    
    /**
     * Validate vehicle number format (Indian format)
     */
    public static function isValidVehicleNumber($vehicleNumber) {
        $pattern = '/^[A-Z]{2}[\dA-Z]{1}[A-Z]{1}[\dA-Z]{4}[\dA-Z]{2}$/';
        return preg_match($pattern, strtoupper($vehicleNumber)) === 1;
    }
    
    /**
     * Sanitize string input (prevent XSS)
     */
    public static function sanitizeString($input) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Validate date format (YYYY-MM-DD)
     */
    public static function isValidDate($date) {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1;
    }
    
    /**
     * Check if date is expired
     */
    public static function isDateExpired($date) {
        return strtotime($date) < strtotime('today');
    }
    
    /**
     * Get days until expiry
     */
    public static function getDaysUntilExpiry($date) {
        $today = new DateTime('today');
        $expiry = new DateTime($date);
        $interval = $today->diff($expiry);
        
        if ($today > $expiry) {
            return -$interval->days;
        }
        return $interval->days;
    }
    
    /**
     * Get expiry status
     */
    public static function getExpiryStatus($date) {
        $days = self::getDaysUntilExpiry($date);
        
        if ($days < 0) {
            return 'Expired';
        } elseif ($days == 0) {
            return 'Expiring Today';
        } elseif ($days <= 1) {
            return 'Expiring Soon';
        } elseif ($days <= 7) {
            return 'Expiring in 7 Days';
        } elseif ($days <= 30) {
            return 'Expiring in 30 Days';
        } else {
            return 'Valid';
        }
    }
    
    /**
     * Get status badge color
     */
    public static function getStatusColor($date) {
        $days = self::getDaysUntilExpiry($date);
        
        if ($days < 0) {
            return '#dc3545'; // Red - Expired
        } elseif ($days <= 1) {
            return '#ff6b35'; // Orange-Red - Expiring Soon
        } elseif ($days <= 7) {
            return '#ffc107'; // Orange - Expiring Soon
        } elseif ($days <= 30) {
            return '#17a2b8'; // Blue - Coming Soon
        } else {
            return '#28a745'; // Green - Valid
        }
    }
}
