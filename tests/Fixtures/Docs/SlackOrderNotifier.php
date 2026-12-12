<?php declare(strict_types = 1);

namespace Tests\Fixtures\Docs;

use Symfony\Component\Notifier\Bridge\Slack\Block\SlackSectionBlock;
use Symfony\Component\Notifier\Bridge\Slack\SlackOptions;
use Symfony\Component\Notifier\ChatterInterface;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\NotifierInterface;

final class SlackOrderNotifier
{

	public function __construct(
		private readonly NotifierInterface $notifier,
		private readonly ChatterInterface $chatter,
	)
	{
	}

	/**
	 * Sends the notification to Slack by the channel policy for the high importance
	 */
	public function notifyShipped(string $orderId): void
	{
		$notification = (new Notification(sprintf('Order %s has been shipped', $orderId)))
			->content(sprintf('Order %s is on its way.', $orderId))
			->importance(Notification::IMPORTANCE_HIGH);
		$this->notifier->send($notification);
	}

	/**
	 * Sends a formatted chat message to the slack transport
	 */
	public function notifyShippedFormatted(string $orderId): void
	{
		$options = (new SlackOptions())
			->block((new SlackSectionBlock())->text(sprintf('*Order %s* has been shipped :package:', $orderId)));
		$this->chatter->send((new ChatMessage(sprintf('Order %s has been shipped', $orderId), $options))->transport('slack'));
	}

}
