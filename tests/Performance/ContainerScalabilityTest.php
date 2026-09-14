<?php

    use STDW\Container\Container;
    use Tests\Support\PerformanceHelper;


    /**
     * @dataProvider serviceProvider
     */
    it('handles N services efficiently', function (int $count) {
        $result = PerformanceHelper::benchmark(function () use ($count) {
            $container = new Container();

            for ($i = 0; $i < $count; $i++) {
                $container->singleton("service_{$i}", \stdClass::class);
            }

            for ($i = 0; $i < $count; $i++) {
                $container->get("service_{$i}");
            }
        }, 1);

        $maxTime = match (true) {
            $count <= 10     => 0.05,
            $count <= 100    => 0.5,
            $count <= 1_000  => 1.0,
            $count <= 10_000 => 3.0,
            default          => 5.0,
        };

        expect($result['time'])->toBeLessThan($maxTime);
    })->with('serviceProvider');


    dataset('serviceProvider', [
        '10 services'     => [10],
        '100 services'    => [100],
        '1000 services'   => [1_000],
        '10000 services'  => [10_000],
    ]);
