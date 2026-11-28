
<?php

require_once __DIR__ . "/helpers.php";

// Stream a file directly to disk
function streamDownload(string $url, string $destination): bool
{
    $file = @fopen($destination, "xb");

    if ($file === false) {
        message("Error: Unable to create output file.", RED);
        return false;
    }

    $curl = curl_init($url);

    if ($curl === false) {
        fclose($file);
        @unlink($destination);

        message("Error: Unable to initialize cURL.", RED);
        return false;
    }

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
        CURLOPT_USERAGENT => "phpget/" . VERSION,

        // Write downloaded chunks to disk
        CURLOPT_WRITEFUNCTION => function (
            CurlHandle $handle,
            string $data
        ) use ($file): int {
            $written = @fwrite($file, $data);

            return $written === false ? 0 : $written;
        },

        // Display download progress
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

    $success = $configured && curl_exec($curl) === true;

    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);

    unset($curl);

    $flushed = fflush($file);
    $closed = fclose($file);

    echo "\n";

    // Handle unsuccessful downloads
    if (
        !$success ||
        !$flushed ||
        !$closed ||
        $httpCode < 200 ||
        $httpCode >= 300 ||
        $httpCode === 206
    ) {
        if (!@unlink($destination)) {
            message("Warning: Unable to remove incomplete file.", YELLOW);
        }

        message(
            $error !== "" ? "Error: " . $error : "Error: Download failed.",
            RED
        );

        return false;
    }

    return true;
}

// Download a single file
function downloadFile(
    string $url,
    string $directory = DEFAULT_DIRECTORY,
    ?string $customName = null
): bool {
    // Validate the URL
    if (!isValidUrl($url)) {
        message("Error: Invalid or unsupported URL.", RED);
        return false;
    }

    // Determine the filename
    $filename = $customName ?? extractFilename($url);

    if ($filename === null || !isValidFilename($filename)) {
        message("Error: Invalid filename.", RED);
        return false;
    }

    // Create the download directory if necessary
    if (!is_dir($directory)) {
        if (!@mkdir($directory, 0777, true)) {
            message("Error: Unable to create download directory.", RED);
            return false;
        }
    }

    $resolvedDirectory = realpath($directory);

    if ($resolvedDirectory === false) {
        message("Error: Invalid download directory.", RED);
        return false;
    }

    $destination = $resolvedDirectory . DIRECTORY_SEPARATOR . $filename;

    // Prevent overwriting existing files
    if (file_exists($destination) || is_link($destination)) {
        message("Error: File already exists.", RED);
        return false;
    }

    message("\nDownloading " . $filename . "...", CYAN);

    $success = false;
    $duration = 0;

    // Retry failed downloads
    for ($attempt = 1; $attempt <= MAX_ATTEMPTS; $attempt++) {
        message("Attempt $attempt of " . MAX_ATTEMPTS, CYAN);

        $startTime = microtime(true);

        $success = streamDownload($url, $destination);

        $duration = microtime(true) - $startTime;

        if ($success) {
            break;
        }

        if (file_exists($destination) || is_link($destination)) {
            break;
        }

        if ($attempt < MAX_ATTEMPTS) {
            message("Retrying in 2 seconds...", YELLOW);
            sleep(2);
        }
    }

    if (!$success) {
        message("Error: Download unsuccessful.", RED);
        return false;
    }

    // Calculate download statistics
    clearstatcache(true, $destination);

    $fileSize = filesize($destination);

    if ($fileSize === false) {
        message("Download saved, but file size is unavailable.", YELLOW);
        return true;
    }

    $speed = $duration > 0 ? $fileSize / $duration : 0;

    // Display download statistics
    message("\nDownload completed successfully!\n", GREEN);

    echo "Filename: " . $filename . "\n";
    echo "File size: " . formatBytes($fileSize) . "\n";
    echo "Duration: " . number_format($duration, 2) . " seconds\n";
    echo "Average speed: " . formatBytes($speed) . "/s\n";
    echo "Saved to: " . $destination . "\n";

    // Save download history
    saveHistory($filename, $destination, $fileSize, $duration);

    return true;
}
