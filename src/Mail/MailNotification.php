<?php declare(strict_types = 1);

namespace Contributte\Notifier\Mail;

use Nette\Mail\Message;
use Symfony\Component\Notifier\Recipient\EmailRecipientInterface;

/**
 * Notification which creates its own e-mail message (e.g. with an HTML body rendered by Latte)
 *
 * The recipient is added by the notification itself, the sender is added by the channel if it is not set.
 */
interface MailNotification
{

	public function asMailMessage(EmailRecipientInterface $recipient, string|null $transport = null): Message|null;

}
