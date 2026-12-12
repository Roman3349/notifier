# Telegram

Sending notifications to a Telegram chat, group or channel by a bot. See [Chat and SMS services](../README.md#chat-and-sms-services) for other services.

## 1. Create a bot

1. Create a bot by [@BotFather](https://t.me/BotFather) (`/newbot`) and copy its token, e.g. `123456789:AAE...`.
2. Add the bot to the group or the channel (as an administrator, to post into a channel).
3. Get the ID of the chat: send a message to the group and open `https://api.telegram.org/bot<token>/getUpdates`, the ID is `message.chat.id` (groups and channels have negative IDs, e.g. `-1001234567890`).

## 2. Install the bridge

```bash
composer require symfony/telegram-notifier
```

The transport factory of the bridge is discovered by the extension automatically, there is no service or extension to register. Clear the DI container cache (e.g. `temp/cache`) if the application does not rebuild it automatically.

## 3. Configure the transport

Add a chatter transport, its name (`telegram`) is used to select it. The token consists of the bot ID (`user`) and the secret (`password`), split at the colon. Keep the token in a local configuration file which is not versioned:

```neon
notifier:
	chatter:
		transports:
			telegram:
				scheme: telegram
				user: "123456789" # Bot ID, the part of the token before the colon
				password: your-bot-secret # The part of the token after the colon
				options:
					channel: "-1001234567890" # Chat ID
```

The same transport as a DSN string: `telegram://123456789:your-bot-secret@default?channel=-1001234567890`.

Requests to Telegram are sent by the PSR-18 HTTP client of the application, see [HTTP client](../README.md#http-client).

## 4. Send messages

Notifications are sent to Telegram by the channel policy (`chat/telegram`) or by their channels. The message is the subject of the notification. The bridge sends texts as [MarkdownV2](https://core.telegram.org/bots/api#markdownv2-style) and escapes them, unless the message sets another parse mode by Telegram options of the bridge:

```neon
notifier:
	channelPolicy:
		high: [chat/telegram]
```

```php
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
```

A failure (invalid token, unknown chat, …) throws `Symfony\Component\Notifier\Exception\TransportException` with the error returned by Telegram and is listed by the Tracy panel.
