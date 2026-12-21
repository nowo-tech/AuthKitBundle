<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Mfa;

use Composer\InstalledVersions;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Component\Security\Core\Authentication\AuthenticationTrustResolverInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

use function version_compare;

/**
 * Host routes that may run while the second step is pending (`mfa.allowed_routes`): one open, one behind
 * `access_control: IS_AUTHENTICATED_FULLY`. With the expired-session answer and the profiler.
 */
class MfaAllowedRoutesTestKernel extends MfaTestKernel
{
    public const NAME = 'mfa-allowed-routes';

    protected const MFA = ['allowed_routes' => ['host_checks', 'host_report']];

    protected const ACCESS_CONTROL = [['path' => '^/host/report', 'roles' => 'IS_AUTHENTICATED_FULLY']];

    /**
     * What the security checks say about the current token.
     */
    public function checks(): JsonResponse
    {
        $tests    = $this->getContainer()->get('test.service_container');
        $checker  = $tests instanceof ContainerInterface ? $tests->get('security.authorization_checker') : null;
        $resolver = $tests instanceof ContainerInterface ? $tests->get('security.authentication.trust_resolver') : null;
        $tokens   = $tests instanceof ContainerInterface ? $tests->get('security.token_storage') : null;
        if (!$checker instanceof AuthorizationCheckerInterface || !$resolver instanceof AuthenticationTrustResolverInterface || !$tokens instanceof TokenStorageInterface) {
            return new JsonResponse([], 500);
        }
        $token  = $tokens->getToken();
        $answer = [];
        foreach (['IS_AUTHENTICATED_FULLY', 'IS_AUTHENTICATED_REMEMBERED', 'IS_AUTHENTICATED', 'IS_REMEMBERED', 'IS_MFA_IN_PROGRESS', 'ROLE_USER'] as $attribute) {
            $answer[$attribute] = $checker->isGranted($attribute);
        }

        return new JsonResponse($answer + [
            'isFullFledged'   => $resolver->isFullFledged($token),
            'isAuthenticated' => $resolver->isAuthenticated($token),
            'isRememberMe'    => $resolver->isRememberMe($token),
        ]);
    }

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        // Symfony 7.4 asks for the serializer option; since 8.1 setting it is deprecated.
        $serializer = version_compare((string) InstalledVersions::getVersion('symfony/framework-bundle'), '8.0', '<') ? ['collect_serializer_data' => true] : [];
        $container->loadFromExtension('framework', ['profiler' => ['enabled' => true, 'collect' => false] + $serializer]);
        $container->loadFromExtension('nowo_auth_kit', ['session_expired' => ['enabled' => true]]);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->add('host_checks', '/host/checks')->controller('kernel::checks');
        $routes->add('host_report', '/host/report')->controller('kernel::home');
    }
}
