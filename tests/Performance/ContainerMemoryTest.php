<?php

    use STDW\Container\Container;
    use Tests\Support\PerformanceHelper;


    it('has low memory footprint with few services', function () {
        $container = new Container();

        for ($i = 0; $i < 10; $i++) {
            $container->singleton("service_{$i}", \stdClass::class);
        }

        $memoryBefore = memory_get_usage();

        for ($i = 0; $i < 10; $i++) {
            $container->get("service_{$i}");
        }

        $memoryAfter = memory_get_usage();
        $used = $memoryAfter - $memoryBefore;

        expect($used)->toBeLessThan(1024 * 5);
    });


    it('has low memory footprint with many services', function () {
        $container = new Container();

        for ($i = 0; $i < 1_000; $i++) {
            $container->singleton("service_{$i}", \stdClass::class);
        }

        $memoryBefore = memory_get_usage();

        for ($i = 0; $i < 1_000; $i++) {
            $container->get("service_{$i}");
        }

        $memoryAfter = memory_get_usage();
        $used = $memoryAfter - $memoryBefore;

        expect($used)->toBeLessThan(1024 * 50);
    });


    it('reuses singleton instances without memory growth', function () {
        $container = new Container();
        $container->singleton('shared', \stdClass::class);

        $container->get('shared');

        $memoryBefore = memory_get_usage();

        for ($i = 0; $i < 10_000; $i++) {
            $container->get('shared');
        }

        $memoryAfter = memory_get_usage();
        $growth = $memoryAfter - $memoryBefore;

        expect($growth)->toBeLessThan(1024);
    });
