<?php declare(strict_types = 1);

use Contributte\Guzzlette\DI\GuzzleExtension;
use Contributte\Notifier\DI\NotifierExtension;
use Contributte\Notifier\Http\Psr18HttpClient;
use Contributte\Notifier\Transport\TransportFactory;
use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\ContainerBuilder;
use Contributte\Tester\Utils\Liberator;
use GuzzleHttp\Psr7\HttpFactory;
use Nette\DI\Compiler;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\Notifier\ChatterInterface;
use Symfony\Component\Notifier\Message\ChatMessage;
use Tester\Assert;
use Tests\Fixtures\FakePsrClient;
use Tests\Fixtures\FakeTransportFactory;
use Tests\Fixtures\PlainTransportFactory;
use Tests\Toolkit\Containers;

require_once __DIR__ . '/../../bootstrap.php';

// Transport factories given by a class name, a service reference and a statement; HTTP client given by a class name
Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		transportFactories:
			- Tests\Fixtures\PlainTransportFactory
			- @fakeFactory
			- Tests\Fixtures\FakeTransportFactory(null, null)
		httpClient: Symfony\Component\HttpClient\MockHttpClient
		chatter:
			transports:
				plain: plain://default
				fake: fake://default
	services:
		fakeFactory:
			factory: Tests\Fixtures\FakeTransportFactory
			autowired: false
	');

	$factory = $container->getService('notifier.transportFactory');
	assert($factory instanceof TransportFactory);
	$factories = $factory->getFactories();
	Assert::type(PlainTransportFactory::class, $factories[0]);
	Assert::same($container->getService('fakeFactory'), $factories[1]);
	Assert::type(FakeTransportFactory::class, $factories[2]);

	$client = Liberator::of($factory)->client;
	Assert::type(MockHttpClient::class, $client);

	$chatter = $container->getByType(ChatterInterface::class);
	Assert::same('fake://plain-default', $chatter->send(new ChatMessage('Plain'))?->getTransport());
	Assert::same('fake://default', $chatter->send((new ChatMessage('Fake'))->transport('fake'))?->getTransport());
});

// HTTP client given by a service reference is passed to the transport factories given by a class name
Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		transportFactories:
			- Tests\Fixtures\FakeTransportFactory
		httpClient: @httpClient
	services:
		httpClient:
			factory: Symfony\Component\HttpClient\MockHttpClient
			autowired: false
	');

	$factory = $container->getService('notifier.transportFactory');
	assert($factory instanceof TransportFactory);
	$client = $container->getService('httpClient');
	Assert::same($client, Liberator::of($factory)->client);
	Assert::same($client, Liberator::of($factory->getFactories()[0])->client);
	Assert::same($container->getService('notifier.eventDispatcher'), Liberator::of($factory->getFactories()[0])->dispatcher);
});

// Multiple application event dispatchers: the private one is used
Toolkit::test(static function (): void {
	$container = Containers::create('
	services:
		first: Symfony\Component\EventDispatcher\EventDispatcher
		second: Symfony\Component\EventDispatcher\EventDispatcher
	');

	$dispatcher = $container->getService('notifier.eventDispatcher');
	Assert::type(EventDispatcher::class, $dispatcher);
	Assert::notSame($container->getService('first'), $dispatcher);
	Assert::notSame($container->getService('second'), $dispatcher);
});

// Single channel in the channel policy
Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		chatter:
			transports:
				default: null://null
		channelPolicy:
			low: chat
			medium: [chat, chat/default]
	');

	$policy = $container->getService('notifier.channelPolicy');
	Assert::same(['chat'], $policy->getChannels('low'));
	Assert::same(['chat', 'chat/default'], $policy->getChannels('medium'));
});

// PSR-18 HTTP client of contributte/guzzlette is used by default
Toolkit::test(static function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(static function (Compiler $compiler): void {
			$compiler->addConfig(['parameters' => ['debugMode' => false, 'consoleMode' => false]]);
			$compiler->addExtension('guzzle', new GuzzleExtension());
			$compiler->addExtension('notifier', new NotifierExtension());
		})
		->build();

	$factory = $container->getService('notifier.transportFactory');
	assert($factory instanceof TransportFactory);
	$client = Liberator::of($factory)->client;
	Assert::type(Psr18HttpClient::class, $client);
	Assert::same($container->getService('guzzle.client'), Liberator::of($client)->psrClient);
	Assert::type(HttpFactory::class, Liberator::of($client)->requestFactory);
});

// Configured PSR-18 HTTP client and PSR-17 factory
Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		httpClient: Tests\Fixtures\FakePsrClient
		httpFactory: @httpFactory
	services:
		httpFactory:
			factory: GuzzleHttp\Psr7\HttpFactory
			autowired: false
	');

	$factory = $container->getService('notifier.transportFactory');
	assert($factory instanceof TransportFactory);
	$client = Liberator::of($factory)->client;
	Assert::type(Psr18HttpClient::class, $client);
	Assert::type(FakePsrClient::class, Liberator::of($client)->psrClient);
	Assert::same($container->getService('httpFactory'), Liberator::of($client)->requestFactory);
	Assert::same($container->getService('httpFactory'), Liberator::of($client)->streamFactory);
});

// Ambiguous PSR-18 HTTP clients are not used
Toolkit::test(static function (): void {
	$container = Containers::create('
	services:
		- Tests\Fixtures\FakePsrClient
		- Tests\Fixtures\FakePsrClient
	');

	$factory = $container->getService('notifier.transportFactory');
	assert($factory instanceof TransportFactory);
	Assert::null(Liberator::of($factory)->client);
	Assert::false($container->hasService('notifier.httpClient'));
});
