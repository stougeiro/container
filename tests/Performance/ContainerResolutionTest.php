<?php

    use STDW\Container\Container;
    use STDW\Contract\Container\ServiceFactoryInterface;
    use STDW\Contract\Container\ContainerInterface;
    use Tests\Support\PerformanceHelper;


    interface PerfServiceInterface {}

    class PerfService implements PerfServiceInterface
    {
        public function __construct(
            public string $value = 'simple'
        ) {}
    }

    class PerfClosureService implements PerfServiceInterface
    {
        public function __construct(
            public string $value = ''
        ) {}
    }

    class PerfFactoryService implements PerfServiceInterface
    {
        public function __construct(
            public string $value = ''
        ) {}
    }

    class PerfFactoryAdapter extends PerfFactoryService implements ServiceFactoryInterface
    {
        public static function factory(ContainerInterface $container): static
        {
            return new static('from_factory');
        }
    }


    $iterations = 10_000;


    it('resolves direct class instantiation quickly', function () use ($iterations) {
        $container = new Container();
        $container->bind(PerfServiceInterface::class, PerfService::class);

        $result = PerformanceHelper::benchmark(
            fn() => $container->get(PerfServiceInterface::class),
            $iterations
        );

        expect($result['per_op_us'])->toBeLessThan(10.0)
            ->and($result['ops_per_sec'])->toBeGreaterThan(10_000);
    });


    it('resolves closure factory quickly', function () use ($iterations) {
        $container = new Container();
        $container->singleton(PerfClosureService::class, function () {
            return new PerfClosureService('from_closure');
        });

        $result = PerformanceHelper::benchmark(
            fn() => $container->get(PerfClosureService::class),
            $iterations
        );

        expect($result['per_op_us'])->toBeLessThan(10.0)
            ->and($result['ops_per_sec'])->toBeGreaterThan(10_000);
    });


    it('resolves ServiceFactoryInterface quickly', function () use ($iterations) {
        $container = new Container();
        $container->singleton(PerfFactoryService::class, PerfFactoryAdapter::class);

        $result = PerformanceHelper::benchmark(
            fn() => $container->get(PerfFactoryService::class),
            $iterations
        );

        expect($result['per_op_us'])->toBeLessThan(10.0)
            ->and($result['ops_per_sec'])->toBeGreaterThan(10_000);
    });


    it('resolves singleton faster than bind on repeat calls', function () use ($iterations) {
        $container = new Container();
        $container->singleton('singleton_service', PerfService::class);
        $container->bind('bind_service', PerfService::class);

        $singletonResult = PerformanceHelper::benchmark(
            fn() => $container->get('singleton_service'),
            $iterations
        );

        $bindResult = PerformanceHelper::benchmark(
            fn() => $container->get('bind_service'),
            $iterations
        );

        expect($singletonResult['per_op_us'])->toBeLessThan($bindResult['per_op_us']);
    });


    it('has minimal overhead compared to direct new', function () use ($iterations) {
        $directResult = PerformanceHelper::benchmark(
            fn() => new PerfService(),
            $iterations
        );

        $container = new Container();
        $container->bind('simple', PerfService::class);

        $containerResult = PerformanceHelper::benchmark(
            fn() => $container->get('simple'),
            $iterations
        );

        $overheadRatio = $containerResult['per_op_us'] / $directResult['per_op_us'];

        expect($overheadRatio)->toBeLessThan(10.0);
    });
