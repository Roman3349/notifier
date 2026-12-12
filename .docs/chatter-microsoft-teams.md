# Microsoft Teams

Sending notifications to a Microsoft Teams channel by a Workflows webhook. See [Chat and SMS services](../README.md#chat-and-sms-services) for other services.

## 1. Create a webhook

1. In the channel, open *Workflows* and create a workflow from the *Send webhook alerts to a channel* template, see [Send messages in Teams using incoming webhooks](https://support.microsoft.com/en-us/workflows/send-messages-in-teams-using-incoming-webhooks).
2. Copy the URL of the workflow, e.g. `https://default123.45.environment.api.powerplatform.com:443/powerautomate/automations/direct/workflows/678/triggers/manual/paths/invoke?api-version=1&sp=%2Ftriggers%2Fmanual%2Frun&sv=1.0&sig=SIGNATURE`.

Office 365 connectors (`outlook.office.com/webhookb2/...` URLs) do not work anymore.

## 2. Install the bridge

```bash
composer require symfony/microsoft-teams-notifier
```

Workflows respond with HTTP 202, which the bridge accepts since the versions 7.4.14 and 8.0.14, older versions throw a `TransportException` although the message has been sent.

The transport factory of the bridge is discovered by the extension automatically, there is no service or extension to register. Clear the DI container cache (e.g. `temp/cache`) if the application does not rebuild it automatically.

## 3. Configure the transport

Add a chatter transport, its name (`teams`) is used to select it. Split the URL into the host, the path and the query options, the options are appended to the path by the bridge. The signature (`sig`) is a secret, keep it in a local configuration file which is not versioned:

```neon
notifier:
	chatter:
		transports:
			teams:
				scheme: microsoftteams
				host: default123.45.environment.api.powerplatform.com
				path: /powerautomate/automations/direct/workflows/678/triggers/manual/paths/invoke
				options:
					api-version: "1"
					sp: /triggers/manual/run
					sv: "1.0"
					sig: your-signature
```

The same transport as a DSN string is the URL of the workflow with the `microsoftteams://` scheme instead of `https://`.

Requests to Microsoft Teams are sent by the PSR-18 HTTP client of the application, see [HTTP client](../README.md#http-client).

## 4. Send messages

Notifications are sent to Microsoft Teams by the channel policy (`chat/teams`) or by their channels. The bridge sends the subject of the notification as a message card. A chat message can be formatted by Microsoft Teams options of the bridge:

```neon
notifier:
	channelPolicy:
		high: [chat/teams]
```

```php
use Symfony\Component\Notifier\Bridge\MicrosoftTeams\MicrosoftTeamsOptions;
use Symfony\Component\Notifier\ChatterInterface;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\NotifierInterface;

final class TeamsOrderNotifier
{

	public function __construct(
		private readonly NotifierInterface $notifier,
		private readonly ChatterInterface $chatter,
	)
	{
	}

	/**
	 * Sends the notification to Microsoft Teams by the channel policy for the high importance
	 */
	public function notifyShipped(string $orderId): void
	{
		$notification = (new Notification(sprintf('Order %s has been shipped', $orderId)))
			->importance(Notification::IMPORTANCE_HIGH);
		$this->notifier->send($notification);
	}

	/**
	 * Sends a chat message with a title and a theme color
	 */
	public function notifyShippedFormatted(string $orderId): void
	{
		$options = (new MicrosoftTeamsOptions())
			->title(sprintf('Order %s', $orderId))
			->text('The order has been shipped.')
			->themeColor('#2ECC71');
		$this->chatter->send((new ChatMessage(sprintf('Order %s has been shipped', $orderId), $options))->transport('teams'));
	}

}
```

A failure (invalid signature, deleted workflow, …) throws `Symfony\Component\Notifier\Exception\TransportException` with the error returned by Microsoft Teams and is listed by the Tracy panel.
