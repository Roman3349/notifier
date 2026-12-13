<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\Notifier\Channel\ChannelInterface;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\RecipientInterface;

/**
 * Custom channel storing notifications in memory, e.g. as an application stores them in a database
 */
final class MemoryChannel implements ChannelInterface
{

	/** @var list<array{Notification, RecipientInterface, string|null}> */
	public array $notifications = [];

	public function notify(Notification $notification, RecipientInterface $recipient, ?string $transportName = null): void
	{
		$this->notifications[] = [$notification, $recipient, $transportName];
	}

	public function supports(Notification $notification, RecipientInterface $recipient): bool
	{
		return true;
	}

}
