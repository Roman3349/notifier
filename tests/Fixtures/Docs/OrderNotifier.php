<?php declare(strict_types = 1);

namespace Tests\Fixtures\Docs;

use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Notifier;
use Symfony\Component\Notifier\Recipient\Recipient;

final class OrderNotifier
{

	public function __construct(
		private readonly Notifier $notifier,
	)
	{
	}

	/**
	 * Sends the notification to the chat and to the customer's e-mail
	 */
	public function notifyShipped(string $orderId, string $customerEmail): void
	{
		$notification = (new Notification(sprintf('Order %s has been shipped', $orderId), ['chat', 'email']))
			->content(sprintf('Order %s is on its way.', $orderId));
		$this->notifier->send($notification, new Recipient($customerEmail));
	}

	/**
	 * Sends the notification to the admin recipients by the channels of the channel policy for the urgent importance
	 */
	public function notifyPaymentFailed(string $orderId): void
	{
		$notification = (new Notification(sprintf('Payment of order %s has failed', $orderId)))
			->importance(Notification::IMPORTANCE_URGENT);
		$this->notifier->send($notification, ...$this->notifier->getAdminRecipients());
	}

}
