<?php

    namespace Tests\Support;

    use Closure;


    class PerformanceHelper
    {
        /** @var int */
        public static int $warmupIterations = 100;


        /**
         * Runs a callable N times and returns timing metrics.
         *
         * @param callable $fn
         * @param int $iterations
         * @return array{time: float, iterations: int, per_op_us: float, ops_per_sec: float}
         */
        public static function benchmark(callable $fn, int $iterations): array
        {
            // Warmup
            for ($i = 0; $i < self::$warmupIterations; $i++) {
                $fn();
            }

            // Measurement
            $start = hrtime(true);

            for ($i = 0; $i < $iterations; $i++) {
                $fn();
            }

            $end = hrtime(true);
            $timeNs = $end - $start;
            $timeSec = $timeNs / 1e9;
            $perOpUs = ($timeNs / $iterations) / 1e3;
            $opsPerSec = $iterations / $timeSec;

            return [
                'time'        => $timeSec,
                'iterations'  => $iterations,
                'per_op_us'   => round($perOpUs, 4),
                'ops_per_sec' => round($opsPerSec, 0),
            ];
        }


        /**
         * Measures memory delta around a callable.
         *
         * @param callable $fn
         * @return int bytes used
         */
        public static function memoryDelta(callable $fn): int
        {
            if (function_exists('gc_mem_caches')) {
                gc_mem_caches();
            }

            $before = memory_get_usage();
            $fn();
            $after = memory_get_usage();

            return $after - $before;
        }


        /**
         * Formats a benchmark result as a human-readable string.
         *
         * @param array{time: float, iterations: int, per_op_us: float, ops_per_sec: float} $result
         * @return string
         */
        public static function format(array $result): string
        {
            return sprintf(
                '%d ops in %.4fs (%.4f μs/op, %s ops/sec)',
                $result['iterations'],
                $result['time'],
                $result['per_op_us'],
                number_format($result['ops_per_sec'], 0)
            );
        }
    }
