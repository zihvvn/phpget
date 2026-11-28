<?php

echo "Welcome to phpget!\n\n";

// Receive the URL from the user
$url = trim(readline("Enter URL: "));

// Validate the URL
if (!filter_var($url, FILTER_VALIDATE_URL)) {
    echo "Error: Invalid URL.\n";
    exit(1);
}

// Check the URL protocol
$scheme = parse_url($url, PHP_URL_SCHEME);

if ($scheme !== "http" && $scheme !== "https") {
    echo "Error: Only HTTP and HTTPS are supported.\n";
    exit(1);
}

// Extract the URL path
$path = parse_url($url, PHP_URL_PATH) ?? "";

// Extract the filename
$filename = basename($path);

// Check if a filename exists
if ($filename === "" || $filename === "." || $filename === "..") {
    echo "Error: Invalid filename.\n";
    exit(1);
}

// Set the download destination
$destination = __DIR__ . "/../downloads/" . $filename;

echo "Downloading " . $filename . "...\n";

// Retrieve the file
$content = file_get_contents($url);

if ($content === false) {
    echo "Error: Download failed.\n";
    exit(1);
}

// Save the file locally
if (file_put_contents($destination, $content) === false) {
    echo "Error: Unable to save file.\n";
    exit(1);
}

echo "Download completed successfully!\n";
echo "Saved to: downloads/" . $filename . "\n";
