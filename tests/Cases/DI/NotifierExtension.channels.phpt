<?php declare(strict_types = 1);

use Contributte\Notifier\Channel\ChannelLocator;
use Contributte\Notifier\Exception\LogicalException;
use Contributte\Tester\Toolkit;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\NotifierInterface;
use Tester\Assert;
use Tests\Fixtures\FakeTransport;
use Tests\Fixtures\MemoryChannel;
use Tests\Toolkit\Containers;

require_once __DIR__ . '/../../bootstrap.php';

// Custom channels given by a class, a statement and a service reference, used by the channel policy
Toolkit::test(static function (): void {
	FakeTransport::$messages = [];
	$container = Containers::create('
	notifier:
		transportFactories:
			- Tests\Fixtures\FakeTransportFactory
		chatter:
			transports:
				default: fake://chat
		channels:
			database: Tests\Fixtures\MemoryChannel
			statement: Tests\Fixtures\MemoryChannel()
			service: @memoryChannel
		channelPolicy:
			high: [database, statement, service, chat]
			low: database
	services:
		memoryChannel: Tests\Fixtures\MemoryChannel
	');

	$locator = $container->getService('notifier.channelLocator');
	assert($locator instanceof ChannelLocator);
	Assert::same(['chat', 'database', 'statement', 'service'], $locator->getChannelNames());
	Assert::type(MemoryChannel::class, $container->getService('notifier.channel.database'));
	Assert::same($container->getService('memoryChannel'), $locator->get('service'));

	$notifier = $container->getByType(NotifierInterface::class);
	$notifier->send((new Notification('High'))->importance(Notification::IMPORTANCE_HIGH));
	$notifier->send((new Notification('Low'))->importance(Notification::IMPORTANCE_LOW));

	foreach (['database' => ['High', 'Low'], 'statement' => ['High'], 'service' => ['High']] as $name => $subjects) {
		$channel = $locator->get($name);
		assert($channel instanceof MemoryChannel);
		Assert::same($subjects, array_map(static fn (array $notification): string => $notification[0]->getSubject(), $channel->notifications));
	}

	Assert::count(1, FakeTransport::$messages);
});

// Custom channel without transports, e.g. only notifications in a database
Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		channels:
			database: Tests\Fixtures\MemoryChannel
		channelPolicy:
			medium: database
	');

	$container->getByType(NotifierInterface::class)->send((new Notification('Medium'))->importance(Notification::IMPORTANCE_MEDIUM));
	$channel = $container->getService('notifier.channel.database');
	assert($channel instanceof MemoryChannel);
	Assert::count(1, $channel->notifications);
});

// Custom channel with the name of a channel of transports
Toolkit::test(static function (): void {
	Assert::exception(
		static fn () => Containers::create('
		notifier:
			chatter:
				transports:
					default: null://null
			channels:
				chat: Tests\Fixtures\MemoryChannel
		'),
		LogicalException::class,
		'Notifier channel "chat" is already registered by its transports, choose another name of the custom channel.',
	);
});
