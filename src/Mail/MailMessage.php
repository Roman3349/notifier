<?php declare(strict_types = 1);

namespace Contributte\Notifier\Mail;

use Nette\Mail\Message;
use Symfony\Component\Notifier\Message\MessageInterface;
use Symfony\Component\Notifier\Message\MessageOptionsInterface;
use Symfony\Component\Notifier\Notification\Notification;

/**
 * Notifier message wrapping a Nette mail message
 */
final class MailMessage implements MessageInterface
{

	public function __construct(
		private readonly Message $message,
		private readonly Notification|null $notification = null,
		private string|null $transport = null,
	)
	{
	}

	public function getMessage(): Message
	{
		return $this->message;
	}

	public function getNotification(): Notification|null
	{
		return $this->notification;
	}

	public function getRecipientId(): string|null
	{
		$recipients = array_keys((array) $this->message->getHeader('To'));

		return $recipients === [] ? null : implode(', ', $recipients);
	}

	public function getSubject(): string
	{
		return $this->message->getSubject() ?? '';
	}

	public function getOptions(): MessageOptionsInterface|null
	{
		return null;
	}

	public function transport(string|null $transport): self
	{
		$this->transport = $transport;

		return $this;
	}

	public function getTransport(): string|null
	{
		return $this->transport;
	}

}
