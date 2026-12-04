<?php declare(strict_types=1);

use Bench\Support\BenchProvider;
use STDW\Bench\Scenario;
use STDW\Container\Container;
use STDW\Container\ServiceManager;

return [
    'container.set' => Scenario::make(
        iterations: 10_000,
        warmup: 0,
        setup: static fn (): Container => new Container(),
        run: static function (Container $container, int $i): void {
            $container->set("service_{$i}", static fn (): object => new stdClass());
        },
    ),
    'container.has' => Scenario::make(
        iterations: 10_000,
        setup: static function (): Container {
            $container = new Container();

            for ($i = 0; $i < 1000; $i++) {
                $container->set("service_{$i}", static fn (): object => new stdClass());
            }

            return $container;
        },
        run: static fn (Container $container, int $i): bool => $container->has("service_{$i}"),
    ),
    'container.bind_resolve' => Scenario::make(
        iterations: 10_000,
        warmup: 0,
        setup: static fn (): Container => new Container(),
        run: static function (Container $container, int $i): object {
            $container->bind("service_{$i}", static fn (): object => new stdClass());

            return $container->get("service_{$i}");
        },
    ),
    'container.singleton_resolve' => Scenario::make(
        iterations: 10_000,
        warmup: 0,
        setup: static fn (): Container => new Container(),
        run: static function (Container $container, int $i): object {
            $container->singleton("service_{$i}", static fn (): object => new stdClass());

            return $container->get("service_{$i}");
        },
    ),
    'container.singleton_cached' => Scenario::make(
        iterations: 100_000,
        setup: static function (): Container {
            $container = new Container();
            $container->singleton('service', static fn (): object => new stdClass());
            $container->get('service');

            return $container;
        },
        run: static fn (Container $container, int $i): object => $container->get('service'),
    ),
    'container.make' => Scenario::make(
        iterations: 10_000,
        setup: static fn (): Container => new Container(),
        run: static fn (Container $container, int $i): object => $container->make(stdClass::class),
    ),
    'service_manager.register' => Scenario::make(
        iterations: 1,
        samples: 5,
        warmup: 0,
        setup: static function (): ServiceManager {
            $manager = new ServiceManager();
            $manager->add(new BenchProvider(new Container()));

            return $manager;
        },
        run: static fn (ServiceManager $manager, int $i): mixed => $manager->register(),
    ),
    'service_manager.boot' => Scenario::make(
        iterations: 1,
        samples: 5,
        warmup: 0,
        setup: static function (): ServiceManager {
            $manager = new ServiceManager();
            $manager->add(new BenchProvider(new Container()));

            return $manager;
        },
        run: static fn (ServiceManager $manager, int $i): mixed => $manager->boot(),
    ),
    'service_manager.terminate' => Scenario::make(
        iterations: 1,
        samples: 5,
        warmup: 0,
        setup: static function (): ServiceManager {
            $manager = new ServiceManager();
            $manager->add(new BenchProvider(new Container()));

            return $manager;
        },
        run: static fn (ServiceManager $manager, int $i): mixed => $manager->terminate(),
    ),
];
