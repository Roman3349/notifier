<?php declare(strict_types = 1);

use Contributte\Notifier\DI\NotifierExtension;
use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\ContainerBuilder;
use Contributte\Tester\Utils\Liberator;
use Nette\DI\Compiler;
use Tester\Assert;
use Tests\Toolkit\Containers;
use Tracy\Bar;
use Tracy\Bridges\Nette\TracyExtension;
use Tracy\Debugger;

require_once __DIR__ . '/../../bootstrap.php';

// Panel is enabled in the debug mode by default and added to the Tracy bar of Debugger
Toolkit::test(static function (): void {
	$container = Containers::create('', debugMode: true);
	$container->initialize();

	Assert::true($container->hasService('notifier.tracy.logger'));
	Assert::true(in_array($container->getService('notifier.tracy.panel'), Liberator::of(Debugger::getBar())->panels, true));
});

// Panel is disabled in the production mode by default
Toolkit::test(static function (): void {
	$container = Containers::create('');

	Assert::false($container->hasService('notifier.tracy.logger'));
	Assert::false($container->hasService('notifier.tracy.panel'));
});

// Panel is disabled in the console mode by default
Toolkit::test(static function (): void {
	$container = Containers::create('', debugMode: true, consoleMode: true);

	Assert::false($container->hasService('notifier.tracy.panel'));
});

// Panel can be disabled in the debug mode
Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		debug:
			panel: false
	', debugMode: true);

	Assert::false($container->hasService('notifier.tracy.panel'));
});

// Panel is added to the Tracy bar service
Toolkit::test(static function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(static function (Compiler $compiler): void {
			$compiler->addConfig(['parameters' => ['debugMode' => true, 'consoleMode' => false]]);
			$compiler->addExtension('tracy', new TracyExtension(true));
			$compiler->addExtension('notifier', new NotifierExtension());
		})
		->build();
	$container->initialize();

	$bar = $container->getByType(Bar::class);
	Assert::true(in_array($container->getService('notifier.tracy.panel'), Liberator::of($bar)->panels, true));
});
