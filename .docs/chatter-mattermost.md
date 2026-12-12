# Mattermost

Sending notifications to a Mattermost channel by a bot account. See [Chat and SMS services](../README.md#chat-and-sms-services) for other services.

## 1. Create a bot account

1. Enable bot accounts in the *System Console* (*Integrations* → *Bot Accounts*) of the Mattermost server.
2. Create a bot in *Integrations* → *Bot Accounts* → *Add Bot Account* and copy its access token.
3. Add the bot to the team and to the channel the notifications are sent to.
4. Get the ID of the channel: *View Info* of the channel (the ID is not its name).

## 2. Install the bridge

```bash
composer require symfony/mattermost-notifier
```

The transport factory of the bridge is discovered by the extension automatically, there is no service or extension to register. Clear the DI container cache (e.g. `temp/cache`) if the application does not rebuild it automatically.

## 3. Configure the transport

Add a chatter transport, its name (`mattermost`) is used to select it. The host is the host of your Mattermost server, the path its sub-path (if any). Keep the token in a local configuration file which is not versioned:

```neon
notifier:
	chatter:
		transports:
			mattermost:
				scheme: mattermost
				host: mattermost.example.com
				user: your-bot-access-token
				options:
					channel: your-channel-id # Channel ID
```

The same transport as a DSN string: `mattermost://your-bot-access-token@mattermost.example.com?channel=your-channel-id`.

Requests to Mattermost are sent by the PSR-18 HTTP client of the application, see [HTTP client](../README.md#http-client).

## 4. Send messages

Notifications are sent to Mattermost by the channel policy (`chat/mattermost`) or by their channels. The message is the subject of the notification. A chat message can be sent to another channel by Mattermost options of the bridge:

```neon
notifier:
	channelPolicy:
		high: [chat/mattermost]
```

```php
use Symfony\Component\Notifier\Bridge\Mattermost\MattermostOptions;
use Symfony\Component\Notifier\ChatterInterface;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\NotifierInterface;

final class MattermostOrderNotifier
{

	public function __construct(
		private readonly NotifierInterface $notifier,
		private readonly ChatterInterface $chatter,
	)
	{
	}

	/**
	 * Sends the notification to Mattermost by the channel policy for the high importance
	 */
	public function notifyShipped(string $orderId): void
	{
		$notification = (new Notification(sprintf('Order %s has been shipped', $orderId)))
			->importance(Notification::IMPORTANCE_HIGH);
		$this->notifier->send($notification);
	}

	/**
	 * Sends a chat message to another channel
	 */
	public function notifyShippedTo(string $orderId, string $channelId): void
	{
		$options = (new MattermostOptions())->recipient($channelId);
		$this->chatter->send((new ChatMessage(sprintf('Order **%s** has been shipped', $orderId), $options))->transport('mattermost'));
	}

}
```

A failure (invalid token, the bot not added to the channel, …) throws `Symfony\Component\Notifier\Exception\TransportException` with the error returned by Mattermost and is listed by the Tracy panel.
