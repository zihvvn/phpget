# phpget

A little file downloader written in pure PHP, built for fun and to get better at PHP.

What started as a few lines of code somehow turned into a little CLI tool.

No frameworks, no Composer, no fancy stuff. Just PHP.

## What it can do

- Download files from URLs
- Download multiple files
- Show live progress, speed and file size
- Retry failed downloads
- Save files with custom names and locations
- Keep track of download history

## Give it a try

Requires PHP 8.3+ with cURL and readline for interactive mode. Libcurl 7.85+ is required.

```bash
git clone https://github.com/zihvvn/phpget.git
cd phpget
php src/download.php
```

To see what else you can do:

```bash
php src/download.php --help
```

## Why I built this

Simply to explore PHP outside of Laravel, learn how things work under the hood, and have some fun along the way.

Nothing too serious. Just learning by building.

Built out of curiosity, one commit at a time.
