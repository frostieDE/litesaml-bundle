<?php

namespace FrostieDE\LitesamlBundle\Saml;

use Litesaml\Models\Messages\AuthnResponse;

/**
 * Extracts all attributes from a given AuthnResponse into an array.
 */
readonly class AttributeExtractor {

    public const string NAME_ID_ATTRIBUTE_NAME = '@name_id@';

    /**
     * @param AuthnResponse $authnResponse
     * @return array<string, array>
     */
    public function extract(AuthnResponse $authnResponse): array {
        $attributes = [ ];
        $attribute[self::NAME_ID_ATTRIBUTE_NAME] = $authnResponse->nameId?->value;

        foreach($authnResponse->attributes as $attribute) {
            $attribute[$attribute->name] = $attribute->values;
        }

        return $attributes;
    }
}