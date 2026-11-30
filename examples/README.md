# Vault PHP SDK 示例

在仓库根目录运行 `composer install`。所有示例都从环境变量读取配置，请先设置
`VAULT_ADDR` 为 Vault 或 OpenBao 的基础地址，例如
`https://vault.example.com:8200`。私有 CA 可通过 `VAULT_CACERT` 指定 PEM 文件，
使用命名空间时可设置 `VAULT_NAMESPACE`。

## 基本用法

| 命令 | 功能 | 额外配置 |
| --- | --- | --- |
| `php examples/health.php` | 查询服务健康状态并显示服务端版本 | 无 |
| `php examples/kv-v1.php` | 写入并读回一条 KV v1 演示数据 | `VAULT_TOKEN`，可选 `VAULT_KV_MOUNT`（默认 `legacy`） |
| `php examples/kv-v2.php` | 写入并读回一条 KV v2 演示数据，显示版本号 | `VAULT_TOKEN`，可选 `VAULT_KV_MOUNT`（默认 `secret`） |

先确认挂载点的 KV 版本与脚本一致，并为 Token 授予演示路径的读写权限。
两个 KV 脚本每次都会在挂载点的 `examples/` 下创建一条随机路径的演示记录，
运行后可按输出路径清理。

## 认证

先在服务端启用并配置相应的认证方式。命令行示例和 OIDC 回调都会调用
`auth/token/lookup-self` 验证当前客户端使用的 Token，因此 Token 需要具备该端点的读取权限。
示例的成功输出不包含凭据。认证挂载点与默认值不同时，可设置
`VAULT_AUTH_MOUNT`，路径应相对于 API 的 `/v1/`，例如 `auth/cluster-prod`。

| 方式 | 命令 | 额外环境变量 | 默认认证挂载 |
| --- | --- | --- | --- |
| Token | `php examples/auth/token.php` | `VAULT_TOKEN` | 无 |
| AppRole | `php examples/auth/approle.php` | `VAULT_ROLE_ID`、`VAULT_SECRET_ID` | `auth/approle` |
| JWT | `php examples/auth/jwt.php` | `VAULT_JWT`，可选 `VAULT_JWT_ROLE` | `auth/jwt` |
| TLS 证书 | `php examples/auth/cert.php` | `VAULT_CLIENT_CERT`、`VAULT_CLIENT_KEY`，可选 `VAULT_CLIENT_KEY_PASSWORD`、`VAULT_CERT_ROLE` | `auth/cert` |
| 用户名密码 | `php examples/auth/userpass.php` | `VAULT_USERNAME`、`VAULT_PASSWORD` | `auth/userpass` |
| Kubernetes | `php examples/auth/kubernetes.php` | `VAULT_K8S_ROLE`，可选 `VAULT_K8S_JWT_FILE` | `auth/kubernetes` |
| LDAP | `php examples/auth/ldap.php` | `VAULT_USERNAME`、`VAULT_PASSWORD` | `auth/ldap` |
| RADIUS | `php examples/auth/radius.php` | `VAULT_USERNAME`、`VAULT_PASSWORD` | `auth/radius` |
| OIDC | [浏览器登录步骤](#oidc-浏览器登录) | `VAULT_OIDC_REDIRECT_URI`，可选 `VAULT_OIDC_ROLE` | `auth/oidc` |

TLS 证书示例要求 `VAULT_ADDR` 使用 HTTPS，证书和私钥变量均填写 PEM 文件路径。
Kubernetes 示例默认从 Pod 内的
`/var/run/secrets/kubernetes.io/serviceaccount/token` 读取 ServiceAccount JWT，
也可以通过 `VAULT_K8S_JWT_FILE` 指定挂载的 JWT 文件。

### OIDC 浏览器登录

1. 使用服务端的客户端回调模式配置 OIDC 角色，并在该角色和身份提供方注册
   同一个回调地址 `http://localhost:8250/`。
2. 将 `VAULT_OIDC_REDIRECT_URI` 设为 `http://localhost:8250/`。如果服务端未设置默认角色，
   还需设置 `VAULT_OIDC_ROLE`。若 OIDC 配置在 JWT 挂载下，将 `VAULT_AUTH_MOUNT` 设为
   对应路径，例如 `auth/jwt`。
3. 在仓库根目录启动本地 PHP 开发服务器。

   ~~~sh
   php -S localhost:8250 -t examples/auth/oidc
   ~~~

4. 在同一个浏览器中打开 `http://localhost:8250/` 并完成登录。应用在服务端会话中保存登录
   状态，收到回调后换取 Token，并在当前请求中完成 Token 验证。
