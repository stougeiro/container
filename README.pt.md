[English](README.md) | [Português](README.pt.md)

![PHP](https://img.shields.io/badge/PHP-%20^8.3-777BB4)
![PHPStan-Level](https://img.shields.io/badge/PHPStan-Level%209-224488)
![Pest-php](https://img.shields.io/badge/Tests-Passed-019733)
![License](https://img.shields.io/badge/License-MIT-777)

# Container

Um container de injeção de dependências minimalista e determinístico, feito
para quem prefere definições explícitas de serviços em vez de autowiring ou
mágica baseada em reflexão.

Oferece uma base limpa, previsível e de alta performance para aplicações que
valorizam clareza, modularidade e controle total sobre a inicialização.


## ✨ Recursos

- **Compatível com PSR‑11**  
  Totalmente alinhado com `Psr\Container\ContainerInterface`, garantindo
  interoperabilidade com ferramentas existentes.

- **Registro explícito de serviços**  
  Registre serviços com métodos claros e intencionais: `set()`, `bind()` e
  `singleton()` — sem autowiring, sem mágica.

- **Instanciação sob demanda**  
  `make()` cria uma classe concreta imediatamente, sem registrá-la. Ignora
  qualquer `bind()`/`singleton()` existente e sempre retorna uma instância nova.

- **Instanciação por fábrica**  
  Classes podem implementar `ServiceFactoryInterface` para controlar a própria
  criação, garantindo instanciação previsível e testável.

- **Ciclo de vida de providers**  
  `ServiceProviderAbstract` (com `ServiceProviderInterface`) define as fases
  `register()`, `boot()` e `terminate()`, permitindo inicialização e finalização
  modulares.

- **Agnóstico de framework**  
  Os contratos não assumem uma implementação específica, permitindo que
  diferentes ecossistemas os adotem e estendam livremente.

- **Pegada mínima**  
  O container e o service manager são intencionalmente pequenos, legíveis e
  mantíveis — ideais para microframeworks, aplicações modulares e ambientes de
  alta performance.

- **Resolução determinística**  
  Serviços são resolvidos por um de três mecanismos claros: uma closure, uma
  classe fábrica ou instanciação direta. Nada além disso acontece nos bastidores.

- **Zero mágica, zero reflexão**  
  O container não tenta adivinhar dependências nem resolver classes
  automaticamente. Cada serviço é definido explicitamente, facilitando auditoria.


## 🧩 Padrão Factory Adapter

Para manter bibliotecas puras e desacopladas do container, este pacote adota uma
ideia simples e poderosa: qualquer classe externa pode ser adaptada para um
serviço ciente do container sem modificar a biblioteca original.

Criando uma pequena classe adaptadora que:
- estende a implementação original;
- implementa `ServiceFactoryInterface`;
- e expõe um método estático `factory()`;

você ganha controle total sobre como o serviço é construído — configuração,
dependências, inicialização — mantendo a biblioteca subjacente intacta.

Esse padrão permite integrar qualquer biblioteca de terceiros de forma limpa e
previsível, deixando o container universalmente compatível sem autowiring ou
reflexão.

---

## 📦 Instalação

Instale via Composer:

```bash
composer require stougeiro/container
```

## 🚀 Exemplo de uso

### Registrando serviços explicitamente

```php
use STDW\Container\Container;

$container = new Container();

// Bind: sempre cria uma nova instância
$container->bind(CacheInterface::class, FileCache::class);
// Singleton: instância compartilhada
$container->singleton(LoggerInterface::class, FileLogger::class);

/**
 * Recuperando serviços */
$logger = $container->get(LoggerInterface::class); // instância compartilhada
$cache = $container->get(CacheInterface::class); // nova instância

/**
 * Instanciação sob demanda
 * make() recebe o nome de uma classe concreta, não consulta o registro
 * e nunca faz cache — cada chamada retorna uma instância nova. */
$foo = $container->make(Foo::class);
```

### Usando uma classe fábrica

Qualquer classe pode implementar `ServiceFactoryInterface`:

```php
use STDW\Contract\Container\ServiceFactoryInterface;
use STDW\Contract\Container\ContainerInterface;

class CacheService extends Cache implements ServiceFactoryInterface
{
  public static function factory(ContainerInterface $container): static
  {
    $config = $container->get(Config::class);

    return new static(
      $config->get('cache.ttl', 3600),
      $config->get('cache.namespace', 'app'),
      $config->get('cache.path', '/tmp/app-cache')
    );
  }
}

/**
 * Registrando */
$container->singleton(CacheInterface::class, CacheService::class);

/**
 * Recuperando serviços */
$cache = $container->get(CacheInterface::class); // instância compartilhada
```

### Usando um Service Provider

```php
use STDW\Contract\Container\ServiceProviderAbstract;

class CacheServiceProvider extends ServiceProviderAbstract
{
    public function register(): void
    {
        // Registra o serviço de cache usando a fábrica
        $this->container->singleton(
            CacheInterface::class,
            CacheService::class
        );
    }
}

/**
 * Registrando o provider */
use STDW\Container\ServiceManager;

$manager = new ServiceManager();
$manager->add(new CacheServiceProvider($container));

/**
 * Executando o ciclo de vida do provider */
$manager->register();
$manager->boot();

  /**
   * A aplicação roda
   * ----------------
   * Recuperando o serviço de cache
   */ $cache = $container->get(CacheInterface::class);

$manager->terminate();
```

### Acesso global ao container

O pacote oferece uma função global opcional chamada `container()`, que retorna
uma instância única e compartilhada do container. Isso permite um modo estático
simples, registrando e resolvendo serviços sem instanciar o container
manualmente.

A função é carregada automaticamente pelo Composer e pode ser usada em qualquer
lugar da aplicação.

```php
// Registrando
container()->singleton(LoggerInterface::class, FileLogger::class);

// Recuperando serviços
$logger = container()->get(LoggerInterface::class);
```

Também integra perfeitamente com o `ServiceManager`:

```php
$manager = new ServiceManager();

// Registrando o provider
$manager->add(new AppProvider(container()));

// Executando o ciclo de vida do provider
$manager->register();
$manager->boot();

  // A aplicação roda
  // o container global agora contém todos os serviços registrados pelos providers
  container()->get(SomeService::class); // Recuperando serviço registrado

$manager->terminate();
```

O uso do container global é totalmente opcional.
Quem prefere instâncias isoladas pode continuar usando `new Container()` normalmente.

---

## 🧠 Por quê?

Containers modernos costumam depender de autowiring, reflexão e comportamento
implícito. Apesar da conveniência, isso introduz imprevisibilidade, custos
ocultos e complexidade desnecessária.

Este container segue o caminho oposto:
definições explícitas, comportamento determinístico e clareza máxima.

Foi feito para quem valoriza:
- controle total sobre a criação de serviços;
- fluxos de inicialização previsíveis;
- arquitetura modular baseada em providers;
- zero mágica escondida;
- alta performance com baixo overhead;
- código fácil de auditar e entender.

Se você prefere containers que fazem exatamente o que você diz — nem mais, nem
menos — este pacote foi feito para você.

---

## 🤝 Contribuições

Contribuições são bem-vindas.
Sinta-se à vontade para abrir issues ou enviar pull requests.

<br>

[<img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" width="170"/>](https://www.buymeacoffee.com/stougeiro)
