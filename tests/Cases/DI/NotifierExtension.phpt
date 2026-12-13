<?php declare(strict_types = 1);

use Contributte\Notifier\Channel\ChannelLocator;
use Contributte\Notifier\DI\NotifierExtension;
use Contributte\Notifier\Exception\LogicalException;
use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\ContainerBuilder;
use Nette\DI\Compiler;
use Nette\DI\InvalidConfigurationException;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Notifier\ChatterInterface;
use Symfony\Component\Notifier\Event\SentMessageEvent;
use Symfony\Component\Notifier\Exception\LogicException as NotifierLogicException;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Message\PushMessage;
use Symfony\Component\Notifier\Message\SentMessage;
use Symfony\Component\Notifier\Message\SmsMessage;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Notifier;
use Symfony\Component\Notifier\NotifierInterface;
use Symfony\Component\Notifier\Recipient\Recipient;
use Symfony\Component\Notifier\TexterInterface;
use Tester\Assert;
use Tester\FileMock;
use Tests\Fixtures\FakeTransport;
use Tests\Fixtures\FakeTransportFactory;
use Tests\Toolkit\Containers;

require_once __DIR__ . '/../../bootstrap.php';

// No transports: only the notifier without channels is registered
Toolkit::test(static function (): void {
	$container = Containers::create('');

	Assert::type(Notifier::class, $container->getByType(NotifierInterface::class));
	Assert::null($container->getByType(ChatterInterface::class, false));
	Assert::null($container->getByType(TexterInterface::class, false));

	$locator = $container->getService('notifier.channelLocator');
	assert($locator instanceof ChannelLocator);
	Assert::same([], $locator->getChannelNames());
});

// Chatter with the null transport
Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		chatter:
			transports:
				default: null://null
	');

	$chatter = $container->getByType(ChatterInterface::class);
	$sent = $chatter->send(new ChatMessage('Hello'));
	Assert::type(SentMessage::class, $sent);
	Assert::same('null', $sent->getTransport());

	$locator = $container->getService('notifier.channelLocator');
	assert($locator instanceof ChannelLocator);
	Assert::same(['chat'], $locator->getChannelNames());
});

