<?php

declare(strict_types=1);

namespace Yeremi\SchemaMapper\Exceptions;

/**
 * An `ApiSchema` declaration that can never be mapped, whatever the data:
 * a bug in the target classes, not in the API response.
 *
 * It extends `InvalidMappingException`, so existing handlers still catch it,
 * but `skipInvalidListItems` never skips it.
 */
class InvalidSchemaException extends InvalidMappingException
{
}
