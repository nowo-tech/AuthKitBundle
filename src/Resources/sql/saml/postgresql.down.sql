-- AuthKit 2.10.0: removes the SAML provider table auth_kit_saml_provider (postgresql). Every SAML provider row (and its SP keys) is lost; the linked identities stay in auth_kit_social_account.
DROP TABLE auth_kit_saml_provider;
