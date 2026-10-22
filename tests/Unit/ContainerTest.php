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


    it('registers a service using set()', function () {
        $container = new Container();
        $container->set(FooInterface::class, Foo::class);

        expect($container->get(FooInterface::class))->toBeInstanceOf(Foo::class);
    });

    it('bind() creates a new instance every time', function () {
        $container = new Container();
        $container->bind(FooInterface::class, Foo::class);

        $a = $container->get(FooInterface::class);
        $b = $container->get(FooInterface::class);

        expect($a)->not->toBe($b);
    });

    it('singleton() returns the same instance', function () {
        $container = new Container();
        $container->singleton(FooInterface::class, Foo::class);

        $a = $container->get(FooInterface::class);
        $b = $container->get(FooInterface::class);

        expect($a)->toBe($b);
    });

    it('resolves services using a factory class', function () {
        $container = new Container();
        $container->singleton(FooInterface::class, BarService::class);

        $bar = $container->get(FooInterface::class);

        expect($bar)->toBeInstanceOf(Bar::class)
                    ->and($bar->value)->toBe('factory');
    });

    it('resolves interface when explicitly bound to implementation', function () {
        $container = new Container();
        $container->singleton(FooInterface::class, Foo::class);

        $foo = $container->get(FooInterface::class);

        expect($foo)->toBeInstanceOf(Foo::class);
    });

    it('throws NotFoundException when service is missing', function () {
        $container = new Container();

        expect(fn() => $container->get('missing'))
            ->toThrow(NotFoundException::class);
    });

    it('throws NotFoundException when resolving interface without binding', function () {
        $container = new Container();

        expect(fn() => $container->get(FooInterface::class))
            ->toThrow(NotFoundException::class);
    });

    it('wraps factory errors inside ContainerException', function () {
        $container = new Container();
        $container->singleton(FooInterface::class, BrokenFactory::class);

        expect(fn() => $container->get(FooInterface::class))
            ->toThrow(ContainerException::class);
    });

    it('wraps direct implementation errors inside ContainerException', function () {
        $container = new Container();
        $container->singleton(BrokenImplementation::class);

        expect(fn() => $container->get(BrokenImplementation::class))
            ->toThrow(ContainerException::class);
    });

    it('throws ContainerException when setting duplicate identifier', function () {
        $container = new Container();
        $container->set(FooInterface::class, Foo::class);

        expect(fn() => $container->set(FooInterface::class, Bar::class))
            ->toThrow(ContainerException::class);
    });

    it('singleton resolves once and returns cached instance', function () {
        $container = new Container();
        $container->singleton(FooInterface::class, Foo::class);

        $first = $container->get(FooInterface::class);
        $second = $container->get(FooInterface::class);

        expect($first)->toBe($second)
            ->and($first->value)->toBe('');
    });

    it('set() with shareable true behaves as singleton', function () {
        $container = new Container();
        $container->set(FooInterface::class, Foo::class, true);

        $a = $container->get(FooInterface::class);
        $b = $container->get(FooInterface::class);

        expect($a)->toBe($b);
    });

    it('set() without implementation uses id as class name', function () {
        $container = new Container();
        $container->set(Foo::class);

        expect($container->get(Foo::class))->toBeInstanceOf(Foo::class);
    });

    it('ContainerException chains previous throwable', function () {
        $container = new Container();
        $container->singleton(FooInterface::class, BrokenFactory::class);

        $exception = null;
        try {
            $container->get(FooInterface::class);
        } catch (ContainerException $e) {
            $exception = $e;
        }

        expect($exception)->not->toBeNull()
            ->and($exception->getPrevious())->toBeInstanceOf(RuntimeException::class);
    });

    it('has() returns true for registered service', function () {
        $container = new Container();
        $container->bind(FooInterface::class, Foo::class);

        expect($container->has(FooInterface::class))->toBeTrue()
            ->and($container->has('nonexistent'))->toBeFalse();
    });

    it('make() instantiates an unregistered class', function () {
        $container = new Container();

        expect($container->make(Foo::class))->toBeInstanceOf(Foo::class)
            ->and($container->has(Foo::class))->toBeFalse();
    });

    it('make() returns a new instance on every call', function () {
        $container = new Container();

        $a = $container->make(Foo::class);
        $b = $container->make(Foo::class);

        expect($a)->not->toBe($b);
    });

    it('make() resolves through the service factory', function () {
        $container = new Container();

        $bar = $container->make(BarService::class);

        expect($bar)->toBeInstanceOf(Bar::class)
            ->and($bar->value)->toBe('factory');
    });

    it('make() ignores registered bindings', function () {
        $container = new Container();
        $container->bind(Foo::class, Bar::class);

        expect($container->get(Foo::class))->toBeInstanceOf(Bar::class)
            ->and($container->make(Foo::class))->toBeInstanceOf(Foo::class);
    });

    it('make() throws ContainerException when the class cannot be instantiated', function () {
        $container = new Container();

        expect(fn() => $container->make(FooInterface::class))
            ->toThrow(ContainerException::class);

        expect(fn() => $container->make('MissingClass'))
            ->toThrow(ContainerException::class);
    });

    it('make() wraps constructor failures in ContainerException', function () {
        $container = new Container();

        $exception = null;
        try {
            $container->make(BrokenImplementation::class);
        } catch (ContainerException $e) {
            $exception = $e;
        }

        expect($exception)->not->toBeNull()
            ->and($exception->getPrevious())->toBeInstanceOf(ArgumentCountError::class);
    });

    it('throws ContainerException when the concrete is neither string nor closure', function () {
        $container = new Container();
        $callable = [new class { public function run(): void {} }, 'run'];

        $container->set('svc', $callable);

        expect(fn() => $container->get('svc'))
            ->toThrow(ContainerException::class, 'Invalid concrete definition');
    });
