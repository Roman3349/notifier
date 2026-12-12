<?php declare(strict_types = 1);

namespace Tests\Fixtures\Docs;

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