// Custom transport factory, transports selected by the message and the channel policy
Toolkit::test(static function (): void {
	FakeTransport::$messages = [];
	$container = Containers::create('
	notifier:
		transportFactories:
			- Tests\Fixtures\FakeTransportFactory
		chatter:
			transports:
				first: fake://first
				second: fake://second
		channelPolicy:
			urgent: [chat/second]
			high: chat
	');

	$chatter = $container->getByType(ChatterInterface::class);
	Assert::same('fake://first', $chatter->send(new ChatMessage('First'))?->getTransport());
	Assert::same('fake://second', $chatter->send((new ChatMessage('Second'))->transport('second'))?->getTransport());

	$notifier = $container->getByType(NotifierInterface::class);
	$notifier->send((new Notification('Urgent'))->importance(Notification::IMPORTANCE_URGENT));
	$notifier->send((new Notification('High'))->importance(Notification::IMPORTANCE_HIGH));

	Assert::same(['First', 'Second', 'Urgent', 'High'], array_map(static fn ($message): string => $message->getSubject(), FakeTransport::$messages));
	Assert::same('second', FakeTransport::$messages[2]->getTransport());
	Assert::null(FakeTransport::$messages[3]->getTransport());
});

// Structured DSN
Toolkit::test(static function (): void {
	FakeTransport::$messages = [];
	$container = Containers::create('
	notifier:
		transportFactories:
			- Tests\Fixtures\FakeTransportFactory
		chatter:
			transports:
				structured:
					scheme: fake
					host: structured
					user: "user@example.com"
					password: "p@ss/word"
					options:
						channel: "#general"
	');

	FakeTransportFactory::$dsns = [];
	$chatter = $container->getByType(ChatterInterface::class);
	Assert::same('fake://structured', $chatter->send(new ChatMessage('Hello'))?->getTransport());

	Assert::count(1, FakeTransportFactory::$dsns);
	$dsn = FakeTransportFactory::$dsns[0];
	Assert::same('user@example.com', $dsn->getUser());
	Assert::same('p@ss/word', $dsn->getPassword());
	Assert::same('#general', $dsn->getOption('channel'));
});

// DSNs given by dynamic parameters
Toolkit::test(static function (): void {
	FakeTransportFactory::$dsns = [];
	$container = ContainerBuilder::of()
		->withCompiler(static function (Compiler $compiler): void {
			$compiler->addConfig(['parameters' => ['debugMode' => false, 'consoleMode' => false]]);
			$compiler->addExtension('notifier', new NotifierExtension());
			$compiler->loadConfig(FileMock::create('
			notifier:
				transportFactories:
					- Tests\Fixtures\FakeTransportFactory
				chatter:
					transports:
						string: %dsn%
						structured:
							scheme: fake
							host: structured
							password: %password%
			', 'neon'));
		})
		->buildWith(['dsn' => 'fake://dynamic', 'password' => 'p@ss']);

	$chatter = $container->getByType(ChatterInterface::class);
	Assert::same('fake://dynamic', $chatter->send(new ChatMessage('Hello'))?->getTransport());
	Assert::same('p@ss', FakeTransportFactory::$dsns[1]->getPassword());
});

// Texter channels
Toolkit::test(static function (): void {
	FakeTransport::$messages = [];
	$container = Containers::create('
	notifier:
		transportFactories:
			- Tests\Fixtures\FakeTransportFactory
		texter:
			transports:
				sms: fake://sms
	');

	$texter = $container->getByType(TexterInterface::class);
	$texter->send(new SmsMessage('+420123456789', 'SMS'));
	$texter->send(new PushMessage('Push', 'Content'));

	$notifier = $container->getByType(NotifierInterface::class);
	$notifier->send(new Notification('Notification', ['sms']), new Recipient(phone: '+420123456789'));

	Assert::same(['SMS', 'Push', 'Notification'], array_map(static fn ($message): string => $message->getSubject(), FakeTransport::$messages));

	Assert::exception(
		static fn () => $notifier->send(new Notification('No recipient', ['sms'])),
		NotifierLogicException::class,
		'The "sms" channel needs a Recipient.',
	);

	$locator = $container->getService('notifier.channelLocator');
	assert($locator instanceof ChannelLocator);
	Assert::true($locator->has('push'));
	Assert::false($locator->has('chat'));
});

// Admin recipients
Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		adminRecipients:
			- {email: admin@example.com}
			- {phone: "+420123456789"}
	');

	$notifier = $container->getByType(Notifier::class);
	$recipients = $notifier->getAdminRecipients();
	Assert::count(2, $recipients);
	Assert::type(Recipient::class, $recipients[0]);
	Assert::same('admin@example.com', $recipients[0]->getEmail());
	Assert::same('+420123456789', $recipients[1]->getPhone());
});

// Admin recipient needs an e-mail or a phone
Toolkit::test(static function (): void {
	Assert::exception(static fn () => Containers::create('
	notifier:
		adminRecipients:
			- {}
	'), InvalidConfigurationException::class, '~Admin recipient needs an e-mail or a phone~');
});

// Channels of the channel policy must be available
Toolkit::test(static function (): void {
	Assert::exception(static fn () => Containers::create('
	notifier:
		chatter:
			transports:
				default: null://null
		channelPolicy:
			high: [chat/default, email]
	'), LogicalException::class, 'Notifier channel "email" of the "high" importance is not available (available channels: "chat"), configure its transports or register it in "channels".');
});

// Application event dispatcher is used if there is any
Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		chatter:
			transports:
				default: null://null
	services:
		dispatcher: Symfony\Component\EventDispatcher\EventDispatcher
	');

	$dispatcher = $container->getByType(EventDispatcher::class);
	$events = new ArrayObject();
	$dispatcher->addListener(SentMessageEvent::class, static function (SentMessageEvent $event) use ($events): void {
		$events[] = $event;
	});

	$container->getByType(ChatterInterface::class)->send(new ChatMessage('Hello'));
	Assert::count(1, $events);
	Assert::same($dispatcher, $container->getService('notifier.eventDispatcher'));
});

// Configured event dispatcher
Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		eventDispatcher: @notifierDispatcher
	services:
		notifierDispatcher:
			factory: Symfony\Component\EventDispatcher\EventDispatcher
			autowired: false
	');

	Assert::same($container->getService('notifierDispatcher'), $container->getService('notifier.eventDispatcher'));
});
