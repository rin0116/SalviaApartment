<?php

final class UploadService
{
    private $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function uploadImage(array $file, $directory = 'uploads/maintenance', $maxBytes = 2097152)
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new InvalidArgumentException('Invalid upload data.');
        }

        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The file could not be uploaded.');
        }

        if (($file['size'] ?? 0) > $maxBytes) {
            throw new InvalidArgumentException('Image must be 2 MB or smaller.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!isset($this->allowed[$mime])) {
            throw new InvalidArgumentException('Only JPG and PNG images are allowed.');
        }

        if (!@getimagesize($file['tmp_name'])) {
            throw new InvalidArgumentException('Uploaded file is not a valid image.');
        }

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Upload directory is unavailable.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $this->allowed[$mime];
        $target = rtrim($directory, '/') . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new RuntimeException('The file could not be saved.');
        }

        return $target;
    }
}
