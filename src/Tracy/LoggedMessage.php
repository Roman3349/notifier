<?php declare(strict_types = 1);

namespace Contributte\Notifier\Tracy;

use Symfony\Component\Notifier\Message\MessageInterface;
use Throwable;

/**
 * Message collected by the notification logger
 */
final class LoggedMessage
{

	public string|null $transport = null;

	public string|null $messageId = null;

	public Throwable|null $error = null;

	public function __construct(
		public readonly MessageInterface $message,
		public MessageState $state,
	)
	{
	}

}
