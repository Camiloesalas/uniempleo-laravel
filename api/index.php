<?php

declare(strict_types=1);

// Prevent Symfony/Laravel from stripping "/api" as base URL when invoked via Vercel's /api/index.php
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

// Vercel Serverless PHP entrypoint for Laravel
require __DIR__.'/../public/index.php';
