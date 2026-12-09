<?php

namespace App\ValueResolver;

use App\Dto\Cart\CartCalculateRequest;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Serializer\Exception\ExceptionInterface as SerializerException;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final readonly class CartCalculateRequestValueResolver implements ValueResolverInterface
{
    public function __construct(
        private SerializerInterface $serializer,
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * @return iterable<CartCalculateRequest>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        if (CartCalculateRequest::class !== $argument->getType()) {
            return [];
        }

        try {
            $payload = $this->serializer->deserialize($request->getContent(), CartCalculateRequest::class, 'json');
        } catch (SerializerException $exception) {
            throw new BadRequestHttpException('Invalid request body.', $exception);
        }

        $violations = $this->validator->validate($payload);
        if (0 < $violations->count()) {
            $messages = [];
            foreach ($violations as $violation) {
                $messages[] = \sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage());
            }

            throw new BadRequestHttpException(implode("\n", $messages));
        }

        return [$payload];
    }
}
