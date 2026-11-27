<?php
declare(strict_types=1);
function fs_faq(): array {
 static $faq;
 return $faq ??= json_decode(file_get_contents(__DIR__.'/faq.json'), true, 512, JSON_THROW_ON_ERROR);
}
