# mmt/laravel-trading-service-sdk

Cliente PHP (**SDK**) para Laravel que integra aplicaciones con el **MMT Trading Service**: operaciones de administración de brokers y de plataformas de trading (MT5, B2Trader, cTrader y TradeLocker) mediante una API tipada, sin acoplar el dominio de la aplicación a detalles HTTP.

**Versión estable:** `5.2.0.0` (etiqueta Git `v5.2.0.0`). Release anterior: `v5.1.0.0`.

**Novedades en v5.2.0.0:** en TradeLocker, `CreateUserCommand::$password` pasa a ser opcional (`null` por defecto) y se omite del payload si no se envía.

> **⚠ Breaking changes en v3.0.0.0** — La configuración de conexión B2Trader incorpora el contrato completo de Kafka. Ver [Migración desde v2.x](#migración-desde-v2x).

## Propósito

- Centralizar URLs, verbos HTTP y forma de las peticiones respecto al contrato del servicio remoto.
- Exponer **comandos** (`CommandInterface` + DTOs con `toArray()`) y un **resultado de acción** uniforme (`ActionResultInterface`), materializado en HTTP por `ResponseResult`, alineado con el envelope JSON del API.
- Administrar perfiles globales de usuarios de trading y vincular cuentas con `TradingService::platformUsers()`, separado de las sesiones de plataforma.
- Integrarse en **Laravel** mediante service provider, configuración y contenedor de inyección de dependencias.
- Soportar múltiples plataformas de trading desde la misma sesión: `$session->mt5()`, `$session->b2t()`, `$session->ctrader()` y `$session->tradelocker()`.

## Requisitos

- PHP `^8.3`
- [Guzzle](https://github.com/guzzle/guzzle) `^7.2` (transporte HTTP por defecto)
- Laravel con carga del paquete vía `composer.json` → `extra.laravel.providers` (descubrimiento automático)

## Instalación

```bash
composer require mmt/laravel-trading-service-sdk
```

Publicar configuración (opcional):

```bash
php artisan vendor:publish --tag=laravel-trading-service-sdk-config
```

Variables y clave de configuración:

| Uso | Valor |
|-----|--------|
| Variable de entorno | `TRADING_SERVICE_URL` — URL base del Trading Service |
| Archivo de config | `config/laravel-trading-service-sdk.php` |
| Clave en runtime | `config('laravel-trading-service-sdk.base_url')` |

## Uso rápido

### 1. Catálogo de brokers y sesión (`BrokerSession`)

El punto de entrada para administrar brokers es `TradingService::brokerCatalog()`. Comparte el transporte y la configuración del SDK. Sus operaciones devuelven `ActionResultInterface`; consulta `isSuccess()` antes de leer los datos con `getMappedData()` sin clase de destino.

| Método | Petición |
|--------|----------|
| `list()` | `GET /v1/admin/broker-catalog` |
| `create(array $payload)` | `POST /v1/admin/broker-catalog` |
| `get(string $brokerId)` | `GET /v1/admin/broker-catalog/{broker_id}` |
| `update(string $brokerId, array $payload)` | `PATCH /v1/admin/broker-catalog/{broker_id}` |
| `delete(string $brokerId)` | `DELETE /v1/admin/broker-catalog/{broker_id}` |
| `getServer(string $brokerId)` | `GET /v1/admin/broker-catalog/{broker_id}/server` |

`create` y `update` reciben arrays asociativos con el contrato del servicio (`name`, `broker_type`, `credentials`, `integration`, incluida `integration.sdk`). Se envían sin transformar ni validar localmente: los campos omitidos siguen omitidos y los valores `null` explícitos se conservan. No se implementa `reconnect`.

```php
use Mmt\TradingServiceSdk\Platforms\TradingService;

$trading = app(TradingService::class);
$catalog = $trading->brokerCatalog();
$result = $catalog->get($brokerId); // ID de catálogo, no ID de conexión.

if ($result->isSuccess()) {
    $broker = $result->getMappedData();
    $connectionId = is_array($broker) ? ($broker['connection_id'] ?? null) : null;

    if (is_string($connectionId) && $connectionId !== '') {
        $session = $trading->fromConnectionId($connectionId);
        $groups = $session->mt5()->listGroups(); // Para un broker MT5.
    }
}
```

Una entrada puede no tener `connection_id` disponible. El SDK no intenta conectarla ni reconectarla automáticamente. `fromConnectionId` permanece vigente: construye la sesión localmente con un ID de conexión y no comprueba su disponibilidad. El ID de catálogo y el ID de conexión son conceptos distintos.

Los efectos de crear o eliminar una entrada pertenecen al contrato del servicio: no se presupone que crear conecte ni que eliminar desconecte. `delete` devuelve el resultado del transporte, con `data: null` en caso de éxito.

Para obtener directamente una sesión a partir del ID de catálogo:

```php
$session = $trading->sessionFromBrokerId($brokerId);
$mt5 = $session->mt5(); // Para un broker MT5.
```

`sessionFromBrokerId(string $brokerId): BrokerSessionInterface` realiza una consulta al catálogo y utiliza su `connection_id` para construir la sesión. Lanza `RuntimeException` si la consulta devuelve un error o la entrada no contiene un ID de conexión válido. No conecta, reconecta ni comprueba readiness; los errores lanzados por el transporte se propagan. `fromConnectionId` sigue disponible cuando ya conoces el ID de conexión.

#### Primera creación: obtener el `brokerId`

`brokerId` es el campo `id` de la entrada en el catálogo del Trading Service; no es el identificador local de tu aplicación ni el `connection_id`. Cuando el broker aún no existe, primero crea la entrada y guarda el `id` devuelto para las consultas posteriores:

```php
// $payload contiene los datos de alta según el contrato del Trading Service.
$result = $trading->brokerCatalog()->create($payload);

if (!$result->isSuccess()) {
    throw new RuntimeException('No se pudo crear la entrada del broker.');
}

$broker = $result->getMappedData();
$brokerId = is_array($broker) ? ($broker['id'] ?? null) : null;

if (!is_string($brokerId) || trim($brokerId) === '') {
    throw new RuntimeException('La respuesta no contiene un ID de catálogo válido.');
}

// Guarda $brokerId en tu aplicación para reutilizar esta entrada.
$connectionId = $broker['connection_id'] ?? null;

if (is_string($connectionId) && trim($connectionId) !== '') {
    // Evita otra consulta si el alta ya devuelve una conexión disponible.
    $session = $trading->fromConnectionId($connectionId);
    $mt5 = $session->mt5(); // Para un broker MT5.
}
```

Si el alta no devuelve una conexión válida, conserva el `brokerId`; aún no hay una sesión utilizable a partir de esa respuesta. En una operación posterior puedes consultar la conexión actual con `$trading->sessionFromBrokerId($brokerId)`, que lanzará `RuntimeException` mientras no haya un `connection_id` válido. No vuelvas a crear la entrada para obtener la sesión.

La migración desde `connect($command)` requiere separar el alta en el catálogo de la obtención de sesión. Las interfaces de plataforma siguen disponibles en `BrokerSession`: `mt5()`, `b2t()` y `ctrader()`.

#### Flujo de conexión anterior (deprecado)

`connect`, `disconnect` y el método privado `createConnectionId` están deprecados por acuerdo del equipo. Conservan firmas y comportamiento, sin avisos en ejecución. Los ejemplos siguientes se mantienen como referencia de compatibilidad; para nuevas integraciones utiliza el catálogo. Eliminar una entrada del catálogo no constituye un reemplazo equivalente de `disconnect`.

El punto de entrada es `TradingService`. Tras conectar el broker obtienes una sesión que encapsula el `connection_id` y expone la API por plataforma (`mt5()`, `b2t()`).

Cada plataforma tiene su propio comando de conexión que implementa `ConnectCommandInterface`:

**MT5:**

```php
use Mmt\TradingServiceSdk\Platforms\TradingService;
use Mmt\TradingServiceSdk\Platforms\MT5\Commands\MT5ConnectCommand;
use Mmt\TradingServiceSdk\Enums\PlatformEnum;

$trading = app(TradingService::class);

$session = $trading->connect(
    new MT5ConnectCommand(
        server: 'broker.example.com',
        port: 443,
        platform_type: PlatformEnum::MT5,
        login: 'manager_login',
        password: 'secret',
        name: 'Mi broker MT5',
    ),
    $connectionId // opcional: recibe el id creado por referencia
);

$mt5 = $session->mt5();
$result = $mt5->listGroups();
```

**B2Trader:**

```php
use Mmt\TradingServiceSdk\Platforms\B2Trader\Commands\B2TConnectCommand;

$session = $trading->connect(
    new B2TConnectCommand(
        server: 'https://bbp-ts-api.example.com',
        port: 443,
        login: 'admin@example.com',
        password: 'secret',
        name: 'my-broker-staging',
        keycloak_url: 'https://sso.example.com/realms/b2broker/protocol/openid-connect/token',
        bbp_client_id: 'bbp-client',
        bbp_client_secret: 'client-secret',
        history_base_url: 'https://bbp-ts-api.example.com',
        default_transfer_asset_id: 'usd',
        kafka_bootstrap_servers: 'kafka.example.com:9092',
        kafka_security_protocol: 'SASL_SSL',
        kafka_sasl_mechanism: 'PLAIN',
        kafka_username: 'kafka-user',
        kafka_password: 'kafka-secret',
        kafka_external_events_topic: 'external-events',
        kafka_consumer_group_id_prefix: 'broker-',
        kafka_auto_offset_reset: 'latest',
    ),
    $connectionId
);

$b2t = $session->b2t();
$result = $b2t->getServerTime();
```

Para reutilizar una conexión ya conocida (persistida en BD, caché, etc.):

```php
$session = $trading->fromConnectionId($connectionIdGuardado);

$mt5 = $session->mt5();
$b2t = $session->b2t();
```

### 2. Resultado de transporte (`ActionResultInterface` / `ResponseResult`)

`TransportInterface::send()` devuelve `ActionResultInterface`. La implementación HTTP concreta es `Mmt\TradingServiceSdk\TransportDrivers\Drivers\Http\ResponseResult`, construida con:

- `fromSuccessResponse(string $rawJson)` — parsea el envelope de éxito (`code`, `message`, `data`).
- `fromErrorResponse(string $rawJson)` — parsea errores (incluye `detail` en `getErrorDetails()` cuando exista).

Métodos habituales: `isSuccess()`, `getCode()`, `getMessage()`, `getMappedData(?string $castToFqcn = null)`, `getErrorDetails()`, `getRawResponse()`.

**Cast tipado de `data`:** usa `getMappedData(SomeDTO::class)` con clases marcadas `#[WireMapped]`. Si `data` es una lista homogénea, devuelve un array de instancias. `getData()` queda **deprecado** (splat frágil ante claves de más o formas anidadas).

```php
if ($result->isSuccess()) {
    $raw   = $result->getMappedData();                  // array asociativo / lista
    $typed = $result->getMappedData(SomeDTO::class);    // instancia o array de instancias
}
```

### 3. Inyección directa de plataforma

Puedes resolver cualquier interfaz de plataforma directamente si ya conoces el `connectionId`:

```php
use Mmt\TradingServiceSdk\Platforms\MT5\Contracts\MT5TradingServiceInterface;
use Mmt\TradingServiceSdk\Platforms\B2Trader\Contracts\B2TTradingServiceInterface;
use Mmt\TradingServiceSdk\Platforms\TradeLocker\Contracts\TradeLockerTradingServiceInterface;

$mt5 = resolve(MT5TradingServiceInterface::class, ['connectionId' => $connectionId]);
$b2t = resolve(B2TTradingServiceInterface::class, ['connectionId' => $connectionId]);
$tradeLocker = resolve(TradeLockerTradingServiceInterface::class, ['connectionId' => $connectionId]);
```

El provider registra ambas implementaciones con **`bind`**, no singleton, para que cada resolución pueda llevar su propio `connectionId`.

## Pruebas del checkout local

Desde la raíz de Broker, ejecuta explícitamente las pruebas del paquete (no están incluidas en el `phpunit.xml` raíz):

```bash
php vendor/bin/phpunit --bootstrap packages/mmt/trading-service-sdk/tests/bootstrap.php packages/mmt/trading-service-sdk/tests/Unit
```

El bootstrap prioriza las clases de este checkout sobre la versión instalada en `vendor`. Las pruebas del catálogo y de `DELETE` usan transportes simulados, sin llamadas al servicio real.

## Buenas prácticas con `connection_id`

- Consulta el catálogo para obtener el `connection_id` disponible del broker; el flujo `connect` anterior queda deprecado.
- **Persiste** el `connection_id` (y lo que exija tu integración, p. ej. `broker_key`) y reutilízalo hasta que el servicio invalide la sesión.

La forma devuelta al conectar está descrita en `Platforms\Shared\ObjectResponses\BrokerConnectionResponse`.

#### Perfiles globales de usuario y cuentas (`PlatformUserClient`)

Los perfiles se gestionan desde `TradingService::platformUsers()`, fuera de `BrokerSession`: son perfiles globales a los que se vinculan cuentas que ya existen en una plataforma.

| Método | Petición |
|--------|----------|
| `list(?CommandInterface $command = null)` (`ListPlatformUsersCommand`: `broker_id`, `email`, `account_id`, `login`) | `GET /v1/admin/platform-users` |
| `create(CommandInterface $command)` (`CreatePlatformUserCommand`) | `POST /v1/admin/platform-users` |
| `get(string $userId)` | `GET /v1/admin/platform-users/{user_id}` |
| `update(string $userId, CommandInterface $command)` (`UpdatePlatformUserCommand`) | `PATCH /v1/admin/platform-users/{user_id}` |
| `delete(string $userId)` | `DELETE /v1/admin/platform-users/{user_id}` |
| `registerAccount(string $userId, CommandInterface $command)` (`RegisterPlatformUserAccountCommand`) | `POST /v1/admin/platform-users/{user_id}/accounts` |
| `unlinkAccount(string $userId, string $accountId)` | `DELETE /v1/admin/platform-users/{user_id}/accounts/{account_id}` |

Las operaciones que devuelven un perfil están anotadas con `ActionResultInterface<PlatformUserData>`; `list` devuelve `ActionResultInterface<PlatformUserData[]>`. El envelope se mantiene para exponer errores del servicio. Hidrata el perfil con `getMappedData(PlatformUserData::class)`; sus cuentas, servidor y servicios también tienen DTOs tipados.

El listado combina los filtros que se envíen. `broker_id` con `email` comprueba si el usuario ya existe en el broker; `account_id` o `login` devuelve al dueño de la cuenta. Una cuenta sin usuario produce una lista vacía, y la respuesta incluye `credentials`. `login` se pasa tal como está catalogado (en TradeLocker, `L#801407`); el transporte lo codifica en la query. Un login puede repetirse entre brokers, así que conviene acompañarlo de `broker_id`.

```php
use Mmt\TradingServiceSdk\PlatformUsers\Commands\CreatePlatformUserCommand;
use Mmt\TradingServiceSdk\PlatformUsers\Commands\RegisterPlatformUserAccountCommand;
use Mmt\TradingServiceSdk\PlatformUsers\DTOs\PlatformUserData;

$platformUsers = $trading->platformUsers();
$result = $platformUsers->create(new CreatePlatformUserCommand(
    broker_id: $brokerId,
    email: 'trader@example.com',
    credentials: ['server' => 'broker.example.com', 'password' => '...'],
));

if ($result->isSuccess()) {
    $user = $result->getMappedData(PlatformUserData::class);
    $userId = $user->id;
}

// La cuenta debe existir ya en la plataforma antes de vincularla al perfil.
$platformUsers->registerAccount($userId, new RegisterPlatformUserAccountCommand(
    login: '123456',
    service_ids: ['trading'],
));
```

La creación está disponible para brokers TradeLocker, B2Trader y Match-Trader. Los comandos ofrecen parámetros nombrados en el IDE y serializan los campos no nulos. La API devuelve `credentials` tal como se enviaron; una actualización de ese campo reemplaza el objeto guardado. Eliminar el perfil quita sus vínculos, pero conserva las cuentas en el catálogo; desvincular una cuenta también la conserva junto con sus permisos de servicio.

## Arquitectura

| Capa | Rol |
|------|-----|
| **`TradingService`** | Acceso a `brokerCatalog()` y fábrica de sesiones mediante `fromConnectionId`. Conserva el flujo de conexión anterior deprecado. |
| **`BrokerCatalogClient`** | Seis operaciones del catálogo, compartiendo `TransportInterface`; sin reconexión automática. |
| **`PlatformUserClient`** | Gestión administrativa de perfiles y vínculos de cuentas, con DTOs hidratables bajo `/v1/admin/platform-users`. |
| **`BrokerSession` / `BrokerSessionInterface`** | Mantiene `connectionId` y delega en los servicios tipados de cada plataforma. |
| **`MT5TradingService` + `MT5TradingServiceInterface`** | Contrato y rutas bajo `/v1/mt5/connections/{connectionId}/…`. |
| **`B2TTradingService` + `B2TTradingServiceInterface`** | Contrato y rutas bajo `/v1/b2t/connections/{connectionId}/…`. |
| **`TradeLockerTradingService` + `TradeLockerTradingServiceInterface`** | Contrato y rutas bajo `/v1/tradelocker/connections/{connectionId}/…`, alineados con la referencia OpenAPI de TradeLocker. |
| **Comandos** (`Contracts/CommandInterface`, `Platforms/*/Commands`) | Entrada serializable vía `toArray()`. Los comandos de conexión implementan también `ConnectCommandInterface`. |
| **Transporte** (`TransportInterface`, `TransportPacket`, `TradingServiceHttpClient`) | Aísla método, endpoint, query serializada y timeouts opcionales en metadata del paquete. |
| **`ActionResultInterface`** | Contrato del resultado; **`ResponseResult`** (HTTP) es la implementación por defecto. |

## Plataformas soportadas

### MT5

La lista autoritativa de operaciones disponibles es **`MT5TradingServiceInterface`**: símbolos, grupos, usuarios, posiciones (abrir / modificar / cerrar / cerrar todas), deals, órdenes, márgenes, transacciones, precios, etc.

- Comandos: `src/Platforms/MT5/Commands/`
- Respuestas: `src/Platforms/MT5/ObjectResponses/`
- Enums: `src/Platforms/MT5/Enums/`
- Conexión: `MT5ConnectCommand`

### B2Trader

La lista autoritativa de operaciones disponibles es **`B2TTradingServiceInterface`**: usuarios, perfiles, cuentas, márgenes, posiciones, órdenes, deals, transferencias, símbolos, ticks, grupos, perfiles de apalancamiento, roles, etc.

- Comandos: `src/Platforms/B2Trader/Commands/`
- DTOs (entidades de dominio): `src/Platforms/B2Trader/DTOs/`
- ObjectResponses (envoltorios de operación): `src/Platforms/B2Trader/ObjectResponses/`
- Enums: `src/Platforms/B2Trader/Enums/`
- Conexión: `B2TConnectCommand`

**Convención B2Trader — DTOs vs ObjectResponses:**

| Carpeta | Contenido |
|---|---|
| `DTOs/` | Entidades de dominio reutilizables: `Account`, `AccountAccessData`, `AccountState`, `Asset`, `BulkClosedPosition`, `ClosedPosition`, `DealInfo`, `GroupInfo`, `LeverageProfile`, `MarginLevel`, `Order`, `Position`, `RoleInfo`, `SymbolInfo`, `TickInfo`, `TransactionHistoryItem`, `UserAccessData`, `UserProfile` |
| `ObjectResponses/` | Envoltorios de operación específicos (siempre con sufijo `Response`): `OpenPositionResponse`, `ClosePositionResponse`, `CloseAllPositionsResponse`, `ClosedPositionsResponse`, `GroupsResponse`, `AccountGroupResponse`, `AccountsByLoginResponse`, `AddBalanceResponse`, `SetBalanceResponse`, `ServerTimeResponse` |

### TradeLocker

#### Conexión del broker

Registra el broker con `TradeLockerConnectCommand` y conserva el ID de catálogo devuelto.

```php
use Mmt\TradingServiceSdk\Platforms\TradeLocker\Commands\TradeLockerConnectCommand;

$command = new TradeLockerConnectCommand(
    name: 'Mi broker TradeLocker',
    credentials: $mmtCredentials,
    sdk: $mmtSdkSettings,
);
$result = $trading->brokerCatalog()->create($command->toArray());
```

Cuando la entrada tenga un `connection_id` disponible, obtén el cliente desde la sesión:

```php
$tradeLocker = $trading->sessionFromBrokerId($brokerId)->tradelocker();
```

La [referencia de MMT](http://198.244.253.112:8072/openapi) define `credentials` como un string e `integration.sdk` como configuración del catálogo. Usa los valores y el formato que entregue el equipo de MMT para el broker TradeLocker. La referencia consultada no publica un payload de alta específico que indique cómo trasladar la URL y la clave de [TradeLocker Brand API](https://tradelocker.com/integrate-tradelocker/connectivity/) a esos campos.

Para el acceso del trader, la [API pública](https://public-api.tradelocker.com/reference/getjwttokens) documenta `email`, `password` y `server` para obtener un JWT. Ahí `server` es el nombre del servidor del broker. Modela esas credenciales en el perfil del trader, con el entorno correspondiente.

#### Operaciones

La lista autoritativa de operaciones disponibles es **`TradeLockerTradingServiceInterface`**, alineada con las 41 operaciones de plataforma de la referencia OpenAPI: usuarios y cuentas, margen, transacciones, posiciones, órdenes, deals, historial de precios, símbolos y grupos.

```php
$tradeLocker = $session->tradelocker();
$serverTime = $tradeLocker->getServerTime();
$symbols = $tradeLocker->listSymbols();
```

- Comandos: `src/Platforms/TradeLocker/Commands/`
- DTOs: `src/Platforms/TradeLocker/DTOs/`
- Contrato e implementación: `src/Platforms/TradeLocker/Contracts/`
- Ruta base: `/v1/tradelocker/connections/{connection_id}/`

Usa `GetMarginLevelsCommand(logins: ['123', '456'])` para consultar el margen de varias cuentas. Los comandos de apertura y cierre aceptan `wait_fill`, y el cierre también admite `login`, `symbol` y `position_side` según el contrato compartido de la API. Para enviar `bucket` en una transacción, usa `TransactionBucketEnum::Balance` o `TransactionBucketEnum::Credit`. El comando también admite `idempotency_key`.

Las respuestas con DTO se pueden hidratar con `getMappedData(ClaseDelDTO::class)`, también cuando la operación devuelve una lista.

## Estructura del código (resumen)

```
src/
├── Contracts/                    # CommandInterface, ConnectCommandInterface
├── Enums/                        # PlatformEnum (MT5, B2T), LanguagesEnum, …
├── Exceptions/
├── Session/                      # BrokerSession, BrokerSessionInterface
├── Platforms/
│   ├── TradingService.php
│   ├── Shared/                   # BrokerConnectionResponse
│   ├── MT5/                      # Contrato, servicio, Commands, ObjectResponses, Enums
│   └── B2Trader/                 # Contrato, servicio, Commands, DTOs, ObjectResponses, Enums
├── PlatformUsers/                # Cliente administrativo de perfiles y vínculos de cuentas
├── TransportDrivers/
│   ├── Contracts/                # TransportInterface, TransportPacket, ActionResultInterface
│   ├── Drivers/Http/             # TradingServiceHttpClient, ResponseResult
│   └── Traits/                   # WithHttpClient
└── TradingServiceSdkServiceProvider.php
```

## Migración desde v2.x

### Nuevo contrato de conexión B2Trader

`B2TConnectCommand` exige ahora la configuración completa utilizada por B2Trader para Kafka. Este cambio rompe las llamadas existentes al constructor y requiere añadir los siguientes argumentos:

- `kafka_bootstrap_servers`
- `kafka_security_protocol`
- `kafka_sasl_mechanism`
- `kafka_username`
- `kafka_password`
- `kafka_external_events_topic`
- `kafka_consumer_group_id_prefix`
- `kafka_auto_offset_reset`

También puedes construir el comando desde una configuración con las mismas claves:

```php
$command = B2TConnectCommand::fromArray($config);
```

Los nombres anteriores `kafka_topic_external_events`, `kafka_group_id` y `kafka_group_id_prefix` ya no forman parte del payload. Deben migrarse respectivamente a `kafka_external_events_topic`, `kafka_consumer_group_id_prefix` y, cuando corresponda, a la configuración explícita del consumidor.

## Migración desde v1.x

### `ConnectBrokerCommand` eliminado

`ConnectBrokerCommand` (`Platforms\Shared\Commands\ConnectBrokerCommand`) ha sido eliminado. Reemplázalo por el comando específico de la plataforma:

```php
// Antes (v1.x)
use Mmt\TradingServiceSdk\Platforms\Shared\Commands\ConnectBrokerCommand;
$trading->connect(new ConnectBrokerCommand(...));

// Ahora (v2.x) — MT5
use Mmt\TradingServiceSdk\Platforms\MT5\Commands\MT5ConnectCommand;
$trading->connect(new MT5ConnectCommand(...));

// Ahora (v2.x) — B2Trader
use Mmt\TradingServiceSdk\Platforms\B2Trader\Commands\B2TConnectCommand;
$trading->connect(new B2TConnectCommand(...));
```

### `TradingService::connect()` — tipo de parámetro

El parámetro pasó de `ConnectBrokerCommand` (clase concreta) a `ConnectCommandInterface`. Ambos comandos nuevos implementan esa interfaz, por lo que el cambio es transparente si usas los nuevos comandos.

### `BrokerSessionInterface` — nuevo método `b2t()`

Si implementas `BrokerSessionInterface` fuera del SDK (p. ej. en tests), debes añadir el método:

```php
public function b2t(): B2TTradingServiceInterface;
```

## Versionado

Este repositorio usa etiquetas Git para releases públicas:

| Etiqueta | Notas breves |
|------------|----------------|
| `v1.0.0.0` | Base estable: sesión, MT5 vía interfaz, `ActionResult` / `ResponseResult` HTTP. |
| `v1.1.0.0` | Menor: `openPosition`, `LanguagesEnum` en usuarios, `getData(FQCN)` con mapeo a DTOs. |
| `v1.2.1.0` | Menor: ajustes en MT5, `BrokerConnectionResponse` con campo `platform`. |
| `v2.0.0.0` | **Breaking:** soporte B2Trader, `ConnectCommandInterface`, comandos de conexión por plataforma (`MT5ConnectCommand`, `B2TConnectCommand`), `BrokerSession::b2t()`, `PlatformEnum::B2T`. Eliminado `ConnectBrokerCommand`. |
| `v2.1.0.0` | Menor: `getUserByEmail` B2Trader y ajustes menores. |
| `v2.2.0.0` | **Breaking (B2T connect):** `B2TConnectCommand` payload alineado con Trading Service — eliminados `frontoffice_*` y `kafka_*`; `keycloak_url`, `bbp_client_id`, `bbp_client_secret` requeridos; `fromArray()` añadido. |
| `v2.3.0.0` | Menor: B2T `setAccountAccess` (`POST accounts/access`), `getAccountAccess` (`GET accounts/{login}/access`), `SetAccountAccessCommand`, DTO `AccountAccessData`. El endpoint legacy `setUserAccess` (`POST users/access`) se mantiene. |
| `v3.0.0.0` | **Breaking (B2T connect):** contrato completo Kafka; se añaden parámetros Kafka obligatorios y se renombran las claves de topic y consumer group según el payload real de B2Trader. |
| `v3.1.0.0` | Menor: depreca `getData` a favor de `getMappedData`; `#[WireMapped]` en ObjectResponses anidados; fix de `WireHydrator` para `@var string[]` y primitivos; `.gitignore` con `/vendor/`. |
| `v3.2.0.0` | Menor: soporte para la plataforma CTrader. |
| `v3.3.0.0` | Fix: añade el acceso `ctrader()` a `BrokerSession`. |
| `v4.0.0.0` | **Breaking:** alinea contratos B2Trader, elimina `dss_ws_base_url`, añade operaciones de balance/crédito y actualiza DTOs; incorpora hidratación recursiva de categorías de símbolos MT5. |
| `v4.1.0.0` | Menor: MT5 `setUserExpertAdvisor` (`POST users/expert-advisor`), `SetUserExpertAdvisorCommand` (`login`, `enabled`). |
| `v4.2.0.0` | Menor: MT5 `getUserExpertAdvisor` (`GET users/{login}/expert-advisor`), DTO `ExpertAdvisorItem` (`login`, `enabled`). |
| `v4.3.0.0` | Menor: `brokerCatalog()` con listado, creación, consulta, actualización, eliminación y servidor derivado; `sessionFromBrokerId()`; transporte HTTP `DELETE`. Depreca el flujo anterior de conexión sin eliminarlo; mantiene `fromConnectionId` vigente. No incluye `reconnect`. |

| `v4.3.1.0` | Corrección: timestamps opcionales en el historial de deals MT5; omite valores null en la query y conserva cero. Añade `commission`, `swap` y `comment` nullable a `DealItem`. |
| `v4.4.0.0` | Menor: incorpora TradeLocker, su contrato de 41 operaciones, DTOs y comandos, y el acceso `$session->tradelocker()`. |
| `v4.5.0.0` | Menor: añade `TradingService::platformUsers()` y comandos tipados para listar, crear, editar y vincular perfiles con cuentas. |
| `v4.6.0.0` | Menor: añade DTOs hidratables para perfiles platform-users y las respuestas de sus operaciones de cuenta. |
| `v4.6.1.0` | Corrección: alinea los comandos y tipos de respuesta de TradeLocker con OpenAPI. |
| `v5.0.0.0` | **Breaking:** cambia el constructor de `TradeLockerConnectCommand` y dirige el alta de TradeLocker al catálogo de MMT. |
| `v5.1.0.0` | Menor: el listado de platform users acepta `account_id` y `login`, además de `broker_id` y `email`. |
| `v5.2.0.0` | Menor: `CreateUserCommand` de TradeLocker deja `password` opcional y lo omite del payload cuando es `null`. |

En la aplicación consumidora fija la dependencia a la etiqueta concreta (p. ej. `2.0.0.0`) o al criterio semver que uses internamente.

## Licencia

MIT (ver `composer.json`).
