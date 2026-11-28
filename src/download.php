
<?php

require_once __DIR__ . "/helpers.php";
require_once __DIR__ . "/downloader.php";

// Default settings
$directory = DEFAULT_DIRECTORY;
$urls = [];

// Process command-line arguments
for ($i = 1; $i < $argc; $i++) {
    $argument = $argv[$i];

    switch ($argument) {
        case "--help":
            showHelp();
            exit(0);

        case "--version":
            echo "phpget " . VERSION . "\n";
            exit(0);

        case "--history":
            showHistory();
            exit(0);

        case "--dir":
            if (
                !isset($argv[$i + 1]) ||
                trim($argv[$i + 1]) === "" ||
                str_starts_with($argv[$i + 1], "--")
            ) {
                message("Error: Missing download directory.", RED);
                exit(1);
            }

            $directory = $argv[++$i];
            break;

        default:
            if (str_starts_with($argument, "-")) {
                message("Error: Unknown option " . $argument, RED);
                exit(1);
            }

            $urls[] = $argument;
            break;
    }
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
message("phpget " . VERSION, CYAN);

echo "A lightweight PHP file downloader.\n\n";

// Command-line download mode
if ($urls !== []) {
    $completed = 0;
    $failed = 0;

    foreach ($urls as $url) {
        if (downloadFile($url, $directory)) {
            $completed++;
        } else {
            $failed++;
        }

        echo "\n";
    }

    message("Download summary", CYAN);

    echo "Completed: " . $completed . "\n";
    echo "Failed: " . $failed . "\n";

    exit($failed > 0 ? 1 : 0);
}

// Check readline for interactive mode
if (!function_exists("readline")) {
    message("Error: The readline extension is required.", RED);
    exit(1);
}

// Interactive download mode
do {
    $input = readline("Enter URL: ");

    if ($input === false) {
        break;
    }

    $url = trim($input);

    if (!isValidUrl($url)) {
        message("Error: Invalid or unsupported URL.", RED);
        continue;
    }

    $filename = extractFilename($url);

    $defaultName = $filename ?? "download";

    $customName = readline("Save as [$defaultName]: ");

    if ($customName === false) {
        break;
    }

    $customName = trim($customName);

    if ($customName === "") {
        $customName = $defaultName;
    }

    if (!isValidFilename($customName)) {
        message("Error: Invalid filename.", RED);
        continue;
    }

    $confirmation = readline("Proceed with download? (y/n): ");

    if ($confirmation === false) {
        break;
    }

    if (strtolower(trim($confirmation)) === "y") {
        downloadFile($url, $directory, $customName);
    } else {
        message("Download cancelled.", YELLOW);
    }

    $again = readline("\nDownload another file? (y/n): ");

    echo "\n";

    if ($again === false || strtolower(trim($again)) !== "y") {
        break;
    }

} while (true);

message("Thanks for using phpget!", CYAN);
