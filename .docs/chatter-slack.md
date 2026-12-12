# Slack

Sending notifications to a Slack channel by a Slack app. See [Chat and SMS services](../README.md#chat-and-sms-services) for other services.

## 1. Create a Slack app

1. Create an app at [api.slack.com/apps](https://api.slack.com/apps) (*From scratch*) in your workspace.
2. In *OAuth & Permissions*, add the `chat:write` bot token scope and install the app to the workspace.
3. Copy the *Bot User OAuth Token*, it begins with `xoxb-`.
4. Invite the app to the channel the notifications are sent to: `/invite @YourApp` in the channel.

## 2. Install the bridge

```bash
composer require symfony/slack-notifier
```

The bridge brings `symfony/http-client` with it. Its transport factory is discovered by the extension automatically (the extension uses the factories of all installed bridges), so there is no service or extension to register. Clear the DI container cache (e.g. `temp/cache`) if the application does not rebuild it automatically, e.g. in the production mode.

## 3. Configure the transport

Add a chatter transport, its name (`slack`) is used to select it. Write the DSN as a structure, so the token does not have to be URL encoded, and keep the token in a local configuration file which is not versioned:

```neon
notifier:
	chatter:
		transports:
			slack:
				scheme: slack
				user: xoxb-your-bot-token # Bot User OAuth Token
				options:
					channel: orders # Channel name or ID
```

The same transport as a DSN string: `slack://xoxb-your-bot-token@default?channel=orders`. More Slack channels need more transports, e.g. `slackAlerts` with `channel: alerts`. In development, a transport with the same name can be replaced by `null://null`, so nothing is sent (the messages are still listed by the Tracy panel).

Requests to Slack are sent by the PSR-18 HTTP client of the application (e.g. Guzzle of contributte/guzzlette), see [HTTP client](../README.md#http-client).

## 4. Send messages

Notifications are sent to Slack by the channel policy or by their channels, `chat/slack` selects the `slack` transport of the `chat` channel (`chat` alone uses the first chatter transport):

```neon
notifier:
	channelPolicy:
		high: [chat/slack]
		medium: [chat/slack]
```

The Slack bridge formats a notification as blocks with its subject, content and exception. A chat message sent by the chatter can be formatted by Slack options of the bridge:

```php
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
```

A failure (invalid token, the app not invited to the channel, …) throws `Symfony\Component\Notifier\Exception\TransportException` with the error returned by Slack, e.g. `not_in_channel`, and is listed by the Tracy panel.
