<?php declare(strict_types = 1);

namespace Tests\Fixtures\Docs;

use Symfony\Component\Notifier\Bridge\Discord\DiscordOptions;
use Symfony\Component\Notifier\Bridge\Discord\Embeds\DiscordEmbed;
use Symfony\Component\Notifier\ChatterInterface;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\NotifierInterface;

final class DiscordOrderNotifier
{

	public function __construct(
		private readonly NotifierInterface $notifier,
		private readonly ChatterInterface $chatter,
	)
	{
	}

	/**
	 * Sends the notification to Discord by the channel policy for the high importance
	 */
	public function notifyShipped(string $orderId): void
	{
		$notification = (new Notification(sprintf('Order %s has been shipped', $orderId)))
			->importance(Notification::IMPORTANCE_HIGH);
		$this->notifier->send($notification);
	}

	/**
	 * Sends a chat message with an embed
	 */
	public function notifyShippedFormatted(string $orderId): void
	{
		$options = (new DiscordOptions())
			->addEmbed((new DiscordEmbed())
				->title(sprintf('Order %s', $orderId))
				->description('The order has been shipped.')
				->color(0x2ECC71));
		$this->chatter->send((new ChatMessage(sprintf('Order %s has been shipped', $orderId), $options))->transport('discord'));
	}

}
