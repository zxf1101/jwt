# JWT

一个用于处理 JSON Web Token（JWT）和 JSON Web Signature（JWS）的 PHP 库，实现遵循 [RFC 7519](https://tools.ietf.org/html/rfc7519)。可用于生成、解析和校验签名令牌，适合在 API 鉴权、单点登录等场景中传递经过签名保护的声明（claim）。

本仓库为 `zxf1101/jwt`，基于上游 [`lcobucci/jwt`](https://github.com/lcobucci/jwt) 派生；Composer 包名仍为 `lcobucci/jwt`。当前 `master` 分支为 **v4 开发线**（Composer 分支别名 `dev-master` → `4.0-dev`），本文档描述的就是该分支上的 API。v3.3 等稳定版本属于上游历史分支，其文档仅作历史参考，不代表本分支的用法。

许可证：[BSD-3-Clause](LICENSE)。

## 环境要求

依赖以 [`composer.json`](composer.json) 为准：

- PHP `^7.2`
- PHP 扩展：`ext-mbstring`、`ext-openssl`
- Composer 依赖：`lcobucci/clock ^1.0`、`lcobucci/jose-parsing ~2.1`

开发/测试所需的额外依赖（如 PHPUnit、phpcs、phpstan、phpbench、infection）在 `require-dev` 中声明。

## 安装

通过 [Packagist](https://packagist.org/packages/lcobucci/jwt) 使用 [Composer](https://getcomposer.org) 安装（包名为 `lcobucci/jwt`）：

```shell
composer require lcobucci/jwt
```

也可以克隆本仓库后安装开发依赖：

```shell
git clone https://github.com/zxf1101/jwt.git
cd jwt
composer install
```

> 注意：本仓库 `master` 是 4.0 开发分支，API 与上游 3.3 稳定版不兼容。若你需要的是旧版用法，请查阅上游历史分支的文档，不要将旧示例套用到本分支。

## 快速开始

下面的示例使用 HMAC SHA-256 对称签名，完整演示“签发 → 解析 → 校验”流程。密钥为**测试值**，请勿在生产环境使用。

```php
<?php
declare(strict_types=1);

require 'vendor/autoload.php';

use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key;
use Lcobucci\JWT\Validation\Constraint\SignedWith;

// 对称签名：签名密钥与验签密钥相同；此处 'testing' 仅为测试值
$config = Configuration::forSymmetricSigner(new Sha256(), new Key('testing'));

// 1) 构建并签发 token
$now = new DateTimeImmutable();
$token = $config->createBuilder()
    ->identifiedBy('1')                                  // jti
    ->issuedBy('https://api.example.com')                // iss
    ->permittedFor('https://client.example.com')         // aud
    ->relatedTo('user-42')                               // sub
    ->issuedAt($now)                                     // iat
    ->canOnlyBeUsedAfter($now)                           // nbf
    ->expiresAt($now->modify('+1 hour'))                 // exp
    ->withClaim('uid', 42)                               // 自定义 claim
    ->getToken($config->getSigner(), $config->getSigningKey());

$jwt = (string) $token; // 形如 header.payload.signature 的字符串

// 2) 解析 token（parse 只做解码，不校验签名）
$parsed = $config->getParser()->parse($jwt);

// 3) 校验签名算法与签名是否匹配
$config->getValidator()->assert(
    $parsed,
    new SignedWith($config->getSigner(), $config->getVerificationKey())
);

// 读取声明
$uid = $parsed->claims()->get('uid'); // 42
```

要点：

- `parse()` 只负责把字符串解析为 `Token` 对象，**不会验证签名**；必须额外用 `Validator` 校验。
- `getValidator()->validate()` 返回 `bool`；`assert()` 在约束不满足时抛出 `Lcobucci\JWT\Validation\InvalidToken`，适合需要中断流程的场景。
- `expiresAt()`、`issuedAt()`、`canOnlyBeUsedAfter()` 接收 `DateTimeImmutable`；`identifiedBy()`、`issuedBy()`、`permittedFor()`、`relatedTo()` 接收字符串。
- `withClaim()` / `withHeader()` 用于自定义项；对已注册的 claim（如 `exp`、`iss`）应使用对应的专用方法，否则会抛出 `InvalidArgumentException`。

## 核心概念与 API

所有 API 均位于 `Lcobucci\JWT` 命名空间下（见 `src/`）。

| 组件 | 职责与典型用法 |
| --- | --- |
| `Configuration` | 小型容器，统一创建签名器、密钥、Builder、Parser、Validator。`forSymmetricSigner(Signer, Key)`（HMAC）、`forAsymmetricSigner(Signer, Key, Key)`（RSA/ECDSA，参数为签名私钥与验签公钥）、`forUnsecuredSigner()`（仅测试）。提供 `createBuilder()`、`getParser()`、`getValidator()`、`getSigner()`、`getSigningKey()`、`getVerificationKey()`、`setValidationConstraints(Constraint ...)`。 |
| `Builder` / `Token\Builder` | 链式构造 token：`identifiedBy(string)`、`issuedBy(string)`、`permittedFor(string ...)`、`relatedTo(string)`、`issuedAt(DateTimeImmutable)`、`canOnlyBeUsedAfter(DateTimeImmutable)`、`expiresAt(DateTimeImmutable)`、`withClaim(string, mixed)`、`withHeader(string, mixed)`，最后 `getToken(Signer, Key): Token\Plain`。 |
| `Parser` / `Token\Parser` | `parse(string $jwt): Token`，把紧凑序列化字符串解析为 token 对象；不做任何签名或 claim 校验。 |
| `Validator` / `Validation\Validator` | `assert(Token, Constraint ...): void`（违例抛 `Validation\InvalidToken`）、`validate(Token, Constraint ...): bool`。约束以可变参数形式传入，可叠加多个。 |
| `Token` / `Token\Plain` | token 数据载体。`headers()`、`claims()` 返回 `Token\DataSet`（提供 `get()`、`has()`、`all()`）；`payload()` 返回未签名的 `header.claims` 部分；`isExpired(DateTimeInterface)` 判断过期；`(string) $token` 输出完整 JWT。 |
| `Signer` | 签名器接口，按算法族分为：`Signer\Hmac`（`Sha256/Sha384/Sha512`，对应 `HS256/HS384/HS512`）、`Signer\Rsa`（`RS256/RS384/RS512`）、`Signer\Ecdsa`（`ES256/ES384/ES512`）、`Signer\None`（`none`，仅测试）。 |
| `Signer\Key` | 密钥封装：`new Key(string $content, string $passphrase = '')`；内容以 `file://` 开头时从文件读取（如 `new Key('file:///path/to/key.pem')`），可用于私钥/公钥。 |
| `Validation\Constraint` | 校验约束接口，内置 `SignedWith`、`ValidAt`、`IssuedBy`、`PermittedFor`、`RelatedTo`、`IdentifiedBy`；也可实现该接口编写自定义约束。 |

注册 claim 与 RFC 7519 的对应关系见 `src/Token/RegisteredClaims.php`：`iss`、`aud`、`sub`、`jti`、`iat`、`nbf`、`exp`。

### 签名算法选择

- **HMAC（对称）**：签名与验签使用同一把密钥，适合双方共享密钥的场景。示例：`new \Lcobucci\JWT\Signer\Hmac\Sha256()`。
- **RSA / ECDSA（非对称）**：用私钥签名、公钥验签，适合公钥可公开分发的场景。使用 `Configuration::forAsymmetricSigner(new \Lcobucci\JWT\Signer\Rsa\Sha256(), $privateKey, $publicKey)`，其中 `$privateKey` / `$publicKey` 为 `Signer\Key` 实例，可通过 `file://` 读取 PEM 文件。
- **None**：算法标识为 `none`，不提供任何签名保护，**仅可用于本地测试，禁止用于生产环境**。

### 校验约束

| 约束 | 构造签名 | 作用 |
| --- | --- | --- |
| `SignedWith` | `new SignedWith(Signer, Key)` | 同时校验 token 的 `alg` 与当前签名器一致、签名本身有效；校验签名必须包含此约束。 |
| `ValidAt` | `new ValidAt(Lcobucci\Clock\Clock, ?DateInterval $leeway = null)` | 基于时钟校验 `iat` 不在未来、`nbf` 已生效、`exp` 未过期；`$leeway` 为允许的时间容差。 |
| `IssuedBy` | `new IssuedBy(string ...$issuers)` | 校验 `iss` 是否属于给定的签发者列表。 |
| `PermittedFor` | `new PermittedFor(string $audience)` | 校验 `aud` 是否包含指定受众。 |
| `RelatedTo` | `new RelatedTo(string $subject)` | 校验 `sub` 是否等于指定主题。 |
| `IdentifiedBy` | `new IdentifiedBy(string $id)` | 校验 `jti` 是否等于指定 ID。 |

多约束可一次性传入校验器（接上例，`$config` 与 `$parsed` 沿用快速开始中的实例）：

```php
use Lcobucci\Clock\FrozenClock;
use Lcobucci\JWT\Validation\Constraint\IssuedBy;
use Lcobucci\JWT\Validation\Constraint\PermittedFor;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Constraint\ValidAt;

$clock = new FrozenClock(new DateTimeImmutable());
$config->getValidator()->assert(
    $parsed,
    new SignedWith($config->getSigner(), $config->getVerificationKey()),
    new ValidAt($clock),
    new IssuedBy('https://api.example.com'),
    new PermittedFor('https://client.example.com')
);
```

## 校验与安全

- **始终校验签名**：`Parser::parse()` 不验证签名。生产流程中必须用 `SignedWith`（配合正确的算法与密钥）校验后再信任 token 内容。
- **校验算法，防止算法混淆**：`SignedWith` 会比较 token 头部的 `alg` 与传入的签名器；请确保传入的签名器与预期算法一致，不要信任 token 自带的 `alg`。
- **校验关键 claims**：按业务需要组合 `ValidAt`（`iat`/`nbf`/`exp`）、`IssuedBy`（`iss`）、`PermittedFor`（`aud`）、`RelatedTo`（`sub`）、`IdentifiedBy`（`jti`），避免接受过期、错误签发方或错误受众的 token。
- **不要使用 `none` 算法处理生产数据**：`Signer\None` 和 `forUnsecuredSigner()` 只适用于测试。
- **妥善保管密钥**：私钥/共享密钥不要写入源码、README 或提交到仓库；建议通过环境变量或 `file://` 指向受控的密钥文件，并限制文件权限。
- **本文档中的所有密钥（如 `testing`）和域名均为测试占位值**，不含任何真实凭据；请勿直接用于生产。
- 发现安全漏洞请按 [安全策略](.github/SECURITY.md) 通过 issue 报告。

## 本地开发与测试

安装开发依赖：

```shell
composer install
```

运行测试（测试套件名称见 `phpunit.xml.dist`）：

```shell
./vendor/bin/phpunit --testsuite=unit
./vendor/bin/phpunit --testsuite=functional
```

质量检查命令来自 CI 配置 [`.travis.yml`](.travis.yml)，可按需本地执行：

```shell
./vendor/bin/phpcs                 # 代码规范
./vendor/bin/phpstan analyse       # 静态分析
./vendor/bin/phpbench run -l dots --report aggregate   # 性能基准
./vendor/bin/infection --test-framework-options="--testsuite=unit" -s --min-msi=95 --min-covered-msi=95  # 变异测试（需 xdebug）
```

> 说明：上述命令为仓库既有配置。受本机 PHP 版本与依赖安装情况影响，部分命令可能无法在本地直接运行；请以 CI 实际执行结果为准，并在报告中如实标注未执行的检查。

## 贡献、安全与许可证

- [贡献指南](.github/CONTRIBUTING.md)：提交 PR 的规范（改进文档时别忘了更新 `README.md`）。
- [安全策略](.github/SECURITY.md)：支持版本与安全漏洞报告方式。
- [许可证](LICENSE)：BSD-3-Clause。
- 上游项目：[lcobucci/jwt](https://github.com/lcobucci/jwt)；v3.3 稳定版文档（历史参考）：[3.3 README](https://github.com/lcobucci/jwt/blob/3.3/README.md)。
