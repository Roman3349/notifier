<?php declare(strict_types = 1);

namespace Contributte\Notifier\Tracy;

use Symfony\Component\Notifier\Event\FailedMessageEvent;
use Symfony\Component\Notifier\Event\MessageEvent;
use Symfony\Component\Notifier\Event\SentMessageEvent;
use Symfony\Component\Notifier\Message\MessageInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Collects messages sent by the notifier transports, chatter and texter
 */
final class NotificationLogger implements ResetInterface
{

	/** @var list<LoggedMessage> */
	private array $messages = [];

	/**
	 * Keeps the scheme and the host of transport DSNs only, their user, path and query may contain secrets (e.g. Microsoft Teams webhook URL)
	 */
	public static function hideSecrets(string $transport): string
	{
		return (string) preg_replace('~([a-z][a-z0-9+.-]*://)(?:[^@/?#\s]*@)?([^/?#\s]*)\S*~i', '$1$2', $transport);
	}

	public function onMessage(MessageEvent $event): void
	{
		$message = $event->getMessage();
		$logged = $this->find($message);

		if ($logged === null) {
			$this->messages[] = new LoggedMessage($message, $event->isQueued() ? MessageState::Queued : MessageState::Sending);

			return;
		}

		// A queued message is sent by the same process (synchronous Messenger transport)
		$logged->state = MessageState::Sending;
	}

	public function onSentMessage(SentMessageEvent $event): void
	{
		$sentMessage = $event->getMessage();
		$logged = $this->find($sentMessage->getOriginalMessage()) ?? $this->add($sentMessage->getOriginalMessage());
		$logged->state = MessageState::Sent;
		$logged->transport = $logged->message->getTransport() ?? self::hideSecrets($sentMessage->getTransport());
		$logged->messageId = $sentMessage->getMessageId();
	}

	public function onFailedMessage(FailedMessageEvent $event): void
	{
		$logged = $this->find($event->getMessage()) ?? $this->add($event->getMessage());
		$logged->state = MessageState::Failed;
		$logged->error = $event->getError();
	}

	/**
	 * @return list<LoggedMessage>
	 */
	public function getMessages(): array
	{
		return $this->messages;
	}

	public function reset(): void
	{
		$this->messages = [];
	}

	private function find(MessageInterface $message): LoggedMessage|null
	{
		foreach (array_reverse($this->messages) as $logged) {
			if ($logged->message === $message) {
				return $logged;
			}
		}

		return null;
	}

	private function add(MessageInterface $message): LoggedMessage
	{
		$logged = new LoggedMessage($message, MessageState::Sending);
		$this->messages[] = $logged;

		return $logged;
	}

}
