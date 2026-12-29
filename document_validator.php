<?php

const BYTES_PER_MEGABYTE = 1024 * 1024;
const MINIMUM_FILE_SIZE_BYTES = 5 * BYTES_PER_MEGABYTE;
const MAXIMUM_FILE_SIZE_BYTES = 10 * BYTES_PER_MEGABYTE;
const ALLOWED_FILE_TYPES = [
    'application/pdf' => 'PDF',
    'image/jpeg' => 'JPG',
    'image/png' => 'PNG',
    'image/gif' => 'GIF',
];

function detectFileType(string $filePath): string
{
    $fileInformation = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInformation->file($filePath);

    return ALLOWED_FILE_TYPES[$mimeType] ?? 'Not allowed';
}

function formatFileSize(int $fileSizeBytes): string
{
    return number_format($fileSizeBytes / BYTES_PER_MEGABYTE, 2) . ' MB';
}

function findFileErrors(string $fileType, int $fileSizeBytes): array
{
    $errorMessages = [];

    if (!in_array($fileType, ALLOWED_FILE_TYPES, true)) {
        $errorMessages[] = 'Only PDF, JPG, PNG and GIF files are allowed.';
    }
    if ($fileSizeBytes < MINIMUM_FILE_SIZE_BYTES) {
        $errorMessages[] = 'File size must be at least 5 MB.';
    }
    if ($fileSizeBytes > MAXIMUM_FILE_SIZE_BYTES) {
        $errorMessages[] = 'File size must not be more than 10 MB.';
    }

    return $errorMessages;
}

function findUploadError(int $uploadErrorCode): string
{
    return match ($uploadErrorCode) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File is too large for the server. Maximum allowed size is 10 MB.',
        UPLOAD_ERR_NO_FILE => 'Please select a file.',
        default => 'The file could not be uploaded. Please try again.',
    };
}

$fileName = '';
$fileType = '';
$fileSize = '';
$errorMessages = [];
$isFileSubmitted = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($isFileSubmitted) {
    $uploadedFile = $_FILES['uploadedFile'] ?? null;

    if ($uploadedFile === null) {
        $errorMessages[] = findUploadError(UPLOAD_ERR_INI_SIZE);
    } elseif ($uploadedFile['error'] !== UPLOAD_ERR_OK) {
        $errorMessages[] = findUploadError($uploadedFile['error']);
    } else {
        $fileName = $uploadedFile['name'];
        $fileType = detectFileType($uploadedFile['tmp_name']);
        $fileSizeBytes = $uploadedFile['size'];
        $fileSize = formatFileSize($fileSizeBytes);
        $errorMessages = findFileErrors($fileType, $fileSizeBytes);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Valid Document Checker</title>
</head>
<body>
    <h2>Valid Document Checker</h2>

    <form method="post" enctype="multipart/form-data">
        <input type="file" name="uploadedFile" required>
        <button type="submit">Check File</button>
    </form>

    <?php if ($isFileSubmitted): ?>
        <?php if ($fileName !== ''): ?>
            <p>File name: <?= htmlspecialchars($fileName) ?></p>
            <p>File type: <?= htmlspecialchars($fileType) ?></p>
            <p>File size: <?= $fileSize ?></p>
        <?php endif; ?>

        <?php if (empty($errorMessages)): ?>
            <p style="color: green;"><strong>Result: Valid Document</strong></p>
        <?php else: ?>
            <p style="color: red;"><strong>Result: Invalid Document</strong></p>
            <?php foreach ($errorMessages as $errorMessage): ?>
                <p style="color: red;">Error: <?= $errorMessage ?></p>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>
