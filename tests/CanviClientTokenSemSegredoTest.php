<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;
use R2Soft\Canvi\CanviClient;
use R2Soft\Canvi\Services\TokenStorage;

final class CanviClientTokenSemSegredoTest extends TestCase
{
    private string $dir;
    private string $segredo;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/canvi-tokens';
        $this->segredo = 'segredo-' . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        (new TokenStorage($this->dir, $this->segredo))->clearToken();
        (new TokenStorage($this->dir, TokenStorage::identifierFor($this->segredo)))->clearToken();
    }

    public function testNaoGravaAChaveNoArquivo(): void
    {
        (new CanviClient('https://example.test', $this->segredo, 'id'))->setAccessToken('token-novo', 3600);

        $this->assertStringNotContainsString($this->segredo, $this->conteudo());
        $salvo = (new TokenStorage($this->dir, TokenStorage::identifierFor($this->segredo)))->loadToken();
        $this->assertSame('token-novo', $salvo['token']);
    }

    public function testApagaAEntradaGravadaPelaVersaoAnterior(): void
    {
        (new TokenStorage($this->dir, $this->segredo))->saveToken('token-antigo', 3600);
        $this->assertStringContainsString($this->segredo, $this->conteudo());

        (new CanviClient('https://example.test', $this->segredo, 'id'))->setAccessToken('token-novo', 3600);

        $this->assertStringNotContainsString($this->segredo, $this->conteudo());
    }

    private function conteudo(): string
    {
        return (string) file_get_contents($this->dir . '/canvi_token.json');
    }
}
