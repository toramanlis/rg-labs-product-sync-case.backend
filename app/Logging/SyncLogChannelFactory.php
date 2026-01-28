<?php

namespace App\Logging;

use Illuminate\Log\Logger;
use Illuminate\Support\Facades\App;
use Monolog\Level;
use Monolog\Logger as MonologLogger;
use Psr\Log\LoggerInterface;

class SyncLogChannelFactory
{
    public function __invoke(array $config): LoggerInterface
    {
        $level = Level::fromName($config['level'] ?? 'debug');
        $handler = App::make(SyncLogHandler::class, ['level' => $level]);
        $monolog = new MonologLogger('sync');
        $monolog->pushHandler($handler);

        return new Logger($monolog, App::make('log')->getEventDispatcher());
    }
}
