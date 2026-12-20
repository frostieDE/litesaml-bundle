# Litesaml Bundle

This bundle integrates [litesaml/saml](https://github.com/litesaml/saml) into any Symfony 7 and Symfony 8 application.

## Requirements

* PHP 8.4+

## Usage

Service configuration:

```yaml
litesaml:
  # Configure identity provider
  idp:
    # The entity ID of the identity provider
    entity_id: 'https://your-sso.com/'
    # The metadata XML endpoint of the identity provider from which its configuration is fetched from (must be HTTPS)
    metadata_url: 'https://your-sso.com/saml/metadata.xml'
  # Configure service provider
  sp:
    # The entity ID of this service provider
    entity_id: 'https://your-sp.com/'
    # Path to the public key used for signing
    public_key_file: '%kernel.project_dir%/saml/public.key'
    # Path to the private key used for signing
    private_key_file: '%kernel.project_dir%/saml/private.key'
  # Service ID for the HttpClient instance that is used to download the metadata (see idp.metadata_url)  
  http_client: 'http_client'
  
services:
  litesaml.username_mapper.simple:
    class: FrostieDE\LitesamlBundle\Saml\SimpleUsernameMapper
    arguments:
      $attributes:
        # Configure attributes used to resolve the username from a given AuthnResponse (use @name_id@ to fetch from NameId
        # The first matching attribute name is used
        - '@name_id@'
        - 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress'
```

Security configuration:

```yaml
security:
  firewalls:
    main:
      provider: your_user_provider
      saml:
        acs_url: /saml/acs
        slo_url: /saml/slo # SLO currently not implemented, but must be specified...
        # Service name of the username mapped which is used to fetch the username from the AuthnResponse
        username_mapper: 'litesaml.user_mapper.simple'
        # Service name of the user creator which is used to user provisioning on first login
        user_creator: App\Security\User\UserCreator
        # Service name of the user mapper which is used to update user attributes after a successful login (can be null)
        user_updater: App\Security\User\UserUpdater
```

Import routes in `config/routes.yaml`

```yaml
litesaml:
  resource: '@LitesamlBundle/config/routes.php'
  prefix: /saml
```

## ToDos

Currently, this bundle does not support SLO. It might be added in the future :-)

