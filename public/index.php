<?php

declare(strict_types=1);

use App\WebApplication;

require dirname(__DIR__) . '/vendor/autoload.php';

(new WebApplication(dirname(__DIR__)))->run();
