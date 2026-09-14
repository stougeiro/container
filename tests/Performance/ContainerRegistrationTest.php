<?php

    use STDW\Container\Container;
    use Tests\Support\PerformanceHelper;


    it('registers services with set() quickly', function () {
        $iterations = 10_000;

        $result = PerformanceHelper::benchmark(function () use ($iterations) {
            $container = new Container();
            for ($i = 0; $i < $iterations; $i++) {
                $container->set("service_{$i}", \stdClass::class);
            }
        }, 1);

        expect($result['time'])->toBeLessThan(1.0);
    });


    it('registers services with bind() quickly', function () {
        $iterations = 10_000;

        $result = PerformanceHelper::benchmark(function () use ($iterations) {
            $container = new Container();
            for ($i = 0; $i < $iterations; $i++) {
                $container->bind("service_{$i}", \stdClass::class);
            }
        }, 1);

        expect($result['time'])->toBeLessThan(1.0);
    });


    it('registers services with singleton() quickly', function () {
        $iterations = 10_000;

        $result = PerformanceHelper::benchmark(function () use ($iterations) {
            $container = new Container();
            for ($i = 0; $i < $iterations; $i++) {
                $container->singleton("service_{$i}", \stdClass::class);
            }
        }, 1);

        expect($result['time'])->toBeLessThan(1.0);
    });
