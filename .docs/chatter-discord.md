# Discord

Sending notifications to a Discord channel by a webhook. See [Chat and SMS services](../README.md#chat-and-sms-services) for other services.

## 1. Create a webhook

1. Open *Edit Channel* → *Integrations* → *Webhooks* of the channel and create a webhook.
2. Copy its URL: `https://discord.com/api/webhooks/<webhook ID>/<token>`.

## 2. Install the bridge

```bash
composer require symfony/discord-notifier
```

The transport factory of the bridge is discovered by the extension automatically, there is no service or extension to register. Clear the DI container cache (e.g. `temp/cache`) if the application does not rebuild it automatically.

## 3. Configure the transport

Add a chatter transport, its name (`discord`) is used to select it. The webhook ID and the token are the parts of the webhook URL. Keep the token in a local configuration file which is not versioned:

```neon
notifier:
	chatter:
		transports:
			discord:
				scheme: discord
				user: your-webhook-token # The last part of the webhook URL
				options:
					webhook_id: "1234567890" # The part of the webhook URL before the token
```

The same transport as a DSN string: `discord://your-webhook-token@default?webhook_id=1234567890`.

Requests to Discord are sent by the PSR-18 HTTP client of the application, see [HTTP client](../README.md#http-client).

## 4. Send messages

Notifications are sent to Discord by the channel policy (`chat/discord`) or by their channels. The message is the subject of the notification. A chat message can contain embeds by Discord options of the bridge:

```neon
notifier:
	channelPolicy:
		high: [chat/discord]
```

```php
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
```

A failure (invalid token, deleted webhook, …) throws `Symfony\Component\Notifier\Exception\TransportException` with the error returned by Discord and is listed by the Tracy panel.
