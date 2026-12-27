<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\CredentialHealth;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Psr\Clock\ClockInterface;

use function date_default_timezone_get;
use function is_string;

/**
 * 2.16.0 (credential health): the date columns of the credential health fields as AuthKit writes and reads them
 * through DBAL: second precision (the columns' precision on every platform), wall-clock time in the PHP default zone
 * like every other date column of the entity (Doctrine stores and reads them that way).
 *
 * @internal
 */
final class StoredDate
{
    public static function now(?ClockInterface $clock): DateTimeImmutable
    {
        $zone = new DateTimeZone(date_default_timezone_get());
        $wall = ($clock?->now() ?? new DateTimeImmutable())->setTimezone($zone)->format('Y-m-d H:i:s');

        return new DateTimeImmutable($wall, $zone);
    }

    /**
     * A date column as the platform returns it (the platform's date-time format); null for anything else (a value
     * written outside AuthKit).
     */
    public static function parse(mixed $value, AbstractPlatform $platform): ?DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!' . $platform->getDateTimeFormatString(), $value);

        return $date instanceof DateTimeImmutable ? $date : null;
    }
}
