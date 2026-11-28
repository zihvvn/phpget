
<?php

// Terminal colors
const GREEN = "\033[32m";
const RED = "\033[31m";
const YELLOW = "\033[33m";
const CYAN = "\033[36m";
const RESET = "\033[0m";

// Download settings
const MAX_ATTEMPTS = 3;
const DOWNLOAD_TIMEOUT = 300;
const CONNECTION_TIMEOUT = 15;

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

// Display download progress
function showProgress(int $total, int $downloaded): void
{
    if (!stream_isatty(STDOUT)) {
        return;
    }

    if ($total <= 0) {
        echo "\rDownloading: " . formatBytes($downloaded) . "        ";
        return;
    }

    $percentage = min(100, ($downloaded / $total) * 100);
    $barWidth = 30;

    $filled = (int) floor($percentage / 100 * $barWidth);
    $empty = $barWidth - $filled;

    $bar = str_repeat("=", $filled);
    $bar .= str_repeat("-", $empty);

    echo "\r[" . $bar . "] ";
    echo number_format($percentage, 1) . "% ";
    echo formatBytes($downloaded) . " / ";
    echo formatBytes($total) . "        ";
}

// Stream a file directly to disk
function streamDownload(string $url, string $destination): bool
{
    // Create the file without overwriting existing files
    $file = @fopen($destination, "xb");

    if ($file === false) {
        message("Error: Unable to create output file.", RED);
        return false;
    }

    // Initialize cURL
    $curl = curl_init($url);

    if ($curl === false) {
        fclose($file);
        @unlink($destination);

        message("Error: Unable to initialize cURL.", RED);
        return false;
    }

    // Configure the download
    $configured = curl_setopt_array($curl, [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_PROTOCOLS_STR => "HTTP,HTTPS",
        CURLOPT_REDIR_PROTOCOLS_STR => "HTTP,HTTPS",

        CURLOPT_FAILONERROR => true,
        CURLOPT_TIMEOUT => DOWNLOAD_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => CONNECTION_TIMEOUT,

        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,

        CURLOPT_NOPROGRESS => false,
        CURLOPT_USERAGENT => "phpget/1.0",

        // Write received chunks directly to disk
        CURLOPT_WRITEFUNCTION => function (
            CurlHandle $handle,
            string $data
        ) use ($file): int {
            $written = fwrite($file, $data);

            return $written === false ? 0 : $written;
        },

        // Update the progress bar
        CURLOPT_XFERINFOFUNCTION => function (
            CurlHandle $handle,
            int $total,
            int $downloaded,
            int $uploadTotal,
            int $uploaded
        ): int {
            showProgress($total, $downloaded);

            return 0;
        }
    ]);

    // Execute the download
    $success = $configured && curl_exec($curl) === true;

    // Retrieve response information
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);

    // Release cURL resources
    unset($curl);

    // Flush and close the output file
    $flushed = fflush($file);
    $closed = fclose($file);

    echo "\n";

    // Check whether the download succeeded
    if (
        !$success ||
        !$flushed ||
        !$closed ||
        $httpCode < 200 ||
        $httpCode >= 300
    ) {
        // Remove the incomplete file
        if (!@unlink($destination)) {
            message("Warning: Unable to remove incomplete file.", YELLOW);
        }

        if ($error !== "") {
            message("Error: " . $error, RED);
        } else {
            message("Error: Download failed.", RED);
        }

        return false;
    }

    return true;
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

    if (
        $confirmation === false ||
        strtolower(trim($confirmation)) !== "y"
    ) {
        message("Download cancelled.", YELLOW);
        return;
    }

    message("\nDownloading " . $filename . "...", CYAN);

    $success = false;
    $duration = 0;

    // Retry failed downloads
    for ($attempt = 1; $attempt <= MAX_ATTEMPTS; $attempt++) {
        message(
            "Attempt $attempt of " . MAX_ATTEMPTS,
            CYAN
        );

        // Measure the current attempt
        $startTime = microtime(true);

        $success = streamDownload($url, $destination);

        $duration = microtime(true) - $startTime;

        if ($success) {
            break;
        }

        // Stop if an incomplete or existing file remains
        if (file_exists($destination) || is_link($destination)) {
            break;
        }

        // Wait before retrying
        if ($attempt < MAX_ATTEMPTS) {
            message("Retrying in 2 seconds...", YELLOW);
            sleep(2);
        }
    }

    // Check the final result
    if (!$success) {
        message("Error: Download unsuccessful.", RED);
        return;
    }

    // Get the downloaded file size
    clearstatcache(true, $destination);

    $fileSize = filesize($destination);

    if ($fileSize === false) {
        message("Download saved, but file size is unavailable.", YELLOW);
        return;
    }

    // Calculate average download speed
    $speed = $duration > 0 ? $fileSize / $duration : 0;

    // Display download statistics
    message("\nDownload completed successfully!\n", GREEN);

    echo "Filename: " . $filename . "\n";
    echo "File size: " . formatBytes($fileSize) . "\n";
    echo "Duration: " . number_format($duration, 2) . " seconds\n";
    echo "Average speed: " . formatBytes($speed) . "/s\n";
    echo "Saved to: downloads/" . $filename . "\n";
}

// Check required cURL features
if (
    !extension_loaded("curl") ||
    !defined("CURLOPT_PROTOCOLS_STR") ||
    !defined("CURLOPT_REDIR_PROTOCOLS_STR") ||
    !defined("CURLOPT_XFERINFOFUNCTION")
) {
    message("Error: A recent PHP cURL extension is required.", RED);
    exit(1);
}

// Display welcome message
message("Welcome to phpget!\n", CYAN);

// Main program loop
do {
    downloadFile();

    $again = readline("\nDownload another file? (y/n): ");

    echo "\n";

} while ($again !== false && strtolower(trim($again)) === "y");

// Exit message
message("Thanks for using phpget!", CYAN);
