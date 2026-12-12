<?php declare(strict_types = 1);

use Contributte\Notifier\Channel\ChannelLocator;
use Contributte\Notifier\Channel\ChannelTransports;
use Contributte\Notifier\Exception\Logical\ChannelNotFoundException;
use Contributte\Tester\Toolkit;
use Nette\DI\Container;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Notifier\Channel\ChannelInterface;
use Symfony\Component\Notifier\Channel\ChatChannel;
use Symfony\Component\Notifier\Message\MessageInterface;
use Symfony\Component\Notifier\Transport\NullTransport;
use Tester\Assert;

require_once __DIR__ . '/../../bootstrap.php';

// Lazy channel locator
Toolkit::test(static function (): void {
	$container = new Container();
	$channel = new ChatChannel(new NullTransport());
	$container->addService('chatChannel', $channel);
	$locator = new ChannelLocator($container, ['chat' => 'chatChannel']);

	Assert::true($locator->has('chat'));
	Assert::false($locator->has('sms'));
	Assert::same($channel, $locator->get('chat'));
	Assert::same(['chat'], $locator->getChannelNames());

	$exception = Assert::exception(
		static fn () => $locator->get('sms'),
		ChannelNotFoundException::class,
		'Notifier channel "sms" does not exist (available channels: "chat").',
	);
	Assert::type(NotFoundExceptionInterface::class, $exception);
});

// Channels and their transports
Toolkit::test(static function (): void {
	Assert::same(['chat'], array_keys(ChannelTransports::Chatter->getChannels()));
	Assert::same(['email'], array_keys(ChannelTransports::Mail->getChannels()));

	Assert::same(
		['sms', 'push', 'desktop'],
		array_keys(ChannelTransports::Texter->getChannels()),
	);

	foreach (ChannelTransports::cases() as $transports) {
		foreach ($transports->getChannels() as $channel) {
			Assert::true(is_subclass_of($channel['channel'], ChannelInterface::class));
			Assert::true(is_subclass_of($channel['message'], MessageInterface::class));
		}
	}
});
