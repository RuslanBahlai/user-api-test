<?php

namespace App\EventListener;

use App\Exception\ValidationException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ApiExceptionListener
{
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        $statusCode = $exception->getCode() >= Response::HTTP_INTERNAL_SERVER_ERROR ? Response::HTTP_INTERNAL_SERVER_ERROR : $exception->getCode();
        $message = $statusCode >= Response::HTTP_INTERNAL_SERVER_ERROR ? 'Internal Server Error' : $exception->getMessage();

        $data = [
            'error' => $message,
            'code'  => $statusCode,
        ];

        if ($exception instanceof ValidationException) {
            $details = [];
            foreach ($exception->getViolations() as $violation) {
                $details[$violation->getPropertyPath()] = $violation->getMessage();
            }

            $data = [
                'error'   => 'Validation failed',
                'code'    => $statusCode,
                'details' => $details,
            ];
        }

        $response = new JsonResponse($data, $statusCode);

        if ($exception instanceof HttpExceptionInterface) {
            foreach ($exception->getHeaders() as $key => $value) {
                $response->headers->set($key, $value);
            }
        }

        $event->setResponse($response);
    }
}
