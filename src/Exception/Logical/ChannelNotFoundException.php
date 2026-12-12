<?php declare(strict_types = 1);

namespace Contributte\Notifier\Exception\Logical;

use Contributte\Notifier\Exception\LogicalException;
use Psr\Container\NotFoundExceptionInterface;

final class ChannelNotFoundException extends LogicalException implements NotFoundExceptionInterface
{

}
