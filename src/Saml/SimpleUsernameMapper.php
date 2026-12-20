<?php

namespace FrostieDE\LitesamlBundle\Saml;

use Litesaml\Models\Messages\AuthnResponse;
use Override;

/**
 * Maps a username from an AuthnResponse using the given attribute names. It iterates through all
 * available attributes inside the AuthnResponse and return the value of the first matching attribute.
 */
readonly class SimpleUsernameMapper implements UsernameMapperInterface {

    const string NAME_ID = '@name_id@';

    public function __construct(
        private array $attributes
    ) { }

    #[Override]
    public function getUsername(AuthnResponse $authnResponse): ?string {
        foreach($this->attributes as $attribute) {
            if($attribute === self::NAME_ID && !empty($authnResponse->nameId?->value)) {
                return $authnResponse->nameId?->value;
            }

            $authnAttribute = $authnResponse->getAttributeByName($attribute);

            if($authnAttribute !== null) {
                return $authnAttribute->values[0];
            }
        }

        return null;
    }
}