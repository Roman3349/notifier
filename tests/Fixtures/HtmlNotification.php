<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Contributte\Notifier\Mail\MailNotification;
use Nette\Mail\Message;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\EmailRecipientInterface;

final class HtmlNotification extends Notification implements MailNotification
{

	public function asMailMessage(EmailRecipientInterface $recipient, string|null $transport = null): Message
	{
		return (new Message())
			->addTo($recipient->getEmail())
			->setSubject($this->getSubject())
			->setHtmlBody('<p>' . htmlspecialchars($this->getContent()) . '</p>');
	}

}
