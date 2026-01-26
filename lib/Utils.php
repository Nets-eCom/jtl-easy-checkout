<?php
declare(strict_types=1);

namespace Plugin\s360_netseasy_shop5\lib;

use JTL\Shop;

trait Utils
{
    public function dump($var, bool $verbose = false): void
    {
        if ($verbose) {
            var_dump($var);
        }
        $this->debug(print_r($var, true));
    }

    public function debug($message, ?string $function = null): void
    {
        Shop::Container()->getLogService()->debug('NETSEASY> ' . (($function) ? $function . ": " : "") . $message);
    }

    public function notice($message, ?string $function = null): void
    {
        Shop::Container()->getLogService()->notice('NETSEASY> ' . (($function) ? $function . ": " : "") . $message);
    }

    public function error($message, ?string $function = null): void
    {
        Shop::Container()->getLogService()->error('NETSEASY> ' . (($function) ? $function . ": " : "") . $message);
    }

    public function now(): string
    {
        return date('Y-m-d H:i:s', time());
    }

    public function containsString(string $string, string $needle): bool
    {
        return strpos($string, $needle) !== false;
    }

    public function dateNull(string $date): bool
    {
        if ($date === $this->getDateNull(false) || $date === "_DBNULL_") {
            return true;
        }
        return false;
    }


    public function getDateNull(bool $time = false): string
    {
        $data = "0000-00-00";
        if ($time) {
            $data .= " 00:00:00";
        }
        return $data;
    }

    public function datetimeNull(string $date): bool
    {
        if ($date === $this->getDateNull(true)) {
            return true;
        }
        return false;
    }

    public function uuid4(): string
    {
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex(random_bytes(16)), 4));
    }

    public function convertDate(string $date, bool $time = false): string
    {
        if ($this->dateNull($date)) {
            return "";
        }
        $_date = new \DateTime($date);
        if ($time) {
            return $_date->format("d.m.Y H:i:s");
        }

        return $_date->format("d.m.Y");
    }

    public function redirectOnError(): void
    {
        header('Location: ' . $this->database->getAbortUrl());
        exit();
    }
}