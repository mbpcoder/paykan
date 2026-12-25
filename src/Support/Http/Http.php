<?php

namespace MbpCoder\Payment\Support\Http;

use GuzzleHttp\Exception\GuzzleException;
use MbpCoder\Payment\Exceptions\GatewayException;

/**
 * A minimal, fluent HTTP client backed by Guzzle.
 *
 * It mirrors the small subset of Laravel's HTTP client API that the payment
 * providers use (acceptJson, withHeaders, withOptions, withUserAgent, asForm,
 * timeout, withoutVerifying, get, post) so the providers can stay
 * framework-agnostic while reading naturally.
 *
 * Any method can be used as an entry point statically, e.g.
 * Http::acceptJson()->post(...). For that to work the methods themselves must
 * stay private: PHP only invokes __callStatic for inaccessible methods, and
 * throws an Error when a public instance method is called statically.
 *
 * @method self acceptJson()
 * @method static self acceptJson()
 * @method self asForm()
 * @method static self asForm()
 * @method self withHeader(string $name, string $value)
 * @method static self withHeader(string $name, string $value)
 * @method self withHeaders(array $headers)
 * @method static self withHeaders(array $headers)
 * @method self withToken(string $token, string $type = 'Bearer')
 * @method static self withToken(string $token, string $type = 'Bearer')
 * @method self withUserAgent(string $userAgent)
 * @method static self withUserAgent(string $userAgent)
 * @method self withOptions(array $options)
 * @method static self withOptions(array $options)
 * @method self timeout(int $seconds)
 * @method static self timeout(int $seconds)
 * @method self connectTimeout(int $seconds)
 * @method static self connectTimeout(int $seconds)
 * @method self withoutVerifying()
 * @method static self withoutVerifying()
 * @method Response get(string $url, array $query = [])
 * @method static Response get(string $url, array $query = [])
 * @method Response post(string $url, array $data = [])
 * @method static Response post(string $url, array $data = [])
 * @method Response put(string $url, array $data = [])
 * @method static Response put(string $url, array $data = [])
 */
class Http
{
    private array $headers = [];
    private array $options = ['http_errors' => false];
    private bool $asForm = false;

    private const METHODS = [
        'acceptJson',
        'asForm',
        'withHeader',
        'withHeaders',
        'withToken',
        'withUserAgent',
        'withOptions',
        'timeout',
        'connectTimeout',
        'withoutVerifying',
        'get',
        'post',
        'put',
    ];

    public static function __callStatic(string $name, array $arguments): mixed
    {
        return (new self())->__call($name, $arguments);
    }

    public function __call(string $name, array $arguments): mixed
    {
        if (!in_array($name, self::METHODS, true)) {
            throw new \BadMethodCallException(sprintf('Method %s::%s() does not exist.', self::class, $name));
        }

        return $this->{$name}(...$arguments);
    }

    private function acceptJson(): self
    {
        $this->headers['Accept'] = 'application/json';
        return $this;
    }

    private function asForm(): self
    {
        $this->asForm = true;
        $this->headers['Content-Type'] = 'application/x-www-form-urlencoded';
        return $this;
    }

    private function withHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    private function withHeaders(array $headers): self
    {
        $this->headers = array_merge($this->headers, $headers);
        return $this;
    }

    private function withToken(string $token, string $type = 'Bearer'): self
    {
        $this->headers['Authorization'] = trim($type . ' ' . $token);
        return $this;
    }

    private function withUserAgent(string $userAgent): self
    {
        $this->headers['User-Agent'] = $userAgent;
        return $this;
    }

    private function withOptions(array $options): self
    {
        $this->options = array_merge($this->options, $options);
        return $this;
    }

    private function timeout(int $seconds): self
    {
        $this->options['timeout'] = $seconds;
        return $this;
    }

    private function connectTimeout(int $seconds): self
    {
        $this->options['connect_timeout'] = $seconds;
        return $this;
    }

    private function withoutVerifying(): self
    {
        $this->options['verify'] = false;
        return $this;
    }

    private function get(string $url, array $query = []): Response
    {
        $options = $this->buildOptions();
        if ($query) {
            $options['query'] = $query;
        }
        return $this->send('GET', $url, $options);
    }

    private function post(string $url, array $data = []): Response
    {
        $options = $this->buildOptions();
        $options[$this->asForm ? 'form_params' : 'json'] = $data;
        return $this->send('POST', $url, $options);
    }

    private function put(string $url, array $data = []): Response
    {
        $options = $this->buildOptions();
        $options[$this->asForm ? 'form_params' : 'json'] = $data;
        return $this->send('PUT', $url, $options);
    }

    private function buildOptions(): array
    {
        $options = $this->options;
        if ($this->headers) {
            $options['headers'] = array_merge($options['headers'] ?? [], $this->headers);
        }
        return $options;
    }

    private function send(string $method, string $url, array $options): Response
    {
        try {
            $client = ClientFactory::make();
            return new Response($client->request($method, $url, $options));
        } catch (GuzzleException $e) {
            throw new GatewayException($e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
