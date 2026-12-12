<?php declare(strict_types = 1);

use Contributte\Notifier\Transport\TransportFactory;
use Contributte\Tester\Toolkit;
use Symfony\Component\Notifier\Bridge\Ntfy\NtfyTransportFactory;
use Symfony\Component\Notifier\Exception\UnsupportedSchemeException;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Transport\NullTransportFactory;
use Tester\Assert;
use Tests\Fixtures\FakeTransportFactory;
use Tests\Fixtures\MailerTransportFactory;

require_once __DIR__ . '/../../bootstrap.php';

Toolkit::test(static function (): void {
	Assert::true(in_array('Symfony\Component\Notifier\Bridge\Slack\SlackTransportFactory', TransportFactory::getBridgeFactoryClasses(), true));

	$factory = new TransportFactory([new FakeTransportFactory()]);
	$factories = $factory->getFactories();
	Assert::type(FakeTransportFactory::class, $factories[0]);
	Assert::type(NullTransportFactory::class, $factories[count($factories) - 1]);

	$transports = $factory->fromStrings(['a' => 'fake://a', 'b' => 'null://null']);
	Assert::same('[a,b]', (string) $transports);
	Assert::same('fake://a', $transports->send(new ChatMessage('Hello'))->getTransport());
	Assert::same('null', $transports->send((new ChatMessage('Hello'))->transport('b'))->getTransport());
	Assert::exception(static fn () => $factory->fromStrings(['a' => 'unknown://default']), UnsupportedSchemeException::class);
});

// Bridge factories: installed ones are created, missing ones and ones with other dependencies are skipped
Toolkit::test(static function (): void {
	$factory = new TransportFactory(bridgeFactoryClasses: [
		NtfyTransportFactory::class,
		'Symfony\Component\Notifier\Bridge\Missing\MissingTransportFactory',
		MailerTransportFactory::class,
		stdClass::class,
	]);

	$factories = $factory->getFactories();
	Assert::count(2, $factories);
	Assert::type(NtfyTransportFactory::class, $factories[0]);
	Assert::type(NullTransportFactory::class, $factories[1]);
});
