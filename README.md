# R2Soft Canvi - SDK PHP

SDK PHP para integração com a API Canvi.

Compatibilidade: PHP 8.0, 8.2 e 8.3 (testes automatizados em matriz GitHub Actions). Dependências PSR-3: `psr/log` ^1.1|^2|^3 (compatível com Monolog 3/Laravel 12).

## Ambiente de Desenvolvimento

Este projeto inclui um ambiente Docker para desenvolvimento do pacote (SDK), com:
- PHP 8.0 (contêiner principal)
- Composer (container dedicado)
- Xdebug opcional (para debug CLI) (caso habilitado no build)
- PHPUnit para execução de testes

Pré-requisitos
- Docker e Docker Compose instalados

Comandos básicos

1) Build das imagens
- docker compose build --no-cache

2) Subir o serviço PHP (opcional; você pode usar apenas `run`/`exec`)
- docker compose up -d

3) Instalar dependências
- docker compose run --rm composer install

4) Executar comandos PHP dentro do container
- docker compose exec php php -v
- docker compose exec php php -m
- docker compose exec php php path/para/script.php

5) Rodar testes

```bash
# Executar o script de testes organizado os testes
sh ./run_tests.sh

# Executar todos os testes a partir do container
docker exec canvi-php-dev php ./vendor/bin/phpunit

# Executar testes de um diretório específico
docker exec canvi-php-dev php ./vendor/bin/phpunit tests/Services

# Executar um teste específico
docker exec canvi-php-dev php ./vendor/bin/phpunit tests/Services/CanviAuthServiceTest.php

# Executar com cobertura de código (requer Xdebug)
docker exec canvi-php-dev php ./vendor/bin/phpunit --coverage-html coverage
```

#### Estrutura de Testes

- `tests/`: Contém todos os testes do projeto
  - `Services/`: Testes para os serviços do SDK
  - `CanviClientTest.php`: Testes para o cliente principal
  - `SmokeTest.php`: Testes de fumaça para verificação básica

#### Testes de Integração

Os testes de integração exigem configurações adicionais, como chaves de API válidas. Eles são executados apenas quando as variáveis de ambiente necessárias estão definidas.

Para configurar as credenciais para testes de integração, crie um arquivo `.env` na raiz do projeto com as seguintes variáveis:

```env
CANVI_API_KEY=seu_api_key
CANVI_API_SECRET=seu_api_secret
CANVI_BASE_URL=https://gateway-homol.service-canvi.com.br
```

#### Executando Testes Específicos

Você pode executar testes específicos usando filtros do PHPUnit:

```bash
# Executar apenas testes com a anotação @group auth
docker compose exec -T php ./vendor/bin/phpunit --group auth

# Executar testes que correspondam a um padrão
docker compose exec -T php ./vendor/bin/phpunit --filter testGenerateToken
```

6) Logs
- docker compose logs -f php

Xdebug (CLI)

Ativar Xdebug
1. Habilite a flag de build:
    - No docker-compose.yml, em build.args: `ENABLE_XDEBUG: "1"`
    - Rebuild do serviço PHP: `docker compose build --no-cache php`
2. Defina o modo em runtime (no seu shell):
    - `export XDEBUG_MODE=debug`
3. Opcional: configure host/porta (default já definido):
    - `export XDEBUG_CLIENT_HOST=host.docker.internal` (em Linux, pode usar `172.17.0.1`)
    - `export XDEBUG_CLIENT_PORT=9003`
4. Suba/Recrie os serviços:
    - `docker compose up -d --force-recreate php`

Dicas
- Em Linux, `host.docker.internal` pode não resolver. Use o IP do host ou `gateway` da rede Docker:
    - `ip -4 addr show docker0` para descobrir o IP do host ou
    - defina manualmente: `XDEBUG_CLIENT_HOST=172.17.0.1`.

Manutenção
- Derrubar serviços: `docker compose down`
- Derrubar e remover volumes anônimos (cuidado): `docker compose down -v`
- Atualizar dependências: `docker compose run --rm composer update`

## Testes e Qualidade de Código

O projeto inclui configurações para análise estática de código e formatação:

### PHPStan

O PHPStan é usado para análise estática de código. Para executar:

```bash
docker compose exec -T php ./vendor/bin/phpstan analyse
```

### PHP-CS-Fixer

O PHP-CS-Fixer é usado para padronizar a formatação do código. Para formatar o código:

```bash
docker compose exec -T php ./vendor/bin/php-cs-fixer fix
```

## Resolução de problemas
- Erro ao copiar *.ini no build: verifique se `php_ini_configuration.ini` e `xdebug_configuration.ini` existem na raiz do projeto.
- 404 no Nginx: garanta que exista `public/index.php` ou ajuste `root` no arquivo `NginxConfigurationFile.conf`.
- Xdebug não conecta: checar `XDEBUG_MODE`, `XDEBUG_CONFIG` e firewall local (porta 9003).

Licença
- Consulte o arquivo de licença do projeto.

---

## Integração contínua
- Workflow em `.github/workflows/phpunit.yml` roda a suíte de testes em PHP 8.0, 8.2 e 8.3.

---

Integração com a API Canvi (SDK)

URLs Base
- Sandbox: https://gateway-homol.service-canvi.com.br
- Produção: sob demanda

Estrutura de Resposta
A API retorna geralmente um envelope:
{
  "code": "string",
  "mensagem": "string",
  "data": any
}

