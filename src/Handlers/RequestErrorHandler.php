<?php

declare(strict_types=1);

namespace LupaSearch\Handlers;

use GuzzleHttp\Exception\ClientException;
use InvalidArgumentException;
use LupaSearch\Exceptions\ApiException;
use LupaSearch\Exceptions\AuthenticationException;
use LupaSearch\Exceptions\BadRequestException;
use LupaSearch\Exceptions\NotFoundException;
use LupaSearch\Exceptions\TooManyRequestsException;
use LupaSearch\Utils\JsonUtils;
use Psr\Http\Message\ResponseInterface;
use Throwable;

use function is_string;

class RequestErrorHandler implements ErrorHandlerInterface
{
    public function handle(Throwable $throwable): void
    {
        $code = (int)$throwable->getCode();

        switch ($code) {
            case 400:
                throw new BadRequestException($this->resolveMessage($throwable), $code, $throwable);
            case 401:
                throw new AuthenticationException($this->resolveMessage($throwable), $code, $throwable);
            case 404:
                throw new NotFoundException($this->resolveMessage($throwable), $code, $throwable);
            case 429:
                throw new TooManyRequestsException($this->resolveMessage($throwable), $code, $throwable);
            default:
                throw new ApiException($throwable->getMessage(), $code, $throwable);
        }
    }

    public function parseMessage(Throwable $throwable): string
    {
        if ($throwable instanceof ClientException) {
            /** @var ResponseInterface $response */
            $response = $throwable->getResponse();
            $body = (string) $response->getBody();
            $json = JsonUtils::jsonDecode($body, true);

            return isset($json['errors'])
                ? implode(
                    '. ',
                    array_map(static function ($error) {
                        return is_string($error)
                            ? $error
                            : (isset($error['message'])
                                ? $error['message']
                                : 'Unknown error');
                    }, $json['errors'])
                )
                : '';
        }

        return 'Unknown error: ' . $throwable->getMessage();
    }

    private function resolveMessage(Throwable $throwable): string
    {
        try {
            $message = $this->parseMessage($throwable);
        } catch (InvalidArgumentException $exception) {
            $message = '';
        }

        return '' !== $message ? $message : $throwable->getMessage();
    }
}
