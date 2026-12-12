<?php declare(strict_types = 1);

use Contributte\Notifier\Exception\LogicalException;
use Contributte\Tester\Toolkit;
use Tester\Assert;
use Tests\Toolkit\ClassHider;
use Tests\Toolkit\Containers;

require_once __DIR__ . '/../../bootstrap.php';

ClassHider::hide(['Tracy\\', 'Contributte\\Messenger\\', 'Nette\\Mail\\']);

// Panel is disabled by default without Tracy
Toolkit::test(static function (): void {
	$container = Containers::create('', debugMode: true);

	Assert::false($container->hasService('notifier.tracy.panel'));
});

// Panel cannot be enabled without Tracy
Toolkit::test(static function (): void {
	Assert::exception(static fn () => Containers::create('
	notifier:
		debug:
			panel: true
	'), LogicalException::class, 'Notifier Tracy panel requires tracy/tracy, install it or disable the panel.');
});

// Messenger integration cannot be enabled without contributte/messenger
Toolkit::test(static function (): void {
	Assert::exception(static fn () => Containers::create('
	notifier:
		messenger:
			enabled: true
	'), LogicalException::class, 'Notifier Messenger integration requires contributte/messenger, install it or disable the integration.');
});

// E-mail channel cannot be enabled without nette/mail
Toolkit::test(static function (): void {
	Assert::exception(static fn () => Containers::create('
	notifier:
		mail:
			enabled: true
	'), LogicalException::class, 'Notifier e-mail channel requires nette/mail, install it or disable the channel.');
});
