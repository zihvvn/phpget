# phpget

A tiny file downloader built with pure PHP for fun and learning.

No frameworks. No Composer. No external dependencies. Just PHP doing its thing.

## Why?

I built this little project to get more comfortable with PHP and understand how downloading files, handling URLs, and working with the filesystem actually work.

## What it does

- Downloads files directly from URLs.
- Validates HTTP and HTTPS URLs.
- Automatically extracts filenames.
- Prevents accidental file overwrites.
- Handles common errors.

## Getting started

Make sure you have PHP 8.0 or higher, the readline extension, and `allow_url_fopen` enabled.

```bash
git clone https://github.com/zihvvn/phpget.git
cd phpget
php src/download.php
```

Paste a direct file URL and let PHP do the rest. Your file will appear in the `downloads/` folder.

## What I learned

- PHP fundamentals
- URL parsing and validation
- HTTP requests
- File handling
- Type safety and error handling

## A little note

This is a small learning project designed for downloading individual small files.
