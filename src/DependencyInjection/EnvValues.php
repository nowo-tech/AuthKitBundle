<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

use function is_string;
use function sprintf;

/**
 * Helpers of the format checks that run on the processed configuration in the extension's `load()` instead of the
 * configuration tree (2.14.2 for webauthn, 2.14.3 for the other keys a host may read from the environment).
 *
 * A tree validator sees an `%env()%` value as the empty fixture Symfony validates env values with (or as the
 * placeholder itself), so an env value without a default failed the build, and one with a default was checked against
 * the default only. `load()` can tell an env value apart and leave it to the run-time checks.
 *
 * @internal
 */
final class EnvValues
{
    /**
     * Whether the value is or contains an env placeholder of the container (Symfony's own detection: the placeholder
     * renders back as `%env(NAME)%`).
     */
    public static function isEnv(ContainerBuilder $container, mixed $value): bool
    {
        return is_string($value) && $container->resolveEnvPlaceholders($value) !== $value;
    }

    /**
     * Refuses a configuration value with the message and path a tree validator gives.
     *
     * @throws InvalidConfigurationException
     */
    public static function invalid(string $path, string $message): never
    {
        $exception = new InvalidConfigurationException(sprintf('Invalid configuration for path "%s": %s', $path, $message));
        $exception->setPath($path);

        throw $exception;
    }
}
