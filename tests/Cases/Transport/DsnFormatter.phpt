<?php declare(strict_types = 1);

use Contributte\Notifier\Transport\DsnFormatter;
use Contributte\Tester\Toolkit;
use Symfony\Component\Notifier\Transport\Dsn;
use Tester\Assert;

require_once __DIR__ . '/../../bootstrap.php';

Toolkit::test(static function (): void {
	Assert::same('null://default', DsnFormatter::format('null'));
	Assert::same('ntfy://ntfy.example.com:8080/topic', DsnFormatter::format('ntfy', 'ntfy.example.com', port: 8080, path: '/topic'));
	Assert::same('slack://xoxb%2Ftoken@default?channel=%23general', DsnFormatter::format('slack', user: 'xoxb/token', options: ['channel' => '#general', 'unused' => null]));

	$dsn = new Dsn(DsnFormatter::format('smtp', 'example.com', 'user@example.com', 'p@ss:word/?'));
	Assert::same('user@example.com', $dsn->getUser());
	Assert::same('p@ss:word/?', $dsn->getPassword());
	Assert::same('example.com', $dsn->getHost());
});
