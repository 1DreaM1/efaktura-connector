<?php

/**
 * Fails when statement coverage in a Clover report is below a minimum.
 *
 * Usage: php tools/check-coverage.php <clover.xml> <minimum-percent>
 */

if ($argc !== 3 || !is_file($argv[1]) || !is_numeric($argv[2])) {
    fwrite(STDERR, "Usage: php tools/check-coverage.php <clover.xml> <minimum-percent>\n");
    exit(2);
}

$report = simplexml_load_file($argv[1]);

if ($report === false || !isset($report->project->metrics)) {
    fwrite(STDERR, "Could not read metrics from {$argv[1]}.\n");
    exit(2);
}

$metrics    = $report->project->metrics;
$statements = (int) $metrics['statements'];
$covered    = (int) $metrics['coveredstatements'];

if ($statements === 0) {
    fwrite(STDERR, "The report contains no statements.\n");
    exit(2);
}

$percent = 100 * $covered / $statements;
$minimum = (float) $argv[2];

printf("Statement coverage: %.2f%% (%d/%d), required minimum: %.2f%%\n", $percent, $covered, $statements, $minimum);

if ($percent < $minimum) {
    fwrite(STDERR, "Coverage is below the required minimum.\n");
    exit(1);
}
