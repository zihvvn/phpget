
<?php

// Terminal colors
const GREEN = "\033[32m";
const RED = "\033[31m";
const YELLOW = "\033[33m";
const CYAN = "\033[36m";
const RESET = "\033[0m";

// Application settings
const VERSION = "1.0.0";
const MAX_ATTEMPTS = 3;
const DOWNLOAD_TIMEOUT = 300;
const CONNECTION_TIMEOUT = 15;

const DEFAULT_DIRECTORY = __DIR__ . "/../downloads";
const HISTORY_FILE = __DIR__ . "/../history.json";

// Display colored messages
function message(string $text, string $color): void
{
    if (stream_isatty(STDOUT)) {
        echo $color . $text . RESET . "\n";
    } else {
        echo $text . "\n";
    }
}

// Convert bytes into readable units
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

// Validate a URL
function isValidUrl(string $url): bool
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }

    $scheme = parse_url($url, PHP_URL_SCHEME);

    if (!is_string($scheme)) {
        return false;
    }

    $scheme = strtolower($scheme);

    return $scheme === "http" || $scheme === "https";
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

// Extract a filename from a URL
function extractFilename(string $url): ?string
{
    $path = parse_url($url, PHP_URL_PATH);

    if (!is_string($path) || str_ends_with($path, "/")) {
        return null;
    }

    $filename = basename($path);

    if (!isValidFilename($filename)) {
        return null;
    }

    return $filename;
}

// Display the download progress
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

// Read the download history
function readHistory(): ?array
{
    if (!file_exists(HISTORY_FILE)) {
        return [];
    }

    $content = @file_get_contents(HISTORY_FILE);

    if ($content === false) {
        return null;
    }

    $history = json_decode($content, true);

    if (!is_array($history) || !array_is_list($history)) {
        return null;
    }

    return $history;
}

// Save a successful download to history
function saveHistory(
    string $filename,
    string $destination,
    int $size,
    float $duration
): void {
    $history = readHistory();

    if ($history === null) {
        message("Warning: Unable to read download history.", YELLOW);
        return;
    }

    $history[] = [
        "filename" => $filename,
        "destination" => $destination,
        "size" => $size,
        "duration" => round($duration, 2),
        "downloaded_at" => date("c")
    ];

    $json = json_encode(
        $history,
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_SLASHES |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    if ($json === false) {
        message("Warning: Unable to encode download history.", YELLOW);
        return;
    }

    $written = @file_put_contents(
        HISTORY_FILE,
        $json . "\n",
        LOCK_EX
    );

    if ($written === false || $written !== strlen($json . "\n")) {
        message("Warning: Unable to save download history.", YELLOW);
    }
}

// Display download history
function showHistory(): void
{
    $history = readHistory();

    if ($history === null) {
        message("Error: Unable to read download history.", RED);
        return;
    }

    if ($history === []) {
        message("No download history available.", YELLOW);
        return;
    }

    message("\nDownload history\n", CYAN);

    foreach ($history as $index => $item) {
        if (!is_array($item)) {
            continue;
        }

        echo ($index + 1) . ". " . ($item["filename"] ?? "Unknown") . "\n";
        echo "   Size: " . formatBytes((float) ($item["size"] ?? 0)) . "\n";
        echo "   Date: " . ($item["downloaded_at"] ?? "Unknown") . "\n\n";
    }
}

// Display available commands
function showHelp(): void
{
    echo "phpget " . VERSION . "\n\n";
    echo "A lightweight PHP file downloader.\n\n";

    echo "Usage:\n";
    echo "  php src/download.php\n";
    echo "  php src/download.php <url>\n";
    echo "  php src/download.php <url1> <url2>\n\n";

    echo "Options:\n";
    echo "  --dir <path>    Custom download directory\n";
    echo "  --history       View download history\n";
    echo "  --version       Display application version\n";
    echo "  --help          Display available commands\n";
}
