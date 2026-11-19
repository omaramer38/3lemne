<?php
require __DIR__ . '/vendor/autoload.php';
if (class_exists('ArPHP\I18N\Arabic')) {
    echo "Class found!";
} else {
    echo "Class NOT found!";
}
