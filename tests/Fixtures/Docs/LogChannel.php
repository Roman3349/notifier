<?php declare(strict_types = 1);

namespace Tests\Fixtures\Docs;

use Psr\Log\LoggerInterface;
use Symfony\Component\Notifier\Channel\ChannelInterface;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\RecipientInterface;

final class LogChannel implements ChannelInterface
{

	public function __construct(
		private readonly LoggerInterface $logger,
	)
	{
	}

	/**
	 * Logs the notification, the recipient is a NoRecipient instance if the notification is sent without recipients
	 */
	public function notify(Notification $notification, RecipientInterface $recipient, ?string $transportName = null): void
	{
		$this->logger->notice($notification->getSubject(), [
			'content' => $notification->getContent(),
			'importance' => $notification->getImportance(),
		]);
	}

	public function supports(Notification $notification, RecipientInterface $recipient): bool
	{
		return true;
	}

}
