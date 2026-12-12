<?php declare(strict_types = 1);

namespace Tests\Toolkit;

use Contributte\Messenger\DI\MessengerExtension;
use Contributte\Notifier\DI\NotifierExtension;
use Contributte\Tester\Utils\ContainerBuilder;
use Nette\DI\Compiler;
use Nette\DI\Container;
use Tester\FileMock;

final class Containers
{

	/**
	 * Builds a DI container with the notifier extension (and the Messenger extension if requested)
	 */
	public static function create(string $neon, bool $debugMode = false, bool $messenger = false, bool $consoleMode = false): Container
	{
		return ContainerBuilder::of()
			->withCompiler(static function (Compiler $compiler) use ($neon, $debugMode, $messenger, $consoleMode): void {
				$compiler->addConfig(['parameters' => ['debugMode' => $debugMode, 'consoleMode' => $consoleMode]]);
				if ($messenger) {
					$compiler->addExtension('messenger', new MessengerExtension());
				}

				$compiler->addExtension('notifier', new NotifierExtension());
				$compiler->loadConfig(FileMock::create($neon, 'neon'));
			})
			->build();
	}

}
