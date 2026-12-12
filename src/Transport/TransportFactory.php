<?php declare(strict_types = 1);

namespace Contributte\Notifier\Transport;

use ArgumentCountError;
use ReflectionClass;
use SensitiveParameter;
use Symfony\Component\Notifier\Transport;
use Symfony\Component\Notifier\Transport\NullTransportFactory;
use Symfony\Component\Notifier\Transport\TransportFactoryInterface;
use Symfony\Component\Notifier\Transport\Transports;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use TypeError;

/**
 * Creates notifier transports from DSNs
 *
 * Uses the given (custom) transport factories first, then factories of all installed Symfony Notifier bridges.
 */
final class TransportFactory
{

	private Transport|null $transport = null;

	/**
	 * @param list<TransportFactoryInterface> $factories Custom transport factories
	 * @param list<string>|null $bridgeFactoryClasses Transport factory classes of Symfony Notifier bridges, all known by Symfony Notifier by default
	 */
	public function __construct(
		private readonly array $factories = [],
		private readonly EventDispatcherInterface|null $dispatcher = null,
		private readonly HttpClientInterface|null $client = null,
		private readonly array|null $bridgeFactoryClasses = null,
	)
	{
	}

	/**
	 * Returns transport factory classes of all Symfony Notifier bridges known by the installed Symfony Notifier
	 *
	 * @return list<string>
	 */
	public static function getBridgeFactoryClasses(): array
	{
		// The list is a private constant of Symfony Notifier, bridges are not discovered if it is renamed
		$transport = new ReflectionClass(Transport::class);
		if (!$transport->hasConstant('FACTORY_CLASSES')) {
			return [];
		}

		/** @var list<string> $classes */
		$classes = $transport->getConstant('FACTORY_CLASSES');

		return $classes;
	}

	/**
	 * @param array<string, string> $dsns Transport DSNs indexed by transport name
	 */
	public function fromStrings(#[SensitiveParameter] array $dsns): Transports
	{
		return $this->getTransport()->fromStrings($dsns);
	}

	/**
	 * @return list<TransportFactoryInterface>
	 */
	public function getFactories(): array
	{
		$factories = $this->factories;

		foreach ($this->bridgeFactoryClasses ?? self::getBridgeFactoryClasses() as $class) {
			if (!class_exists($class)) {
				continue;
			}

			try {
				$factory = new $class($this->dispatcher, $this->client);
			} catch (ArgumentCountError | TypeError) {
				// Factories with other dependencies (e.g. FakeChat and FakeSms bridges of Symfony 7.0 need a mailer) cannot be created here
				continue;
			}

			if ($factory instanceof TransportFactoryInterface) {
				$factories[] = $factory;
			}
		}

		$factories[] = new NullTransportFactory($this->dispatcher, $this->client);

		return $factories;
	}

	private function getTransport(): Transport
	{
		return $this->transport ??= new Transport($this->getFactories());
	}

}
