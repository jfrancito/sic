<?php
$categoryUrl = "https://api.integrations.revoxef.works/catalog/v1/categories/55";
$regex = '/\/categories\/(\d+)/';
if (preg_match($regex, $categoryUrl, $m)) {
    echo "Match found: " . $m[1] . "\n";
} else {
    echo "No match found\n";
}
