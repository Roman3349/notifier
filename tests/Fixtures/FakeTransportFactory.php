<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\Notifier\Transport\AbstractTransportFactory;
use Symfony\Component\Notifier\Transport\Dsn;
use Symfony\Component\Notifier\Transport\TransportInterface;

final class FakeTransportFactory extends AbstractTransportFactory
{

	/** @var list<Dsn> */
	public static array $dsns = [];

	public function create(Dsn $dsn): TransportInterface
	{
		self::$dsns[] = $dsn;

		return new FakeTransport($dsn->getHost(), $dsn->getOption('fail') === '1', $this->dispatcher);
	}

	/**
	 * @return list<string>
	 */
	protected function getSupportedSchemes(): array
	{
		return ['fake'];
	}

}
