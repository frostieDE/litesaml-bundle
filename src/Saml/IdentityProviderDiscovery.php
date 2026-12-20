<?php

namespace FrostieDE\LitesamlBundle\Saml;

use Exception;
use Litesaml\Models\Descriptors\EntityList;
use Litesaml\Models\Descriptors\Idp;
use Litesaml\Support\MetadataParser;
use Override;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Oidc\OidcDiscovery;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Fetches and caches the SAML metadata XML fetched from the identity provider endpoint.
 *
 * @see OidcDiscovery (Used as inspiration for this class)
 */
final class IdentityProviderDiscovery implements ResetInterface {

    public const int MAX_METADATA_XML_SIZE = 1024*1024; // 1 MB

    private ?string $metadataXml = null;
    private ?ResponseInterface $response = null;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        private readonly string $entityId,
        private readonly string $metadataEndpoint,
        private readonly int $cacheTtl = 3600,
        private readonly string $cacheKey = 'litesaml.idp.metadata_xml'
    ) {

    }

    /**
     * @throws Exception
     */
    public function getIdp(): Idp {
        $result = MetadataParser::parse($this->getMetadata());
        if($result instanceof EntityList) {
            foreach($result->entities as $entity) {
                if($entity instanceof Idp) {
                    return $entity;
                }
            }
        } else if($result instanceof Idp) {
            return $result;
        }

        throw new Exception('Metadata was not parsed as an identity provider.');
    }

    public function getMetadata(): string {
        $this->ensureSecureUrlOrThrow();

        if($this->metadataXml !== null) {
            return $this->metadataXml;
        }

        $value = $this->cache->get($this->getCacheKey(), function(ItemInterface $item, bool &$save): string {
            $item->expiresAfter($this->cacheTtl);

            $response = $this->response ?? $this->request();
            $this->response = null;

            $payload = $this->getMetadataPayload($response);

            return $payload;
        });

        $this->response = null;
        $this->metadataXml = $value;

        return $value;
    }

    public function getCacheKey(): string {
        return $this->cacheKey;
    }

    #[Override]
    public function reset(): void {
        $this->metadataXml = null;
        $this->response = null;
    }

    private function isSecureUrl(string $url): bool {
        return strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https';
    }

    private function ensureSecureUrlOrThrow(): void {
        if(!$this->isSecureUrl($this->metadataEndpoint)) {
            throw new AuthenticationException(sprintf('Metadata discovery document endpoint URL "%s" for identity provider with entity ID "%s" must use HTTPS.', $this->metadataEndpoint, $this->entityId));
        }
    }

    private function request(): ResponseInterface {
        $this->ensureSecureUrlOrThrow();

        try {
            $response = $this->httpClient->request('GET', $this->metadataEndpoint, ['max_redirects' => 0]);
            $response->getHeaders();

            return $response;
        } catch (ExceptionInterface $e) {
            throw new AuthenticationException(sprintf('Metadata discovery document for identity provider with ID "%s could not be fetched from "%s": "%s"', $this->entityId, $this->metadataEndpoint, $e->getMessage()), previous: $e);
        }
    }

    private function getMetadataPayload(ResponseInterface $response): string {
        $payload = '';
        foreach($this->httpClient->stream($response) as $chunk) {
            $payload .= $chunk->getContent();

            if(self::MAX_METADATA_XML_SIZE < strlen($payload)) {
                $response->cancel();

                throw new AuthenticationException('The metadata XML size limit (1MB) exceeded.');
            }
        }

        return $payload;
    }
}