<?php

    use STDW\Contract\Container\ContainerInterface;
    use STDW\Contract\Container\ServiceFactoryInterface;

    use STDW\Container\Container;
    use STDW\Container\Exception\NotFoundException;
    use STDW\Container\Exception\ContainerException;


    interface FooInterface
    { }

    class Foo implements FooInterface
    {
        public function __construct(
            public string $value = '')
        {}
    }

    class Bar implements FooInterface
    {
        public function __construct(
            public string $value = '')
        {}
    }

    class BarService extends Bar implements ServiceFactoryInterface
    {
        public static function factory(ContainerInterface $container): static
        {
            return new static('factory');
        }
    }

    class BrokenFactory implements ServiceFactoryInterface
    {
        public static function factory(ContainerInterface $container): static
        {
            throw new RuntimeException('boom');
        }
    }

    class BrokenImplementation implements FooInterface
    {
        public function __construct(
            public string $value)
        {}
    }


    /** 11 - set()
     */
    it('registers a service using set()', function () {
        $container = new Container();
        $container->set(FooInterface::class, Foo::class);

        expect($container->get(FooInterface::class))->toBeInstanceOf(Foo::class);
    });

    /** 12 - (set) bind()
     */
    it('bind() creates a new instance every time', function () {
        $container = new Container();
        $container->bind(FooInterface::class, Foo::class);

        $a = $container->get(FooInterface::class);
        $b = $container->get(FooInterface::class);

        expect($a)->not->toBe($b);
    });

    /** 13 - (set) singleton()
     */
    it('singleton() returns the same instance', function () {
        $container = new Container();
        $container->singleton(FooInterface::class, Foo::class);

        $a = $container->get(FooInterface::class);
        $b = $container->get(FooInterface::class);

        expect($a)->toBe($b);
    });

    /** 14 - factory()
     */
    it('resolves services using a factory class', function () {
        $container = new Container();
        $container->singleton(FooInterface::class, BarService::class);

        $bar = $container->get(FooInterface::class);

        expect($bar)->toBeInstanceOf(Bar::class)
                    ->and($bar->value)->toBe('factory');
    });

    /** 15 - interface bound to implementation
     */
    it('resolves interface when explicitly bound to implementation', function () {
        $container = new Container();
        $container->singleton(FooInterface::class, Foo::class);

        $foo = $container->get(FooInterface::class);

        expect($foo)->toBeInstanceOf(Foo::class);
    });

    /** 16 - NotFoundException
     */
    it('throws NotFoundException when service is missing', function () {
        $container = new Container();

        expect(fn() => $container->get('missing'))
            ->toThrow(NotFoundException::class);
    });

    /** 17 - interface without binding → NotFoundException
     */
    it('throws NotFoundException when resolving interface without binding', function () {
        $container = new Container();

        expect(fn() => $container->get(FooInterface::class))
            ->toThrow(NotFoundException::class);
    });

    /** 18 - BrokenFactory → ContainerException
     */
    it('wraps factory errors inside ContainerException', function () {
        $container = new Container();
        $container->singleton(FooInterface::class, BrokenFactory::class);

        expect(fn() => $container->get(FooInterface::class))
            ->toThrow(ContainerException::class);
    });

    /** 19 - BrokenImplementation → ContainerException
     */
    it('wraps direct implementation errors inside ContainerException', function () {
        $container = new Container();
        $container->singleton(BrokenImplementation::class);

        expect(fn() => $container->get(BrokenImplementation::class))
            ->toThrow(ContainerException::class);
    });

    /** 20 - set() duplicate → ContainerException
     */
    it('throws ContainerException when setting duplicate identifier', function () {
        $container = new Container();
        $container->set(FooInterface::class, Foo::class);

        expect(fn() => $container->set(FooInterface::class, Bar::class))
            ->toThrow(ContainerException::class);
    });

    /** 21 - singleton cache hit
     */
    it('singleton resolves once and returns cached instance', function () {
        $container = new Container();
        $container->singleton(FooInterface::class, Foo::class);

        $first = $container->get(FooInterface::class);
        $second = $container->get(FooInterface::class);

        expect($first)->toBe($second)
            ->and($first->value)->toBe('');
    });

    /** 22 - set() with shareable=true directly
     */
    it('set() with shareable true behaves as singleton', function () {
        $container = new Container();
        $container->set(FooInterface::class, Foo::class, true);

        $a = $container->get(FooInterface::class);
        $b = $container->get(FooInterface::class);

        expect($a)->toBe($b);
    });

    /** 23 - set() without implementation uses id as class name
     */
    it('set() without implementation uses id as class name', function () {
        $container = new Container();
        $container->set(Foo::class);

        expect($container->get(Foo::class))->toBeInstanceOf(Foo::class);
    });

    /** 24 - ContainerException chains previous throwable
     */
    it('ContainerException chains previous throwable', function () {
        $container = new Container();
        $container->singleton(FooInterface::class, BrokenFactory::class);

        try {
            $container->get(FooInterface::class);
            expect(true)->toBeFalse();
        } catch (ContainerException $e) {
            expect($e->getPrevious())->toBeInstanceOf(RuntimeException::class);
        }
    });

    /** 25 - has() returns true/false correctly
     */
    it('has() returns true for registered service', function () {
        $container = new Container();
        $container->bind(FooInterface::class, Foo::class);

        expect($container->has(FooInterface::class))->toBeTrue()
            ->and($container->has('nonexistent'))->toBeFalse();
    });
