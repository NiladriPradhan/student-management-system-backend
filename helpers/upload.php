<?php
declare(strict_types=1);

/**
 * Upload Helper
 * Handles file uploads with validation and security checks
 */
class UploadHelper
{
    private const UPLOAD_DIR = __DIR__ . '/../uploads/';
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png'];
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png'];
    private const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB
    
    /**
     * Validate and upload student profile image
     * 
     * @param array $file $_FILES['profile_image']
     * @param string $studentId Student ID for filename uniqueness
     * @param string|null $oldImagePath Previous image path to delete
     * @return array ['success' => bool, 'path' => string, 'error' => string]
     */
    public static function uploadStudentImage(
        array $file,
        string $studentId,
        ?string $oldImagePath = null
    ): array
    {
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
            return [
                'success' => false,
                'error' => 'No file uploaded'
            ];
        }

        // Validate file size
        if ($file['size'] > self::MAX_FILE_SIZE) {
            return [
                'success' => false,
                'error' => 'File size exceeds 5MB limit'
            ];
        }

        // Validate file extension
        $originalName = basename($file['name']);
        $fileExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        
        if (!in_array($fileExtension, self::ALLOWED_EXTENSIONS, true)) {
            return [
                'success' => false,
                'error' => 'Only JPG, JPEG, and PNG files are allowed'
            ];
        }

        // Validate MIME type (finfo_file for security)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, self::ALLOWED_MIMES, true)) {
            return [
                'success' => false,
                'error' => 'Invalid file type. Only image/jpeg and image/png allowed'
            ];
        }

        // Generate unique filename
        $filename = self::generateUniqueFilename($studentId, $fileExtension);
        $uploadPath = self::UPLOAD_DIR . 'students/';
        
        // Create directory if it doesn't exist
        if (!is_dir($uploadPath)) {
            if (!mkdir($uploadPath, 0755, true)) {
                return [
                    'success' => false,
                    'error' => 'Failed to create upload directory'
                ];
            }
        }

        $fullPath = $uploadPath . $filename;

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            return [
                'success' => false,
                'error' => 'Failed to move uploaded file'
            ];
        }

        // Set appropriate permissions (readable by web server)
        chmod($fullPath, 0644);

        // Delete old image if exists and new upload successful
        if ($oldImagePath && $oldImagePath !== '') {
            self::deleteImage($oldImagePath);
        }

        // Return relative path for database storage
        $relativePath = 'uploads/students/' . $filename;

        return [
            'success' => true,
            'path' => $relativePath
        ];
    }

    /**
     * Generate unique filename with timestamp and random string
     * 
     * @param string $studentId Student ID
     * @param string $extension File extension
     * @return string Unique filename
     */
    private static function generateUniqueFilename(string $studentId, string $extension): string
    {
        $timestamp = time();
        $random = bin2hex(random_bytes(8));
        $filename = "student_{$studentId}_{$timestamp}_{$random}.{$extension}";
        
        return $filename;
    }

    /**
     * Delete image file from server
     * 
     * @param string $imagePath Relative path to image
     * @return bool True if deleted, false if not found or error
     */
    public static function deleteImage(string $imagePath): bool
    {
        if (empty($imagePath)) {
            return false;
        }

        $fullPath = __DIR__ . '/../' . $imagePath;

        // Security: Prevent directory traversal attacks
        $realPath = realpath($fullPath);
        if ($realPath === false || strpos($realPath, realpath(self::UPLOAD_DIR)) !== 0) {
            return false;
        }

        if (file_exists($realPath)) {
            return unlink($realPath);
        }

        return false;
    }

    /**
     * Get file URL for frontend access
     * 
     * @param string $imagePath Relative path from database
     * @return string Full URL or empty string
     */
    public static function getImageUrl(string $imagePath): string
    {
        if (empty($imagePath)) {
            return '';
        }

        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
        
        return "{$protocol}://{$host}/{$imagePath}";
    }

    /**
     * Validate multiple images
     * 
     * @param array $files Array of $_FILES entries
     * @return array Validation results
     */
    public static function validateImages(array $files): array
    {
        $errors = [];

        foreach ($files as $key => $file) {
            if (empty($file['tmp_name'])) {
                continue;
            }

            if ($file['size'] > self::MAX_FILE_SIZE) {
                $errors[$key] = "File size exceeds 5MB limit";
                continue;
            }

            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
                $errors[$key] = "Invalid file extension";
                continue;
            }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mimeType, self::ALLOWED_MIMES, true)) {
                $errors[$key] = "Invalid MIME type";
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
}
