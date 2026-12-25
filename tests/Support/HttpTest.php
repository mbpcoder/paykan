<?php

namespace MbpCoder\Payment\Tests\Support;

use BadMethodCallException;
use MbpCoder\Payment\Support\Http\Http;
use MbpCoder\Payment\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class HttpTest extends TestCase
{
    public static function entryPoints(): array
    {
        return [
            'acceptJson' => ['acceptJson', []],
            'asForm' => ['asForm', []],
            'withHeader' => ['withHeader', ['X-A', '1']],
            'withHeaders' => ['withHeaders', [['X-A' => '1']]],
            'withToken' => ['withToken', ['t']],
            'withUserAgent' => ['withUserAgent', ['ua']],
            'withOptions' => ['withOptions', [['verify' => false]]],
            'timeout' => ['timeout', [10]],
            'connectTimeout' => ['connectTimeout', [10]],
            'withoutVerifying' => ['withoutVerifying', []],
        ];
    }

    #[DataProvider('entryPoints')]
    public function test_every_method_works_statically_and_chained(string $method, array $arguments): void
    {
        $this->fakeHttp([$this->jsonResponse(['ok' => true])]);

        $response = Http::{$method}(...$arguments)->{$method}(...$arguments)->post('https://gateway.test', ['a' => 1]);

        $this->assertSame(['ok' => true], $response->json());
    }

    public function test_internal_methods_are_not_exposed(): void
    {
        $this->expectException(BadMethodCallException::class);

        Http::send('GET', 'https://gateway.test', []);
    }
}
