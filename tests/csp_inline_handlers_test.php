<?php
declare(strict_types=1);

$viewsDir = realpath(__DIR__ . '/../views');
if ($viewsDir === false) {
    throw new RuntimeException('Views directory not found.');
}

$violations = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsDir));
foreach ($iterator as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }

    $source = file_get_contents($file->getPathname());
    if ($source === false) {
        throw new RuntimeException('Could not read ' . $file->getPathname());
    }

    if (preg_match_all('/\son(?:click|change|submit|input|blur|focus|keydown|keyup|load|error)\s*=/i', $source, $matches, PREG_OFFSET_CAPTURE)) {
        foreach ($matches[0] as [$match, $offset]) {
            $line = substr_count(substr($source, 0, $offset), "\n") + 1;
            $violations[] = str_replace('\\', '/', substr($file->getPathname(), strlen($viewsDir) + 1)) . ':' . $line . ' ' . trim($match);
        }
    }
}

if ($violations !== []) {
    throw new RuntimeException(
        "Inline event handlers violate the nonce-only Content Security Policy:\n"
        . implode("\n", $violations)
    );
}

echo "CSP inline handler test passed.\n";
