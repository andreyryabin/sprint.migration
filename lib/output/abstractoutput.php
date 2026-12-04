<?php

namespace Sprint\Migration\Output;

use Psr\Log\LoggerInterface;
use Sprint\Migration\Helpers\ArrayHelper;
use Throwable;

abstract class AbstractOutput implements OutputInterface
{
    public function __construct(private readonly ?LoggerInterface $logger = null) {}

    public function out(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        $this->writeMessage($msg, '');

        $this->logger?->debug($msg);
    }

    public function print(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        $this->writeMessage($msg, '');
    }

    protected function resolve(string $msg, array $vars): string
    {
        return $vars ? vsprintf($msg, $vars) : $msg;
    }

    abstract protected function writeMessage(string $msg, string $type): void;

    public function outProgress(string $msg, int $val, int $total): void
    {
        $this->writeProgress($msg, $val, $total);

        $this->logger?->debug("$msg: $val / $total");
    }

    abstract protected function writeProgress(string $msg, int $val, int $total): void;

    public function outInfo(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        $this->writeMessage($msg, 'info');

        $this->logger?->info($msg);
    }

    public function outSuccess(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        $this->writeMessage($msg, 'success');

        $this->logger?->notice($msg);
    }

    public function outNotice(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        $this->writeMessage($msg, 'notice');

        $this->logger?->notice($msg);
    }

    public function outError(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        $this->writeMessage($msg, 'error');

        $this->logger?->error($msg);
    }

    public function outDiff(array $exists, array $fields): void
    {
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

    public function outException(?Throwable $exception = null): void
    {
        if (!$exception) {
            return;
        }

        $this->outWarning(
            "[%s] %s (%s) in %s:%d",
            get_class($exception),
            $exception->getMessage(),
            $exception->getCode(),
            $this->makeRelative($exception->getFile(), 2),
            $exception->getLine(),
        );
    }

    public function outWarning(string $msg, ...$vars): void
    {
        $msg = $this->resolve($msg, $vars);

        $this->writeMessage($msg, 'warning');

        $this->logger?->warning($msg);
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
