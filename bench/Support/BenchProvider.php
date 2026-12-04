<?php declare(strict_types=1);

namespace Bench\Support;

use STDW\Contract\Container\ServiceProviderAbstract;

final class BenchProvider extends ServiceProviderAbstract
{
    public function register(): void
    { }

    public function boot(): void
    { }

    public function terminate(): void
    { }
}
