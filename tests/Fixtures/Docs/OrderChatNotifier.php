<?php declare(strict_types = 1);

namespace Tests\Fixtures\Docs;

use Symfony\Component\Notifier\ChatterInterface;
use Symfony\Component\Notifier\Message\ChatMessage;

final class OrderChatNotifier
{

	public function __construct(
		private readonly ChatterInterface $chatter,
	)
	{
	}

	public function notifyShipped(string $orderId): void
	{
		$this->chatter->send((new ChatMessage(sprintf('Order %s has been shipped', $orderId)))->transport('slack'));
	}

}
