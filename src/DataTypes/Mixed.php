<?php

namespace DotMailer\Api\DataTypes;

// PHP 8 reserves Mixed; retain the historical class name on older runtimes only.
if (PHP_VERSION_ID < 80000) {
    class_alias(__NAMESPACE__ . '\\MixedValue', __NAMESPACE__ . '\\Mixed');
}
