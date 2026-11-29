<?php

declare(strict_types=1);

namespace Pisko\CardMarket\Tests\Resources;

use DG\BypassFinals;
use PHPUnit\Framework\TestCase;
use Pisko\CardMarket\Exception\HttpClientException;
use Pisko\CardMarket\Exception\HttpServerException;
use Pisko\CardMarket\Exception\UnknownErrorException;
use Pisko\CardMarket\HttpClient\HttpClientCreator;
use Pisko\CardMarket\Resources\HttpCaller;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class HttpCallerTest extends TestCase
{
    private $httpClientCreatorMock;

    protected function setUp(): void
    {
        parent::setUp();

        BypassFinals::enable();

        $this->httpClientCreatorMock = $this->createMock(HttpClientCreator::class);

        $this->httpClientCreatorMock->method('getUrl')
            ->willReturn(HttpClientCreator::API_URL);

        $this->httpClientCreatorMock
          ->method('retrieveAppCredentials')
          ->willReturn([
            'application_secret' => 'app_secret',
            'application_token' => 'app_token',
            'access_token' => 'token',
            'access_secret' => 'secret',
          ]);
    }

    public function testIfInstanceIdHttpCaller()
    {
        $this->assertInstanceOf(HttpCaller::class, $this->setAbstracthttpCallerWithCustomMockResponse(
            new MockResponse('{"message": "coucou"}', []),
        ));
    }

    public function testBadExceptionWithoutJsonHeader()
    {
        $abtractHttpCaller = $this->setAbstracthttpCallerWithCustomMockResponse(
            new MockResponse('coucou', [
            'http_code' => 400,
            'response_headers' => [
              'Content-Type' => 'application/fake',
            ],
          ]),
        );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage("The parameters passed to the API were invalid. Check your inputs!\n\ncoucou");
        $abtractHttpCaller->get('/fake');
    }

    public function testBadRequestWithoutContentTypeHeader()
    {
        $abtractHttpCaller = $this->setAbstracthttpCallerWithCustomMockResponse(
            new MockResponse('plain bad request', [
            'http_code' => 400,
          ]),
        );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage("The parameters passed to the API were invalid. Check your inputs!\n\nplain bad request");
        $abtractHttpCaller->get('/fake');
    }

    public function testBadRequestWithJsonContentTypeAndCharset()
    {
        $abtractHttpCaller = $this->setAbstracthttpCallerWithCustomMockResponse(
            new MockResponse('{"message": "invalid idArticle"}', [
            'http_code' => 400,
            'response_headers' => [
              'Content-Type' => 'application/json; charset=utf-8',
            ],
          ]),
        );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage("The parameters passed to the API were invalid. Check your inputs!\n\ninvalid idArticle");
        $abtractHttpCaller->get('/fake');
    }

    public function testBadRequestWithJsonContentTypeButUnreadableBody()
    {
        $abtractHttpCaller = $this->setAbstracthttpCallerWithCustomMockResponse(
            new MockResponse('<html>bad gateway</html>', [
            'http_code' => 400,
            'response_headers' => [
              'Content-Type' => 'application/json',
            ],
          ]),
        );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage("The parameters passed to the API were invalid. Check your inputs!\n\nUnknown");
        $abtractHttpCaller->get('/fake');
    }

    public function testExpectBadRequestException()
    {
        $abtractHttpCaller = $this->setAbstracthttpCallerWithCustomMockResponse(
            new MockResponse('{"message": "coucou"}', [
            'http_code' => 400,
            'response_headers' => [
              'Content-Type' => 'application/json',
            ],
          ]),
        );

        $this->expectException(HttpClientException::class);
        $abtractHttpCaller->get('/fake');
    }

    public function testExpectUnauthorizedException()
    {
        $abtractHttpCaller = $this->setAbstracthttpCallerWithCustomMockResponse(
            new MockResponse('{"message": "You don\'t have the permission."}', [
            'http_code' => 401,
            'response_headers' => [
              'Content-Type' => 'application/json',
            ],
          ]),
        );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Authentication or authorization fails during your request, e.g. your Authorization (signature) is not correct.');
        $abtractHttpCaller->get('/unahthorized');
    }

    public function testExpectForbiddenException()
    {
        $abtractHttpCaller = $this->setAbstracthttpCallerWithCustomMockResponse(
            new MockResponse('{"message": "You don\'t have the permission."}', [
            'http_code' => 403,
            'response_headers' => [
              'Content-Type' => 'application/json',
            ],
          ]),
        );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('You try to access a forbidden resource. Check your Authorization Header.');
        $abtractHttpCaller->get('/forbidden');
    }

    public function testExpectNotFoundException()
    {
        $abtractHttpCaller = $this->setAbstracthttpCallerWithCustomMockResponse(
            new MockResponse('{"message": "Resource not found."}', [
            'http_code' => 404,
            'response_headers' => [
              'Content-Type' => 'application/json',
            ],
          ]),
        );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('The endpoint you have tried to access does not exist.');
        $abtractHttpCaller->get('/not-found');
    }

    public function testExpectTooManyRequestsException()
    {
        $abtractHttpCaller = $this->setAbstracthttpCallerWithCustomMockResponse(
            new MockResponse('{"message": "Too many requests."}', [
            'http_code' => 429,
            'response_headers' => [
              'Content-Type' => 'application/json',
            ],
          ]),
        );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('You have reached your maximum calls per day.');
        $abtractHttpCaller->get('/too-many-requests');
    }

    public function testExpectError500Exception()
    {
        $abtractHttpCaller = $this->setAbstracthttpCallerWithCustomMockResponse(
            new MockResponse('{"message": "Too many requests."}', [
            'http_code' => 500,
            'response_headers' => [
              'Content-Type' => 'application/json',
            ],
          ]),
        );

        $this->expectException(HttpServerException::class);
        $this->expectExceptionMessage('An unexpected error occurred on Cardmarket servers. Status code 500.');
        $abtractHttpCaller->get('/error-500');
    }

    public function testExpectUnknownException()
    {
        $abtractHttpCaller = $this->setAbstracthttpCallerWithCustomMockResponse(
            new MockResponse('{"message": "Too many requests."}', [
            'http_code' => 1,
            'response_headers' => [
              'Content-Type' => 'application/json',
            ],
          ]),
        );

        $this->expectException(UnknownErrorException::class);
        $abtractHttpCaller->get('/unknown-exception');
    }

    private function setAbstracthttpCallerWithCustomMockResponse(MockResponse $mockResponse)
    {
        $this->httpClientCreatorMock->method('createHttpClient')->willReturn(new MockHttpClient($mockResponse));

        return new class ($this->httpClientCreatorMock) extends HttpCaller {
            public function __construct($httpClientCreator)
            {
                parent::__construct($httpClientCreator);
            }

            public function get($uri): array
            {
                return parent::get($uri);
            }
        };
    }
}
