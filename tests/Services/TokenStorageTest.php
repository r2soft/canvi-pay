<?php

declare(strict_types=1);

namespace Tests\Services;

use PDO;
use PHPUnit\Framework\TestCase;
use R2Soft\Canvi\Services\TokenStorage;

class TokenStorageTest extends TestCase
{
    private PDO $pdo;
    private TokenStorage $tokenStorage;

    protected function setUp(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('PDO SQLite não está disponível no ambiente de testes');
        }

        $this->pdo = new PDO('sqlite::memory:');
        $this->tokenStorage = new TokenStorage($this->pdo, 'test_identifier', 'wallet-1');
    }

    public function testSaveAndLoadToken(): void
    {
        $token = 'test_token_123';
        $expiresIn = 3600; // 1 hora

        // Salva o token
        $this->tokenStorage->saveToken($token, $expiresIn);

        // Carrega o token salvo
        $tokenData = $this->tokenStorage->loadToken();

        // Verifica se o token foi salvo e carregado corretamente
        $this->assertIsArray($tokenData);
        $this->assertArrayHasKey('token', $tokenData);
        $this->assertArrayHasKey('expires_at', $tokenData);
        $this->assertArrayHasKey('created_at', $tokenData);
        $this->assertSame($token, $tokenData['token']);
        $this->assertGreaterThan(time(), $tokenData['expires_at']);
        $this->assertLessThanOrEqual(time() + $expiresIn, $tokenData['expires_at']);
    }

    public function testClearToken(): void
    {
        // Salva um token
        $this->tokenStorage->saveToken('test_token', 3600);

        // Verifica se o token foi salvo
        $this->assertNotNull($this->tokenStorage->loadToken());

        // Limpa o token
        $this->tokenStorage->clearToken();

        // Verifica se o token foi removido
        $this->assertNull($this->tokenStorage->loadToken());
    }

    public function testExpiredTokenIsCleared(): void
    {
        $this->tokenStorage->saveToken('token_expired', 1);
        // Força expiração direta alterando a coluna
        $this->pdo->exec('UPDATE canvi_tokens SET expires_at = ' . (time() - 10));

        $this->assertNull($this->tokenStorage->loadToken());
    }

    public function testInvalidIdentifierThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TokenStorage($this->pdo, '', 'wallet-1');
    }

    public function testInvalidWalletThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TokenStorage($this->pdo, 'id', '');
    }

    public function testInvalidExpirationThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->tokenStorage->saveToken('abc', 0);
    }

    public function testDifferentWalletsAreIsolated(): void
    {
        $walletA = new TokenStorage($this->pdo, 'test_identifier', 'wallet-A');
        $walletB = new TokenStorage($this->pdo, 'test_identifier', 'wallet-B');

        $walletA->saveToken('token-A', 3600);
        $this->assertSame('token-A', $walletA->loadToken()['token']);
        $this->assertNull($walletB->loadToken());
    }

    public function testIdentifierForNaoExpoeAChave(): void
    {
        $id = TokenStorage::identifierFor('segredo-da-conta');

        $this->assertStringNotContainsString('segredo-da-conta', $id);
        $this->assertSame($id, TokenStorage::identifierFor('segredo-da-conta'));
        $this->assertNotSame($id, TokenStorage::identifierFor('outro-segredo'));
        $this->assertSame('default', TokenStorage::identifierFor(null));
        $this->assertSame('default', TokenStorage::identifierFor(''));
    }

    public function testTokenDeOutraCredencialNaoEReutilizado(): void
    {
        $contaA = new TokenStorage($this->pdo, TokenStorage::identifierFor('segredo-A'), 'default');
        $contaB = new TokenStorage($this->pdo, TokenStorage::identifierFor('segredo-B'), 'default');

        $contaA->saveToken('token-A', 3600);

        $this->assertNull($contaB->loadToken());
        $this->assertSame('token-A', $contaA->loadToken()['token']);
    }

    public function testLinhaAntigaComChaveEmTextoPuroESubstituida(): void
    {
        (new TokenStorage($this->pdo, 'segredo-A', 'default'))->saveToken('token-antigo', 3600);

        $novo = new TokenStorage($this->pdo, TokenStorage::identifierFor('segredo-A'), 'default');
        $this->assertNull($novo->loadToken());

        $novo->saveToken('token-novo', 3600);
        $this->assertSame('token-novo', $novo->loadToken()['token']);
        $this->assertSame(
            [TokenStorage::identifierFor('segredo-A')],
            $this->pdo->query('SELECT identifier FROM canvi_tokens')->fetchAll(PDO::FETCH_COLUMN)
        );
    }
}
