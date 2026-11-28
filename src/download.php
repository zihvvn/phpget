
<?php

// Terminal colors
const GREEN = "\033[32m";
const RED = "\033[31m";
const YELLOW = "\033[33m";
const CYAN = "\033[36m";
const RESET = "\033[0m";

// Display colored messages
function message(string $text, string $color): void
{
    if (stream_isatty(STDOUT)) {
        echo $color . $text . RESET . "\n";
    } else {
        echo $text . "\n";
    }
}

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

// Validate a filename
function isValidFilename(string $filename): bool
{
    return $filename !== "" &&
        $filename !== "." &&
        $filename !== ".." &&
        !str_contains($filename, "/") &&
        !str_contains($filename, "\\") &&
        !preg_match('/[\x00-\x1F\x7F]/', $filename);
}

// Handle a single download
function downloadFile(): void
{
    // Receive the URL
    $input = readline("Enter URL: ");

    if ($input === false) {
        exit(0);
    }

    $url = trim($input);

    // Validate the URL
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        message("Error: Invalid URL.", RED);
        return;
    }

    // Extract the URL protocol
    $scheme = parse_url($url, PHP_URL_SCHEME);

    if (!is_string($scheme)) {
        message("Error: Invalid URL protocol.", RED);
        return;
    }

    $scheme = strtolower($scheme);

    if ($scheme !== "http" && $scheme !== "https") {
        message("Error: Only HTTP and HTTPS are supported.", RED);
        return;
    }

    // Extract the URL path
    $path = parse_url($url, PHP_URL_PATH);

    if (!is_string($path)) {
        message("Error: Invalid URL path.", RED);
        return;
    }

    // Extract the filename
    $filename = basename($path);

    if (!isValidFilename($filename) || str_ends_with($path, "/")) {
        message("Error: Invalid filename.", RED);
        return;
    }

    // Allow a custom filename
    $customName = readline("Save as [$filename]: ");

    if ($customName === false) {
        return;
    }

    $customName = trim($customName);

    if ($customName !== "") {
        $filename = $customName;
    }

    // Validate the selected filename
    if (!isValidFilename($filename)) {
        message("Error: Invalid output filename.", RED);
        return;
    }

    // Set the download directory
    $directory = __DIR__ . "/../downloads";

    if (!is_dir($directory)) {
        if (!@mkdir($directory)) {
            message("Error: Unable to create downloads folder.", RED);
            return;
        }
    }

    // Set the download destination
    $destination = $directory . "/" . $filename;

    // Prevent overwriting existing files
    if (file_exists($destination) || is_link($destination)) {
        message("Error: File already exists.", RED);
        return;
    }

    // Ask for download confirmation
    $confirmation = readline("Proceed with download? (y/n): ");

    if ($confirmation === false ||
        strtolower(trim($confirmation)) !== "y") {
        message("Download cancelled.", YELLOW);
        return;
    }

    message("\nDownloading " . $filename . "...", CYAN);

    // Record the start time
    $startTime = microtime(true);

    // Retrieve the file
    $content = @file_get_contents($url);

    // Record the end time
    $endTime = microtime(true);

    if ($content === false) {
        message("Error: Download failed.", RED);
        return;
    }

    // Save the file
    $written = @file_put_contents($destination, $content);

    if ($written === false || $written !== strlen($content)) {
        message("Error: Unable to save the complete file.", RED);
        return;
    }

    // Calculate download statistics
    $fileSize = $written;
    $duration = $endTime - $startTime;
    $speed = $duration > 0 ? $fileSize / $duration : 0;

    // Display download statistics
    message("\nDownload completed successfully!\n", GREEN);

    echo "Filename: " . $filename . "\n";
    echo "File size: " . formatBytes($fileSize) . "\n";
    echo "Duration: " . number_format($duration, 2) . " seconds\n";
    echo "Average speed: " . formatBytes($speed) . "/s\n";
    echo "Saved to: downloads/" . $filename . "\n";
}

// Display welcome message
message("Welcome to phpget!\n", CYAN);

// Main program loop
do {
    downloadFile();

    $again = readline("\nDownload another file? (y/n): ");

    echo "\n";

} while ($again !== false && strtolower(trim($again)) === "y");

message("Thanks for using phpget!", CYAN);
