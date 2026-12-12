<?php declare(strict_types = 1);

use Contributte\Notifier\Exception\LogicalException;
use Contributte\Notifier\Transport\TransportFactory;
use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\Liberator;
use Symfony\Component\Notifier\ChatterInterface;
use Symfony\Component\Notifier\Message\ChatMessage;
use Tester\Assert;
use Tests\Toolkit\ClassHider;
use Tests\Toolkit\Containers;

require_once __DIR__ . '/../../bootstrap.php';

ClassHider::hide(['Symfony\\Component\\HttpClient\\']);

// Application PSR-18 HTTP client is not used without symfony/http-client (no Symfony Notifier bridge is installed)
Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		chatter:
			transports:
				default: null://null
	services:
		- Tests\Fixtures\FakePsrClient
	');

	$factory = $container->getService('notifier.transportFactory');
	assert($factory instanceof TransportFactory);
	Assert::null(Liberator::of($factory)->client);
	Assert::false($container->hasService('notifier.httpClient'));
	Assert::same('null', $container->getByType(ChatterInterface::class)->send(new ChatMessage('Hello'))?->getTransport());
});

// Configured HTTP client requires symfony/http-client
Toolkit::test(static function (): void {
	Assert::exception(static fn () => Containers::create('
	notifier:
		httpClient: Tests\Fixtures\FakePsrClient
	'), LogicalException::class, 'Notifier HTTP client requires symfony/http-client, install a Symfony Notifier bridge or remove the HTTP client.');
});
