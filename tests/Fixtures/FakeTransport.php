<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use RuntimeException;
use Symfony\Component\Notifier\Message\MessageInterface;
use Symfony\Component\Notifier\Message\SentMessage;
use Symfony\Component\Notifier\Transport\AbstractTransport;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class FakeTransport extends AbstractTransport
{

	/** @var list<MessageInterface> */
	public static array $messages = [];

	public function __construct(
		private readonly string $name,
		private readonly bool $fail = false,
		EventDispatcherInterface|null $dispatcher = null,
	)
	{
		parent::__construct(null, $dispatcher);
	}

	public function __toString(): string
	{
		return 'fake://' . $this->name;
	}

	public function supports(MessageInterface $message): bool
	{
		return true;
	}

	protected function doSend(MessageInterface $message): SentMessage
	{
		if ($this->fail) {
			throw new RuntimeException('Sending has failed.');
		}

		self::$messages[] = $message;
		$sentMessage = new SentMessage($message, (string) $this);
		$sentMessage->setMessageId('fake-' . count(self::$messages));

		return $sentMessage;
	}

}
