<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Nette\Mail\Mailer;
use Symfony\Component\Notifier\Transport\Dsn;
use Symfony\Component\Notifier\Transport\TransportFactoryInterface;
use Symfony\Component\Notifier\Transport\TransportInterface;

/**
 * Transport factory with other constructor dependencies, like FakeChat and FakeSms bridges of Symfony 7.0
 */
final class MailerTransportFactory implements TransportFactoryInterface
{

	public function __construct(
		private readonly Mailer $mailer,
	)
	{
	}

	public function create(Dsn $dsn): TransportInterface
	{
		return new FakeTransport($dsn->getHost() . '-' . $this->mailer::class);
	}

	public function supports(Dsn $dsn): bool
	{
		return false;
	}

}
