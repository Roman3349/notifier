<?php declare(strict_types = 1);

namespace Contributte\Notifier\Mail;

use Nette\Mail\Message;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Notifier\Channel\ChannelInterface;
use Symfony\Component\Notifier\Exception\LogicException;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\EmailRecipientInterface;
use Symfony\Component\Notifier\Recipient\RecipientInterface;
use Symfony\Component\Notifier\Transport\TransportInterface;

/**
 * Notifier channel sending notifications as e-mails by nette/mail
 */
final class MailChannel implements ChannelInterface
{

	public function __construct(
		private readonly TransportInterface $transport,
		private readonly MessageBusInterface|null $bus = null,
		private readonly string|null $from = null,
		private readonly string|null $subjectPrefix = null,
	)
	{
	}

	public function notify(Notification $notification, RecipientInterface $recipient, string|null $transportName = null): void
	{
		if (!$recipient instanceof EmailRecipientInterface) {
			throw new LogicException(sprintf('The "%s" channel needs a recipient with an e-mail address.', self::class));
		}

		$mail = null;
		if ($notification instanceof MailNotification) {
			$mail = $notification->asMailMessage($recipient, $transportName);
		}

		$mail ??= $this->createMessage($notification, $recipient);

		if ($this->from !== null && $mail->getFrom() === null) {
			$mail->setFrom($this->from);
		}

		$message = new MailMessage($mail, $notification, $transportName);

		if ($this->bus === null) {
			$this->transport->send($message);
		} else {
			$this->bus->dispatch($message);
		}
	}

	public function supports(Notification $notification, RecipientInterface $recipient): bool
	{
		return $recipient instanceof EmailRecipientInterface && $recipient->getEmail() !== '';
	}

	private function createMessage(Notification $notification, EmailRecipientInterface $recipient): Message
	{
		$subject = trim($notification->getEmoji() . ' ' . $notification->getSubject());
		// The exception is available as a string even without symfony/error-handler
		$parts = array_filter(
			[trim($notification->getContent()), trim($notification->getExceptionAsString())],
			static fn (string $part): bool => $part !== '',
		);

		return (new Message())
			->addTo($recipient->getEmail())
			->setSubject(($this->subjectPrefix ?? '') . $subject)
			->setBody($parts !== [] ? implode("\n\n", $parts) : $notification->getSubject());
	}

}
