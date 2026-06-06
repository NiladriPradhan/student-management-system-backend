<?php

class ValidationHelper
{
    /**
     * Read JSON request body
     *
     * @return array<string, mixed>
     */
    public static function getJsonBody(): array
    {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid JSON format'
            ]);
            exit;
        }

        return $data;
    }

    /**
     * Validate required fields
     * 
     * @param array<string, mixed> $data
     * @param array<int, string> $required
     * @return bool
     */
    public static function validateRequired(array $data, array $required): bool
    {
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                return false;
            }
        }
        return true;
    }

    /**
     * Validate date format (YYYY-MM-DD)
     * 
     * @param string $date
     * @return bool
     */
    public static function validateDate(string $date): bool
    {
        if (empty($date)) {
            return false;
        }

        // Check format YYYY-MM-DD
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        // Check if it's a valid date
        $dateTime = DateTime::createFromFormat('Y-m-d', $date);
        return $dateTime && $dateTime->format('Y-m-d') === $date;
    }

    /**
     * Validate email format
     * 
     * @param string $email
     * @return bool
     */
    public static function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate status
     * 
     * @param string $status
     * @param array<int, string> $validStatuses
     * @return bool
     */
    public static function validateStatus(string $status, array $validStatuses): bool
    {
        return in_array($status, $validStatuses);
    }

    /**
     * Sanitize input string
     * 
     * @param string $input
     * @return string
     */
    public static function sanitize(string $input): string
    {
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Sanitize array of inputs
     * 
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function sanitizeArray(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = self::sanitize($value);
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }

    /**
     * Validate integer
     * 
     * @param mixed $value
     * @return bool
     */
    public static function validateInt($value): bool
    {
        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }

    /**
     * Validate phone number
     * 
     * @param string $phone
     * @return bool
     */
    public static function validatePhone(string $phone): bool
    {
        // Basic phone validation (adjust regex as needed)
        return preg_match('/^[0-9+\-\s()]{10,20}$/', $phone);
    }

    /**
     * Validate password strength
     * 
     * @param string $password
     * @param int $minLength
     * @return bool
     */
    public static function validatePassword(string $password, int $minLength = 6): bool
    {
        if (strlen($password) < $minLength) {
            return false;
        }

        // Optional: Add more password strength checks
        // At least one uppercase, one lowercase, one number
        // if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
        //     return false;
        // }

        return true;
    }

    /**
     * Validate month format (YYYY-MM)
     * 
     * @param string $month
     * @return bool
     */
    public static function validateMonth(string $month): bool
    {
        if (empty($month)) {
            return false;
        }

        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            return false;
        }

        $year = (int)substr($month, 0, 4);
        $monthNum = (int)substr($month, 5, 2);

        return $year >= 2000 && $year <= 2100 && $monthNum >= 1 && $monthNum <= 12;
    }

    /**
     * Validate time format (HH:MM:SS)
     * 
     * @param string $time
     * @return bool
     */
    public static function validateTime(string $time): bool
    {
        return preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$/', $time);
    }

    /**
     * XSS Prevention - Escape output
     * 
     * @param string $output
     * @return string
     */
    public static function escapeOutput(string $output): string
    {
        return htmlspecialchars($output, ENT_QUOTES, 'UTF-8');
    }
}
