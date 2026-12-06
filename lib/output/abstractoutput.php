<?php

namespace Sprint\Migration\Output;

use Psr\Log\LoggerInterface;
use Sprint\Migration\Helpers\ArrayHelper;
use Throwable;

abstract class AbstractOutput implements OutputInterface
{
    public function __construct(
        private readonly ?LoggerInterface $logger = null,
        private readonly OutputMode $mode = OutputMode::Normal,
    ) {}

    abstract protected function writeMessage(string $msg, string $type): void;

    abstract protected function writeProgress(string $msg, int $val, int $total): void;

    public function outDebug(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        if ($this->mode->allows('debug')) {
            $this->writeMessage($msg, 'debug');
        }

        $this->logger?->debug($msg);
    }

    public function outProgress(string $msg, int $val, int $total): void
    {
        if ($this->mode->allows('debug')) {
            $this->writeProgress($msg, $val, $total);
        }

        $this->logger?->debug("$msg: $val / $total");
    }


    public function outInfo(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        if ($this->mode->allows('info')) {
            $this->writeMessage($msg, 'info');
        }

        $this->logger?->info($msg);
    }

    public function outResult(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        if ($this->mode->allows('result')) {
            $this->writeMessage($msg, 'result');
        }

        $this->logger?->info($msg);
    }

    public function outSuccess(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        if ($this->mode->allows('success')) {
            $this->writeMessage($msg, 'success');
        }

        $this->logger?->notice($msg);
    }

    public function outNotice(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        if ($this->mode->allows('notice')) {
            $this->writeMessage($msg, 'notice');
        }

        $this->logger?->notice($msg);
    }

    public function outWarning(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        if ($this->mode->allows('warning')) {
            $this->writeMessage($msg, 'warning');
        }

        $this->logger?->warning($msg);
    }


    public function outError(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        if ($this->mode->allows('error')) {
            $this->writeMessage($msg, 'error');
        }

        $this->logger?->error($msg);
    }

    public function outException(?Throwable $exception = null): void
    {
        if (!$exception) {
            return;
        }

        $this->outError(
            "[%s] %s (%s) in %s:%d",
            get_class($exception),
            $exception->getMessage(),
            $exception->getCode(),
            $this->makeRelative($exception->getFile(), 2),
            $exception->getLine(),
        );
    }

    public function outDiff(array $exists, array $fields): void
    {
        if (!$this->mode->allows('debug')) {
            return;
        }

        $from = ArrayHelper::makeFlatArray($exists);
        $to = ArrayHelper::makeFlatArray($fields);

        foreach (array_merge($from, $to) as $k => $v) {
            if (isset($from[$k]) && isset($to[$k])) {
                if ($from[$k] !== $to[$k]) {
                    $this->print('%s: [red]"%s"[/] [label:green]->[/] [green]"%s"[/]',
                        $k,
                        $this->truncateText($from[$k]),
                        $this->truncateText($to[$k]),
                    );
                }
            } elseif (isset($from[$k])) {
                $this->print('%s: [red]"%s"[/]', $k, $this->truncateText($from[$k]));
            } elseif (isset($to[$k])) {
                $this->print('%s: [green]"%s"[/]', $k, $this->truncateText($to[$k]));
            }
        }
    }

    public function print(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        $this->writeMessage($msg, 'debug');
    }

    protected function resolve(string $msg, array $vars): string
    {
        return $vars ? vsprintf($msg, $vars) : $msg;
    }

    private function makeRelative(string $path, int $depth = 0): string
    {
        $chunks = explode(DIRECTORY_SEPARATOR, $path);
        $chunks = array_slice($chunks, -($depth + 1));

        return '.../' . implode('/', $chunks);
    }

    private function truncateText(string $text): string
    {
        $len = mb_strlen($text);
        if ($len < 100) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, 100), '.') . '...';
    }
}
