<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\Notifier\Transport\Dsn;
use Symfony\Component\Notifier\Transport\TransportFactoryInterface;
use Symfony\Component\Notifier\Transport\TransportInterface;

/**
 * Transport factory not extending AbstractTransportFactory
 */
final class PlainTransportFactory implements TransportFactoryInterface
{

	public function create(Dsn $dsn): TransportInterface
	{
		return new FakeTransport('plain-' . $dsn->getHost());
	}

	public function supports(Dsn $dsn): bool
	{
		return $dsn->getScheme() === 'plain';
	}

}
