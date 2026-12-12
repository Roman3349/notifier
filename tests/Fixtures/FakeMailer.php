<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Nette\Mail\Mailer;
use Nette\Mail\Message;

final class FakeMailer implements Mailer
{

	/** @var list<Message> */
	public array $messages = [];

	public function send(Message $mail): void
	{
		$this->messages[] = $mail;
	}

}
