<?php

declare(strict_types=1);

namespace Pisko\CardMarket\Exception;

use Pisko\CardMarket\CardMarketException;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Class HttpClientException.
 *
 * https://apiv2.cardmarket.com/ws/documentation/API_2.0:Response_Codes
 *
 * @author Nicolas Perussel <nicolas.perussel@gmail.com>
 */
final class HttpClientException extends \RuntimeException implements CardMarketException
{
    /**
     * @var ResponseInterface
     */
    private $response;

    public function __construct(string $message, int $code, ResponseInterface $response)
    {
        $this->response = $response;
        parent::__construct($message, $code);
    }

    public static function badRequest(ResponseInterface $response): self
    {
        $body = $response->getContent(false);

        // A 400 without (or with a parameterised) Content-Type must still end
        // up as an HttpClientException: the header may be missing (proxy,
        // empty body) or carry a charset ("application/json; charset=utf-8").
        $contentType = $response->getHeaders(false)['content-type'][0] ?? '';
        $mediaType = strtolower(trim(explode(';', $contentType)[0]));

        if ($mediaType !== 'application/json') {
            $message = $body;
        } else {
            $decoded = json_decode($body, true);
            $message = is_array($decoded) && is_string($decoded['message'] ?? null) ? $decoded['message'] : 'Unknown';
        }

        $message = sprintf("The parameters passed to the API were invalid. Check your inputs!\n\n%s", $message);

        return new self($message, 400, $response);
    }

    public static function unauthorized(ResponseInterface $response): self
    {
        return new self('Authentication or authorization fails during your request, e.g. your Authorization (signature) is not correct.', 401, $response);
    }

    public static function forbidden(ResponseInterface $response): self
    {
        return new self('You try to access a forbidden resource. Check your Authorization Header.', 403, $response);
    }

    public static function notFound(ResponseInterface $response): self
    {
        return new self('The endpoint you have tried to access does not exist.', 404, $response);
    }

    public static function tooManyRequests(ResponseInterface $response): self
    {
        return new self('You have reached your maximum calls per day.', 429, $response);
    }

    public static function noContent(ResponseInterface $response): self
    {
        return new self('Response contain no data.', 204, $response);
    }

    public function getResponse(): ResponseInterface
    {
        return $this->response;
    }
}
