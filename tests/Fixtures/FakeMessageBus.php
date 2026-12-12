<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\StampInterface;

final class FakeMessageBus implements MessageBusInterface
{

	/** @var list<object> */
	public array $messages = [];

	/**
	 * @param array<StampInterface> $stamps
	 */
	public function dispatch(object $message, array $stamps = []): Envelope
	{
		$this->messages[] = $message;

		return new Envelope($message, $stamps);
	}

}