Este SDK passa a retornar diretamente o conteúdo de data quando presente (para respostas 2xx). Em erros, as mensagens priorizam os campos mensagem/code.

Instalação de dependências úteis (PSR-18/17)
Se não estiver usando um container DI que injete clientes/factories PSR, recomendamos:
- guzzlehttp/guzzle ^7.9 (HTTP client)
- guzzlehttp/psr7 ^2
- http-interop/http-factory-guzzle ^1.2

Exemplo de bootstrap com Guzzle
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use R2Soft\Canvi\CanviClient;

$httpClient = new GuzzleClient([ 'timeout' => 10 ]);
$factory = new HttpFactory();

$client = new CanviClient(
    baseUrl: 'https://gateway-homol.service-canvi.com.br',
    apiKey: 'SEU_TOKEN',
    httpClient: $httpClient,
    requestFactory: $factory,
    streamFactory: $factory,
    maxRetries: 2,          // opcional (retry 429/5xx)
    retryDelayMs: 300        // opcional
);

Idempotência
Muitos endpoints aceitam idempotência. Basta enviar um UUID no terceiro parâmetro dos métodos create/post:
$payload = [ /* ... */ ];
$res = $client->post('/charges/boleto', $payload, '550e8400-e29b-41d4-a716-446655440000');

Uso dos serviços
// Boleto
$boleto = new R2Soft\Canvi\Services\CanviBoletoService($client);
$resp = $boleto->create([/*payload*/], idempotencyKey: null);

// Pix Dinâmico
$pix = new R2Soft\Canvi\Services\CanviPixService($client);
$resp = $pix->createDynamic([/*payload*/]);

Validação de Webhook
O validador padrão suporta HMAC (sha256) ou verificação com chave pública e valida tolerância temporal.
use R2Soft\Canvi\Webhook\DefaultWebhookValidator;
use R2Soft\Canvi\Webhook\WebhookHandler;

$validator = new DefaultWebhookValidator(
    signatureHeader: 'X-Canvi-Signature',
    secret: 'SEU_SEGREDO_HMAC',     // ou publicKey: "-----BEGIN PUBLIC KEY-----..."
    publicKey: null,
    algorithm: 'sha256',
    tolerance: 300
);

$handler = new WebhookHandler($validator);
$server = $_SERVER;               // cabeçalhos
$raw = file_get_contents('php://input');
$result = $handler->handle($server, $raw);
if ($result['ok']) {
    $event = $result['event'];
    // processe
} else {
    http_response_code(400);
}

Autenticação (geração de token)
Caso sua integração exija gerar um token de acesso a partir de credenciais (api_key/api_secret), use o serviço de autenticação:

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use R2Soft\Canvi\CanviClient;
use R2Soft\Canvi\Services\CanviAuthService;

$http = new GuzzleClient();
$factory = new HttpFactory();
$client = new CanviClient(
    baseUrl: 'https://gateway-homol.service-canvi.com.br',
    apiKey: getenv('CANVI_API_KEY') ?: null,     // opcional; usado se não passar credenciais explicitamente
    apiSecret: getenv('CANVI_API_SECRET') ?: null,
    httpClient: $http,
    requestFactory: $factory,
    streamFactory: $factory,
);

$auth = new CanviAuthService($client, authPath: '/api/v1/auth/token'); // ajuste o path conforme a documentação
$token = $auth->generateToken(); // usa api_key/api_secret do próprio cliente
// ou informe credenciais explicitamente:
// $token = $auth->generateToken(['api_key' => '...', 'api_secret' => '...']);

// A partir daqui, o cliente já enviará Authorization: Bearer <token>
$boleto = new R2Soft\Canvi\Services\CanviBoletoService($client);
$resp = $boleto->create([/* payload */]);

Observações
- Confirme os paths exatos dos endpoints na documentação oficial.
- Este SDK mapeia erros priorizando mensagem/code e campos de validação em erros/fields.

## Armazenamento de tokens em banco (obrigatório)
O SDK agora guarda o token de acesso em banco de dados (não há fallback para arquivo). Defina as variáveis de ambiente:
```
BD_PJ_HOST=...
BD_PJ_PORT=...
BD_PJ_DATABASE=...
BD_PJ_LOGIN=...
BD_PJ_PASSWORD=...
BD_PJ_SCHEMA=public   # opcional
```

DDL sugerida (PostgreSQL):
```sql
CREATE TABLE IF NOT EXISTS <schema>.canvi_tokens (
    identifier VARCHAR(255) NOT NULL,
    wallet_id VARCHAR(255) NOT NULL,
    token TEXT NOT NULL,
    expires_at BIGINT NOT NULL,
    created_at BIGINT NOT NULL,
    PRIMARY KEY (wallet_id)
);
```
O controle é por `wallet_id`: apenas um token por wallet. O `identifier` é o hash da `apiKey` (ou `default`, sem chave): o token só é reutilizado pela mesma credencial. Ao criar um `TokenStorage` próprio, nunca use uma credencial como `identifier`; use `TokenStorage::identifierFor($apiKey)`. Informe o `walletId` no construtor do `CanviClient` (padrão `default`). Múltiplas aplicações/servidores podem compartilhar a tabela desde que usem wallets distintas. Garanta que o usuário do banco tenha permissão de leitura/escrita nessa tabela.
