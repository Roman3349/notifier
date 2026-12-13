<?php declare(strict_types = 1);

/**
 * Examples of README.md (copied to Tests\Fixtures\Docs)
 */

use Contributte\Tester\Toolkit;
use Nette\Mail\Message;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Notifier;
use Symfony\Component\Notifier\Recipient\Recipient;
use Tester\Assert;
use Tests\Fixtures\Docs\OrderChatNotifier;
use Tests\Fixtures\Docs\OrderNotifier;
use Tests\Fixtures\Docs\OrderShippedNotification;
use Tests\Fixtures\FakeMailer;
use Tests\Fixtures\FakeTransport;
use Tests\Fixtures\MemoryLogger;
use Tests\Toolkit\Containers;

require_once __DIR__ . '/../../bootstrap.php';

Toolkit::test(static function (): void {
	FakeTransport::$messages = [];
	$container = Containers::create('
	notifier:
		transportFactories:
			- Tests\Fixtures\FakeTransportFactory
		chatter:
			transports:
				slack: fake://slack
		mail:
			enabled: true
			from: notifier@example.com
		channelPolicy:
			urgent: [chat/slack, email]
		adminRecipients:
			- {email: admin@example.com}
	services:
		- Tests\Fixtures\FakeMailer
	');

	$chatNotifier = $container->createInstance(OrderChatNotifier::class);
	assert($chatNotifier instanceof OrderChatNotifier);
	$chatNotifier->notifyShipped('123');

	$notifier = $container->createInstance(OrderNotifier::class);
	assert($notifier instanceof OrderNotifier);
	$notifier->notifyShipped('123', 'customer@example.com');
	$notifier->notifyPaymentFailed('123');

	$notification = (new OrderShippedNotification('Order 123 has been shipped', ['email']))->content('Order <123> is on its way.');
	$container->getByType(Notifier::class)->send($notification, new Recipient('customer@example.com'));

	Assert::same(
		['Order 123 has been shipped', 'Order 123 has been shipped', 'Payment of order 123 has failed'],
		array_map(static fn (ChatMessage $message): string => $message->getSubject(), FakeTransport::$messages),
	);
	Assert::same('slack', FakeTransport::$messages[0]->getTransport());

	$mails = $container->getByType(FakeMailer::class)->messages;
	Assert::same(
		['customer@example.com', 'admin@example.com', 'customer@example.com'],
		array_map(static fn (Message $mail): string => (string) array_key_first((array) $mail->getHeader('To')), $mails),
	);
	Assert::same('Order 123 is on its way.', $mails[0]->getBody());
	Assert::same('<p>Order &lt;123&gt; is on its way.</p>', $mails[2]->getHtmlBody());
});

// Custom channel
Toolkit::test(static function (): void {
	FakeTransport::$messages = [];
	$container = Containers::create('
	notifier:
		transportFactories:
			- Tests\Fixtures\FakeTransportFactory
		chatter:
			transports:
				slack: fake://slack
		channels:
			log: Tests\Fixtures\Docs\LogChannel
		channelPolicy:
			low: [log]
			high: [log, chat/slack]
	services:
		- Tests\Fixtures\MemoryLogger
	');

	$notifier = $container->getByType(Notifier::class);
	$notifier->send((new Notification('Order 123 has been shipped'))->content('Order 123 is on its way.')->importance(Notification::IMPORTANCE_LOW));
	$notifier->send((new Notification('Payment of order 123 has failed'))->importance(Notification::IMPORTANCE_HIGH));

	$logger = $container->getByType(MemoryLogger::class);
	Assert::same(['Order 123 has been shipped', 'Payment of order 123 has failed'], array_column($logger->records, 'message'));
	Assert::same(['content' => 'Order 123 is on its way.', 'importance' => 'low'], $logger->records[0]['context']);
	Assert::count(1, FakeTransport::$messages);
});
