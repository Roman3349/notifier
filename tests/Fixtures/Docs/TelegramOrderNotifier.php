<?php declare(strict_types = 1);

namespace Tests\Fixtures\Docs;

use Symfony\Component\Notifier\Bridge\Telegram\TelegramOptions;
use Symfony\Component\Notifier\ChatterInterface;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\NotifierInterface;

final class TelegramOrderNotifier
{

	public function __construct(
		private readonly NotifierInterface $notifier,
		private readonly ChatterInterface $chatter,
	)
	{
	}

	/**
	 * Sends the notification to Telegram by the channel policy for the high importance
	 */
	public function notifyShipped(string $orderId): void
	{
		$notification = (new Notification(sprintf('Order %s has been shipped', $orderId)))
			->importance(Notification::IMPORTANCE_HIGH);
		$this->notifier->send($notification);
	}

	/**
	 * Sends a chat message formatted as HTML
	 */
	public function notifyShippedFormatted(string $orderId): void
	{
		$options = (new TelegramOptions())
			->parseMode(TelegramOptions::PARSE_MODE_HTML)
			->disableWebPagePreview(true);
		$text = sprintf('<b>Order %s</b> has been shipped', htmlspecialchars($orderId));
		$this->chatter->send((new ChatMessage($text, $options))->transport('telegram'));
	}

}
