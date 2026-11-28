
<?php

// Convert bytes into a readable file size
function formatBytes(float $bytes): string
{
    $units = ["B", "KB", "MB", "GB", "TB"];
    $index = 0;

    while ($bytes >= 1000 && $index < count($units) - 1) {
        $bytes /= 1000;
        $index++;
    }

    return number_format($bytes, 2) . " " . $units[$index];
}

echo "Welcome to phpget!\n\n";

// Receive the URL from the user
$input = readline("Enter URL: ");

if ($input === false) {
    echo "Error: Unable to read input.\n";
    exit(1);
}

$url = trim($input);

// Validate the URL
if (!filter_var($url, FILTER_VALIDATE_URL)) {
    echo "Error: Invalid URL.\n";
    exit(1);
}

// Extract the URL protocol
$scheme = parse_url($url, PHP_URL_SCHEME);

if (!is_string($scheme)) {
    echo "Error: Invalid URL protocol.\n";
    exit(1);
}

$scheme = strtolower($scheme);

// Check the URL protocol
if ($scheme !== "http" && $scheme !== "https") {
    echo "Error: Only HTTP and HTTPS are supported.\n";
    exit(1);
}

// Extract the URL path
$path = parse_url($url, PHP_URL_PATH);

if (!is_string($path)) {
    echo "Error: Invalid URL path.\n";
    exit(1);
}

// Extract the filename
$filename = basename($path);

// Validate the filename
if (
    $filename === "" ||
    $filename === "." ||
    $filename === ".." ||
    str_ends_with($path, "/")
) {
    echo "Error: Invalid filename.\n";
    exit(1);
}

// Set the download directory
$directory = __DIR__ . "/../downloads";

// Create the directory if it does not exist
if (!is_dir($directory)) {
    if (!@mkdir($directory)) {
        echo "Error: Unable to create downloads folder.\n";
        exit(1);
    }
}

// Set the download destination
$destination = $directory . "/" . $filename;

// Prevent overwriting existing files
if (file_exists($destination) || is_link($destination)) {
    echo "Error: File already exists.\n";
    exit(1);
}

echo "Downloading " . $filename . "...\n";

// Record the download start time
$startTime = microtime(true);

// Retrieve the file
$content = @file_get_contents($url);

// Record the download end time
$endTime = microtime(true);

if ($content === false) {
    echo "Error: Download failed.\n";
    exit(1);
}

// Save the file locally
$written = @file_put_contents($destination, $content);

if ($written === false || $written !== strlen($content)) {
    echo "Error: Unable to save the complete file.\n";
    exit(1);
}

// Calculate download statistics
$fileSize = $written;
$duration = $endTime - $startTime;
$speed = $duration > 0 ? $fileSize / $duration : 0;

// Display success message
echo "\nDownload completed successfully!\n\n";

// Display download statistics
echo "Filename: " . $filename . "\n";
echo "File size: " . formatBytes($fileSize) . "\n";
echo "Duration: " . number_format($duration, 2) . " seconds\n";
echo "Average speed: " . formatBytes($speed) . "/s\n";
echo "Saved to: downloads/" . $filename . "\n";
