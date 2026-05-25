<?php
/**
 * WhatsApp API Integration
 */

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/database.php';

class WhatsAppAPI {
    private $apiKey;
    private $apiUrl;
    private $db;
    
    public function __construct() {
        $this->apiKey = WB_API_KEY;
        $this->apiUrl = WB_API_URL;
        $this->db = Database::getInstance();
    }
    
    /**
     * Send WhatsApp Message
     */
    public function sendMessage($number, $message) {
        if (empty($this->apiKey) || $this->apiKey === 'your_api_key_here') {
            return [
                'status' => false,
                'error' => 'WhatsApp API key not configured'
            ];
        }
        
        try {
            // Build URL with query parameters (wbapi.in uses GET request)
            $queryParams = [
                'api_key' => $this->apiKey,
                'number' => $number,
                'msg' => $message
            ];
            
            $url = $this->apiUrl . '?' . http_build_query($queryParams);
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_error = curl_error($ch);
            curl_close($ch);
            
            // Parse JSON response
            $responseData = json_decode($response, true);
            
            // Check if API returned success
            if (isset($responseData['status']) && $responseData['status'] === true) {
                return [
                    'status' => true,
                    'response' => $responseData
                ];
            } else {
                return [
                    'status' => false,
                    'error' => $responseData['message'] ?? 'Unknown API error',
                    'response' => $responseData
                ];
            }
        } catch (Exception $e) {
            return [
                'status' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Send Vehicle Expiry Reminder
     */
    public function sendExpiryReminder($vehicleId) {
        require_once __DIR__ . '/validator.php';
        
        // Get vehicle details
        $stmt = $this->db->prepare("
            SELECT v.*, u.name, u.mobile 
            FROM vehicles v 
            JOIN users u ON v.user_id = u.id 
            WHERE v.id = ?
        ");
        $stmt->bind_param("i", $vehicleId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return [
                'status' => false,
                'error' => 'Vehicle not found'
            ];
        }
        
        $vehicle = $result->fetch_assoc();
        $message = $this->buildExpiryMessage($vehicle);
        
        // Format phone number - add +91 prefix if not present
        $phone = $this->formatPhoneNumber($vehicle['mobile']);
        
        return $this->sendMessage($phone, $message);
    }
    
    /**
     * Format phone number for WhatsApp API (India: 91XXXXXXXXXX)
     * Format: Country Code (91) + 10 digit mobile number
     */
    private function formatPhoneNumber($phone) {
        // Remove any non-digit characters and spaces
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Remove leading 0 if present (Indian format: 0XXXXXXXXXX)
        if (strlen($phone) === 11 && substr($phone, 0, 1) === '0') {
            $phone = substr($phone, 1);
        }
        
        // Now should be 10 digits
        if (strlen($phone) === 10) {
            return '91' . $phone;  // 91XXXXXXXXXX
        }
        
        // If already has 91 prefix (12 digits total)
        if (strlen($phone) === 12 && substr($phone, 0, 2) === '91') {
            return $phone;  // Already 91XXXXXXXXXX
        }
        
        // Fallback for 10 digits
        return '91' . substr($phone, -10);
    }
    
    /**
     * Build expiry reminder message with custom template
     */
    private function buildExpiryMessage($vehicle) {
        // Get message template from database
        $stmt = $this->db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'message_template'");
        $stmt->execute();
        $result = $stmt->get_result();
        $template = 'Hello {NAME},\n\nYour vehicle document is expiring soon.\n\nVehicle Number: {VEHICLE}\n\nExpiring Documents:\n{DOCUMENTS}\n\nPlease renew it as soon as possible.\n\nThank You.';
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $template = $row['setting_value'];
        }
        
        // Get expiring documents
        $expiringDocs = [];
        $docs = [
            'Insurance' => $vehicle['insurance_date'],
            'PUC' => $vehicle['puc_date'],
            'Tax' => $vehicle['tax_date'],
            'Permit' => $vehicle['permit_date'],
            'E-Tax' => $vehicle['etax_date'],
            'Passing' => $vehicle['passing_date']
        ];
        
        foreach ($docs as $docName => $docDate) {
            if (!empty($docDate) && $docDate !== '0000-00-00' && strtotime($docDate) <= strtotime('+30 days')) {
                $expiringDocs[] = "- $docName: " . date('d-M-Y', strtotime($docDate));
            }
        }
        
        $docsText = empty($expiringDocs) ? 'No documents expiring in next 30 days' : implode("\n", $expiringDocs);
        
        // Replace placeholders in template
        $message = str_replace('{NAME}', $vehicle['name'], $template);
        $message = str_replace('{VEHICLE}', $vehicle['vehicle_number'], $message);
        $message = str_replace('{DOCUMENTS}', $docsText, $message);
        
        return $message;
    }
}
