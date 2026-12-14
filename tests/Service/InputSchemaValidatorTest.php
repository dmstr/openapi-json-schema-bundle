<?php
// file generated with AI assistance: Claude Code - 2026-11-23 22:48:50 UTC

declare(strict_types=1);

namespace Dmstr\OpenApiJsonSchema\Tests\Service;

use Dmstr\OpenApiJsonSchema\Interface\InputSchemaResolverInterface;
use Dmstr\OpenApiJsonSchema\Service\InputSchemaValidator;
use PHPUnit\Framework\TestCase;
use Dmstr\OpenApiJsonSchema\Exception\InputRejectedExceptionInterface;
use Dmstr\OpenApiJsonSchema\Exception\InputValidationException;
use Dmstr\OpenApiJsonSchema\Exception\MalformedInputException;
use Dmstr\OpenApiJsonSchema\Exception\NoInputSchemaException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class InputSchemaValidatorTest extends TestCase
{
    private InputSchemaValidator $validator;

    protected function setUp(): void
    {
        $resolver = new class implements InputSchemaResolverInterface {
            public function supports(string $operationName, array $context = []): bool
            {
                return $operationName === 'thing_prune'
                    || ($operationName === 'thing_complete' && isset($context['id']));
            }

            public function resolve(string $operationName, array $context = []): ?array
            {
                // a per-instance schema: the required field depends on the id
                if ($operationName === 'thing_complete' && isset($context['id'])) {
                    return [
                        'type' => 'object',
                        'properties' => [$context['id'] => ['type' => 'string']],
                        'required' => [$context['id']],
                        'additionalProperties' => false,
                    ];
                }

                return $this->supports($operationName) ? [
                    'type' => 'object',
                    'properties' => ['days' => ['type' => 'integer', 'minimum' => 1]],
                    'additionalProperties' => false,
                ] : null;
            }
        };
        $this->validator = new InputSchemaValidator($resolver);
    }

    public function testValidRawBodyIsDecoded(): void
    {
        self::assertSame(['days' => 7], $this->validator->validateRaw('thing_prune', '{"days": 7}'));
    }

    public function testEmptyBodyCountsAsEmptyObject(): void
    {
        self::assertSame([], $this->validator->validateRaw('thing_prune', ''));
        self::assertSame([], $this->validator->validateRaw('thing_prune', '{}'));
    }

    public function testSchemaViolationIs422(): void
    {
        $this->expectException(InputValidationException::class);
        $this->validator->validateRaw('thing_prune', '{"days": 0}');
    }

    public function testUnknownPropertyIs422(): void
    {
        $this->expectException(InputValidationException::class);
        $this->validator->validate('thing_prune', ['days' => 3, 'all' => true]);
    }

    public function testMalformedJsonIs400(): void
    {
        $this->expectException(MalformedInputException::class);
        $this->validator->validateRaw('thing_prune', '{days');
    }

    public function testJsonListIs400(): void
    {
        $this->expectException(MalformedInputException::class);
        $this->validator->validateRaw('thing_prune', '[1]');
    }

    public function testDecodedInputIsValidated(): void
    {
        $this->validator->validate('thing_prune', []);
        $this->validator->validate('thing_prune', ['days' => 30]);
        $this->addToAssertionCount(2);
    }

    public function testContextSelectsTheSchemaOfTheInstance(): void
    {
        self::assertSame(
            ['a' => 'x'],
            $this->validator->validateRaw('thing_complete', '{"a": "x"}', ['id' => 'a'])
        );
        $this->validator->validate('thing_complete', ['b' => 'x'], ['id' => 'b']);

        $this->expectException(InputValidationException::class);
        $this->validator->validateRaw('thing_complete', '{"a": "x"}', ['id' => 'b']);
    }

    public function testDecodedInputIsValidatedAgainstTheSchemaOfTheInstance(): void
    {
        $this->expectException(InputValidationException::class);
        $this->validator->validate('thing_complete', ['a' => 'x'], ['id' => 'b']);
    }

    public function testWithoutContextThePerInstanceSchemaIsNotResolved(): void
    {
        $this->expectException(NoInputSchemaException::class);
        $this->validator->validateRaw('thing_complete', '{"a": "x"}');
    }

    public function testOperationWithoutSchemaIsALogicError(): void
    {
        $this->expectException(NoInputSchemaException::class);
        $this->validator->validate('other_op', []);
    }

    public function testSchemaViolationExceptionShape(): void
    {
        try {
            $this->validator->validateRaw('thing_prune', '{"days": 0}');
            self::fail('Expected InputValidationException');
        } catch (InputValidationException $e) {
            self::assertInstanceOf(\RuntimeException::class, $e);
            self::assertInstanceOf(HttpExceptionInterface::class, $e);
            self::assertInstanceOf(InputRejectedExceptionInterface::class, $e);
            self::assertNotInstanceOf(UnprocessableEntityHttpException::class, $e);
            self::assertSame(422, $e->getStatusCode());
            self::assertSame([], $e->getHeaders());
            self::assertSame('thing_prune', $e->getOperationName());
            self::assertSame(['/days' => ['Number must be greater than or equal to 1']], $e->getErrors());
            self::assertSame(
                'Input validation failed for operation "thing_prune": {"/days":["Number must be greater than or equal to 1"]}',
                $e->getMessage()
            );
        }
    }

    public function testMalformedJsonExceptionShape(): void
    {
        try {
            $this->validator->validateRaw('thing_prune', '{days');
            self::fail('Expected MalformedInputException');
        } catch (MalformedInputException $e) {
            self::assertInstanceOf(\RuntimeException::class, $e);
            self::assertInstanceOf(HttpExceptionInterface::class, $e);
            self::assertInstanceOf(InputRejectedExceptionInterface::class, $e);
            self::assertNotInstanceOf(BadRequestHttpException::class, $e);
            self::assertSame(400, $e->getStatusCode());
            self::assertSame([], $e->getHeaders());
            self::assertSame('Invalid JSON: Syntax error', $e->getMessage());
            self::assertInstanceOf(\JsonException::class, $e->getPrevious());
        }
    }

    public function testNonObjectBodyExceptionShape(): void
    {
        try {
            $this->validator->validateRaw('thing_prune', '[1]');
            self::fail('Expected MalformedInputException');
        } catch (MalformedInputException $e) {
            self::assertInstanceOf(\RuntimeException::class, $e);
            self::assertInstanceOf(HttpExceptionInterface::class, $e);
            self::assertNotInstanceOf(BadRequestHttpException::class, $e);
            self::assertSame(400, $e->getStatusCode());
            self::assertSame([], $e->getHeaders());
            self::assertSame('The request body must be a JSON object.', $e->getMessage());
        }
    }

    public function testNoSchemaExceptionShape(): void
    {
        try {
            $this->validator->validate('other_op', []);
            self::fail('Expected NoInputSchemaException');
        } catch (NoInputSchemaException $e) {
            self::assertInstanceOf(\LogicException::class, $e);
            self::assertNotInstanceOf(InputRejectedExceptionInterface::class, $e);
            self::assertNotInstanceOf(HttpExceptionInterface::class, $e);
            self::assertSame('other_op', $e->getOperationName());
            self::assertSame('No input schema for operation "other_op"', $e->getMessage());
        }
    }

    public function testNoSchemaIsThrownByValidateRawToo(): void
    {
        $this->expectException(NoInputSchemaException::class);
        $this->validator->validateRaw('other_op', '{}');
    }

    public function testErrorMapKeys(): void
    {
        try {
            $this->validator->validate('thing_prune', ['days' => 3, 'all' => true]);
            self::fail('Expected InputValidationException');
        } catch (InputValidationException $e) {
            self::assertSame(['/'], array_keys($e->getErrors()));
        }
    }

    public function testUnencodableInputLeaksAJsonException(): void
    {
        // Known gap: neither a RuntimeException nor an InputRejectedExceptionInterface
        try {
            $this->validator->validate('thing_prune', ['days' => "\xff"]);
            self::fail('Expected JsonException');
        } catch (\Throwable $e) {
            self::assertInstanceOf(\JsonException::class, $e);
            self::assertNotInstanceOf(\RuntimeException::class, $e);
            self::assertNotInstanceOf(InputRejectedExceptionInterface::class, $e);
        }
    }
}
