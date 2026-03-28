<?php
namespace DropThe;

/**
 * Access open datasets for movies, series, crypto, companies from DropThe.
 * Homepage: https://dropthe.org
 */
class Client
{
    const VERSION = '0.1.0';
    const BASE_URL = 'https://dropthe.org';

    public function getVersion(): string { return self::VERSION; }
    public function getBaseUrl(): string { return self::BASE_URL; }
}
