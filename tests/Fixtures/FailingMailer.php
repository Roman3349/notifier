<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Nette\Mail\Mailer;
use Nette\Mail\Message;
use Nette\Mail\SendException;

final class FailingMailer implements Mailer
{

	public function send(Message $mail): void
	{
		throw new SendException('Mail server is not available.');
	}

}
