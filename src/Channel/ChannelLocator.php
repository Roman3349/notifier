<?php declare(strict_types = 1);

namespace Contributte\Notifier\Channel;

use Contributte\Notifier\Exception\Logical\ChannelNotFoundException;
use Nette\DI\Container;
use Psr\Container\ContainerInterface;
use Symfony\Component\Notifier\Channel\ChannelInterface;

/**
 * Lazy locator of notifier channels registered in the Nette DI container
 */
final class ChannelLocator implements ContainerInterface
{

	/**
	 * @param array<string, string> $channels Service names indexed by channel names
	 */
	public function __construct(
		private readonly Container $container,
		private readonly array $channels,
	)
	{
	}

	public function get(string $id): ChannelInterface
	{
		if (!isset($this->channels[$id])) {
			throw new ChannelNotFoundException(sprintf('Notifier channel "%s" does not exist (available channels: "%s").', $id, implode('", "', array_keys($this->channels))));
		}

		$channel = $this->container->getService($this->channels[$id]);
		assert($channel instanceof ChannelInterface);

		return $channel;
	}

	public function has(string $id): bool
	{
		return isset($this->channels[$id]);
	}

	/**
	 * @return list<string>
	 */
	public function getChannelNames(): array
	{
		return array_keys($this->channels);
	}

}
