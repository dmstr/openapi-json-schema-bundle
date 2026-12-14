<?php

declare(strict_types=1);

namespace Dmstr\OpenApiJsonSchema\Exception;

/**
 * Marker for every exception {@see \Dmstr\OpenApiJsonSchema\Service\InputSchemaValidator}
 * throws because the given input is rejected: malformed JSON, a body that is
 * not a JSON object, or a schema violation. Callers outside an HTTP request
 * catch this one type instead of the single classes.
 *
 * {@see NoInputSchemaException} is not part of it: a missing schema is a
 * configuration error, not a problem of the input.
 */
interface InputRejectedExceptionInterface extends \Throwable
{
}
