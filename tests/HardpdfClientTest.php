<?php

declare(strict_types=1);

namespace Hardpdf\Laravel\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Hardpdf\Laravel\HardpdfClient;
use PHPUnit\Framework\TestCase;

class HardpdfClientTest extends TestCase
{
    public function test_get_access_token_uses_basic_auth_and_returns_token(): void
    {
        $history = [];
        $handlerStack = $this->mockStack([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'access_token' => 'abc123',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
            ])),
        ], $history);

        $client = $this->client($handlerStack);
        $token = $client->getAccessToken();

        $this->assertSame('abc123', $token);
        $this->assertCount(1, $history);

        $request = $history[0]['request'];
        $this->assertStringEndsWith('oauth/token', $request->getUri()->getPath());
        $this->assertSame('Basic '.base64_encode('client-id:client-secret'), $request->getHeaderLine('Authorization'));
        $this->assertSame('application/json', $request->getHeaderLine('Accept'));
    }

    public function test_render_posts_html_with_bearer_token(): void
    {
        $history = [];
        $handlerStack = $this->mockStack([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'access_token' => 'abc123',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
            ])),
            new Response(200, ['Content-Type' => 'application/pdf'], '%PDF-1.4'),
        ], $history);

        $client = $this->client($handlerStack);
        $pdf = $client->render('<h1>Hello</h1>', ['print_background' => true]);

        $this->assertSame('%PDF-1.4', $pdf);
        $this->assertCount(2, $history);

        $tokenRequest = $history[0]['request'];
        $renderRequest = $history[1]['request'];

        $this->assertStringEndsWith('oauth/token', $tokenRequest->getUri()->getPath());
        $this->assertStringEndsWith('render', $renderRequest->getUri()->getPath());
        $this->assertSame('Bearer abc123', $renderRequest->getHeaderLine('Authorization'));
        $this->assertSame('application/pdf', $renderRequest->getHeaderLine('Accept'));
        $this->assertSame('application/json', $renderRequest->getHeaderLine('Content-Type'));

        $body = json_decode((string) $renderRequest->getBody(), true);
        $this->assertSame('<h1>Hello</h1>', $body['html']);
        $this->assertSame(['print_background' => true], $body['options']);
    }

    private function client(HandlerStack $handlerStack): HardpdfClient
    {
        return new HardpdfClient(
            new Client([
                'handler' => $handlerStack,
                'base_uri' => 'https://api.example.com/v1/',
            ]),
            [
                'client_id' => 'client-id',
                'client_secret' => 'client-secret',
                'cache_token' => false,
            ]
        );
    }

    private function mockStack(array $responses, array &$history): HandlerStack
    {
        $mock = new MockHandler($responses);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));

        return $stack;
    }
}
