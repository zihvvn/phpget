<?php

echo "Welcome to phpget!\n\n";

// Receive the URL from the user
$url = trim(readline("Enter URL: "));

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

// Retrieve the file
$content = @file_get_contents($url);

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

// Display success message
echo "Download completed successfully!\n";
echo "Saved to: downloads/" . $filename . "\n";
