<?php declare(strict_types = 1);

use Contributte\Notifier\Mail\MailChannel;
use Contributte\Notifier\Mail\MailMessage;
use Contributte\Notifier\Mail\MailTransport;
use Contributte\Tester\Toolkit;
use Nette\Mail\Message;
use Nette\Mail\SendException;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Notifier\Event\FailedMessageEvent;
use Symfony\Component\Notifier\Exception\LogicException as NotifierLogicException;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\NotifierInterface;
use Symfony\Component\Notifier\Recipient\NoRecipient;
use Symfony\Component\Notifier\Recipient\Recipient;
use Tester\Assert;
use Tests\Fixtures\FailingMailer;
use Tests\Fixtures\FakeMailer;
use Tests\Fixtures\FakeMessageBus;
use Tests\Fixtures\HtmlNotification;
use Tests\Toolkit\Containers;

require_once __DIR__ . '/../../bootstrap.php';

// Notification sent as a plain text e-mail
Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		mail:
			enabled: true
			from: Notifier <notifier@example.com>
			subjectPrefix: "[Test] "
		channelPolicy:
			high: [email]
	services:
		- Tests\Fixtures\FakeMailer
	');

	$notifier = $container->getByType(NotifierInterface::class);
	$notification = (new Notification('Gateway is ready'))
		->content('Gateway 0123 can be finished.')
		->importance(Notification::IMPORTANCE_HIGH)
		->emoji('🔔');
	$notifier->send($notification, new Recipient('operator@example.com'));

	$mailer = $container->getByType(FakeMailer::class);
	Assert::count(1, $mailer->messages);
	$mail = $mailer->messages[0];
	Assert::same(['notifier@example.com' => 'Notifier'], $mail->getFrom());
	Assert::same(['operator@example.com' => null], $mail->getHeader('To'));
	Assert::same('[Test] 🔔 Gateway is ready', $mail->getSubject());
	Assert::same('Gateway 0123 can be finished.', $mail->getBody());
});

// Notification with an exception and without content, custom mailer service
Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		mail:
			enabled: true
			mailer: @notifierMailer
	services:
		notifierMailer:
			factory: Tests\Fixtures\FakeMailer
			autowired: false
	');

	$notifier = $container->getByType(NotifierInterface::class);
	$notifier->send((new Notification('Failure', ['email']))->exception(new RuntimeException('Boom')), new Recipient('operator@example.com'));
	$notifier->send(new Notification('Subject only', ['email']), new Recipient('operator@example.com'));

	$mailer = $container->getService('notifierMailer');
	assert($mailer instanceof FakeMailer);
	Assert::count(2, $mailer->messages);
	Assert::null($mailer->messages[0]->getFrom());
	Assert::same('🌧️ RuntimeException: Boom', $mailer->messages[0]->getSubject());
	Assert::match("RuntimeException: Boom in %a%MailChannel.phpt:%d%\nStack trace:\n%A%", $mailer->messages[0]->getBody());
	Assert::same('Subject only', $mailer->messages[1]->getBody());
});

// Notification creating its own e-mail
Toolkit::test(static function (): void {
	$mailer = new FakeMailer();
	$channel = new MailChannel(new MailTransport($mailer), from: 'notifier@example.com');
	$notification = (new HtmlNotification('HTML'))->content('<Gateway>');
	$channel->notify($notification, new Recipient('operator@example.com'), 'mail');

	Assert::count(1, $mailer->messages);
	Assert::same(['notifier@example.com' => null], $mailer->messages[0]->getFrom());
	Assert::same('<p>&lt;Gateway&gt;</p>', $mailer->messages[0]->getHtmlBody());
});

// Failing mailer
Toolkit::test(static function (): void {
	$dispatcher = new EventDispatcher();
	$events = new ArrayObject();
	$dispatcher->addListener(FailedMessageEvent::class, static function (FailedMessageEvent $event) use ($events): void {
		$events[] = $event;
	});
	$channel = new MailChannel(new MailTransport(new FailingMailer(), $dispatcher));

	Assert::exception(
		static fn () => $channel->notify(new Notification('Test'), new Recipient('operator@example.com')),
		SendException::class,
		'Mail server is not available.',
	);
	Assert::count(1, $events);
	Assert::type(MailMessage::class, $events[0]->getMessage());
});

// Messenger bus
Toolkit::test(static function (): void {
	$bus = new FakeMessageBus();
	$mailer = new FakeMailer();
	$channel = new MailChannel(new MailTransport($mailer), $bus);
	$channel->notify(new Notification('Queued'), new Recipient('operator@example.com'));

	Assert::count(0, $mailer->messages);
	Assert::count(1, $bus->messages);
	Assert::type(MailMessage::class, $bus->messages[0]);
});

// Recipient support
Toolkit::test(static function (): void {
	$channel = new MailChannel(new MailTransport(new FakeMailer()));
	$notification = new Notification('Test');

	Assert::true($channel->supports($notification, new Recipient('operator@example.com')));
	Assert::false($channel->supports($notification, new Recipient(phone: '+420123456789')));
	Assert::false($channel->supports($notification, new NoRecipient()));
	Assert::exception(
		static fn () => $channel->notify($notification, new NoRecipient()),
		NotifierLogicException::class,
		'~needs a recipient with an e-mail address~',
	);
});

// Mail message and transport
Toolkit::test(static function (): void {
	$notification = new Notification('Test');
	$message = new MailMessage((new Message())->setSubject('Subject')->addTo('a@example.com')->addTo('b@example.com'), $notification);

	Assert::same('a@example.com, b@example.com', $message->getRecipientId());
	Assert::same('Subject', $message->getSubject());
	Assert::same($notification, $message->getNotification());
	Assert::null($message->getOptions());
	Assert::null($message->getTransport());
	Assert::same('mail', $message->transport('mail')->getTransport());
	Assert::null((new MailMessage(new Message()))->getRecipientId());
	Assert::same('', (new MailMessage(new Message()))->getSubject());

	$transport = new MailTransport(new FakeMailer());
	Assert::same('nette-mail', (string) $transport);
	Assert::true($transport->supports($message));
	Assert::false($transport->supports(new ChatMessage('Chat')));
	Assert::same($message, $transport->send($message)->getOriginalMessage());
	Assert::exception(
		static fn () => $transport->send(new ChatMessage('Chat')),
		NotifierLogicException::class,
		'~only supports instances of~',
	);
});
