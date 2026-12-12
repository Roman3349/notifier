# SMS služba

Sending notifications as SMS messages by [SMS služba](https://www.sms-sluzba.cz). See [Chat and SMS services](../README.md#chat-and-sms-services) for other services.

## 1. Create an account

1. Register at [sms-sluzba.cz](https://www.sms-sluzba.cz) and top up the credit.
2. Note the login and the password of the account, the bridge sends messages by its XML API (`apixml30`).

The bridge adds the login and the password to the URL of the API without encoding them, so they must not contain characters which have a special meaning in a URL (e.g. `&`, `#`, `%`, `+`).

## 2. Install the bridge

```bash
composer require symfony/sms-sluzba-notifier
```

The transport factory of the bridge is discovered by the extension automatically, there is no service or extension to register. Clear the DI container cache (e.g. `temp/cache`) if the application does not rebuild it automatically.

## 3. Configure the transport

Add a texter transport, its name (`smsSluzba`) is used to select it. Keep the password in a local configuration file which is not versioned:

```neon
notifier:
	texter:
		transports:
			smsSluzba:
				scheme: sms-sluzba
				user: your-login
				password: your-password
```

The same transport as a DSN string: `sms-sluzba://your-login:your-password@default`.

Requests to SMS služba are sent by the PSR-18 HTTP client of the application, see [HTTP client](../README.md#http-client).

## 4. Send messages

Notifications are sent as SMS messages by the channel policy (`sms/smsSluzba`) or by their channels, to recipients with a phone number. The SMS text is the subject of the notification. An SMS message can be scheduled by SMS služba options of the bridge:

```neon
notifier:
	channelPolicy:
		urgent: [sms/smsSluzba]
```

```php
use DateTime;
use Symfony\Component\Notifier\Bridge\SmsSluzba\SmsSluzbaOptions;
use Symfony\Component\Notifier\Message\SmsMessage;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\NotifierInterface;
use Symfony\Component\Notifier\Recipient\Recipient;
use Symfony\Component\Notifier\TexterInterface;

final class SmsOrderNotifier
{

	public function __construct(
		private readonly NotifierInterface $notifier,
		private readonly TexterInterface $texter,
	)
	{
	}

	/**
	 * Sends the notification as an SMS to the customer by the channel policy for the urgent importance
	 */
	public function notifyShipped(string $orderId, string $phone): void
	{
		$notification = (new Notification(sprintf('Order %s has been shipped', $orderId)))
			->importance(Notification::IMPORTANCE_URGENT);
		$this->notifier->send($notification, new Recipient(phone: $phone));
	}

	/**
	 * Sends an SMS at the given time
	 */
	public function notifyDelivery(string $orderId, string $phone, DateTime $sendAt): void
	{
		$options = (new SmsSluzbaOptions())->sendAt($sendAt);
		$message = new SmsMessage($phone, sprintf('Order %s will be delivered today', $orderId), options: $options);
		$this->texter->send($message->transport('smsSluzba'));
	}

}
```

A failure (invalid login, insufficient credit, …) throws `Symfony\Component\Notifier\Exception\TransportException` with the error returned by SMS služba and is listed by the Tracy panel.
