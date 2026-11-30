<?php

// This file is auto-generated and is for apps only. Bundles SHOULD NOT rely on its content.

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\Config\Loader\ParamConfigurator as Param;

/**
 * This class provides array-shapes for configuring the services and bundles of an application.
 *
 * Services declared with the config() method below are autowired and autoconfigured by default.
 *
 * This is for apps only. Bundles SHOULD NOT use it.
 *
 * Example:
 *
 *     ```php
 *     // config/services.php
 *     namespace Symfony\Component\DependencyInjection\Loader\Configurator;
 *
 *     return App::config([
 *         'services' => [
 *             'App\\' => [
 *                 'resource' => '../src/',
 *             ],
 *         ],
 *     ]);
 *     ```
 *
 * @psalm-type ImportsConfig = list<string|array{
 *     resource: string,
 *     type?: string|null,
 *     ignore_errors?: bool|'not_found',
 * }>
 * @psalm-type ParametersConfig = array<string, scalar|\UnitEnum|array<scalar|\UnitEnum|array<mixed>|Param|null>|Param|null>
 * @psalm-type ArgumentsType = list<mixed>|array<string, mixed>
 * @psalm-type CallType = array<string, ArgumentsType>|array{0:string, 1?:ArgumentsType, 2?:bool}|array{method:string, arguments?:ArgumentsType, returns_clone?:bool}
 * @psalm-type TagsType = list<string|array<string, array<string, mixed>>> // arrays inside the list must have only one element, with the tag name as the key
 * @psalm-type CallbackType = string|array{0:string|ReferenceConfigurator,1:string}|\Closure|ReferenceConfigurator
 * @psalm-type DeprecationType = array{package: string, version: string, message?: string}
 * @psalm-type DefaultsType = array{
 *     public?: bool,
 *     tags?: TagsType,
 *     resource_tags?: TagsType,
 *     autowire?: bool,
 *     autoconfigure?: bool,
 *     bind?: array<string, mixed>,
 * }
 * @psalm-type InstanceofType = array{
 *     shared?: bool,
 *     lazy?: bool|string,
 *     public?: bool,
 *     factory?: CallbackType,
 *     properties?: array<string, mixed>,
 *     configurator?: CallbackType,
 *     calls?: list<CallType>,
 *     tags?: TagsType,
 *     resource_tags?: TagsType,
 *     autowire?: bool,
 *     bind?: array<string, mixed>,
 *     constructor?: string,
 * }
 * @psalm-type DefinitionType = array{
 *     class?: string,
 *     file?: string,
 *     parent?: string,
 *     shared?: bool,
 *     synthetic?: bool,
 *     lazy?: bool|string,
 *     public?: bool,
 *     abstract?: bool,
 *     deprecated?: DeprecationType,
 *     factory?: CallbackType,
 *     configurator?: CallbackType,
 *     arguments?: ArgumentsType,
 *     properties?: array<string, mixed>,
 *     calls?: list<CallType>,
 *     tags?: TagsType,
 *     resource_tags?: TagsType,
 *     decorates?: string,
 *     decorates_tag?: string,
 *     decoration_within?: string|list<string>,
 *     decoration_around?: string|list<string>,
 *     decoration_inner_name?: string,
 *     decoration_priority?: int,
 *     decoration_on_invalid?: 'exception'|'ignore'|null,
 *     autowire?: bool,
 *     autoconfigure?: bool,
 *     bind?: array<string, mixed>,
 *     constructor?: string,
 *     from_callable?: CallbackType,
 * }
 * @psalm-type AliasType = string|array{
 *     alias: string,
 *     public?: bool,
 *     deprecated?: DeprecationType,
 * }
 * @psalm-type PrototypeType = array{
 *     resource: string,
 *     namespace?: string,
 *     exclude?: string|list<string>,
 *     parent?: string,
 *     shared?: bool,
 *     lazy?: bool|string,
 *     public?: bool,
 *     abstract?: bool,
 *     deprecated?: DeprecationType,
 *     factory?: CallbackType,
 *     arguments?: ArgumentsType,
 *     properties?: array<string, mixed>,
 *     configurator?: CallbackType,
 *     calls?: list<CallType>,
 *     tags?: TagsType,
 *     resource_tags?: TagsType,
 *     autowire?: bool,
 *     autoconfigure?: bool,
 *     bind?: array<string, mixed>,
 *     constructor?: string,
 * }
 * @psalm-type StackType = array{
 *     stack: list<DefinitionType|AliasType|PrototypeType|array<class-string, ArgumentsType|null>>,
 *     public?: bool,
 *     deprecated?: DeprecationType,
 *     decorates?: string,
 *     decorates_tag?: string,
 *     decoration_within?: string|list<string>,
 *     decoration_around?: string|list<string>,
 *     decoration_inner_name?: string,
 *     decoration_priority?: int,
 *     decoration_on_invalid?: 'exception'|'ignore'|null,
 * }
 * @psalm-type ServicesConfig = array{
 *     _defaults?: DefaultsType,
 *     _instanceof?: array<class-string, InstanceofType>,
 *     ...<string, DefinitionType|AliasType|PrototypeType|StackType|ArgumentsType|null>
 * }
 * @psalm-type ExtensionType = array<mixed>|scalar|\UnitEnum|Param|null
 * @psalm-type NowoFormKitConfig = array{
 *     type_map?: array<string, scalar|Param|null>,
 *     default_profile?: scalar|Param|null, // Name of the profile to use when no profile is specified (key in profiles) // Default: "default"
 *     convention_requires_translation?: bool|Param, // Global default for profiles.<name>.convention_requires_translation: only apply auto help / placeholder convention keys that exist in the translator catalogue. Requires a translator implementing TranslatorBagInterface (no effect otherwise). Default: false. // Default: false
 *     css_framework?: scalar|Param|null, // CSS framework for CssClassUtilities (column merge + class ordering): bootstrap, tailwind, foundation, none. // Default: "bootstrap"
 *     stateless_csrf?: array{ // Give selected (usually anonymous/public) form types a stateless CSRF token id so rendering them does not start a session. Off by default.
 *         enabled?: bool|Param, // Default: false
 *         token_id?: scalar|Param|null, // csrf_token_id default applied to the listed form types. Must be listed in framework.csrf_protection.stateless_token_ids. // Default: "submit"
 *         form_types?: list<scalar|Param|null>,
 *         register_stateless_token_id?: bool|Param, // Prepend token_id to framework.csrf_protection.stateless_token_ids (enables framework CSRF protection if it was not configured). // Default: true
 *     },
 *     accessibility?: array{ // Accessibility helpers applied by kit form type extensions.
 *         unlabelled_choice_aria_label?: bool|Param, // When true (default), non-expanded ChoiceType fields (and subtypes such as EntityType) rendered with label: false and no aria-label/aria-labelledby get aria-label from their translated help, else their placeholder. // Default: true
 *     },
 *     locale_tabs?: array{ // Locale tabs (2.13): the locale_tabs option, TranslatableMapType and the _locale_tabs include.
 *         locales?: list<scalar|Param|null>,
 *         default_locale?: scalar|Param|null, // Default language (marked and listed first). Null (default) = kernel.default_locale when it is one of the locales, else the first locale. // Default: null
 *         renderer?: "auto"|"ui_kit"|"native"|Param, // auto (default): the UiKit locale_tabs partial when nowo-tech/ui-kit-bundle 2.5+ is installed, else the neutral FormKit markup; native: always the neutral markup; ui_kit: same as auto (falls back to native without UiKit). // Default: "auto"
 *         form_theme?: bool|Param, // When true (default), registers @NowoFormKitBundle/form/locale_tabs_theme.html.twig in twig.form_themes (it only renders fields with locale_tabs). // Default: true
 *     },
 *     field_widgets?: array{ // Field widgets (2.22): the choice_cards (ChoiceType), switch (CheckboxType) and char_counter (TextType) options.
 *         form_theme?: bool|Param, // When true (default), registers @NowoFormKitBundle/form/field_widgets_theme.html.twig in twig.form_themes (it only renders fields with choice_cards, switch or char_counter). // Default: true
 *     },
 *     twig?: array{ // Twig helpers shipped by the bundle (registered only when twig/twig is installed).
 *         csrf_action_form?: bool|Param, // When true (default), registers the csrf_action_form() Twig function (CSRF-only single-action POST forms). Set false if the host keeps its own function with that name. // Default: true
 *     },
 *     profiles?: array<string, array{ // Default: []
 *         alias?: scalar|Param|null, // Alias for this profile (e.g. for reference in form types)
 *         translation_domain?: scalar|Param|null, // Default: "messages"
 *         auto_placeholder?: bool|Param, // When true (default), unset placeholders become {form}.{field}.placeholder translation keys. Set false for kits that only set explicit labels. // Default: true
 *         auto_help?: bool|Param, // When true (default), unset help becomes {form}.{field}.help translation keys. Set false to avoid raw missing-help keys in the UI. // Default: true
 *         convention_requires_translation?: bool|Param|null, // When true, the auto help / placeholder convention keys are only applied if the key exists in the translator catalogue (current locale + fallbacks) for the field's translation domain. Never affects labels. Null (default) inherits the root convention_requires_translation. // Default: null
 *         required_label_suffix?: scalar|Param|null, // Appended to the label when the field is required (e.g. " *"). Empty or null to disable. // Default: null
 *         help_attr?: array<string, scalar|Param|null>,
 *         css_framework?: scalar|Param|null, // CSS framework of this profile's form theme chrome (2.13; static_blocks checkbox_row): bootstrap adds form-check / form-check-input / form-check-label and the mb-3 row fallback. Null (default) = the root css_framework. // Default: null
 *         help_modal?: array{ // Default help modal configuration (used when the field option "help_modal" is enabled).
 *             framework?: scalar|Param|null, // Modal framework to use when opening from frontend. // Default: "bootstrap5"
 *             icon_html?: scalar|Param|null, // HTML snippet inserted next to the label to trigger the help modal (fallback when ux_icon is not used or UX Icons is unavailable). // Default: "<span class=\"nowo-help-modal-icon\" aria-hidden=\"true\">?</span>"
 *             ux_icon?: scalar|Param|null, // Optional. Symfony UX Icons name (e.g. lucide:circle-help). Requires symfony/ux-icons; when set and IconRendererInterface is available, overrides icon_html. // Default: null
 *             ux_icon_attributes?: array<string, scalar|Param|null>,
 *             trigger_class?: scalar|Param|null, // CSS classes for the clickable trigger wrapper (after label text and required suffix). Default: circle button style. // Default: "nowo-help-modal-trigger nowo-help-modal-trigger--circle"
 *         },
 *         defaults?: array{
 *             attr?: array<string, scalar|Param|null>,
 *             row_attr?: array<string, scalar|Param|null>,
 *             help_attr?: array<string, scalar|Param|null>,
 *             label?: scalar|Param|null, // Default label for every field (e.g. false to suppress). When set, overrides the {form}.{field}.label convention.
 *             placeholder?: scalar|Param|null, // Default placeholder for every field (e.g. false to suppress). When set, overrides auto_placeholder convention.
 *             help?: scalar|Param|null, // Default help for every field (e.g. false to suppress). When set, overrides auto_help convention.
 *             required?: bool|Param, // Default required flag for every field. Overridable via field_types, by_form, or PHP options.
 *         },
 *         field_types?: array<string, array{ // Default: []
 *             attr?: array<string, scalar|Param|null>,
 *             row_attr?: array<string, scalar|Param|null>,
 *             help_attr?: array<string, scalar|Param|null>,
 *             label?: scalar|Param|null,
 *             placeholder?: scalar|Param|null,
 *             help?: scalar|Param|null,
 *             required?: bool|Param, // Default required flag for this field type / field. Overridable by later cascade layers or PHP options.
 *             translation_domain?: scalar|Param|null,
 *             constraints?: list<mixed>,
 *         }>,
 *         constraint_message_convention?: bool|Param, // When true, constraints without an explicit "message" get key {form_snake}.{field_snake}.constraints.{ConstraintName} (put translations in the validators catalog). Default: false. // Default: false
 *         by_form?: array<string, array{ // Default: []
 *             defaults?: array{
 *                 attr?: array<string, scalar|Param|null>,
 *                 row_attr?: array<string, scalar|Param|null>,
 *                 help_attr?: array<string, scalar|Param|null>,
 *                 label?: scalar|Param|null, // Default label for every field (e.g. false to suppress). When set, overrides the {form}.{field}.label convention.
 *                 placeholder?: scalar|Param|null, // Default placeholder for every field (e.g. false to suppress). When set, overrides auto_placeholder convention.
 *                 help?: scalar|Param|null, // Default help for every field (e.g. false to suppress). When set, overrides auto_help convention.
 *                 required?: bool|Param, // Default required flag for every field. Overridable via field_types, by_form, or PHP options.
 *             },
 *             fields?: array<string, array{ // Default: []
 *                 attr?: array<string, scalar|Param|null>,
 *                 row_attr?: array<string, scalar|Param|null>,
 *                 help_attr?: array<string, scalar|Param|null>,
 *                 label?: scalar|Param|null,
 *                 placeholder?: scalar|Param|null,
 *                 help?: scalar|Param|null,
 *                 required?: bool|Param, // Default required flag for this field type / field. Overridable by later cascade layers or PHP options.
 *                 translation_domain?: scalar|Param|null,
 *                 constraints?: list<mixed>,
 *             }>,
 *         }>,
 *     }>,
 *     translation_domain?: scalar|Param|null, // (Legacy) Used when profiles is not set // Default: "messages"
 *     required_label_suffix?: scalar|Param|null, // (Legacy) Suffix for required field labels when profiles is not set // Default: null
 *     help_modal?: array{ // (Legacy) Default help modal configuration when profiles is not used.
 *         framework?: scalar|Param|null, // Default: "bootstrap5"
 *         icon_html?: scalar|Param|null, // Default: "<span class=\"nowo-help-modal-icon\" aria-hidden=\"true\">?</span>"
 *         ux_icon?: scalar|Param|null, // Default: null
 *         ux_icon_attributes?: array<string, scalar|Param|null>,
 *         trigger_class?: scalar|Param|null, // Default: "nowo-help-modal-trigger nowo-help-modal-trigger--circle"
 *     },
 *     defaults?: array{
 *         attr?: array<string, scalar|Param|null>,
 *         row_attr?: array<string, scalar|Param|null>,
 *         help_attr?: array<string, scalar|Param|null>,
 *         label?: scalar|Param|null, // Default label for every field (e.g. false to suppress). When set, overrides the {form}.{field}.label convention.
 *         placeholder?: scalar|Param|null, // Default placeholder for every field (e.g. false to suppress). When set, overrides auto_placeholder convention.
 *         help?: scalar|Param|null, // Default help for every field (e.g. false to suppress). When set, overrides auto_help convention.
 *         required?: bool|Param, // Default required flag for every field. Overridable via field_types, by_form, or PHP options.
 *     },
 *     field_types?: array<string, array{ // Default: []
 *         attr?: array<string, scalar|Param|null>,
 *         row_attr?: array<string, scalar|Param|null>,
 *         help_attr?: array<string, scalar|Param|null>,
 *         label?: scalar|Param|null,
 *         placeholder?: scalar|Param|null,
 *         help?: scalar|Param|null,
 *         required?: bool|Param, // Default required flag for this field type / field. Overridable by later cascade layers or PHP options.
 *         translation_domain?: scalar|Param|null,
 *         constraints?: list<mixed>,
 *     }>,
 *     constraint_message_convention?: bool|Param, // (Legacy) Used when profiles is not set // Default: false
 *     by_form?: array<string, array{ // Default: []
 *         defaults?: array{
 *             attr?: array<string, scalar|Param|null>,
 *             row_attr?: array<string, scalar|Param|null>,
 *             help_attr?: array<string, scalar|Param|null>,
 *             label?: scalar|Param|null, // Default label for every field (e.g. false to suppress). When set, overrides the {form}.{field}.label convention.
 *             placeholder?: scalar|Param|null, // Default placeholder for every field (e.g. false to suppress). When set, overrides auto_placeholder convention.
 *             help?: scalar|Param|null, // Default help for every field (e.g. false to suppress). When set, overrides auto_help convention.
 *             required?: bool|Param, // Default required flag for every field. Overridable via field_types, by_form, or PHP options.
 *         },
 *         fields?: array<string, array{ // Default: []
 *             attr?: array<string, scalar|Param|null>,
 *             row_attr?: array<string, scalar|Param|null>,
 *             help_attr?: array<string, scalar|Param|null>,
 *             label?: scalar|Param|null,
 *             placeholder?: scalar|Param|null,
 *             help?: scalar|Param|null,
 *             required?: bool|Param, // Default required flag for this field type / field. Overridable by later cascade layers or PHP options.
 *             translation_domain?: scalar|Param|null,
 *             constraints?: list<mixed>,
 *         }>,
 *     }>,
 *     ...<string, mixed>
 * }
 * @psalm-type RouterConfig = bool|array{
 *     enabled?: bool|Param, // Resolved at compile time // Default: false
 *     resource?: scalar|Param|null, // Default: null
 *     type?: scalar|Param|null,
 *     default_uri?: scalar|Param|null, // The default URI used to generate URLs in a non-HTTP context. // Default: null
 *     http_port?: scalar|Param|null, // Default: 80
 *     https_port?: scalar|Param|null, // Default: 443
 *     strict_requirements?: scalar|Param|null, // Set to true to throw an exception when a parameter does not match the requirements. Set to false to disable exceptions when a parameter does not match the requirements (and return null instead). Set to null to disable parameter checks against requirements. Defaults to true in debug mode and to null otherwise.
 *     utf8?: bool|Param, // Resolved at compile time // Default: true
 * }
 * @psalm-type CacheConfig = array{
 *     prefix_seed?: scalar|Param|null, // Used to namespace cache keys when using several apps with the same shared backend. // Resolved at compile time // Default: "_%kernel.project_dir%.%kernel.container_class%"
 *     app?: scalar|Param|null, // App related cache pools configuration. Cannot be combined with "default_provider". // Resolved at compile time // Default: "cache.adapter.filesystem"
 *     system?: scalar|Param|null, // System related cache pools configuration. // Resolved at compile time // Default: "cache.adapter.system"
 *     directory?: scalar|Param|null, // Default: "%kernel.share_dir%/pools/app"
 *     default_provider?: scalar|Param|null, // DSN of the backend to use for "cache.app"; the adapter is deduced from it. Replaces "app", which cannot be set alongside it.
 *     default_psr6_provider?: scalar|Param|null,
 *     default_redis_provider?: scalar|Param|null, // Default: "redis://localhost"
 *     default_valkey_provider?: scalar|Param|null, // Default: "valkey://localhost"
 *     default_memcached_provider?: scalar|Param|null, // Default: "memcached://localhost"
 *     default_doctrine_dbal_provider?: scalar|Param|null, // Default: "database_connection"
 *     default_pdo_provider?: scalar|Param|null, // Default: null
 *     default_mongodb_provider?: scalar|Param|null, // Default: "mongodb://localhost/app"
 *     pools?: array<string, array{ // Default: []
 *         adapters?: Param|string|list<scalar|Param|null>,
 *         tags?: scalar|Param|null, // Resolved at compile time // Default: null
 *         public?: bool|Param, // Resolved at compile time // Default: false
 *         default_lifetime?: scalar|Param|null, // Default lifetime of the pool.
 *         provider?: scalar|Param|null, // Overwrite the setting from the default provider for this adapter.
 *         early_expiration_message_bus?: scalar|Param|null, // Resolved at compile time
 *         clearer?: scalar|Param|null, // Resolved at compile time
 *         marshaller?: scalar|Param|null, // The marshaller service to use for this pool. // Resolved at compile time
 *     }>,
 * }
 * @psalm-type AssetConfig = bool|array{
 *     enabled?: bool|Param, // Resolved at compile time // Default: true
 *     strict_mode?: bool|Param, // Throw an exception if an entry is missing from the manifest.json. // Resolved at compile time // Default: false
 *     version_strategy?: scalar|Param|null, // Resolved at compile time // Default: null
 *     version?: scalar|Param|null, // Default: null
 *     version_format?: scalar|Param|null, // Default: "%%s?%%s"
 *     json_manifest_path?: scalar|Param|null, // Default: null
 *     base_path?: scalar|Param|null, // Default: ""
 *     base_urls?: Param|string|list<scalar|Param|null>,
 *     packages?: array<string, array{ // Default: []
 *         strict_mode?: bool|Param, // Throw an exception if an entry is missing from the manifest.json. // Resolved at compile time // Default: false
 *         version_strategy?: scalar|Param|null, // Resolved at compile time // Default: null
 *         version?: scalar|Param|null,
 *         version_format?: scalar|Param|null, // Default: null
 *         json_manifest_path?: scalar|Param|null, // Default: null
 *         base_path?: scalar|Param|null, // Default: ""
 *         base_urls?: Param|string|list<scalar|Param|null>,
 *     }>,
 * }
 * @psalm-type SerializerConfig = bool|array{
 *     enabled?: bool|Param, // Resolved at compile time // Default: true
 *     enable_attributes?: bool|Param, // Resolved at compile time // Default: true
 *     name_converter?: scalar|Param|null, // Resolved at compile time
 *     circular_reference_handler?: scalar|Param|null, // Resolved at compile time
 *     max_depth_handler?: scalar|Param|null, // Resolved at compile time
 *     mapping?: array{
 *         paths?: list<scalar|Param|null>,
 *     },
 *     default_context?: array<string, mixed>,
 *     named_serializers?: array<string, array{ // Default: []
 *         name_converter?: scalar|Param|null, // Resolved at compile time
 *         default_context?: array<string, mixed>,
 *         include_built_in_normalizers?: bool|Param, // Whether to include the built-in normalizers // Resolved at compile time // Default: true
 *         include_built_in_encoders?: bool|Param, // Whether to include the built-in encoders // Resolved at compile time // Default: true
 *     }>,
 * }
 * @psalm-type ValidationConfig = bool|array{
 *     enabled?: bool|Param, // Resolved at compile time // Default: true
 *     enable_attributes?: bool|Param, // Resolved at compile time // Default: true
 *     static_method?: Param|string|list<scalar|Param|null>,
 *     translation_domain?: scalar|Param|null, // Default: "validators"
 *     email_validation_mode?: "html5"|"html5-allow-no-tld"|"strict"|Param, // Default: "html5"
 *     mapping?: array{
 *         paths?: list<scalar|Param|null>,
 *     },
 *     not_compromised_password?: bool|array{
 *         enabled?: bool|Param|null, // When disabled, compromised passwords will be accepted as valid. Defaults to false when "framework.test" is enabled, to true otherwise. // Resolved at compile time // Default: null
 *         endpoint?: scalar|Param|null, // API endpoint for the NotCompromisedPassword Validator. // Default: null
 *     },
 *     disable_translation?: bool|Param, // Resolved at compile time // Default: false
 *     property_metadata_existence_check?: bool|Param, // When enabled, validateProperty() and validatePropertyValue() throw an exception if no metadata is found for the given property. // Resolved at compile time // Default: false
 *     auto_mapping?: array<string, array{ // Default: []
 *         services?: list<scalar|Param|null>,
 *     }>,
 * }
 * @psalm-type TranslationConfig = bool|array{
 *     enabled?: bool|Param, // Resolved at compile time // Default: true
 *     fallbacks?: Param|string|list<scalar|Param|null>,
 *     logging?: bool|Param, // Resolved at compile time // Default: false
 *     formatter?: scalar|Param|null, // Resolved at compile time // Default: "translator.formatter.default"
 *     cache_dir?: scalar|Param|null, // Default: "%kernel.cache_dir%/translations"
 *     default_path?: scalar|Param|null, // The default path used to load translations. // Resolved at compile time // Default: "%kernel.project_dir%/translations"
 *     paths?: list<scalar|Param|null>,
 *     pseudo_localization?: bool|array{
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *         accents?: bool|Param, // Default: true
 *         expansion_factor?: float|Param, // Default: 1.0
 *         brackets?: bool|Param, // Default: true
 *         parse_html?: bool|Param, // Default: false
 *         localizable_html_attributes?: list<scalar|Param|null>,
 *     },
 *     providers?: array<string, array{ // Default: []
 *         dsn?: scalar|Param|null,
 *         domains?: array<string, scalar|Param|null>,
 *         locales?: list<scalar|Param|null>,
 *     }>,
 *     globals?: array<string, Param|string|array{ // Default: []
 *         value?: mixed,
 *         message?: string|Param,
 *         parameters?: array<string, scalar|Param|null>,
 *         domain?: string|Param,
 *     }>,
 * }
 * @psalm-type LockConfig = Param|bool|string|array{
 *     enabled?: bool|Param, // Resolved at compile time // Default: true
 *     resources?: Param|string|array<string, Param|string|list<mixed>>,
 * }
 * @psalm-type TypeInfoConfig = bool|array{
 *     enabled?: bool|Param, // Resolved at compile time // Default: true
 *     aliases?: array<string, scalar|Param|null>,
 * }
 * @psalm-type PropertyAccessConfig = bool|array{ // Property access configuration
 *     enabled?: bool|Param, // Resolved at compile time // Default: true
 *     magic_call?: bool|Param, // Resolved at compile time // Default: false
 *     magic_get?: bool|Param, // Resolved at compile time // Default: true
 *     magic_set?: bool|Param, // Resolved at compile time // Default: true
 *     throw_exception_on_invalid_index?: bool|Param, // Resolved at compile time // Default: false
 *     throw_exception_on_invalid_property_path?: bool|Param, // Resolved at compile time // Default: true
 *     wildcard_reads?: bool|Param, // Enables reading every element of a collection through a "[*]" wildcard. // Default: false
 * }
 * @psalm-type PropertyInfoConfig = bool|array{ // Property info configuration
 *     enabled?: bool|Param, // Resolved at compile time // Default: true
 *     with_constructor_extractor?: bool|Param, // Registers the constructor extractor. // Resolved at compile time // Default: true
 * }
 * @psalm-type UidConfig = bool|array{
 *     enabled?: bool|Param, // Resolved at compile time // Default: true
 *     default_uuid_version?: 7|6|4|1|Param, // Default: 7
 *     name_based_uuid_version?: 5|3|Param, // Default: 5
 *     name_based_uuid_namespace?: scalar|Param|null,
 *     time_based_uuid_version?: 7|6|1|Param, // Default: 7
 *     time_based_uuid_node?: scalar|Param|null,
 *     uuid47_secret?: scalar|Param|null, // A high-entropy secret used by the "uuid47_transformer" service. Defaults to the "kernel.secret" parameter; the service is not registered when neither is defined. // Default: null
 * }
 * @psalm-type HttpClientConfig = bool|array{
 *     enabled?: bool|Param, // Resolved at compile time // Default: true
 *     max_host_connections?: int|Param, // The maximum number of connections to a single host.
 *     recorder?: bool|array{ // Record HTTP exchanges into HAR files and replay them in tests (see RecorderHttpClient).
 *         enabled?: bool|Param|null, // Defaults to true when "framework.test" is enabled, to false otherwise. // Resolved at compile time // Default: null
 *         redactor?: scalar|Param|null, // Service id of a RedactorInterface; when set, "redact" and "redact_except" are ignored. // Resolved at compile time // Default: null
 *         redact?: list<scalar|Param|null>,
 *         redact_except?: list<scalar|Param|null>,
 *     },
 *     default_options?: array{
 *         vars?: array<string, mixed>,
 *         headers?: array<string, mixed>,
 *         max_redirects?: int|Param, // The maximum number of redirects to follow.
 *         http_version?: scalar|Param|null, // The default HTTP version, typically 1.1 or 2.0, leave to null for the best version.
 *         resolve?: array<string, scalar|Param|null>,
 *         proxy?: scalar|Param|null, // The URL of the proxy to pass requests through or null for automatic detection.
 *         no_proxy?: scalar|Param|null, // A comma separated list of hosts that do not require a proxy to be reached.
 *         timeout?: float|Param, // The idle timeout, defaults to the "default_socket_timeout" ini parameter.
 *         max_duration?: float|Param, // The maximum execution time for the request+response as a whole.
 *         max_connect_duration?: float|Param, // The maximum duration allowed for DNS + TCP + TLS connection; a value lower than or equal to 0 means unlimited.
 *         bindto?: scalar|Param|null, // A network interface name, IP address, a host name or a UNIX socket to bind to.
 *         verify_peer?: bool|Param, // Indicates if the peer should be verified in a TLS context.
 *         verify_host?: bool|Param, // Indicates if the host should exist as a certificate common name.
 *         cafile?: scalar|Param|null, // A certificate authority file.
 *         capath?: scalar|Param|null, // A directory that contains multiple certificate authority files.
 *         local_cert?: scalar|Param|null, // A PEM formatted certificate file.
 *         local_pk?: scalar|Param|null, // A private key file.
 *         passphrase?: scalar|Param|null, // The passphrase used to encrypt the "local_pk" file.
 *         ciphers?: scalar|Param|null, // A list of TLS ciphers separated by colons, commas or spaces (e.g. "RC3-SHA:TLS13-AES-128-GCM-SHA256"...).
 *         peer_fingerprint?: array{ // Associative array: hashing algorithm => hash(es).
 *             sha1?: mixed,
 *             pin-sha256?: mixed,
 *             md5?: mixed,
 *         },
 *         crypto_method?: scalar|Param|null, // The minimum version of TLS to accept; must be one of STREAM_CRYPTO_METHOD_TLSv*_CLIENT constants.
 *         extra?: array<string, mixed>,
 *         rate_limiter?: scalar|Param|null, // Rate limiter name to use for throttling requests. // Resolved at compile time // Default: null
 *         caching?: bool|array{ // Caching configuration.
 *             enabled?: bool|Param, // Resolved at compile time // Default: false
 *             cache_pool?: string|Param, // The taggable cache pool to use for storing the responses. // Resolved at compile time // Default: "cache.http_client"
 *             shared?: bool|Param, // Indicates whether the cache is shared (public) or private. // Default: true
 *             max_ttl?: int|Param, // The maximum TTL (in seconds) allowed for cached responses. // Default: 86400
 *         },
 *         retry_failed?: bool|array{
 *             enabled?: bool|Param, // Resolved at compile time // Default: false
 *             base_uris?: Param|string|list<string|Param>,
 *             retry_strategy?: scalar|Param|null, // service id to override the retry strategy. // Resolved at compile time // Default: null
 *             http_codes?: Param|int|string|array<string, array{ // Default: []
 *                 code?: int|Param,
 *                 methods?: Param|string|list<string|Param>,
 *             }>,
 *             max_retries?: int|Param, // Default: 3
 *             delay?: int|Param, // Time in ms to delay (or the initial value when multiplier is used). // Default: 1000
 *             multiplier?: float|Param, // If greater than 1, delay will grow exponentially for each retry: delay * (multiple ^ retries). // Default: 2
 *             max_delay?: int|Param, // Max time in ms that a retry should ever be delayed (0 = infinite). // Default: 0
 *             jitter?: float|Param, // Randomness in percent (between 0 and 1) to apply to the delay. // Default: 0.1
 *         },
 *     },
 *     mock_response_factory?: scalar|Param|null, // `true` to always return empty 200 responses, or the id of the service to use to generate mock responses - which should be either an invokable or an iterable. // Resolved at compile time
 *     scoped_clients?: array<string, Param|string|array{ // Default: []
 *         scope?: scalar|Param|null, // The regular expression that the request URL must match before adding the other options. When none is provided, the base URI is used instead. The regular expression should end with a "/", for example "https://api\.github\.com/", so that it doesn't match other hosts.
 *         base_uri?: scalar|Param|null, // The URI to resolve relative URLs, following rules in RFC 3985, section 2.
 *         auth_basic?: scalar|Param|null, // An HTTP Basic authentication "username:password".
 *         auth_bearer?: scalar|Param|null, // A token enabling HTTP Bearer authorization.
 *         auth_ntlm?: scalar|Param|null, // A "username:password" pair to use Microsoft NTLM authentication (requires the cURL extension).
 *         query?: array<string, scalar|Param|null>,
 *         mock_response_factory?: scalar|Param|null, // `true` to always return empty 200 responses, `false` to disable mocking, or the id of the service to use to generate mock responses (invokable or iterable). // Resolved at compile time
 *         headers?: array<string, mixed>,
 *         max_redirects?: int|Param, // The maximum number of redirects to follow.
 *         http_version?: scalar|Param|null, // The default HTTP version, typically 1.1 or 2.0, leave to null for the best version.
 *         resolve?: array<string, scalar|Param|null>,
 *         proxy?: scalar|Param|null, // The URL of the proxy to pass requests through or null for automatic detection.
 *         no_proxy?: scalar|Param|null, // A comma separated list of hosts that do not require a proxy to be reached.
 *         timeout?: float|Param, // The idle timeout, defaults to the "default_socket_timeout" ini parameter.
 *         max_duration?: float|Param, // The maximum execution time for the request+response as a whole.
 *         max_connect_duration?: float|Param, // The maximum duration allowed for DNS + TCP + TLS connection; a value lower than or equal to 0 means unlimited.
 *         bindto?: scalar|Param|null, // A network interface name, IP address, a host name or a UNIX socket to bind to.
 *         verify_peer?: bool|Param, // Indicates if the peer should be verified in a TLS context.
 *         verify_host?: bool|Param, // Indicates if the host should exist as a certificate common name.
 *         cafile?: scalar|Param|null, // A certificate authority file.
 *         capath?: scalar|Param|null, // A directory that contains multiple certificate authority files.
 *         local_cert?: scalar|Param|null, // A PEM formatted certificate file.
 *         local_pk?: scalar|Param|null, // A private key file.
 *         passphrase?: scalar|Param|null, // The passphrase used to encrypt the "local_pk" file.
 *         ciphers?: scalar|Param|null, // A list of TLS ciphers separated by colons, commas or spaces (e.g. "RC3-SHA:TLS13-AES-128-GCM-SHA256"...).
 *         peer_fingerprint?: array{ // Associative array: hashing algorithm => hash(es).
 *             sha1?: mixed,
 *             pin-sha256?: mixed,
 *             md5?: mixed,
 *         },
 *         crypto_method?: scalar|Param|null, // The minimum version of TLS to accept; must be one of STREAM_CRYPTO_METHOD_TLSv*_CLIENT constants.
 *         extra?: array<string, mixed>,
 *         rate_limiter?: scalar|Param|null, // Rate limiter name to use for throttling requests. // Resolved at compile time // Default: null
 *         caching?: bool|array{ // Caching configuration.
 *             enabled?: bool|Param, // Resolved at compile time // Default: false
 *             cache_pool?: string|Param, // The taggable cache pool to use for storing the responses. // Resolved at compile time // Default: "cache.http_client"
 *             shared?: bool|Param, // Indicates whether the cache is shared (public) or private. // Default: true
 *             max_ttl?: int|Param, // The maximum TTL (in seconds) allowed for cached responses. // Default: 86400
 *         },
 *         retry_failed?: bool|array{
 *             enabled?: bool|Param, // Resolved at compile time // Default: false
 *             base_uris?: Param|string|list<string|Param>,
 *             retry_strategy?: scalar|Param|null, // service id to override the retry strategy. // Resolved at compile time // Default: null
 *             http_codes?: Param|int|string|array<string, array{ // Default: []
 *                 code?: int|Param,
 *                 methods?: Param|string|list<string|Param>,
 *             }>,
 *             max_retries?: int|Param, // Default: 3
 *             delay?: int|Param, // Time in ms to delay (or the initial value when multiplier is used). // Default: 1000
 *             multiplier?: float|Param, // If greater than 1, delay will grow exponentially for each retry: delay * (multiple ^ retries). // Default: 2
 *             max_delay?: int|Param, // Max time in ms that a retry should ever be delayed (0 = infinite). // Default: 0
 *             jitter?: float|Param, // Randomness in percent (between 0 and 1) to apply to the delay. // Default: 0.1
 *         },
 *     }>,
 * }
 * @psalm-type FrameworkConfig = array{
 *     secret?: scalar|Param|null, // A secret that must not change. The options that sign data default to it and take a list of secrets to rotate theirs.
 *     http_method_override?: bool|Param, // Set true to enable support for the '_method' request parameter to determine the intended HTTP method on POST requests. // Resolved at compile time // Default: false
 *     allowed_http_method_override?: null|list<string|Param>,
 *     trust_x_sendfile_type_header?: scalar|Param|null, // Set true to enable support for xsendfile in binary file responses. // Default: "%env(bool:default::SYMFONY_TRUST_X_SENDFILE_TYPE_HEADER)%"
 *     ide?: scalar|Param|null, // Deprecated: Setting the "framework.ide.ide" configuration option is deprecated, use the "SYMFONY_IDE" env var instead. // Default: null
 *     test?: bool|Param, // Resolved at compile time
 *     default_locale?: scalar|Param|null, // Default: "en"
 *     set_locale_from_accept_language?: bool|Param, // Whether to use the Accept-Language HTTP header to set the Request locale (only when the "_locale" request attribute is not passed). // Default: false
 *     set_content_language_from_locale?: bool|Param, // Whether to set the Content-Language HTTP header on the Response using the Request locale. // Default: false
 *     enabled_locales?: list<scalar|Param|null>,
 *     trusted_hosts?: Param|string|list<scalar|Param|null>,
 *     trusted_proxies?: mixed, // Default: ["%env(default::SYMFONY_TRUSTED_PROXIES)%"]
 *     trusted_headers?: Param|string|list<scalar|Param|null>,
 *     error_controller?: scalar|Param|null, // Default: "error_controller"
 *     handle_all_throwables?: bool|Param, // HttpKernel will handle all kinds of \Throwable. // Default: true
 *     csrf_protection?: bool|array{
 *         enabled?: scalar|Param|null, // Resolved at compile time // Default: null
 *         stateless_token_ids?: list<scalar|Param|null>,
 *         check_header?: scalar|Param|null, // Whether to check the CSRF token in a header in addition to a cookie when using stateless protection. // Default: false
 *         cookie_name?: scalar|Param|null, // The name of the cookie to use when using stateless protection. // Default: "csrf-token"
 *     },
 *     form?: bool|array{ // Form configuration
 *         enabled?: bool|Param, // Resolved at compile time // Default: true
 *         csrf_protection?: bool|array{
 *             enabled?: scalar|Param|null, // Resolved at compile time // Default: null
 *             token_id?: scalar|Param|null, // Default: null
 *             field_name?: scalar|Param|null, // Default: "_token"
 *             field_attr?: array<string, scalar|Param|null>,
 *         },
 *     },
 *     http_cache?: bool|array{ // HTTP cache configuration
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *         debug?: bool|Param, // Default: "%kernel.debug%"
 *         trace_level?: "none"|"short"|"full"|Param,
 *         trace_header?: scalar|Param|null,
 *         cache_status?: scalar|Param|null, // Enables the RFC 9211 "Cache-Status" response header and names this cache in it, e.g. "Symfony". No header is added when null.
 *         default_ttl?: int|Param,
 *         private_headers?: list<scalar|Param|null>,
 *         skip_response_headers?: list<scalar|Param|null>,
 *         allow_reload?: bool|Param,
 *         allow_revalidate?: bool|Param,
 *         stale_while_revalidate?: int|Param,
 *         stale_if_error?: int|Param,
 *         terminate_on_cache_hit?: bool|Param, // Deprecated: Setting the "framework.http_cache.terminate_on_cache_hit.terminate_on_cache_hit" configuration option is deprecated. It will be removed in version 9.0.
 *     },
 *     esi?: bool|array{ // ESI configuration
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *     },
 *     ssi?: bool|array{ // SSI configuration
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *     },
 *     fragments?: bool|array{ // Fragments configuration
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *         hinclude_default_template?: scalar|Param|null, // Deprecated: Setting the "framework.fragments.hinclude_default_template.hinclude_default_template" configuration option is deprecated. It will be removed in version 9.0. // Default: null
 *         path?: scalar|Param|null, // Default: "/_fragment"
 *     },
 *     uri_signer?: array{ // URI signer configuration
 *         secret?: Param|string|list<scalar|Param|null>,
 *         expiration?: int|Param, // Default expiration of signed URIs, in seconds. // Default: null
 *     },
 *     profiler?: bool|array{ // Profiler configuration
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *         collect?: bool|Param, // Default: true
 *         collect_parameter?: scalar|Param|null, // The name of the parameter to use to enable or disable collection on a per request basis. // Default: null
 *         only_exceptions?: bool|Param, // Default: false
 *         only_main_requests?: bool|Param, // Default: false
 *         excluded_paths?: Param|string|list<scalar|Param|null>,
 *         excluded_http_codes?: Param|int|string|list<Param|string|list<scalar|Param|null>>,
 *         dsn?: scalar|Param|null, // Resolved at compile time // Default: "file:%kernel.cache_dir%/profiler"
 *         collect_serializer_data?: true|Param, // Deprecated: Setting the "framework.profiler.collect_serializer_data.collect_serializer_data" configuration option is deprecated. It will be removed in version 9.0. // Default: true
 *     },
 *     workflows?: mixed,
 *     router?: RouterConfig,
 *     assets?: AssetConfig,
 *     asset_mapper?: mixed,
 *     translator?: TranslationConfig,
 *     validation?: ValidationConfig,
 *     serializer?: SerializerConfig,
 *     property_access?: PropertyAccessConfig,
 *     type_info?: TypeInfoConfig,
 *     property_info?: PropertyInfoConfig,
 *     cache?: CacheConfig,
 *     web_link?: mixed,
 *     lock?: LockConfig,
 *     semaphore?: mixed,
 *     messenger?: mixed,
 *     scheduler?: mixed,
 *     http_client?: HttpClientConfig,
 *     mailer?: mixed,
 *     notifier?: mixed,
 *     rate_limiter?: mixed,
 *     uid?: UidConfig,
 *     html_sanitizer?: mixed,
 *     webhook?: mixed,
 *     remote_event?: mixed,
 *     json_streamer?: mixed,
 *     session?: bool|array{ // Session configuration
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *         storage_factory_id?: scalar|Param|null, // Defaults to "session.storage.factory.mock_file" when "framework.test" is true, to "session.storage.factory.native" otherwise. // Resolved at compile time // Default: null
 *         handler_id?: scalar|Param|null, // Defaults to using the native session handler, or to the native *file* session handler if "save_path" is not null.
 *         name?: scalar|Param|null,
 *         cookie_lifetime?: scalar|Param|null,
 *         cookie_path?: scalar|Param|null,
 *         cookie_domain?: scalar|Param|null,
 *         cookie_secure?: true|false|"auto"|Param, // Resolved at compile time // Default: "auto"
 *         cookie_httponly?: bool|Param, // Default: true
 *         cookie_samesite?: null|"lax"|"strict"|"none"|Param, // Default: "lax"
 *         use_cookies?: bool|Param,
 *         gc_divisor?: scalar|Param|null,
 *         gc_probability?: scalar|Param|null,
 *         gc_maxlifetime?: scalar|Param|null,
 *         save_path?: scalar|Param|null, // Defaults to "%kernel.share_dir%/sessions" if the "handler_id" option is not null.
 *         metadata_update_threshold?: int|Param, // Seconds to wait between 2 session metadata updates. // Default: 0
 *         isolate_attributes?: bool|Param, // Whether to deep-clone the values read from and passed to session attributes, so that only values passed to set() are saved. // Default: false
 *     },
 *     request?: bool|array{ // Request configuration
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *         formats?: array<string, Param|string|list<scalar|Param|null>>,
 *         serializer?: scalar|Param|null, // Service id of the serializer that maps request payloads and query strings to controller arguments with #[MapRequestPayload] and #[MapQueryString], e.g. "serializer.api" for the named serializer "api". // Resolved at compile time // Default: null
 *     },
 *     response?: array{ // Response configuration
 *         serializer?: scalar|Param|null, // Service id of the serializer that serializes the values returned by controllers with #[Serialize], e.g. "serializer.api" for the named serializer "api". // Resolved at compile time // Default: null
 *     },
 *     php_errors?: array{ // PHP errors handling configuration
 *         log?: mixed, // Use the application logger instead of the PHP logger for logging PHP errors. // Resolved at compile time // Default: true
 *         throw?: bool|Param|null, // Throw PHP errors as \ErrorException instances. Enabled by default when debug is enabled. // Resolved at compile time // Default: null
 *     },
 *     exceptions?: array<string, array{ // Default: []
 *         log_level?: scalar|Param|null, // The level of log message. Null to let Symfony decide. // Default: null
 *         status_code?: scalar|Param|null, // The status code of the response. Null or 0 to let Symfony decide. // Default: null
 *         log_channel?: scalar|Param|null, // The channel of log message. Null to let Symfony decide. // Resolved at compile time // Default: null
 *     }>,
 *     disallow_search_engine_index?: bool|Param|null, // Enabled by default when debug is enabled. // Resolved at compile time // Default: null
 *     secrets?: bool|array{
 *         enabled?: bool|Param, // Resolved at compile time // Default: true
 *         vault_directory?: scalar|Param|null, // Default: "%kernel.project_dir%/config/secrets/%kernel.runtime_environment%"
 *         local_dotenv_file?: scalar|Param|null, // Resolved at compile time // Default: "%kernel.project_dir%/.env.%kernel.environment%.local"
 *         decryption_env_var?: scalar|Param|null, // Resolved at compile time // Default: "base64:default::SYMFONY_DECRYPTION_SECRET"
 *     },
 * }
 * @psalm-type DoctrineConfig = array{
 *     dbal?: array{
 *         default_connection?: scalar|Param|null,
 *         types?: array<string, Param|string|array{ // Default: []
 *             class?: scalar|Param|null,
 *         }>,
 *         driver_schemes?: array<string, scalar|Param|null>,
 *         connections?: array<string, array{ // Default: []
 *             url?: scalar|Param|null, // A URL with connection information; any parameter value parsed from this string will override explicitly set parameters
 *             dbname?: scalar|Param|null,
 *             host?: scalar|Param|null, // Defaults to "localhost" at runtime.
 *             port?: scalar|Param|null, // Defaults to null at runtime.
 *             user?: scalar|Param|null, // Defaults to "root" at runtime.
 *             password?: scalar|Param|null, // Defaults to null at runtime.
 *             dbname_suffix?: scalar|Param|null, // Adds the given suffix to the configured database name, this option has no effects for the SQLite platform
 *             application_name?: scalar|Param|null,
 *             charset?: scalar|Param|null,
 *             path?: scalar|Param|null,
 *             memory?: bool|Param,
 *             unix_socket?: scalar|Param|null, // The unix socket to use for MySQL
 *             persistent?: bool|Param, // True to use as persistent connection for the ibm_db2 driver
 *             protocol?: scalar|Param|null, // The protocol to use for the ibm_db2 driver (default to TCPIP if omitted)
 *             service?: bool|Param, // True to use SERVICE_NAME as connection parameter instead of SID for Oracle
 *             servicename?: scalar|Param|null, // Overrules dbname parameter if given and used as SERVICE_NAME or SID connection parameter for Oracle depending on the service parameter.
 *             sessionMode?: scalar|Param|null, // The session mode to use for the oci8 driver
 *             server?: scalar|Param|null, // The name of a running database server to connect to for SQL Anywhere.
 *             default_dbname?: scalar|Param|null, // Override the default database (postgres) to connect to for PostgreSQL connection.
 *             sslmode?: scalar|Param|null, // Determines whether or with what priority a SSL TCP/IP connection will be negotiated with the server for PostgreSQL.
 *             sslrootcert?: scalar|Param|null, // The name of a file containing SSL certificate authority (CA) certificate(s). If the file exists, the server's certificate will be verified to be signed by one of these authorities.
 *             sslcert?: scalar|Param|null, // The path to the SSL client certificate file for PostgreSQL.
 *             sslkey?: scalar|Param|null, // The path to the SSL client key file for PostgreSQL.
 *             sslcrl?: scalar|Param|null, // The file name of the SSL certificate revocation list for PostgreSQL.
 *             pooled?: bool|Param, // True to use a pooled server with the oci8/pdo_oracle driver
 *             MultipleActiveResultSets?: bool|Param, // Configuring MultipleActiveResultSets for the pdo_sqlsrv driver
 *             instancename?: scalar|Param|null, // Optional parameter, complete whether to add the INSTANCE_NAME parameter in the connection. It is generally used to connect to an Oracle RAC server to select the name of a particular instance.
 *             connectstring?: scalar|Param|null, // Complete Easy Connect connection descriptor, see https://docs.oracle.com/database/121/NETAG/naming.htm.When using this option, you will still need to provide the user and password parameters, but the other parameters will no longer be used. Note that when using this parameter, the getHost and getPort methods from Doctrine\DBAL\Connection will no longer function as expected.
 *             driver?: scalar|Param|null, // Default: "pdo_mysql"
 *             auto_commit?: bool|Param,
 *             schema_filter?: scalar|Param|null,
 *             logging?: bool|Param, // Default: true
 *             profiling?: bool|Param, // Default: true
 *             profiling_collect_backtrace?: bool|Param, // Enables collecting backtraces when profiling is enabled // Default: false
 *             profiling_collect_schema_errors?: bool|Param, // Enables collecting schema errors when profiling is enabled // Default: true
 *             server_version?: scalar|Param|null,
 *             idle_connection_ttl?: int|Param, // Default: 600
 *             driver_class?: scalar|Param|null,
 *             wrapper_class?: scalar|Param|null,
 *             keep_replica?: bool|Param,
 *             options?: array<string, mixed>,
 *             mapping_types?: array<string, scalar|Param|null>,
 *             default_table_options?: array<string, scalar|Param|null>,
 *             schema_manager_factory?: scalar|Param|null, // Default: "doctrine.dbal.default_schema_manager_factory"
 *             result_cache?: scalar|Param|null,
 *             replicas?: array<string, array{ // Default: []
 *                 url?: scalar|Param|null, // A URL with connection information; any parameter value parsed from this string will override explicitly set parameters
 *                 dbname?: scalar|Param|null,
 *                 host?: scalar|Param|null, // Defaults to "localhost" at runtime.
 *                 port?: scalar|Param|null, // Defaults to null at runtime.
 *                 user?: scalar|Param|null, // Defaults to "root" at runtime.
 *                 password?: scalar|Param|null, // Defaults to null at runtime.
 *                 dbname_suffix?: scalar|Param|null, // Adds the given suffix to the configured database name, this option has no effects for the SQLite platform
 *                 application_name?: scalar|Param|null,
 *                 charset?: scalar|Param|null,
 *                 path?: scalar|Param|null,
 *                 memory?: bool|Param,
 *                 unix_socket?: scalar|Param|null, // The unix socket to use for MySQL
 *                 persistent?: bool|Param, // True to use as persistent connection for the ibm_db2 driver
 *                 protocol?: scalar|Param|null, // The protocol to use for the ibm_db2 driver (default to TCPIP if omitted)
 *                 service?: bool|Param, // True to use SERVICE_NAME as connection parameter instead of SID for Oracle
 *                 servicename?: scalar|Param|null, // Overrules dbname parameter if given and used as SERVICE_NAME or SID connection parameter for Oracle depending on the service parameter.
 *                 sessionMode?: scalar|Param|null, // The session mode to use for the oci8 driver
 *                 server?: scalar|Param|null, // The name of a running database server to connect to for SQL Anywhere.
 *                 default_dbname?: scalar|Param|null, // Override the default database (postgres) to connect to for PostgreSQL connection.
 *                 sslmode?: scalar|Param|null, // Determines whether or with what priority a SSL TCP/IP connection will be negotiated with the server for PostgreSQL.
 *                 sslrootcert?: scalar|Param|null, // The name of a file containing SSL certificate authority (CA) certificate(s). If the file exists, the server's certificate will be verified to be signed by one of these authorities.
 *                 sslcert?: scalar|Param|null, // The path to the SSL client certificate file for PostgreSQL.
 *                 sslkey?: scalar|Param|null, // The path to the SSL client key file for PostgreSQL.
 *                 sslcrl?: scalar|Param|null, // The file name of the SSL certificate revocation list for PostgreSQL.
 *                 pooled?: bool|Param, // True to use a pooled server with the oci8/pdo_oracle driver
 *                 MultipleActiveResultSets?: bool|Param, // Configuring MultipleActiveResultSets for the pdo_sqlsrv driver
 *                 instancename?: scalar|Param|null, // Optional parameter, complete whether to add the INSTANCE_NAME parameter in the connection. It is generally used to connect to an Oracle RAC server to select the name of a particular instance.
 *                 connectstring?: scalar|Param|null, // Complete Easy Connect connection descriptor, see https://docs.oracle.com/database/121/NETAG/naming.htm.When using this option, you will still need to provide the user and password parameters, but the other parameters will no longer be used. Note that when using this parameter, the getHost and getPort methods from Doctrine\DBAL\Connection will no longer function as expected.
 *                 ...<string, mixed>
 *             }>,
 *             ...<string, mixed>
 *         }>,
 *         ...<string, mixed>
 *     },
 *     orm?: array{
 *         default_entity_manager?: scalar|Param|null,
 *         enable_native_lazy_objects?: bool|Param, // Deprecated: The "enable_native_lazy_objects" option is deprecated and will be removed in DoctrineBundle 4.0, as native lazy objects are now always enabled. // Default: true
 *         controller_resolver?: bool|array{
 *             enabled?: bool|Param, // Resolved at compile time // Default: true
 *             auto_mapping?: bool|Param, // Deprecated: The "doctrine.orm.controller_resolver.auto_mapping.auto_mapping" option is deprecated and will be removed in DoctrineBundle 4.0, as it only accepts `false` since 3.0. // Set to true to enable using route placeholders as lookup criteria when the primary key doesn't match the argument name // Default: false
 *             evict_cache?: bool|Param, // Set to true to fetch the entity from the database instead of using the cache, if any // Default: false
 *         },
 *         entity_managers?: array<string, array{ // Default: []
 *             query_cache_driver?: Param|string|array{
 *                 type?: scalar|Param|null, // Default: null
 *                 id?: scalar|Param|null,
 *                 pool?: scalar|Param|null,
 *             },
 *             metadata_cache_driver?: Param|string|array{
 *                 type?: scalar|Param|null, // Default: null
 *                 id?: scalar|Param|null,
 *                 pool?: scalar|Param|null,
 *             },
 *             result_cache_driver?: Param|string|array{
 *                 type?: scalar|Param|null, // Default: null
 *                 id?: scalar|Param|null,
 *                 pool?: scalar|Param|null,
 *             },
 *             entity_listeners?: array{
 *                 entities?: array<string, array{ // Default: []
 *                     listeners?: array<string, array{ // Default: []
 *                         events?: list<array{ // Default: []
 *                             type?: scalar|Param|null,
 *                             method?: scalar|Param|null, // Default: null
 *                         }>,
 *                     }>,
 *                 }>,
 *                 ...<string, mixed>
 *             },
 *             connection?: scalar|Param|null,
 *             class_metadata_factory_name?: scalar|Param|null, // Default: "Doctrine\\ORM\\Mapping\\ClassMetadataFactory"
 *             default_repository_class?: scalar|Param|null, // Default: "Doctrine\\ORM\\EntityRepository"
 *             auto_mapping?: scalar|Param|null, // Default: false
 *             naming_strategy?: scalar|Param|null, // Default: "doctrine.orm.naming_strategy.default"
 *             quote_strategy?: scalar|Param|null, // Default: "doctrine.orm.quote_strategy.default"
 *             typed_field_mapper?: scalar|Param|null, // Default: "doctrine.orm.typed_field_mapper.default"
 *             entity_listener_resolver?: scalar|Param|null, // Default: null
 *             fetch_mode_subselect_batch_size?: scalar|Param|null,
 *             repository_factory?: scalar|Param|null, // Default: "doctrine.orm.container_repository_factory"
 *             schema_ignore_classes?: list<scalar|Param|null>,
 *             validate_xml_mapping?: bool|Param, // Set to "true" to opt-in to the new mapping driver mode that was added in Doctrine ORM 2.14 and will be mandatory in ORM 3.0. See https://github.com/doctrine/orm/pull/6728. // Default: false
 *             second_level_cache?: array{
 *                 region_cache_driver?: Param|string|array{
 *                     type?: scalar|Param|null, // Default: null
 *                     id?: scalar|Param|null,
 *                     pool?: scalar|Param|null,
 *                 },
 *                 region_lock_lifetime?: scalar|Param|null, // Default: 60
 *                 log_enabled?: bool|Param, // Default: true
 *                 region_lifetime?: scalar|Param|null, // Default: 3600
 *                 enabled?: bool|Param, // Default: true
 *                 factory?: scalar|Param|null,
 *                 regions?: array<string, array{ // Default: []
 *                     cache_driver?: Param|string|array{
 *                         type?: scalar|Param|null, // Default: null
 *                         id?: scalar|Param|null,
 *                         pool?: scalar|Param|null,
 *                     },
 *                     lock_path?: scalar|Param|null, // Default: "%kernel.cache_dir%/doctrine/orm/slc/filelock"
 *                     lock_lifetime?: scalar|Param|null, // Default: 60
 *                     type?: scalar|Param|null, // Default: "default"
 *                     lifetime?: scalar|Param|null, // Default: null
 *                     service?: scalar|Param|null,
 *                     name?: scalar|Param|null,
 *                 }>,
 *                 loggers?: array<string, array{ // Default: []
 *                     name?: scalar|Param|null,
 *                     service?: scalar|Param|null,
 *                 }>,
 *             },
 *             hydrators?: array<string, scalar|Param|null>,
 *             mappings?: array<string, Param|bool|string|array{ // Default: []
 *                 mapping?: scalar|Param|null, // Default: true
 *                 type?: scalar|Param|null,
 *                 dir?: scalar|Param|null,
 *                 alias?: scalar|Param|null,
 *                 prefix?: scalar|Param|null,
 *                 is_bundle?: bool|Param,
 *             }>,
 *             dql?: array{
 *                 string_functions?: array<string, scalar|Param|null>,
 *                 numeric_functions?: array<string, scalar|Param|null>,
 *                 datetime_functions?: array<string, scalar|Param|null>,
 *             },
 *             filters?: array<string, Param|string|array{ // Default: []
 *                 class?: scalar|Param|null,
 *                 enabled?: bool|Param, // Default: false
 *                 parameters?: array<string, mixed>,
 *                 ...<string, mixed>
 *             }>,
 *             identity_generation_preferences?: array<string, scalar|Param|null>,
 *         }>,
 *         resolve_target_entities?: array<string, scalar|Param|null>,
 *         ...<string, mixed>
 *     },
 * }
 * @psalm-type DoctrineMigrationsConfig = array{
 *     enable_service_migrations?: bool|Param, // Whether to enable fetching migrations from the service container. // Default: false
 *     migrations_paths?: array<string, scalar|Param|null>,
 *     services?: array<string, scalar|Param|null>,
 *     factories?: array<string, scalar|Param|null>,
 *     storage?: array{ // Storage to use for migration status metadata.
 *         table_storage?: array{ // The default metadata storage, implemented as a table in the database.
 *             table_name?: scalar|Param|null, // Default: null
 *             version_column_name?: scalar|Param|null, // Default: null
 *             version_column_length?: scalar|Param|null, // Default: null
 *             executed_at_column_name?: scalar|Param|null, // Default: null
 *             execution_time_column_name?: scalar|Param|null, // Default: null
 *         },
 *     },
 *     migrations?: list<scalar|Param|null>,
 *     connection?: scalar|Param|null, // Connection name to use for the migrations database. // Default: null
 *     em?: scalar|Param|null, // Entity manager name to use for the migrations database (available when doctrine/orm is installed). // Default: null
 *     all_or_nothing?: scalar|Param|null, // Run all migrations in a transaction. // Default: false
 *     check_database_platform?: scalar|Param|null, // Adds an extra check in the generated migrations to allow execution only on the same platform as they were initially generated on. // Default: true
 *     custom_template?: scalar|Param|null, // Custom template path for generated migration classes. // Default: null
 *     organize_migrations?: scalar|Param|null, // Organize migrations mode. Possible values are: "BY_YEAR", "BY_YEAR_AND_MONTH", false // Default: false
 *     enable_profiler?: bool|Param, // Whether or not to enable the profiler collector to calculate and visualize migration status. This adds some queries overhead. // Default: false
 *     transactional?: bool|Param, // Whether or not to wrap migrations in a single transaction. // Default: true
 * }
 * @psalm-type SecurityConfig = array{
 *     access_denied_url?: scalar|Param|null, // Default: null
 *     recent_authentication_lifetime?: int|Param, // Number of seconds an interactive authentication keeps granting IS_AUTHENTICATED_RECENTLY. Use it to make sensitive actions require the user to authenticate again. // Default: 7200
 *     very_recent_authentication_lifetime?: int|Param, // Number of seconds an interactive authentication keeps granting IS_AUTHENTICATED_VERY_RECENTLY, a stricter bar than IS_AUTHENTICATED_RECENTLY for the most sensitive actions. // Default: 300
 *     session_fixation_strategy?: "none"|"migrate"|"invalidate"|Param, // Default: "migrate"
 *     expose_security_errors?: value-of<\Symfony\Component\Security\Http\Authentication\ExposeSecurityLevel>|\Symfony\Component\Security\Http\Authentication\ExposeSecurityLevel|Param, // Resolved at compile time // Default: "none"
 *     erase_credentials?: bool|Param, // Deprecated: Setting the "security.erase_credentials.erase_credentials" configuration option is deprecated. It will be removed in Symfony 9.0, as the "eraseCredentials()" method was removed in Symfony 8.0. // Default: true
 *     access_decision_manager?: array{
 *         strategy?: "affirmative"|"consensus"|"unanimous"|"priority"|Param, // Resolved at compile time
 *         service?: scalar|Param|null, // Resolved at compile time
 *         strategy_service?: scalar|Param|null, // Resolved at compile time
 *         allow_if_all_abstain?: bool|Param, // Resolved at compile time // Default: false
 *         allow_if_equal_granted_denied?: bool|Param, // Resolved at compile time // Default: true
 *     },
 *     password_hashers?: array<string, Param|string|array{ // Default: []
 *         algorithm?: scalar|Param|null, // Resolved at compile time
 *         migrate_from?: Param|string|list<scalar|Param|null>,
 *         hash_algorithm?: scalar|Param|null, // Name of hashing algorithm for PBKDF2 (i.e. sha256, sha512, etc..) See hash_algos() for a list of supported algorithms. // Default: "sha512"
 *         key_length?: scalar|Param|null, // Default: 40
 *         ignore_case?: bool|Param, // Default: false
 *         encode_as_base64?: bool|Param, // Default: true
 *         iterations?: scalar|Param|null, // Default: 5000
 *         cost?: int|Param, // Defaults to the lowest value bcrypt accepts when "framework.test" is enabled. // Default: null
 *         memory_cost?: scalar|Param|null, // Defaults to the lowest value argon2 accepts when "framework.test" is enabled. // Resolved at compile time // Default: null
 *         time_cost?: scalar|Param|null, // Defaults to the lowest value argon2 accepts when "framework.test" is enabled. // Default: null
 *         id?: scalar|Param|null, // Resolved at compile time
 *     }>,
 *     providers?: array<string, array{ // Default: []
 *         id?: scalar|Param|null, // Resolved at compile time
 *         chain?: array{
 *             providers?: Param|string|list<scalar|Param|null>,
 *         },
 *         entity?: array{
 *             class?: scalar|Param|null, // The full entity class name of your user class.
 *             property?: scalar|Param|null, // Default: null
 *             manager_name?: scalar|Param|null, // Default: null
 *         },
 *         memory?: array{
 *             users?: array<string, array{ // Default: []
 *                 password?: scalar|Param|null, // Default: null
 *                 roles?: Param|string|list<scalar|Param|null>,
 *             }>,
 *         },
 *         ldap?: array{
 *             service?: scalar|Param|null, // Resolved at compile time
 *             base_dn?: scalar|Param|null,
 *             search_dn?: scalar|Param|null, // Default: null
 *             search_password?: scalar|Param|null, // Default: null
 *             extra_fields?: list<scalar|Param|null>,
 *             default_roles?: Param|string|list<scalar|Param|null>,
 *             role_fetcher?: scalar|Param|null, // Resolved at compile time // Default: null
 *             uid_key?: scalar|Param|null, // Default: "sAMAccountName"
 *             filter?: scalar|Param|null, // Default: "({uid_key}={user_identifier})"
 *             password_attribute?: scalar|Param|null, // Default: null
 *         },
 *         oidc?: array{
 *             enabled?: bool|Param, // Internal marker; the OIDC provider has no configuration options. // Default: true
 *             ...<string, mixed>
 *         },
 *     }>,
 *     firewalls?: array<string, array{ // Default: []
 *         pattern?: scalar|Param|null, // Resolved at compile time
 *         host?: scalar|Param|null,
 *         methods?: Param|string|list<scalar|Param|null>,
 *         security?: bool|Param, // Resolved at compile time // Default: true
 *         user_checker?: scalar|Param|null, // The UserChecker to use when authenticating users in this firewall. // Resolved at compile time // Default: "security.user_checker"
 *         user_checker_on_refresh?: bool|Param, // Whether to run this firewall's UserChecker again when the user is refreshed from the session, so that an account disabled during the session is rejected on the next request. It then runs on every request of this firewall, so enable it only if that checker is safe to call that often. // Resolved at compile time // Default: false
 *         request_matcher?: scalar|Param|null, // Resolved at compile time
 *         access_denied_url?: scalar|Param|null,
 *         access_denied_handler?: scalar|Param|null, // Resolved at compile time
 *         entry_point?: scalar|Param|null, // An enabled authenticator name or a service id that implements "Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface". // Resolved at compile time
 *         entry_point_path?: scalar|Param|null, // A path, an absolute URL or a route name to redirect anonymous users to when they need to authenticate.
 *         re_authentication_entry_point?: scalar|Param|null, // An enabled authenticator name or a service id implementing "Symfony\Component\Security\Http\EntryPoint\ReAuthenticationEntryPointInterface", started when the vote denying access asks for a re-authentication. Defaults to the firewall entry point when it implements this interface. // Resolved at compile time
 *         provider?: scalar|Param|null, // Resolved at compile time
 *         stateless?: bool|Param, // Resolved at compile time // Default: false
 *         lazy?: bool|Param, // Resolved at compile time // Default: false
 *         context?: scalar|Param|null, // Resolved at compile time
 *         logout?: array{
 *             enable_csrf?: bool|Param|null, // Resolved at compile time // Default: null
 *             csrf_token_id?: scalar|Param|null, // Default: "logout"
 *             csrf_parameter?: scalar|Param|null, // Default: "_csrf_token"
 *             csrf_token_manager?: scalar|Param|null, // Resolved at compile time
 *             path?: scalar|Param|null, // Resolved at compile time // Default: "/logout"
 *             target?: scalar|Param|null, // Default: "/"
 *             invalidate_session?: bool|Param, // Resolved at compile time // Default: true
 *             clear_site_data?: Param|string|list<"*"|"cache"|"cookies"|"storage"|"clientHints"|"executionContexts"|"prefetchCache"|"prerenderCache"|Param>,
 *             delete_cookies?: Param|string|array<string, array{ // Default: []
 *                 path?: scalar|Param|null, // Default: null
 *                 domain?: scalar|Param|null, // Default: null
 *                 secure?: scalar|Param|null, // Default: false
 *                 samesite?: scalar|Param|null, // Default: null
 *                 partitioned?: scalar|Param|null, // Default: false
 *             }>,
 *         },
 *         switch_user?: array{
 *             provider?: scalar|Param|null, // Resolved at compile time
 *             parameter?: scalar|Param|null, // Default: "_switch_user"
 *             role?: scalar|Param|null, // Default: "ROLE_ALLOWED_TO_SWITCH"
 *             target_route?: scalar|Param|null, // Default: null
 *             path?: scalar|Param|null, // Restrict user switching to this path (a path or route name). Declaring the route POST-only is up to the application. The parameter is no longer read from the request headers in this mode. // Default: null
 *             enable_csrf?: bool|Param|null, // Resolved at compile time // Default: null
 *             csrf_token_id?: scalar|Param|null, // Default: "switch_user"
 *             csrf_parameter?: scalar|Param|null, // Default: "_csrf_token"
 *             csrf_token_manager?: scalar|Param|null, // Resolved at compile time
 *         },
 *         required_badges?: list<scalar|Param|null>,
 *         custom_authenticators?: list<scalar|Param|null>,
 *         login_throttling?: array{
 *             limiter?: scalar|Param|null, // A service id implementing "Symfony\Component\HttpFoundation\RateLimiter\RequestRateLimiterInterface". // Resolved at compile time
 *             max_attempts?: int|Param, // Resolved at compile time // Default: 5
 *             interval?: scalar|Param|null, // Default: "1 minute"
 *             lock_factory?: scalar|Param|null, // The service ID of the lock factory used by the login rate limiter ("auto" to use the default one when the Lock component is configured, or null to disable locking). // Resolved at compile time // Default: "auto"
 *             cache_pool?: string|Param, // The cache pool to use for storing the limiter state // Resolved at compile time // Default: "cache.rate_limiter"
 *             storage_service?: string|Param, // The service ID of a custom storage implementation, this precedes any configured "cache_pool" // Resolved at compile time // Default: null
 *         },
 *         x509?: array{
 *             provider?: scalar|Param|null, // Resolved at compile time
 *             user?: scalar|Param|null, // Default: "SSL_CLIENT_S_DN_Email"
 *             credentials?: scalar|Param|null, // Default: "SSL_CLIENT_S_DN"
 *             user_identifier?: scalar|Param|null, // Default: "emailAddress"
 *         },
 *         remote_user?: array{
 *             provider?: scalar|Param|null, // Resolved at compile time
 *             user?: scalar|Param|null, // Default: "REMOTE_USER"
 *         },
 *         login_link?: array{
 *             check_route?: scalar|Param|null, // Route that will validate the login link - e.g. "app_login_link_verify".
 *             check_post_only?: scalar|Param|null, // If true, only HTTP POST requests to "check_route" will be handled by the authenticator. // Default: false
 *             signature_properties?: list<scalar|Param|null>,
 *             lifetime?: int|Param, // The lifetime of the login link in seconds. // Default: 600
 *             max_uses?: int|Param, // Max number of times a login link can be used - null means unlimited within lifetime. // Default: null
 *             used_link_cache?: scalar|Param|null, // Cache service id used to expired links of max_uses is set. // Resolved at compile time
 *             success_handler?: scalar|Param|null, // A service id that implements Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface. // Resolved at compile time
 *             failure_handler?: scalar|Param|null, // A service id that implements Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface. // Resolved at compile time
 *             provider?: scalar|Param|null, // The user provider to load users from. // Resolved at compile time
 *             secret?: Param|string|list<scalar|Param|null>,
 *             always_use_default_target_path?: bool|Param, // Default: false
 *             default_target_path?: scalar|Param|null, // Default: "/"
 *             login_path?: scalar|Param|null, // Default: "/login"
 *             target_path_parameter?: scalar|Param|null, // Default: "_target_path"
 *             use_referer?: bool|Param, // Default: false
 *             failure_path?: scalar|Param|null, // Default: null
 *             failure_forward?: bool|Param, // Default: false
 *             failure_path_parameter?: scalar|Param|null, // Default: "_failure_path"
 *         },
 *         oidc_login?: array{
 *             provider?: scalar|Param|null, // Resolved at compile time
 *             remember_me?: bool|Param, // Deprecated: Setting the "security.firewalls..oidc_login.remember_me.remember_me" configuration option has no effect and is deprecated. It will be removed in Symfony 9.0. // Default: true
 *             success_handler?: scalar|Param|null, // Resolved at compile time
 *             failure_handler?: scalar|Param|null, // Resolved at compile time
 *             check_path?: scalar|Param|null, // The firewall path where the OIDC provider redirects after authentication. Must match a redirect URI registered with the provider. A route is declared for this path by the "security.route_loader" service, which the application must import. A route name is accepted too, in which case no route is declared for it. // Resolved at compile time // Default: "/oidc/callback"
 *             use_forward?: bool|Param, // Resolved at compile time // Default: false
 *             login_path?: scalar|Param|null, // Default: "/login"
 *             always_use_default_target_path?: bool|Param, // Default: false
 *             default_target_path?: scalar|Param|null, // Default: "/"
 *             target_path_parameter?: scalar|Param|null, // Default: "_target_path"
 *             use_referer?: bool|Param, // Default: false
 *             failure_path?: scalar|Param|null, // Default: null
 *             failure_forward?: bool|Param, // Default: false
 *             failure_path_parameter?: scalar|Param|null, // Default: "_failure_path"
 *             provider_uri?: scalar|Param|null, // The OIDC Issuer URL (e.g. "https://accounts.example.com"). Used for .well-known/openid-configuration discovery unless "discovery_uri" is set.
 *             discovery_uri?: scalar|Param|null, // Absolute URL of the discovery document. The "issuer" it announces is still checked against "provider_uri". // Default: null
 *             http_client?: scalar|Param|null, // The id of the HttpClient service every call to the provider is made with: discovery, JWKS, token and UserInfo endpoints. Defaults to "http_client". A scoped client must scope the discovery host and every host the provider announces. // Resolved at compile time // Default: null
 *             client_id?: scalar|Param|null, // The OIDC client identifier.
 *             client_certificate?: Param|string|array{ // The TLS client certificate presented to the token and UserInfo endpoints.
 *                 certificate?: scalar|Param|null, // Path to the PEM file of the certificate.
 *                 key?: scalar|Param|null, // Path to the PEM file of the private key, when not in the certificate file. // Default: null
 *                 passphrase?: scalar|Param|null, // Passphrase of the private key. // Default: null
 *             },
 *             client_authentication?: Param|string|array{ // How the client authenticates at the token endpoint, which RFC 7591, Section 2 names in its "token_endpoint_auth_method" metadata. Set the method Symfony ships with its parameters, or the id of a service implementing "Symfony\Component\Security\Http\OAuth2\ClientAuthentication\ClientAuthenticationInterface" for a scheme it does not. Exactly one of them.
 *                 client_secret_basic?: scalar|Param|null, // Send the client secret as HTTP Basic credentials, the "client_secret_basic" method of RFC 6749, Section 2.3.1, which the RFC recommends. Takes the client secret.
 *                 client_secret_post?: scalar|Param|null, // Send the client secret in the body of the token request, the "client_secret_post" method of RFC 6749, Section 2.3.1. Takes the client secret. Use it for the providers that support nothing else.
 *                 none?: bool|Param, // Declare a public client (a SPA, a mobile or a native application), which holds no secret and relies on PKCE to protect the code exchange. It can disable neither PKCE nor the ID token signature check.
 *                 client_secret_jwt?: Param|string|array{ // Authenticate with a JWT assertion keyed with the client secret, the "client_secret_jwt" method of OIDC Core 1.0, Section 9. The secret keys an HMAC and is never sent, but the provider holds it too and could sign an assertion in the name of the client: prefer "private_key_jwt", which nobody but the client can sign. Takes the client secret, or a mapping to also set "algorithm" and "lifetime".
 *                     secret?: scalar|Param|null, // The client secret, whose octets key the HMAC. It must be at least as long as the digest the algorithm produces, which RFC 7518, Section 3.2 requires and the algorithm itself checks: 32 bytes for "HS256", 48 for "HS384", 64 for "HS512".
 *                     algorithm?: "HS256"|"HS384"|"HS512"|Param, // The MAC algorithm the assertion is signed with, which must be one your provider announces in "token_endpoint_auth_signing_alg_values_supported". // Default: "HS256"
 *                     lifetime?: int|Param, // How long an assertion is valid, in seconds. It is built for one request and sent right away, so keep it short: it is the window a provider that does not track the "jti" would accept a captured assertion in. // Default: 60
 *                     audience?: "issuer"|"token_endpoint"|Param, // The audience of the assertion: the issuer of the provider, or its token endpoint for a provider that refuses the issuer. // Resolved at compile time // Default: "issuer"
 *                 },
 *                 private_key_jwt?: Param|string|array{ // Authenticate with a JWT assertion signed with the private key of the client, the "private_key_jwt" method of OIDC Core 1.0, Section 9, and the one FAPI 2.0 asks for. The provider only holds the public half, registered as the client "jwks" or fetched from its "jwks_uri", so it learns nothing it could authenticate as the client with.
 *                     key?: scalar|Param|null, // JSON-encoded JWK of the private key the assertion is signed with. Give it a "kid" when the client publishes several keys, so that the provider knows which one verifies the signature without trying them all.
 *                     algorithm?: "RS256"|"RS384"|"RS512"|"ES256"|"ES384"|"ES512"|"PS256"|"PS384"|"PS512"|Param, // The signature algorithm the assertion is signed with, which must be one your provider announces in "token_endpoint_auth_signing_alg_values_supported". FAPI 2.0 asks for "PS256" or "ES256". // Default: "RS256"
 *                     lifetime?: int|Param, // How long an assertion is valid, in seconds. It is built for one request and sent right away, so keep it short: it is the window a provider that does not track the "jti" would accept a captured assertion in. // Default: 60
 *                     audience?: "issuer"|"token_endpoint"|Param, // The audience of the assertion: the issuer of the provider, or its token endpoint for a provider that refuses the issuer. // Resolved at compile time // Default: "issuer"
 *                 },
 *                 tls_client_auth?: bool|Param, // Authenticate with "client_certificate", issued by a certificate authority.
 *                 self_signed_tls_client_auth?: bool|Param, // Authenticate with "client_certificate", self-signed.
 *                 id?: scalar|Param|null, // The id of a service implementing "ClientAuthenticationInterface", for a scheme Symfony does not ship. The method it reports is only known once it is built, so the rules a public client cannot bend are then checked when a login starts on this firewall instead of while the container compiles. // Resolved at compile time
 *             },
 *             dpop?: Param|string|array{ // Binds the tokens the provider issues to a key held by this client (DPoP); a token the provider did not bind is refused.
 *                 key?: scalar|Param|null, // The private key the proofs are signed with, as a JSON-encoded JWK.
 *                 algorithm?: "ES256"|"ES384"|"ES512"|"PS256"|"PS384"|"PS512"|"RS256"|"RS384"|"RS512"|Param, // The algorithm the proofs are signed with, among the "dpop_signing_alg_values_supported" of the provider. // Default: "ES256"
 *             },
 *             scope?: list<scalar|Param|null>,
 *             start_path?: scalar|Param|null, // The path where the route loader declares a route that starts the flow by redirecting to the provider; link to it e.g. from the login page of a firewall offering several ways to log in. A route name is accepted too, in which case no route is declared for it. // Resolved at compile time // Default: "/oidc/start"
 *             discovery_cache_ttl?: int|Param, // TTL in seconds for caching the OIDC discovery configuration, and for the provider JWKS when it advertises no cache lifetime itself. // Default: 3600
 *             allowed_time_drift?: int|Param, // Allowed clock skew in seconds when validating ID token time claims. // Default: 0
 *             user_data_source?: "userinfo"|"id_token"|Param, // Where the user claims are read from: "userinfo" (default) fetches them from the UserInfo endpoint; "id_token" reads them from the validated ID token instead, for providers that put the requested claims there, some of which expose no UserInfo endpoint at all, which is then not required to be announced. // Resolved at compile time // Default: "userinfo"
 *             user_identifier_claim?: scalar|Param|null, // The claim the user identifier is read from. "sub" (default) is the only claim OIDC guarantees stable and unique for the user. Only pick another claim, e.g. "email", when the provider guarantees its value unique, verified and stable too: whoever controls the value of that claim at the provider owns the matching account here. // Default: "sub"
 *             id_token_signature?: array{
 *                 required?: bool|Param, // When true (default), the ID token signature is verified against the provider JWKS. Setting it to false decodes the ID token without verifying it, which OIDC Core 1.0, Section 3.1.3.7, item 6 only allows because the token comes from the token endpoint over TLS: it is then only as safe as the TLS verification of the HTTP client used for that request, so never turn it off with a client configured with "verify_peer: false" or "verify_host: false", nor behind a TLS-terminating proxy. A public client, whose "client_authentication" reports the "none" method, cannot turn it off at all. // Resolved at compile time // Default: true
 *                 algorithms?: list<scalar|Param|null>,
 *                 enforce_key_usage_verification?: bool|Param, // When enabled (default), only keys explicitly designated for signature (via "use":"sig" or a "key_ops" entry containing "sign"/"verify") are accepted. When disabled, keys without any usage designation are also accepted; keys explicitly restricted to encryption are still rejected. // Default: true
 *             },
 *             pkce?: array{
 *                 enabled?: bool|Param, // Whether to use PKCE (Proof Key for Code Exchange, RFC 7636), which any current provider should support; only disable it for one that rejects the "code_challenge" parameter. A public client, whose "client_authentication" reports the "none" method, cannot disable it at all. // Default: true
 *                 method?: "S256"|"plain"|Param, // The PKCE code challenge method. RFC 7636, Section 4.2 mandates "S256" for every client able to compute it, so only ever pick "plain" for a provider that supports nothing else. // Default: "S256"
 *             },
 *             max_age?: int|Param, // Maximum elapsed seconds since the end-user authentication, sent as the "max_age" authorization parameter; the ID token must then carry an "auth_time" claim, which is checked against this value, "allowed_time_drift" included.
 *             authorization_params?: array<string, scalar|Param|null>,
 *             refresh_access_token?: bool|array{ // Renew the access token with the refresh token grant of RFC 6749, Section 6, so that it stays usable to call an API on behalf of the logged-in user. The provider only issues a refresh token when it was asked for one, e.g. with the "offline_access" scope, and the renewal needs the "expires_in" it is optional for the provider to report. Whether this is enabled or not, the tokens are held as the "oauth2_refresh_token", "oauth2_access_token" and "oauth2_access_token_expires_at" attributes of the security token, and the "security.authenticator.oidc_login.token_refresher.<firewall>" service renews them on demand. A provider rotating refresh tokens expects the previous one never to be replayed, which a session handler locking the session guarantees, and the default one does.
 *                 enabled?: bool|Param, // Resolved at compile time // Default: false
 *                 leeway?: int|Param, // How many seconds before its expiry the access token is renewed, so that one handed to a call in flight does not expire on the way. // Default: 30
 *             },
 *             enable_end_session?: bool|Param, // Enable RP-Initiated Logout via the OIDC end_session_endpoint. // Resolved at compile time // Default: false
 *             post_logout_redirect_path?: scalar|Param|null, // Path or route to redirect to after OIDC logout. // Default: "/"
 *             backchannel_logout?: bool|array{ // Accept the logout tokens the OIDC provider posts when one of its sessions ends.
 *                 enabled?: bool|Param, // Resolved at compile time // Default: false
 *                 path?: scalar|Param|null, // Path where the OIDC provider posts its logout tokens. // Resolved at compile time // Default: "/oidc/backchannel-logout"
 *                 cache?: scalar|Param|null, // Id of the cache pool remembering the ended provider sessions, shared by every server of the application. // Resolved at compile time // Default: "cache.security"
 *                 lifetime?: int|Param, // How long an ended provider session is remembered, in seconds; at least how long a session can stay idle. // Default: 86400
 *             },
 *         },
 *         form_login?: array{
 *             provider?: scalar|Param|null, // Resolved at compile time
 *             remember_me?: bool|Param, // Deprecated: Setting the "security.firewalls..form_login.remember_me.remember_me" configuration option has no effect and is deprecated. It will be removed in Symfony 9.0. // Default: true
 *             success_handler?: scalar|Param|null, // Resolved at compile time
 *             failure_handler?: scalar|Param|null, // Resolved at compile time
 *             check_path?: scalar|Param|null, // Resolved at compile time // Default: "/login_check"
 *             use_forward?: bool|Param, // Resolved at compile time // Default: false
 *             login_path?: scalar|Param|null, // Default: "/login"
 *             username_parameter?: scalar|Param|null, // Default: "_username"
 *             password_parameter?: scalar|Param|null, // Default: "_password"
 *             csrf_parameter?: scalar|Param|null, // Default: "_csrf_token"
 *             csrf_token_id?: scalar|Param|null, // Default: "authenticate"
 *             enable_csrf?: bool|Param, // Default: false
 *             post_only?: bool|Param, // Default: true
 *             form_only?: bool|Param, // Default: false
 *             always_use_default_target_path?: bool|Param, // Default: false
 *             default_target_path?: scalar|Param|null, // Default: "/"
 *             target_path_parameter?: scalar|Param|null, // Default: "_target_path"
 *             use_referer?: bool|Param, // Default: false
 *             failure_path?: scalar|Param|null, // Default: null
 *             failure_forward?: bool|Param, // Default: false
 *             failure_path_parameter?: scalar|Param|null, // Default: "_failure_path"
 *         },
 *         form_login_ldap?: array{
 *             provider?: scalar|Param|null, // Resolved at compile time
 *             remember_me?: bool|Param, // Deprecated: Setting the "security.firewalls..form_login_ldap.remember_me.remember_me" configuration option has no effect and is deprecated. It will be removed in Symfony 9.0. // Default: true
 *             success_handler?: scalar|Param|null, // Resolved at compile time
 *             failure_handler?: scalar|Param|null, // Resolved at compile time
 *             check_path?: scalar|Param|null, // Resolved at compile time // Default: "/login_check"
 *             use_forward?: bool|Param, // Resolved at compile time // Default: false
 *             login_path?: scalar|Param|null, // Default: "/login"
 *             username_parameter?: scalar|Param|null, // Default: "_username"
 *             password_parameter?: scalar|Param|null, // Default: "_password"
 *             csrf_parameter?: scalar|Param|null, // Default: "_csrf_token"
 *             csrf_token_id?: scalar|Param|null, // Default: "authenticate"
 *             enable_csrf?: bool|Param, // Default: false
 *             post_only?: bool|Param, // Default: true
 *             form_only?: bool|Param, // Default: false
 *             always_use_default_target_path?: bool|Param, // Default: false
 *             default_target_path?: scalar|Param|null, // Default: "/"
 *             target_path_parameter?: scalar|Param|null, // Default: "_target_path"
 *             use_referer?: bool|Param, // Default: false
 *             failure_path?: scalar|Param|null, // Default: null
 *             failure_forward?: bool|Param, // Default: false
 *             failure_path_parameter?: scalar|Param|null, // Default: "_failure_path"
 *             service?: scalar|Param|null, // Resolved at compile time // Default: "ldap"
 *             dn_string?: scalar|Param|null, // Default: "{user_identifier}"
 *             query_string?: scalar|Param|null,
 *             search_dn?: scalar|Param|null, // Default: ""
 *             search_password?: scalar|Param|null, // Default: ""
 *             ldap_users_only?: bool|Param, // Only bind users of class "Symfony\Component\Ldap\Security\LdapUser" against the LDAP server, and leave any other user to the regular password checker. // Resolved at compile time // Default: false
 *         },
 *         json_login?: array{
 *             provider?: scalar|Param|null, // Resolved at compile time
 *             remember_me?: bool|Param, // Deprecated: Setting the "security.firewalls..json_login.remember_me.remember_me" configuration option has no effect and is deprecated. It will be removed in Symfony 9.0. // Default: true
 *             success_handler?: scalar|Param|null, // Resolved at compile time
 *             failure_handler?: scalar|Param|null, // Resolved at compile time
 *             check_path?: scalar|Param|null, // Resolved at compile time // Default: "/login_check"
 *             use_forward?: bool|Param, // Resolved at compile time // Default: false
 *             login_path?: scalar|Param|null, // Default: "/login"
 *             username_path?: scalar|Param|null, // Default: "username"
 *             password_path?: scalar|Param|null, // Default: "password"
 *         },
 *         json_login_ldap?: array{
 *             provider?: scalar|Param|null, // Resolved at compile time
 *             remember_me?: bool|Param, // Deprecated: Setting the "security.firewalls..json_login_ldap.remember_me.remember_me" configuration option has no effect and is deprecated. It will be removed in Symfony 9.0. // Default: true
 *             success_handler?: scalar|Param|null, // Resolved at compile time
 *             failure_handler?: scalar|Param|null, // Resolved at compile time
 *             check_path?: scalar|Param|null, // Resolved at compile time // Default: "/login_check"
 *             use_forward?: bool|Param, // Resolved at compile time // Default: false
 *             login_path?: scalar|Param|null, // Default: "/login"
 *             username_path?: scalar|Param|null, // Default: "username"
 *             password_path?: scalar|Param|null, // Default: "password"
 *             service?: scalar|Param|null, // Resolved at compile time // Default: "ldap"
 *             dn_string?: scalar|Param|null, // Default: "{user_identifier}"
 *             query_string?: scalar|Param|null,
 *             search_dn?: scalar|Param|null, // Default: ""
 *             search_password?: scalar|Param|null, // Default: ""
 *             ldap_users_only?: bool|Param, // Only bind users of class "Symfony\Component\Ldap\Security\LdapUser" against the LDAP server, and leave any other user to the regular password checker. // Resolved at compile time // Default: false
 *         },
 *         access_token?: array{
 *             provider?: scalar|Param|null, // Resolved at compile time
 *             remember_me?: bool|Param, // Deprecated: Setting the "security.firewalls..access_token.remember_me.remember_me" configuration option has no effect and is deprecated. It will be removed in Symfony 9.0. // Default: true
 *             success_handler?: scalar|Param|null, // Resolved at compile time
 *             failure_handler?: scalar|Param|null, // Resolved at compile time
 *             realm?: scalar|Param|null, // Default: null
 *             token_extractors?: Param|string|list<scalar|Param|null>,
 *             token_handler?: Param|string|array{
 *                 id?: scalar|Param|null, // Resolved at compile time
 *                 oidc_user_info?: Param|string|array{
 *                     base_uri?: scalar|Param|null, // Base URI of the userinfo endpoint on the OIDC server, or the OIDC server URI to use the discovery (require "discovery" to be configured). The latter must end with a slash when it has a path, as the discovery path is resolved against it as a relative URL.
 *                     discovery?: array{ // Enable the OIDC discovery.
 *                         cache?: array{
 *                             id?: scalar|Param|null, // Cache service id to use to cache the OIDC discovery configuration. // Resolved at compile time // Default: "cache.security.discovery"
 *                         },
 *                     },
 *                     claim?: scalar|Param|null, // Claim which contains the user identifier (e.g. sub, email, etc.). // Default: "sub"
 *                     client?: scalar|Param|null, // HttpClient service id to use to call the OIDC server. // Resolved at compile time
 *                 },
 *                 oidc?: array{
 *                     discovery?: array{ // Enable the OIDC discovery.
 *                         base_uri?: Param|string|list<scalar|Param|null>,
 *                         cache?: array{
 *                             id?: scalar|Param|null, // Cache service id to use to cache the OIDC discovery configuration. // Resolved at compile time // Default: "cache.security.discovery"
 *                         },
 *                         enforce_key_usage_verification?: bool|Param, // When enabled (default), only keys explicitly designated for signature (via "use":"sig" or a "key_ops" entry containing "sign"/"verify") are accepted. When disabled, keys without any usage designation are also accepted; keys explicitly restricted to encryption are still rejected. // Default: true
 *                         check_issuer?: bool|null|array<string, string|Param>,
 *                     },
 *                     claim?: scalar|Param|null, // Claim which contains the user identifier (e.g.: sub, email..). // Default: "sub"
 *                     audience?: Param|string|list<scalar|Param|null>,
 *                     issuers?: list<scalar|Param|null>,
 *                     algorithms?: list<scalar|Param|null>,
 *                     keyset?: scalar|Param|null, // JSON-encoded JWKSet used to sign the token (must contain a list of valid public keys).
 *                     encryption?: bool|array{
 *                         enabled?: bool|Param, // Resolved at compile time // Default: false
 *                         enforce?: bool|Param, // When enabled, the token shall be encrypted. // Default: false
 *                         algorithms?: list<scalar|Param|null>,
 *                         keyset?: scalar|Param|null, // JSON-encoded JWKSet used to decrypt the token (must contain a list of valid private keys).
 *                     },
 *                     allowed_time_drift?: int|Param, // Allowed time drift in seconds for token validation (iat, nbf, exp claims). // Default: 0
 *                     enforce_at_jwt_type?: bool|Param|null, // When enabled, the "typ" header of the token must be "at+jwt" or "application/at+jwt", as RFC 9068 requires from a JWT access token. This rejects the ID tokens issued for the same audience. Disable it only for providers that do not follow the profile. Defaults to false in 8.2 and to true as of 9.0. // Default: null
 *                 },
 *                 cas?: array{
 *                     validation_url?: scalar|Param|null, // CAS server validation URL
 *                     prefix?: scalar|Param|null, // CAS prefix // Default: "cas"
 *                     http_client?: scalar|Param|null, // HTTP Client service // Resolved at compile time // Default: null
 *                 },
 *                 oauth2?: Param|string|array{
 *                     http_client?: scalar|Param|null, // HttpClient service id the introspection endpoint is called with. Declare it as a scoped client whose "base_uri" is the introspection endpoint of your authorization server and whose "auth_basic" holds the credentials it authenticates with. Those are sent as given, where the "client_secret_basic" of RFC 6749 §2.3.1 form-urlencodes both halves, so encode a client id or a secret holding a colon, a plus or a space yourself. // Resolved at compile time
 *                     audience?: Param|string|list<scalar|Param|null>,
 *                     issuer?: scalar|Param|null, // Identifier of the authorization server, checked against the "iss" of the introspection response. // Default: null
 *                     claim?: scalar|Param|null, // Claim which contains the user identifier (e.g.: sub, username, email...). Defaults to "sub", falling back to "username". // Default: null
 *                     allowed_time_drift?: int|Param, // Allowed time drift in seconds when validating the "iat", "nbf" and "exp" of the introspection response. // Default: 0
 *                     cache?: array{ // Cache the introspection responses of active tokens, never beyond their "exp".
 *                         id?: scalar|Param|null, // Cache service id to use to cache the introspection responses. // Resolved at compile time
 *                         ttl?: int|Param, // Maximum lifetime in seconds of a cached introspection response. The shorter it is, the sooner a revoked token stops being accepted. // Default: 60
 *                     },
 *                     response_signature?: bool|array{ // Ask the authorization server for a signed introspection response (RFC 9701) and verify it.
 *                         enabled?: bool|Param, // Resolved at compile time // Default: false
 *                         enforce?: bool|Param, // When enabled (default), a plain JSON introspection response is refused. // Default: true
 *                         algorithms?: list<scalar|Param|null>,
 *                         discovery?: bool|array{ // Read the keys the introspection response is verified against from the RFC 8414 metadata of the authorization server, whose URL is derived from the "issuer" this handler already declares. Only the "jwks_uri" is read from it: which algorithms are accepted stays declared here, so that an authorization server cannot widen it by announcing more.
 *                             enabled?: bool|Param, // Resolved at compile time // Default: false
 *                             cache?: array{
 *                                 id?: scalar|Param|null, // Cache service id the metadata document and the keys it points at are stored in. // Resolved at compile time // Default: "cache.security.discovery"
 *                             },
 *                         },
 *                         keyset?: scalar|Param|null, // JSON-encoded JWKSet holding the public keys of your authorization server, the ones it announces at its "jwks_uri", which the introspection response is verified against. // Default: null
 *                     },
 *                 },
 *             },
 *             resource_metadata?: array{ // Declaring this node serves the RFC 9728 protected resource metadata document of the firewall at "/.well-known/oauth-protected-resource" and advertises its URL in the "resource_metadata" parameter of the "WWW-Authenticate" header, which is how a client discovers where to get a token this firewall accepts. The route is declared by the "security.route_loader" service, which the application must import. Make sure the route is reachable without a token.
 *                 resource?: scalar|Param|null, // The resource identifier of this firewall: an HTTPS URL without a fragment (e.g. "https://example.com/api"), read when the container is compiled, or a path (e.g. "/api") resolved against the origin of the request. Its path is inserted after the well-known path, as RFC 9728, Section 3.1 prescribes. Defaults to the origin of the request, which is what a firewall covering a whole application wants. // Resolved at compile time // Default: null
 *                 authorization_servers?: Param|string|list<scalar|Param|null>,
 *                 jwks_uri?: scalar|Param|null, // URL of the JWK Set holding the keys this resource signs its own responses with. Unrelated to the keys the access tokens are verified against, which belong to the authorization server. // Default: null
 *                 scopes_supported?: Param|string|list<scalar|Param|null>,
 *                 bearer_methods_supported?: Param|string|list<"header"|"body"|"query"|Param>,
 *                 resource_name?: scalar|Param|null, // Human-readable name of this resource, meant to be displayed to the end user. // Default: null
 *                 resource_documentation?: scalar|Param|null, // URL of the developer documentation of this resource. // Default: null
 *                 resource_policy_uri?: scalar|Param|null, // URL of the policy telling how the client may use the data this resource exposes. // Default: null
 *                 resource_tos_uri?: scalar|Param|null, // URL of the terms of service of this resource. // Default: null
 *             },
 *             dpop?: bool|array{ // Accepts only the access tokens bound to a key the request proves it holds (DPoP), presented under the "DPoP" scheme.
 *                 enabled?: bool|Param, // Resolved at compile time // Default: false
 *                 algorithms?: list<scalar|Param|null>,
 *                 cache?: scalar|Param|null, // The cache pool proofs are remembered in to refuse a replay, shared by all the instances of the application. // Resolved at compile time // Default: "cache.security"
 *                 proof_lifetime?: int|Param, // How long a proof is accepted after its "iat", in seconds. // Default: 60
 *                 allowed_time_drift?: int|Param, // Allowed time drift in seconds for the "iat" of a proof, both ways. // Default: 5
 *             },
 *         },
 *         http_basic?: array{
 *             provider?: scalar|Param|null, // Resolved at compile time
 *             realm?: scalar|Param|null, // Default: "Secured Area"
 *         },
 *         http_basic_ldap?: array{
 *             provider?: scalar|Param|null, // Resolved at compile time
 *             realm?: scalar|Param|null, // Default: "Secured Area"
 *             service?: scalar|Param|null, // Resolved at compile time // Default: "ldap"
 *             dn_string?: scalar|Param|null, // Default: "{user_identifier}"
 *             query_string?: scalar|Param|null,
 *             search_dn?: scalar|Param|null, // Default: ""
 *             search_password?: scalar|Param|null, // Default: ""
 *             ldap_users_only?: bool|Param, // Only bind users of class "Symfony\Component\Ldap\Security\LdapUser" against the LDAP server, and leave any other user to the regular password checker. // Resolved at compile time // Default: false
 *         },
 *         remember_me?: array{
 *             secret?: Param|string|list<scalar|Param|null>,
 *             service?: scalar|Param|null, // Resolved at compile time
 *             user_providers?: Param|string|list<scalar|Param|null>,
 *             catch_exceptions?: bool|Param, // Default: true
 *             signature_properties?: list<scalar|Param|null>,
 *             token_provider?: Param|string|array{
 *                 service?: scalar|Param|null, // The service ID of a custom remember-me token provider. // Resolved at compile time
 *                 doctrine?: bool|array{
 *                     enabled?: bool|Param, // Resolved at compile time // Default: false
 *                     connection?: scalar|Param|null, // Resolved at compile time // Default: null
 *                 },
 *             },
 *             token_verifier?: scalar|Param|null, // The service ID of a custom rememberme token verifier. // Resolved at compile time
 *             name?: scalar|Param|null, // Default: "REMEMBERME"
 *             lifetime?: int|Param, // Default: 31536000
 *             path?: scalar|Param|null, // Default: "/"
 *             domain?: scalar|Param|null, // Default: null
 *             secure?: true|false|"auto"|Param, // Defaults to the value of "framework.session.cookie_secure", or to "auto". // Resolved at compile time
 *             httponly?: bool|Param, // Default: true
 *             samesite?: null|"lax"|"strict"|"none"|Param, // Defaults to the value of "framework.session.cookie_samesite", or to "lax".
 *             always_remember_me?: bool|Param, // Default: false
 *             remember_me_parameter?: scalar|Param|null, // Default: "_remember_me"
 *         },
 *     }>,
 *     access_control?: list<array{ // Default: []
 *         request_matcher?: scalar|Param|null, // Resolved at compile time // Default: null
 *         requires_channel?: scalar|Param|null, // Default: null
 *         path?: scalar|Param|null, // Use the urldecoded format. // Default: null
 *         host?: scalar|Param|null, // Default: null
 *         port?: int|Param, // Resolved at compile time // Default: null
 *         ips?: Param|string|list<scalar|Param|null>,
 *         attributes?: array<string, scalar|Param|null>,
 *         route?: scalar|Param|null, // Default: null
 *         methods?: Param|string|list<scalar|Param|null>,
 *         allow_if?: scalar|Param|null, // Default: null
 *         roles?: Param|string|list<scalar|Param|null>,
 *     }>,
 *     role_hierarchy?: array<string, Param|string|list<scalar|Param|null>>,
 * }
 * @psalm-type TwigConfig = array{
 *     form_themes?: list<scalar|Param|null>,
 *     globals?: array<string, array{ // Default: []
 *         id?: scalar|Param|null, // Resolved at compile time
 *         type?: scalar|Param|null, // Resolved at compile time
 *         value?: mixed,
 *         ...<string, mixed>
 *     }>,
 *     autoescape_service?: scalar|Param|null, // Resolved at compile time // Default: null
 *     autoescape_service_method?: scalar|Param|null, // Default: null
 *     cache?: scalar|Param|null, // Resolved at compile time // Default: true
 *     charset?: scalar|Param|null, // Default: "%kernel.charset%"
 *     debug?: bool|Param, // Resolved at compile time // Default: "%kernel.debug%"
 *     strict_variables?: bool|Param, // Default: "%kernel.debug%"
 *     auto_reload?: scalar|Param|null, // Resolved at compile time
 *     optimizations?: int|Param,
 *     default_path?: scalar|Param|null, // The default path used to load templates. // Resolved at compile time // Default: "%kernel.project_dir%/templates"
 *     file_name_pattern?: Param|string|list<scalar|Param|null>,
 *     paths?: array<string, mixed>,
 *     date?: array{ // The default format options used by the date filter.
 *         format?: scalar|Param|null, // Default: "F j, Y H:i"
 *         interval_format?: scalar|Param|null, // Default: "%d days"
 *         timezone?: scalar|Param|null, // The timezone used when formatting dates, when set to null, the timezone returned by date_default_timezone_get() is used. // Default: null
 *     },
 *     number_format?: array{ // The default format options for the number_format filter.
 *         decimals?: int|Param, // Default: 0
 *         decimal_point?: scalar|Param|null, // Default: "."
 *         thousands_separator?: scalar|Param|null, // Default: ","
 *     },
 *     mailer?: array{
 *         html_to_text_converter?: scalar|Param|null, // A service implementing the "Symfony\Component\Mime\HtmlToTextConverter\HtmlToTextConverterInterface". // Resolved at compile time // Default: null
 *     },
 * }
 * @psalm-type NowoUiKitConfig = array{
 *     css_framework?: "bootstrap"|"bootstrap5"|"bootstrap4"|"tailwind"|"foundation"|"custom"|"tabler"|"none"|Param, // Host CSS stack: bootstrap5|bootstrap4|tailwind|foundation|custom|none|tabler (bootstrap alias → bootstrap5). // Default: "bootstrap5"
 *     icon_set?: "bootstrap-icons"|"tabler-icons"|"ux_icon"|"svg_inline"|"none"|Param, // Icon rendering: bootstrap-icons|tabler-icons|ux_icon|svg_inline|none. // Default: "bootstrap-icons"
 *     row_actions_display?: "icon"|"text"|"icon_text"|Param, // Table/list row actions: icon (glyph only) | text (label only) | icon_text (both). // Default: "icon"
 *     row_actions_confirm?: "inline"|"native"|"dialog"|Param, // confirm_message of 1.x row_actions POST hashes (2.22, REQ-UI-003): inline = onsubmit="return confirm(…)" (default, unchanged markup); native | dialog = no inline handler, the confirm-submit Stimulus peer asks (window.confirm or the kit <dialog>). native / dialog need the confirm-submit peer registered. // Default: "inline"
 *     table_confirm?: "per_row"|"shared"|Param, // Row actions with a Confirm in the `table` partial (2.68): per_row = one confirm <dialog> (title, message, POST form + CSRF) per row (default, deprecated: the default becomes shared in 3.0); shared = ONE dialog per table filled when it opens, each row keeps only its toggle and a hidden POST form. The `table` partial option confirm_shared wins. // Default: "per_row"
 *     action_icons?: array<string, scalar|Param|null>,
 *     action_variants?: array<string, scalar|Param|null>,
 *     panel_path_rewrites?: array<string, scalar|Param|null>,
 *     release_check?: array{ // Optional GitHub release-version checker (footer dialog + JSON endpoint). Off by default.
 *         enabled?: bool|Param, // Register the checker service + controller. Also import @NowoUiKitBundle/Resources/config/routes/release_check.yaml. Since 2.33 also a container parameter or "%env(bool:…)%" (false at runtime = the check is skipped and the endpoint answers 404). // Default: false
 *         github_repo?: scalar|Param|null, // Public GitHub repository "owner/name" whose releases are compared (e.g. nowo-tech/my-app). // Default: ""
 *         current_version?: scalar|Param|null, // Installed version label, clean semver x.y.z with optional "v" (e.g. "%app.version%"). Non-semver values skip the check. // Default: ""
 *         cache_ttl?: int|Param, // Seconds to cache the GitHub answer (cache.app). Default 12h. // Default: 43200
 *         default_branch?: scalar|Param|null, // Branch used as compare target when the installed version is already the latest. // Default: "main"
 *         user_agent?: scalar|Param|null, // User-Agent sent to api.github.com. // Default: "nowo-ui-kit-release-check"
 *         timeout?: float|Param, // Idle timeout in seconds of the GitHub "releases/latest" request (HttpClient "timeout"). Keep it below PHP max_execution_time (REQ-RUNTIME-001). // Default: 5.0
 *         releases_timeout?: float|Param, // Idle timeout in seconds of the GitHub "releases" listing used to count versions behind. Keep it below PHP max_execution_time (REQ-RUNTIME-001). // Default: 8.0
 *     },
 *     route_links?: array{ // Route (or route prefix) → link map read by nowo_ui_route_link(), e.g. for the page-edge "manual" tab (partials/_edge_tab.html.twig). A prefix matches the route itself or any route starting with "<prefix>_"; the longest prefix wins.
 *         base_url?: scalar|Param|null, // Prepended to every relative path (paths starting with "/", "//", "http://" or "https://" are used as is). // Default: ""
 *         default_testid?: scalar|Param|null, // testid returned for entries without their own. // Default: null
 *         routes?: array<string, Param|string|array{ // Default: []
 *             path?: scalar|Param|null,
 *             testid?: scalar|Param|null, // Default: null
 *         }>,
 *     },
 *     base_stylesheet?: bool|Param, // 2.51: link UiKit's opt-in default theme (css/nowo-ui-base.css) before nowo-ui.css in the document / error layouts: body font stack, page gutters and masthead height for hosts that bring no CSS framework and no theme stylesheet. Its rules nest in `@layer theme.nowo-ui-base`, below `base`, so a framework, host utilities and unlayered host CSS still win. Leave it false when the host already has a framework or a theme file. // Default: false
 *     font_preload?: array{ // 2.21: <link rel="preload" as="font" crossorigin> tags printed in the <head> of the document and error layouts (Twig nowo_ui_font_preload()) for the fonts painted above the fold. Empty = no tags.
 *         fonts?: list<scalar|Param|null>,
 *         manifest?: array{ // Hashed builds: pick the fonts from a Vite manifest (.vite/manifest.json). A missing manifest (dev server) prints nothing.
 *             path?: scalar|Param|null, // Absolute path of the manifest, e.g. "%kernel.project_dir%/public/build/.vite/manifest.json"; null = off. // Default: null
 *             entry?: scalar|Param|null, // Manifest entry whose "assets" list holds the fonts. // Default: "assets/app.js"
 *             prefixes?: list<scalar|Param|null>,
 *             base?: scalar|Param|null, // Public URL prefix of the manifest assets. // Default: "/build/"
 *         },
 *     },
 *     appearance?: array{ // Optional site appearance SPI (presets, --nowo-ui-* token emitter, Twig functions). Off by default.
 *         enabled?: bool|Param, // Default: false
 *         provider?: scalar|Param|null, // Service id implementing AppearanceProviderInterface (host storage). Null = the config defaults below (or, 2.40, the brand provider: see brand). // Default: null
 *         brand?: "auto"|"off"|Param, // 2.40 (spec 220): auto = with provider null and a nowo-tech/brand-contracts BrandProviderInterface service, the brand drives the name, eyebrow, colours and logos (corner, border and footer stay from defaults). off = always the defaults. No brand service = no change. // Default: "auto"
 *         head_links?: bool|Param, // 2.40: the kit layouts (document, error) print nowo_ui_appearance_head() in <head>: favicon / apple-touch links of the appearance logos and meta theme-color (paper colour per colour scheme). Off = the 2.39 <head>. // Default: false
 *         defaults?: array{
 *             brand_name?: scalar|Param|null, // Default: ""
 *             brand_eyebrow?: scalar|Param|null, // Default: ""
 *             preset?: scalar|Param|null, // Preset whose light colours are the default. // Default: "slate"
 *             preset_dark?: scalar|Param|null, // Preset whose dark colours are the default. // Default: "midnight"
 *             corner_style?: "sharp"|"soft"|"rounded"|Param, // Default: "soft"
 *             border_strength?: "subtle"|"medium"|"strong"|Param, // Default: "medium"
 *             footer_fixed?: bool|Param, // Default: false
 *         },
 *         presets?: array<string, array{ // Default: []
 *             mode?: "light"|"dark"|Param, // Default: "light"
 *             light?: array{
 *                 accent?: scalar|Param|null,
 *                 accent_deep?: scalar|Param|null,
 *                 danger?: scalar|Param|null,
 *                 warn?: scalar|Param|null,
 *                 paper?: scalar|Param|null,
 *                 ink?: scalar|Param|null,
 *                 surface?: scalar|Param|null,
 *             },
 *             dark?: array{
 *                 accent?: scalar|Param|null,
 *                 accent_deep?: scalar|Param|null,
 *                 danger?: scalar|Param|null,
 *                 warn?: scalar|Param|null,
 *                 paper?: scalar|Param|null,
 *                 ink?: scalar|Param|null,
 *                 surface?: scalar|Param|null,
 *             },
 *         }>,
 *         builtin_presets?: list<scalar|Param|null>,
 *         kit_tokens?: bool|Param, // Emit the --nowo-ui-* tokens. False = only the token_aliases are written. // Default: true
 *         token_aliases?: array<string, list<scalar|Param|null>>,
 *         selectors?: array{ // Selectors of the three emitted blocks.
 *             root?: scalar|Param|null, // Default: ":root"
 *             light?: scalar|Param|null, // Default: ":root, [data-theme=\"light\"]"
 *             dark?: scalar|Param|null, // Default: "[data-theme=\"dark\"]"
 *         },
 *         shadow_rgb_fallback?: scalar|Param|null, // --nowo-ui-shadow-rgb when the light ink colour is not hex ("r g b"). // Default: "15 23 42"
 *     },
 *     layouts?: array{ // Layouts the page scaffolds extend (Twig global nowo_ui_layout). Host layouts or one-file bridges must render the canonical nowo_ui_* blocks.
 *         admin?: scalar|Param|null, // Default: "@NowoUiKit/layout/admin.html.twig"
 *         guest?: scalar|Param|null, // Default: "@NowoUiKit/layout/guest.html.twig"
 *     },
 *     breadcrumbs?: array{ // Page header breadcrumbs: BreadcrumbKit (breadcrumb_render) when installed and enabled here, else the plain trail from PageHeader::breadcrumbs.
 *         breadcrumb_kit?: bool|Param, // Use BreadcrumbKit when its breadcrumb_render() Twig function exists. // Default: true
 *         collection?: scalar|Param|null, // BreadcrumbKit collection code (null = its default collection). PageHeader::breadcrumbCollection overrides it. // Default: null
 *         enabled?: bool|Param, // 2.3.1: false drops the breadcrumb trail (BreadcrumbKit and PageHeader::breadcrumbs) from every page header, e.g. when the host layout renders its own. // Default: true
 *     },
 *     header?: array{ // 2.27 compact header: the default page-header presentation (a request attribute _nowo_ui_header_presentation overrides it per request) and where PageHeader::actions go in the compact presentation.
 *         presentation?: "standard"|"compact"|"inline"|"no_intro"|"no_title"|"no_header"|Param, // standard (default) | compact | inline | no_intro | no_title | no_header: in compact the page header keeps a visually hidden h1 and leaves its intro, breadcrumbs and back link to the top bar (header_context); 2.39: inline puts the intro on the title row, no_intro drops the intro, no_title keeps the h1 visually hidden, no_header does both. // Default: "standard"
 *         compact_actions?: "page"|"bar"|Param, // page (default): header.actions stay in the page header; bar: in the compact presentation the page header leaves them out (the host shows them in the top bar through the page_actions partial). extra_actions always stay. // Default: "page"
 *     },
 *     auth_panel?: array{ // 2.44: the auth scaffold (page/auth.html.twig) panel (Twig global nowo_ui_kit_auth_panel).
 *         brand?: "auto"|"none"|Param, // auto (default, the 2.43 markup): the panel brand region prints the appearance logo lockup, else AuthPage::brand as text; none: the panel prints no brand region (a host guest layout that prints its own brand). A render variable nowo_ui_auth_brand (auto | none) wins over it. // Default: "auto"
 *     },
 *     dialogs?: array{ // 2.70: the runtime that drives the on-demand dialogs (the remote_form_dialog shell, confirm_dialog with dialog_src, the shared confirm dialog of confirm_shared / table_confirm: shared).
 *         runtime?: "iife"|"stimulus"|Param, // iife (default, unchanged markup): js/nowo-ui-dialog.js and js/nowo-ui-confirm.js drive them. stimulus: the shells also carry the Stimulus peers (remote-form-dialog in delegated mode, confirm-shared), for pages that load only the peers; the openers keep their markup, and with both runtimes loaded the peers win (the IIFE runtimes leave a dialog claimed by a peer alone). The partial option `runtime` (or `stimulus: true` on confirm_dialog) wins. // Default: "iife"
 *     },
 *     remote_dialog?: array{ // 2.28 remote form dialog (X-Nowo-Dialog requests).
 *         convert_redirects?: bool|Param, // Turn a RedirectResponse answered to a dialog request (X-Nowo-Dialog: 1, main request) into 204 + X-Nowo-Redirect when its Location is a same-origin path, so redirectToRoute() controllers work in the dialog without code changes. // Default: false
 *         step_routes?: list<scalar|Param|null>,
 *         direct_get?: array{ // 2.73: remote dialog content opened directly (address bar, bookmark, a link from another site). A top-level GET of a route listed here (Sec-Fetch-Mode: navigate, no dialog header, not from a page of this origin unless redirect_same_origin) answered 200 is redirected (302) to its owning page with a reopen query (`<query_parameter>[route]` + `[params]`), and the owning page opens the dialog on that route. Opt-in per route, empty by default; a kit prepends its own routes. Denied requests (403/404) are never redirected.
 *             query_parameter?: scalar|Param|null, // Name of the reopen query parameter on the owning page. // Default: "_dialog"
 *             routes?: array<string, bool|array{ // Default: []
 *                 enabled?: bool|Param, // false (or the entry itself set to false) unmarks a route a kit marked. // Default: true
 *                 page?: scalar|Param|null, // Default: null
 *                 dialog?: scalar|Param|null, // Default: null
 *                 page_parameters?: list<scalar|Param|null>,
 *                 page_defaults?: array<string, scalar|Param|null>,
 *                 page_resolver?: scalar|Param|null, // 2.74: id of a Nowo\UiKitBundle\Dialog\RemoteDialogPageResolverInterface service for page parameters that come from the record (it runs after the controller's access check; null or an exception = no redirect). // Default: null
 *                 redirect_same_origin?: bool|Param, // Also redirect a navigation started from a page of this origin (Sec-Fetch-Site: same-origin: a link followed without JavaScript or opened in a new tab). Default false: those keep the route's own page (the no-JS fallback). // Default: false
 *             }>,
 *         },
 *         request_header?: scalar|Param|null, // 2.33: request header the dialog sends with "1" (both drivers, RemoteDialogResponder, the redirect listener, nowo_ui_dialog_request()). // Default: "X-Nowo-Dialog"
 *         redirect_header?: scalar|Param|null, // 2.33: response header of the success answer (204 + <path>: the dialog closes and the page goes there). // Default: "X-Nowo-Redirect"
 *         location_header?: scalar|Param|null, // 2.33: response header of the step answer (204 + <path>: the dialog stays open and loads the next step). // Default: "X-Nowo-Dialog-Location"
 *     },
 *     theme?: array{ // Global theme (REQ-UI-003): semantic slot classes / attributes, partial overrides and --nowo-ui-* tokens, configured once for every bundle.
 *         framework_defaults?: bool|Param, // false = slots print the semantic nowo-ui-* class and the host classes only (no UiKit framework defaults such as btn / badge / card). Per slot: classes.<slot>: {value: …, framework_defaults: false}. // Default: true
 *         classes?: array<string, mixed>,
 *         attributes?: array<string, array<string, mixed>>,
 *         partials?: array<string, scalar|Param|null>,
 *         tokens?: array<string, mixed>,
 *         tokens_dark?: array<string, mixed>,
 *         confirm_message_in_header?: bool|Param, // Confirm dialogs and the full-page confirm render the message inside the header, under the title (hosts whose dialog header is title + message). View\Confirm::messageInHeader wins when set. // Default: false
 *         form_actions_order?: "cancel_first"|"primary_first"|Param, // 2.66: order of the form actions row (form scaffold, `form_actions` partial). primary_first (default; 2.66.1 restores the 2.65 order) = the primary first, secondary actions, Cancel last; cancel_first (opt-in) = Cancel, secondary actions, then the primary last, on the right. Dialog footers, dialog form fragments (Cancel closes the dialog), the full-page confirm and the wizard always keep Cancel / Back first. The DOM order is the visual and focus order (never reversed with CSS). // Default: "primary_first"
 *         popover_menus?: bool|Param, // 2.4: menu / kebab / row-action menus render their panel as a native [popover] (browser top layer: never clipped by table scrollers or cards; nowo-ui-popover.js places it). The partial option `popover` wins. // Default: false
 *         context_menus?: bool|Param, // 2.54: kebab / row-action menus also open as the context menu of the row or card around them (right-click, the ContextMenu key, Shift+F10, long press on touch), with the same items. Loads the opt-in context-menu runtime through the scripts partial. The partial option `context_menu` wins; data-nowo-ui-context-menu="off" opts a row out. // Default: false
 *         form_errors_after_widget?: bool|Param, // 2.10: the UiKit form theme (form/nowo_ui_layout.html.twig) prints a field's errors after its widget (and before the help), instead of Symfony's order (label, errors, widget, help). // Default: false
 *         menu_semantics?: null|"menu"|"disclosure"|Param, // 2.28: ARIA of popover menus with items. null (default) = as 2.27; menu = APG menu button (role="menu" / menuitem, arrow keys in nowo-ui-popover.js); disclosure = no aria-haspopup. The menu partial option `menu_semantics` wins. // Default: null
 *         dialog?: array{ // 2.31: kit dialog options (docs/THEMING.md#dialog-sizes-229).
 *             height?: "content"|"size"|Param, // 2.31: content (default, dialog rule v2) = a dialog is as tall as its content, capped at min(the size's height token, 100dvh - 2rem), only the body scrolls; size = every dialog with a field, list, table or fold has the size's height (2.29 / 2.30), printed as --nowo-ui-dialog-fill: 1 by nowo_ui_theme_css(). // Default: "content"
 *         },
 *         focus_mode?: array{ // 2.55: shell focus mode — [data-nowo-ui-focus-mode] toggles hide the shell regions (level 1) and optionally enter the browser fullscreen (level 2); js/nowo-ui-focus-mode.js. See docs/USAGE.md#shell-focus-mode-255.
 *             enabled?: bool|Param, // false (default): no shell attributes, no focus bar, the focus_mode_toggle partial renders nothing and the scripts partial does not load the runtime. // Default: false
 *             regions?: list<scalar|Param|null>,
 *             keep?: list<scalar|Param|null>,
 *             shortcut?: scalar|Param|null, // Key that toggles level 1 on pages with a toggle (never while typing, with a modifier pressed or with a dialog / menu open); e.g. F or Alt+Shift+F. null or false: no shortcut. // Default: "F"
 *             fullscreen?: bool|Param, // Offer level 2 (the browser fullscreen on the shell, from the focus bar or a fullscreen toggle). Unsupported or refused by the browser: level 1 stays. // Default: true
 *         },
 *         bundles?: array<string, array{ // Default: []
 *             framework_defaults?: bool|Param, // Override of theme.framework_defaults for this bundle (unset = inherit).
 *             classes?: array<string, mixed>,
 *             attributes?: array<string, array<string, mixed>>,
 *             partials?: array<string, scalar|Param|null>,
 *             tokens?: array<string, mixed>,
 *             tokens_dark?: array<string, mixed>,
 *             pages?: array<string, array{ // Default: []
 *                 framework_defaults?: bool|Param, // Override of theme.framework_defaults for this page type (unset = inherit).
 *                 classes?: array<string, mixed>,
 *                 attributes?: array<string, array<string, mixed>>,
 *             }>,
 *         }>,
 *         pages?: array<string, array{ // Default: []
 *             framework_defaults?: bool|Param, // Override of theme.framework_defaults for this page type (unset = inherit).
 *             classes?: array<string, mixed>,
 *             attributes?: array<string, array<string, mixed>>,
 *             header_actions_in_filters?: bool|Param, // list only: render the page-header actions at the end of the filter row instead of the page header (ListPage::headerActionsInFilters wins when set; unset = false).
 *             filters?: array{ // list only (2.30): host options of the list scaffold filters (page/_list_filters.html.twig). Unset = the 2.29 output.
 *                 display?: null|"text"|"icon"|"icon_text"|Param, // Default display of the apply / clear / extra filter buttons (ListPage::filtersDisplay and Action::display win; set, the plain clear link follows it too). null = the 2.29 behaviour. // Default: null
 *                 submit_icon?: scalar|Param|null, // Icon of the apply button when it shows one (components/_icon.html.twig name; null = filter). ListPage::filtersSubmit->icon wins. // Default: null
 *                 clear_icon?: scalar|Param|null, // Icon of the plain clear link (ListPage::filtersClearHref) when it shows one (null = filter_off). // Default: null
 *                 submit_class?: scalar|Param|null, // Host classes of the apply button, replacing its btn_<variant> slot classes (nowo-ui-filters__submit and, icon-only, the btn_icon slot stay). null = the slot classes. // Default: null
 *                 clear_class?: scalar|Param|null, // Host classes of the clear button (plain link or ListPage::filtersClear Action), replacing its btn_<variant> slot classes. null = the slot classes. // Default: null
 *                 grid?: scalar|Param|null, // Grid tracks of the filter fields: auto-fit (default: a lone filter stretches across the card), auto-fill (empty tracks keep their width) or a grid-template-columns track list such as "repeat(auto-fill, minmax(min(100%, 13rem), 1fr))" (printed as the --nowo-ui-filters-grid-columns token by nowo_ui_tokens(); no inline style). // Default: "auto-fit"
 *                 fold?: array{ // Fold toggle of the filters card (partials/_filters_collapse.html.twig, Stimulus peer filters-collapse). ListPage::filtersFold wins.
 *                     enabled?: bool|Param, // Render the fold toggle (the card renders open unless the cookie remembers it folded). // Default: false
 *                     cookie?: scalar|Param|null, // Cookie remembering the folded pages (comma-separated page keys; SameSite=Lax, no secrets). // Default: "nowo_ui_filters_collapsed"
 *                     cookie_path?: scalar|Param|null, // Path of that cookie. // Default: "/"
 *                     icons?: array{
 *                         expanded?: scalar|Param|null, // Icon while the card is open. // Default: "chevron_up"
 *                         collapsed?: scalar|Param|null, // Icon while the card is folded. // Default: "chevron_down"
 *                     },
 *                     testids?: bool|Param, // data-testid filters-collapse-toggle / filters-collapse-summary. // Default: false
 *                     morph?: bool|Param, // Add the <morph-icon> of assets/morphicons to the toggle. // Default: false
 *                 },
 *                 sheet?: bool|Param, // 2.65: below 48rem the filters card folds behind a "Filters (n)" button that opens it in a native modal <dialog> bottom sheet (the filter_bar sheet: macros/filter_sheet.html.twig, runtime filter-sheet, appended to the scripts partial by itself). false = the 2.64 output. // Default: false
 *             },
 *         }>,
 *     },
 *     error_pages?: array{ // Kit error pages (2.6): templates/bundles/TwigBundle/Exception/error.html.twig = {% extends '@NowoUiKit/error/status.html.twig' %}.
 *         layout_template?: scalar|Param|null, // Document the status template extends: the kit layout, or a host template extending it (own <head> assets, brand, chat dock…). // Default: "@NowoUiKit/error/layout.html.twig"
 *         translation_domain?: scalar|Param|null, // Domain of the page texts (e.g. messages). Keys missing there fall back to UiKit's own NowoUiKitBundle error.* texts. // Default: "NowoUiKitBundle"
 *         translation_prefix?: scalar|Param|null, // Key prefix: <prefix>.<code>.title|lead|hint|image_alt, <prefix>.generic.*, <prefix>.home|retry|back|retry_after|auto_retry|skip_to_content. // Default: "error"
 *         home_path?: scalar|Param|null, // Href of the "Back to home" button. // Default: "/"
 *         illustrations?: array<string, Param|string|array{ // Default: []
 *             path?: scalar|Param|null,
 *             width?: int|Param, // Default: null
 *             height?: int|Param, // Default: null
 *             webp?: bool|Param|null, // Default: null
 *             extension?: scalar|Param|null, // Default: null
 *         }>,
 *         illustration_width?: int|Param, // Default intrinsic width of the illustrations. // Default: 1024
 *         illustration_height?: int|Param, // Default intrinsic height of the illustrations. // Default: 683
 *         illustration_provider?: scalar|Param|null, // 2.47: service id implementing Nowo\UiKitBundle\View\ErrorIllustrationProviderInterface, asked first per status code (null answer, any exception or an invalid illustration → the illustrations map). Must be fast and must not need the database. Null = the map only. // Default: null
 *         illustration_provider_budget_ms?: int|Param, // 2.47: when > 0, a provider call slower than this many milliseconds makes the rest of the same request skip the provider (logged once). 0 = no budget. // Default: 0
 *         webp?: bool|Param, // Illustrations ship a .webp next to the fallback image (<source type="image/webp">). // Default: true
 *         retry_statuses?: list<int|Param>,
 *         back_link_statuses?: list<int|Param>,
 *         auto_retry_seconds?: int|Param, // A 5xx on GET reloads itself after this many seconds (REQ-ERROR-001 item 10; 0 = never). Never on POST. // Default: 600
 *         theme_storage?: scalar|Param|null, // localStorage key of the theme (data-nowo-ui-theme-storage on <html> and the toggle), e.g. the host's beacon-theme. // Default: "nowo-ui-theme"
 *         theme_toggle?: bool|Param, // Render the light / dark toggle in the top controls. // Default: true
 *         html_attributes?: array<string, mixed>,
 *     },
 *     shell?: array{ // Signed-in app shell (2.6, @NowoUiKit/shell/_open|_close|_shell|_burger.html.twig; Twig global nowo_ui_kit_shell).
 *         kit_styles?: bool|Param, // Add the kit shell classes (nowo-ui-shell, nowo-ui-header, nowo-ui-aside…) painted by nowo-ui.css and driven by nowo-ui-shell.js. false: only the app_* slot classes (host shell CSS / JS). // Default: true
 *         sidebar_cookie?: scalar|Param|null, // Cookie holding the desktop aside mode (e.g. beacon_sidebar), read server-side so the first paint is already collapsed / rail; null = expanded unless the template passes collapsed. // Default: null
 *         sidebar_hidden_value?: scalar|Param|null, // Cookie value of the hidden aside. // Default: "collapsed"
 *         sidebar_rail_value?: scalar|Param|null, // Cookie value of the icons-only rail. // Default: "rail"
 *         sidebar_storage?: scalar|Param|null, // localStorage key of the aside mode (data-nowo-ui-sidebar-storage on the shell root; kit_styles + rail only). // Default: null
 *         sidebar_layout?: "below-header"|"full-height"|Param, // 2.32: below-header (default, the 2.31 markup byte for byte) | full-height: on desktop the aside runs from the top edge with the burger and the brand in its head (aside_brand_html / brand_icon_html + brand_name / brand_html), the header and the footer start at its right edge. The app_shell_open option sidebar_layout, then the request attribute _nowo_ui_sidebar_layout, win over it. // Default: "below-header"
 *         sidebar_style?: "classic"|"inset"|Param, // 2.52: classic (default, the 2.51 markup byte for byte) | inset: on desktop the header, the aside and the footer share one shell surface with no border between them, and the content is an inset panel with rounded corners (tokens --nowo-ui-shell-inset-gap / -radius / -surface / -panel-surface). Phones are unchanged. The app_shell_open option sidebar_style, then the request attribute _nowo_ui_sidebar_style, win over it. // Default: "classic"
 *         brand?: array{ // 2.32: the shell brand from config (no template override): the aside head of the full-height layout, and the header brand when a page passes neither brand_html nor brand. The app_shell_open options brand_name / brand_href / brand_icon_src / brand_icon_html / aside_brand_html win.
 *             name?: scalar|Param|null, // Brand name (text); the icons-only rail hides it and keeps it as the link name. // Default: null
 *             href?: scalar|Param|null, // Brand link: relative, http, https or mailto (validated when the container compiles; javascript:, data: and other schemes are refused). // Default: null
 *             icon_src?: scalar|Param|null, // Brand icon image URL (e.g. /images/logo.svg; prefer same-origin or https), rendered as <img> in every aside mode; without it the name's initial. Relative, http or https only (validated when the container compiles). // Default: null
 *         },
 *         hover_expand?: bool|Param, // 2.32: with kit_styles and rail_mode, the icons-only rail widens over the page while the pointer or the keyboard focus is on it (data-nowo-ui-sidebar-hover-expand on the shell root, is-aside-peek set by nowo-ui-shell.js). The app_shell_open option hover_expand wins. // Default: false
 *     },
 * }
 * @psalm-type NowoAuthKitConfig = array{
 *     default_profile?: scalar|Param|null, // Profile name used when no profile is specified explicitly (default: first profile). // Default: null
 *     identifier_normalizer?: scalar|Param|null, // 1.49.0: normaliser applied to every identifier AuthKit looks a user up by (and stores). null / "exact": refuse unusable values, change nothing else (default). "lowercase_ascii_email": also lower-case ASCII letters of e-mail addresses (needs lower-case stored identifiers; see UPGRADING). Else the id of a service implementing Identity\UserIdentifierNormalizerInterface. // Default: null
 *     outbound_mail_ready_checker?: scalar|Param|null, // Optional service id implementing OutboundMailReadyCheckerInterface for password-reset and magic-login UI hints. // Default: null
 *     login_throttle_required?: bool|Param, // When true, container compilation fails if nowo-tech/login-throttle-bundle is not registered (production hardening). // Default: false
 *     absolute_url?: array{ // Origin used for absolute URLs that leave the request (password-reset / magic-login links, QR login payload, social OAuth redirect_uri).
 *         base_uri?: scalar|Param|null, // Absolute http(s) URL (optional port and path prefix, no query/fragment), e.g. "%env(DEFAULT_URI)%". When set those links ignore the request Host header (password-reset poisoning hardening). null/empty: build them from the request (pre-1.24 behaviour; then configure framework.trusted_hosts). // Default: null
 *     },
 *     http_client?: array{ // Deadlines of the outbound OAuth2 / OIDC calls (token + userinfo) made by social login (REQ-RUNTIME-001). Keep them below PHP max_execution_time.
 *         timeout?: float|Param, // Idle timeout in seconds (no data received) for each token / userinfo request. // Default: 10.0
 *         max_duration?: float|Param, // Total time limit in seconds for each token / userinfo request (must be >= timeout). // Default: 20.0
 *     },
 *     oidc?: array{ // OpenID Connect providers (2.3.0: generic issuer, gitlab, apple, linkedin, slack): ID token checks and the limits of the discovery / JWKS / token / userinfo fetches (always HTTPS to public addresses, no redirects).
 *         allowed_algorithms?: list<scalar|Param|null>,
 *         clock_skew?: int|Param, // Leeway in seconds for exp / iat / nbf. // Default: 60
 *         max_id_token_age?: int|Param, // Oldest accepted ID token issue time (iat), in seconds. // Default: 600
 *         metadata_cache_ttl?: int|Param, // Seconds a discovery document stays in the cache pool. // Default: 3600
 *         jwks_cache_ttl?: int|Param, // Seconds a key set (JWKS) stays in the cache pool. // Default: 3600
 *         jwks_refresh_interval?: int|Param, // Minimum seconds between two refetches of a key set triggered by an unknown key id (key rotation). // Default: 60
 *         discovery_failure_ttl?: int|Param, // Seconds a failed discovery is remembered per issuer (negative cache) and not retried; 0 retries at once. // Default: 30
 *         max_response_bytes?: int|Param, // Largest discovery / JWKS / token / userinfo response accepted, in bytes (enforced while downloading). // Default: 524288
 *         trusted_private_hosts?: list<scalar|Param|null>,
 *         cache_pool?: scalar|Param|null, // Cache pool service (Symfony\Contracts\Cache\CacheInterface) holding discovery documents and key sets. Shared between workers and processes; never a service property. // Default: "cache.app"
 *     },
 *     doctrine?: array{ // Doctrine mapping of the bundle-owned tables (QR login challenges, social login credentials / accounts).
 *         table_prefix?: scalar|Param|null, // Prefix prepended to every AuthKit table name (e.g. "app_" yields app_auth_kit_qr_login_challenge). Empty: unprefixed names. // Default: ""
 *         entity_manager?: scalar|Param|null, // Since 1.43.0: name of an additional entity manager that maps the AuthKit entities (the host maps them there itself). After a failed write the bundle resets only its own managers: the one the write went through, the manager of the AuthKit entities (ManagerRegistry::getManagerForClass(), always included) and this one. The private entity manager (2.0: the only mode) is still created on the default manager, and this one stays in the recovery set. The build fails when the manager does not exist or does not map Nowo\AuthKitBundle\Entity. // Default: null
 *         private_entity_manager?: bool|Param|null, // Deprecated: The "nowo_auth_kit.doctrine.private_entity_manager.private_entity_manager" option has no effect since 2.0 (the private entity manager is the only mode); remove it. // 2.0: no effect. With the AuthKit entities mapped, AuthKit always reads and writes them through a private entity manager created on the connection and configuration of the default manager (the tables do not move), so an AuthKit write never flushes the application's pending changes; the account writes (the application's user entities) still go through the application's manager. false fails the build; true is accepted until 3.0 (deprecated) and is still refused without the AuthKit entities mapped. // Default: null
 *         mapping_type?: "attribute"|"xml"|Param, // Since 1.46.0: attribute (default) or xml (src/Resources/config/doctrine-xml/*.orm.xml: the same tables, columns, indexes and constraints) of the mapping the bundle registers on the default manager when register_mapping resolves to true (it also replaces the attribute driver an auto_mapping default manager would add for Nowo\AuthKitBundle\Entity). A manager named by doctrine.entity_manager keeps the mapping the host gives it. // Default: "attribute"
 *         require_enterprise_secret_encryption?: bool|Param, // 2.8.0 (fail closed): true refuses to insert or update an enterprise credential (enterprise_sso) holding a client secret unless nowo-tech/doctrine-encrypt-bundle encrypts on the entity manager that writes it (EnterpriseSecretNotEncryptedException, nothing written). Set false only for tests and demos. // Default: true
 *         register_mapping?: true|false|"auto"|Param, // Map the bundle-owned entities (auth_kit_* tables). true: always (default). false: never (social and QR login must stay disabled; also opts the bundle out of Doctrine auto_mapping). auto: only when a profile enables social_login or qr_login. // Default: true
 *     },
 *     routing?: array{ // Route registration of the auth_kit route loader.
 *         skip_disabled_features?: bool|Param, // Do not register the routes of disabled features (registration_mode, password_reset.mode, magic_login.mode, social_login.mode, qr_login.mode = disabled). false keeps registering them; their controllers redirect to the login page. // Default: false
 *     },
 *     conflict_response?: array{ // Since 1.53.0 (REQ-RUNTIME-003 rule 6): the answer of AuthKit's pages to a lock conflict (deadlock, lock wait timeout, serialization failure, an AuthKit named lock not obtained). CONFLICT_001 (nothing committed) carries Retry-After; CONFLICT_002 (part of the request already committed) does not. See docs/CONCURRENCY.md.
 *         status?: null|409|503|Param, // 409 (Conflict) or 503 (Service Unavailable, the answer up to 1.52). null (default): the status of nowo_transaction_doctrine.conflict_response when NowoTransactionDoctrineBundle is registered, else 409. // Default: null
 *         retry_after?: int|Param, // Retry-After seconds of a CONFLICT_001 answer when the failure carries no hint of its own. null (default): the value of nowo_transaction_doctrine.conflict_response when NowoTransactionDoctrineBundle is registered, else 1. // Default: null
 *         commit_detection?: bool|Param, // Count the commits of the request (transaction-doctrine's commit tracking DBAL middleware), so a conflict after a commit answers CONFLICT_002 instead of inviting a retry that would repeat it. AuthKit reuses the ledger of NowoTransactionDoctrineBundle (commit_detection) when the host has it; otherwise true registers the middleware on the application's connections. false: only a host write unit that gave up after a commit (ConcurrencyConflict::$committed) answers CONFLICT_002. // Default: true
 *     },
 *     flash?: array{ // Flash messages added by AuthKit controllers.
 *         translate?: bool|Param, // Store flashes already translated (NowoAuthKitBundle domain, request locale) so any host flash template shows text. false keeps raw keys (pre-1.23). // Default: true
 *         twig_filter?: bool|Param, // Register the flash_trans Twig filter (translates a flash key with the first domain of twig_filter_domains that has it). // Default: true
 *         twig_filter_domains?: list<scalar|Param|null>,
 *     },
 *     recipient_locale?: array{ // Localize password-reset / magic-login / new-device notifications (context recipientLocale, generated links, translator) in the recipient account locale.
 *         enabled?: bool|Param, // No-op unless the user implements PreferredLocaleAwareInterface (or a custom resolver returns a locale) listed in locale.enabled. // Default: true
 *         resolver?: scalar|Param|null, // Optional service id implementing RecipientLocaleResolverInterface (default reads PreferredLocaleAwareInterface). // Default: null
 *     },
 *     attempt_limiter?: array{ // AuthKitAttemptLimiter, the counters of every AuthKit rate limit and lockout (1.42).
 *         cache_pool?: scalar|Param|null, // PSR-6 cache pool service id that stores the counters (e.g. a Redis pool shared by every web node, or a filesystem pool in tests so HTTP-level limit tests survive kernel resets). // Default: "cache.app"
 *     },
 *     personal_data?: array{ // GDPR ports (1.45): with UserKit installed and the entities mapped, the invitations eraser / export section and the social_accounts export section register in UserKit.
 *         enabled?: bool|Param, // Register the 1.45 UserKit adapters (auth_kit_invitations eraser, invitations and social_accounts export sections). Set false when the application already erases / exports these tables. The ports and the 1.36/1.37 erasers are not affected. // Default: true
 *         subject_resolver?: scalar|Param|null, // Optional service id implementing InvitationPersonalDataSubjectResolverInterface (default: identifiers and e-mails of the user). // Default: null
 *     },
 *     create_admin?: array{ // nowo:auth-kit:create-admin console command.
 *         min_password_length?: int|Param, // Minimum password length accepted by the command (the profile password_strength policy also applies when enabled). // Default: 12
 *         roles?: list<scalar|Param|null>,
 *     },
 *     login_target?: array{ // Post-login target guard (1.44, opt-in): after a sign-in, a saved target that is not a same-origin GET HTML page (API, JSON, asset, Mercure, health, ingest, XHR/fetch URL) is replaced by the fallback. See docs/LOGIN-TARGET.md.
 *         enabled?: bool|Param, // Guard the post-login redirect of the guarded firewalls (opt-in: off by default so a minor release never changes where an existing host redirects after sign-in). // Default: false
 *         firewalls?: list<scalar|Param|null>,
 *         fallback_route?: scalar|Param|null, // Route of the fallback page for every guarded firewall. Null: the login_success_route of the profile on that firewall, else "/". // Default: null
 *         fallback_provider?: scalar|Param|null, // Service id implementing LoginTargetFallbackProviderInterface (per-user fallback, e.g. a start page). Null: none. // Default: null
 *         denied_path_prefixes?: list<scalar|Param|null>,
 *         denied_path_patterns?: list<scalar|Param|null>,
 *         denied_routes?: list<scalar|Param|null>,
 *         denied_route_patterns?: list<scalar|Param|null>,
 *         route_option?: scalar|Param|null, // Route option that marks a non-page route when set to false (e.g. #[Route(options: ['html' => false])]). Null: ignore route options. // Default: "html"
 *         require_route?: bool|Param, // Refuse a target that matches no GET route of the application. // Default: true
 *         check_controller_response?: bool|Param, // Refuse a route whose controller declares a JsonResponse, StreamedResponse or BinaryFileResponse return type. // Default: true
 *         preserve_on_background_requests?: bool|Param, // A background call (fetch, XHR, EventSource, JSON) of a signed-out session does not replace the target the firewall saved before. // Default: true
 *     },
 *     session_expired?: array{ // Expired-session answer (1.44, opt-in): a fetch/XHR/JSON request that needs authentication gets a 401 application/problem+json with a stable code instead of a 302 to the login page. See docs/LOGIN-TARGET.md.
 *         enabled?: bool|Param, // Answer background calls of the guarded stateful firewalls with the JSON 401. // Default: false
 *         firewalls?: list<scalar|Param|null>,
 *         header_name?: scalar|Param|null, // Marker header of the 401 answer (front-end code keys on it). // Default: "X-Auth-Kit"
 *         header_value?: scalar|Param|null, // Value of the marker header. // Default: "session-expired"
 *         problem_type?: scalar|Param|null, // RFC 9457 "type" member. // Default: "about:blank"
 *         problem_title?: scalar|Param|null, // RFC 9457 "title" member. // Default: "Unauthorized"
 *         code?: scalar|Param|null, // Stable machine-readable "code" member. // Default: "session_expired"
 *     },
 *     profiles?: array<string, array{ // Default: []
 *         user_class?: scalar|Param|null, // FQCN of the application user entity (must implement UserInterface). // Default: null
 *         user_identifier_field?: scalar|Param|null, // Entity property used as the security user identifier (form_login username). // Default: "email"
 *         registration_role?: scalar|Param|null, // Role assigned to users created via registration (in addition to ROLE_USER from the entity). // Default: "ROLE_USER"
 *         registration_mode?: "disabled"|"first_user_only"|"always"|"invite_only"|Param, // disabled: closed (no registration, no invitation acceptance). first_user_only: register only when no users exist. always: open registration. invite_only (1.32): accounts only from invitations (invitations.mode: enabled required). // Default: "first_user_only"
 *         registration_rate_limit?: int|Param, // Max registration POSTs per client IP per window (0 = disabled). // Default: 5
 *         registration_rate_window?: int|Param, // Seconds for registration_rate_limit window. // Default: 900
 *         login_fields?: list<mixed>,
 *         remember_me?: array{ // Persistent login cookie (Symfony firewall remember_me). Set enabled: true or add remember_me to login_fields.
 *             enabled?: bool|Param, // When true, configures firewall remember_me and ensures the login checkbox is shown. // Default: false
 *             lifetime?: int|Param, // Cookie lifetime in seconds. // Default: 604800
 *             path?: scalar|Param|null, // Cookie path. // Default: "/"
 *         },
 *         password_strength?: array{ // Optional integration with nowo-tech/password-strength-bundle for registration and password reset fields.
 *             enabled?: bool|Param, // When true, uses PasswordStrengthType on new-password fields if that bundle is installed. // Default: false
 *             level?: scalar|Param|null, // Policy level passed to PasswordStrengthType and PasswordStrength validator. // Default: "medium"
 *             policy_mode?: "level"|"conditions"|Param, // Default: "level"
 *         },
 *         password_policy?: array{ // New-password rules of registration and password reset when password_strength is off (since 1.31).
 *             min_length?: int|Param, // Minimum length of a new password (was a fixed 6 before 1.31). // Default: 12
 *             not_compromised?: bool|Param, // Also reject passwords found in data breaches (Symfony NotCompromisedPassword, calls the Have I Been Pwned range API). // Default: false
 *         },
 *         slide_to_confirm?: array{ // Optional integration with nowo-tech/slide-to-confirm-bundle for registration consent and QR approve.
 *             enabled?: bool|Param, // When true, uses SlideToConfirmType when that bundle is installed and a field/QR option requests it. // Default: false
 *             registration_consent?: scalar|Param|null, // SlideToConfirm profile used when a registration field sets slide_to_confirm: true (typically gate). // Default: "gate"
 *             qr_login_approve?: mixed, // SlideToConfirm profile for QR approve (e.g. danger), or false to keep the submit button. // Default: false
 *         },
 *         device_intelligence?: array{ // Optional integration with nowo-tech/device-intelligence-bundle (PHP 8.3+). Device ID is not a credential.
 *             enabled?: bool|Param, // When true, AuthKit loads collect JS and honours the flags below if the bundle is installed. // Default: false
 *             collect_on_auth_pages?: bool|Param, // Load device-intelligence.min.js on AuthKit layouts so collect() runs before login/register/QR. // Default: true
 *             collect_endpoint?: scalar|Param|null, // POST path for Device Intelligence collect (default /_device/collect). // Default: "/_device/collect"
 *             new_device_notify?: bool|Param, // After LoginSuccess, set session flag and call NewDeviceLoginNotifierInterface when the cluster is new. // Default: false
 *             device_rate_limit?: bool|Param, // Extra AuthKitAttemptLimiter consume keyed by device ULID on register / reset / magic request. // Default: false
 *             qr_login?: array{
 *                 approve_require_trusted?: bool|Param, // When true, QR session_step_up requires an explicit trusted device (not auto-trust on login). // Default: false
 *             },
 *         },
 *         otp_input?: array{ // Optional integration with nowo-tech/otp-input-bundle for the password-reset code and the two-step verification (MFA) code. UX only; server checks stay mandatory.
 *             enabled?: bool|Param, // When true, uses OtpType when that bundle is installed (per field: password_reset_code, mfa_code). // Default: false
 *             password_reset_code?: bool|Param, // Replace the reset OTP TextType with OtpType (length/charset from password_reset). // Default: true
 *             mfa_code?: bool|Param, // 1.51: render the authenticator-app code of the MFA challenge, setup and account forms with OtpType (numeric, mfa.totp.digits boxes). The recovery code stays a text field. // Default: true
 *             mfa_code_autosubmit?: bool|Param, // 1.51: submit the MFA code form once every box is filled (needs mfa_code; JavaScript only). // Default: false
 *         },
 *         registration_fields?: list<mixed>,
 *         web_ui?: array{ // Page contract (REQ-UI-003): the auth pages extend @NowoUiKit/page/auth.html.twig on the UiKit guest layout.
 *             layout_template?: scalar|Param|null, // Per-profile layout override; null (default) uses nowo_ui_kit.layouts.guest. The layout must render the UiKit canonical blocks. // Default: null
 *             templates?: array{ // Per-page template overrides (REQ-UI-003 web_ui.templates.<page>): a host template that extends "@!NowoAuthKit/security/<page>.html.twig" and overrides a data block.
 *                 login?: scalar|Param|null, // Default: "@NowoAuthKitBundle/security/login.html.twig"
 *                 register?: scalar|Param|null, // Default: "@NowoAuthKitBundle/security/register.html.twig"
 *                 reset_request?: scalar|Param|null, // Default: "@NowoAuthKitBundle/security/reset_request.html.twig"
 *                 reset_password?: scalar|Param|null, // Default: "@NowoAuthKitBundle/security/reset_password.html.twig"
 *                 reset_password_code?: scalar|Param|null, // Default: "@NowoAuthKitBundle/security/reset_password_code.html.twig"
 *                 magic_login_request?: scalar|Param|null, // Default: "@NowoAuthKitBundle/security/magic_login_request.html.twig"
 *                 magic_login_confirm?: scalar|Param|null, // Default: "@NowoAuthKitBundle/security/magic_login_confirm.html.twig"
 *                 qr_login_show?: scalar|Param|null, // Default: "@NowoAuthKitBundle/security/qr_login_show.html.twig"
 *                 qr_login_approve?: scalar|Param|null, // Default: "@NowoAuthKitBundle/security/qr_login_approve.html.twig"
 *                 invitation_accept?: scalar|Param|null, // Default: "@NowoAuthKitBundle/security/invitation_accept.html.twig"
 *                 invitation_invalid?: scalar|Param|null, // Default: "@NowoAuthKitBundle/security/invitation_invalid.html.twig"
 *                 mfa_challenge?: scalar|Param|null, // Default: "@NowoAuthKitBundle/mfa/challenge.html.twig"
 *                 mfa_setup?: scalar|Param|null, // Default: "@NowoAuthKitBundle/mfa/setup.html.twig"
 *                 mfa_recovery_codes?: scalar|Param|null, // Default: "@NowoAuthKitBundle/mfa/recovery_codes.html.twig"
 *                 accounts_chooser?: scalar|Param|null, // Default: "@NowoAuthKitBundle/security/accounts_chooser.html.twig"
 *                 mfa_account?: scalar|Param|null, // Default: "@NowoAuthKitBundle/mfa/account.html.twig"
 *                 mfa_account_codes?: scalar|Param|null, // Default: "@NowoAuthKitBundle/mfa/account_codes.html.twig"
 *                 webauthn_account?: scalar|Param|null, // Default: "@NowoAuthKitBundle/webauthn/account.html.twig"
 *             },
 *             form_themes?: Param|null|string|list<scalar|Param|null>,
 *             brand?: scalar|Param|null, // Brand line printed above the panel heading (AuthPage::brand; plain text, null = none). // Default: null
 *             qr_login?: array{
 *                 stimulus_controller?: scalar|Param|null, // Stimulus controller identifier for the QR challenge (data-controller + <id>-*-value / <id>-target attributes). null = the bundled nowo-auth-kit-qr-login.js poller. // Default: null
 *             },
 *         },
 *         embed?: array{
 *             mode?: "disabled"|"dropdown"|Param, // disabled: full-page routes only. dropdown: embed login/register via auth_kit_dropdown(). // Default: "disabled"
 *             show_login?: bool|Param, // Include the login form in the embedded UI. // Default: true
 *             show_register?: bool|Param, // Include registration when allowed by registration_mode. // Default: true
 *             template?: scalar|Param|null, // Default: "@NowoAuthKitBundle/embed/dropdown.html.twig"
 *             login_panel?: scalar|Param|null, // Default: "@NowoAuthKitBundle/embed/_login_panel.html.twig"
 *             register_panel?: scalar|Param|null, // Default: "@NowoAuthKitBundle/embed/_register_panel.html.twig"
 *             authenticated?: scalar|Param|null, // Default: "@NowoAuthKitBundle/embed/_authenticated.html.twig"
 *         },
 *         password_reset?: array{
 *             mode?: "disabled"|"enabled"|Param, // disabled: hide reset flows. enabled: expose request and completion routes. // Default: "disabled"
 *             storage?: "user_entity"|"table"|Param, // Since 1.46.0: where the hashed reset credential lives. user_entity: on the user (token_field / token_expires_field, the earlier behaviour). table: a bundle-owned auth_kit_password_reset row referencing the user by class + id (the user is never written by a reset request; the AuthKit entities must be mapped). // Default: "user_entity"
 *             availability_checker?: scalar|Param|null, // Optional service id implementing FeatureAvailabilityCheckerInterface. False removes the sign-in page link and answers 404 on the password_reset routes; when set it replaces outbound_mail_ready_checker for this link. null: no check. Not a security control. // Default: null
 *             delivery?: "link"|"code"|"both"|Param, // link: URL token. code: OTP/SMS/email code. both: link URL and code for notifiers. // Default: "link"
 *             token_ttl?: int|Param, // Seconds until the reset credential expires. // Default: 3600
 *             token_bytes?: int|Param, // Entropy for link tokens (bytes before hex encoding). // Default: 32
 *             code_length?: int|Param, // Default: 6
 *             code_charset?: "numeric"|"alphanumeric"|Param, // Default: "numeric"
 *             max_code_attempts?: int|Param, // Failed OTP verifications before the reset credential is cleared (0 = disabled). // Default: 5
 *             code_rate_limit?: int|Param, // Code submissions allowed per client IP and code_rate_window on the reset code page (since 1.31). // Default: 10
 *             code_rate_window?: int|Param, // Window in seconds of code_rate_limit. // Default: 900
 *             request_rate_limit?: int|Param, // Max password-reset requests per client IP per window (0 = disabled). // Default: 5
 *             request_rate_window?: int|Param, // Seconds for request_rate_limit window. // Default: 900
 *             token_field?: scalar|Param|null, // User entity property storing the hashed reset credential. // Default: "passwordResetToken"
 *             token_expires_field?: scalar|Param|null, // User entity property storing credential expiry. // Default: "passwordResetExpiresAt"
 *             password_field?: scalar|Param|null, // 1.41: user property holding the password hash. A change of it (or of user_identifier_field) in a Doctrine flush clears a pending reset credential (SEC-004 L6). Outside Doctrine, dispatch User\Event\CredentialsChangedEvent. // Default: "password"
 *             after_request_route?: scalar|Param|null, // Route the reset request page redirects to after a valid submit (e.g. a host "check your email" page that reads PasswordResetCheckEmail from the session). null: back to the login page with a flash. // Default: null
 *             token_in_session?: bool|Param, // Link delivery: move the token from the reset URL into the session and redirect to the token-less URL before rendering the form (keeps the token out of the address bar, history and Referer). // Default: false
 *         },
 *         magic_login?: array{
 *             mode?: "disabled"|"enabled"|Param, // disabled: hide magic login. enabled: request form + Symfony login_link check route. // Default: "disabled"
 *             availability_checker?: scalar|Param|null, // Optional service id implementing FeatureAvailabilityCheckerInterface. False removes the sign-in page link and answers 404 on the magic_login routes; when set it replaces outbound_mail_ready_checker for this link. null: no check. Not a security control. // Default: null
 *             lifetime?: int|Param, // Seconds until the magic login link expires (Symfony login_link lifetime). // Default: 600
 *             max_uses?: int|Param, // How many times the signed login link can be used (Symfony login_link max_uses). // Default: 1
 *             request_rate_limit?: int|Param, // Max magic-login requests per client IP per window (0 = disabled). // Default: 5
 *             request_rate_window?: int|Param, // Seconds for request_rate_limit window. // Default: 900
 *             confirm_interstitial?: bool|Param, // When true, magic_login_check GET renders a CSRF confirm form; POST goes to magic_login_confirm (consume login link after Form CSRF). Pair with login_link.check_post_only. // Default: false
 *             admin_link?: array{ // Links an administrator issues for another account (AdminMagicLinkIssuer). Keep the firewall login_link.lifetime >= this lifetime so a used link cannot be replayed.
 *                 lifetime?: int|Param, // Seconds until an administrator-issued link expires. // Default: 3600
 *                 protected_roles?: list<scalar|Param|null>,
 *             },
 *         },
 *         social_login?: array{
 *             mode?: "disabled"|"enabled"|Param, // disabled: hide social login. enabled: OAuth buttons when provider credentials exist in the database. // Default: "disabled"
 *             create_user_if_missing?: bool|Param, // When true, creates a local user from the social profile email if none exists, only while registration_mode allows registration. Default false since 1.31 (was true). // Default: false
 *             link_existing_account?: "reset_password"|"deny"|"keep"|Param, // First social sign-in whose verified email matches an existing local account: reset_password (link, then replace the local password with a random one so a password set by whoever registered the address, and its sessions, stop working), deny (refuse; the user signs in locally), keep (pre-1.31: link and keep the password; only when the application verifies e-mail ownership at registration). // Default: "reset_password"
 *             start_rate_limit?: int|Param, // 2.3.0 (audit ZBP-L3): sign-in starts (GET /login/social/{provider}) per client IP and start_rate_window, through the attempt limiter; 0 disables. An OpenID Connect start fetches the provider's discovery document. // Default: 20
 *             start_rate_window?: int|Param, // Window in seconds of start_rate_limit. // Default: 60
 *             require_verified_email?: bool|Param, // When true, linking or creating a local user requires the IdP to assert email_verified (or GitHub verified). // Default: true
 *             pkce?: array<string, bool|Param>,
 *             authorization_params?: array<string, list<scalar|Param|null>>,
 *             rp_logout?: array{ // 2.8.0: OpenID Connect RP-Initiated Logout (per credential: rp_initiated_logout). A sign-out after a sign-in with such a credential also sends the browser to the provider's end_session_endpoint.
 *                 post_logout_redirect_uris?: list<scalar|Param|null>,
 *             },
 *             provider_marks?: array<string, array{ // Default: []
 *                 path?: scalar|Param|null, // Asset path of the mark (e.g. "images/my-idp.svg"). null: no mark for this provider, which also removes a built-in one. // Default: null
 *                 package?: scalar|Param|null, // Asset package holding the mark. null: the host's default package. // Default: null
 *                 on_white?: scalar|Param|null, // true: the mark on a white backdrop with clear space; false: none; "auto" (2.4.0): the backdrop in the light theme only, the full-colour mark directly on the button in the dark theme (CSS, data-theme / prefers-color-scheme). Not set: as the bundle ships it for a built-in provider (google "auto", github / microsoft true), off for any other. // Default: null
 *                 ...<string, mixed>
 *             }>,
 *         },
 *         qr_login?: array{
 *             mode?: "disabled"|"enabled"|Param, // disabled: hide QR login. enabled: show QR challenge start link on login page. // Default: "disabled"
 *             challenge_ttl?: int|Param, // Seconds until the QR challenge expires (clamped 30–180). // Default: 90
 *             poll_interval_ms?: int|Param, // Hint for Twig/JS desktop status polling interval (milliseconds). // Default: 1500
 *             approve_requires?: "session"|"session_step_up"|Param, // session: logged-in phone only. session_step_up: phone session + QrLoginStepUpPolicyInterface (alias it to your policy). // Default: "session"
 *             desktop_binding?: "off"|"soft"|"strict"|Param, // strict: cookie + IP/UA match. soft: cookie + mismatch event. off: cookie only. // Default: "strict"
 *             phone_field?: scalar|Param|null, // User entity property for the mobile phone number (PropertyAccessor). // Default: "phone"
 *             phone_verified_field?: scalar|Param|null, // User entity property for phone verification timestamp (PropertyAccessor). // Default: "phoneVerifiedAt"
 *             create_rate_limit?: int|Param, // Max challenge creations per client IP per window (0 = disabled). // Default: 5
 *             create_rate_window?: int|Param, // Seconds for create_rate_limit window. // Default: 600
 *             approve_rate_limit?: int|Param, // Max approve/deny attempts per challenge id (0 = disabled). // Default: 5
 *         },
 *         invitations?: array{ // Invitations by e-mail (1.32). disabled by default; with registration_mode: invite_only they are the only way to create an account.
 *             mode?: "disabled"|"enabled"|Param, // disabled: no invitation entity, route or page. enabled: the administration pages and the accept page (routes under invitations.routes). // Default: "disabled"
 *             ttl_days?: int|Param, // Default validity of a link in days (resend restarts it from now). // Default: 7
 *             ttl_choices?: list<int|Param>,
 *             lock_email?: bool|Param, // true: the invited e-mail is pre-filled and read-only on the accept page (enforced server-side). false: pre-filled, the invitee may register another address. // Default: true
 *             email_field?: scalar|Param|null, // Registration field that receives the invited e-mail. null: the field whose property is user_identifier_field, else the field named "email". // Default: null
 *             roles?: list<scalar|Param|null>,
 *             registration_role?: scalar|Param|null, // Base role of an account created from an invitation (1.33), instead of the profile registration_role (e.g. when registration_role is ROLE_ADMIN for the first user). null: registration_role. // Default: null
 *             merge_key?: scalar|Param|null, // Payload key that, with the e-mail, identifies the open invitation a re-invite updates (1.33), e.g. "organization": one open invitation per (e-mail, payload[merge_key]). null: one open invitation per e-mail. // Default: null
 *             payload_merge?: "replace"|"deep"|Param, // How a re-invite merges its payload into the open invitation (1.33). replace: top-level keys replaced (1.32). deep: maps merged recursively, lists unioned. // Default: "replace"
 *             admin_routes?: bool|Param, // false: the administration routes (index, new, resend, revoke) are not registered, for hosts with their own invitation UI (1.33). The accept route stays. // Default: true
 *             show_link_when_undelivered?: bool|Param, // When the e-mail cannot be sent (no mailer, transport error), show the link once to the inviter (no-store page). false: report "not sent" and keep the link secret. // Default: false
 *             purge_after_days?: int|Param, // nowo:auth-kit:invitations:purge deletes revoked and expired invitations older than this. // Default: 90
 *             invite_rate_limit?: int|Param, // Invitations created or resent per inviter and invite_rate_window. // Default: 20
 *             invite_rate_window?: int|Param, // Default: 3600
 *             resend_rate_limit?: int|Param, // Sends of one invitation per resend_rate_window (re-inviting the same e-mail counts as a resend). // Default: 3
 *             resend_rate_window?: int|Param, // Default: 3600
 *             accept_rate_limit?: int|Param, // Accept page hits (opening a link, submitting the form) per client IP and accept_rate_window. // Default: 10
 *             accept_rate_window?: int|Param, // Default: 900
 *             batch?: array{ // InvitationManager::inviteBatch() (1.42): a bounded host batch (e.g. "import members") counted as one send of the inviter instead of one per invitation. Server-side API only; no route or request parameter reaches it.
 *                 max_size?: int|Param, // Most invitations of one batch. 0 (default): inviteBatch() is refused. // Default: 0
 *                 rate_limit?: int|Param, // Batches per inviter and rate_window. The per-address and per-invitation limits still apply to every invitation of a batch. // Default: 3
 *                 rate_window?: int|Param, // Default: 3600
 *             },
 *             social?: array{ // Accepting an invitation with a social provider (1.42).
 *                 accept_page?: bool|Param, // true: the accept page lists the enabled social providers (a CSRF form each, routes.social) and AuthKit completes the acceptance on the OAuth callback (verified provider e-mail equal to the invited one). Needs social_login.mode enabled. // Default: false
 *                 name_field?: scalar|Param|null, // Registration field that receives the provider display name on a social acceptance with accept_page (e.g. "displayName"). null: none. Never a password field. // Default: null
 *                 keep_pending_on_mismatch?: bool|Param, // true: after an email_mismatch the invitation stays pending in the session, so the invitee can retry with another provider account or the form without opening the link again. false: forgotten whatever the outcome (1.33). // Default: false
 *             },
 *             mail?: array{
 *                 from?: scalar|Param|null, // Sender address. null: the mailer default (framework.mailer.headers / envelope). // Default: null
 *                 html_template?: scalar|Param|null, // Default: "@NowoAuthKitBundle/email/invitation.html.twig"
 *                 text_template?: scalar|Param|null, // Default: "@NowoAuthKitBundle/email/invitation.txt.twig"
 *             },
 *             admin?: array{
 *                 per_page?: 10|25|50|100|Param, // Default: 25
 *                 layout_template?: scalar|Param|null, // Layout of the administration pages (UiKit page contract). null: nowo_ui_kit.layouts.admin. // Default: null
 *                 templates?: array{ // Template overrides of the administration pages (index, new, link).
 *                     index?: scalar|Param|null, // Default: "@NowoAuthKitBundle/invitations/index.html.twig"
 *                     new?: scalar|Param|null, // Default: "@NowoAuthKitBundle/invitations/new.html.twig"
 *                     link?: scalar|Param|null, // Default: "@NowoAuthKitBundle/invitations/link.html.twig"
 *                 },
 *             },
 *             security?: array{
 *                 access_roles?: list<scalar|Param|null>,
 *                 access_checker?: scalar|Param|null, // Service id implementing Invitation\Security\InvitationsAccessPolicyInterface (null: the built-in role checker on access_roles). // Default: null
 *                 allow_unauthenticated?: bool|Param, // DEV/DEMO only, a literal boolean: open the administration pages without sign-in. Refused unless kernel.debug is true. // Default: false
 *             },
 *             routes?: array{ // Paths and names of the invitation routes (registered only with mode: enabled; route names must be unique across profiles).
 *                 accept?: array{
 *                     path?: scalar|Param|null, // Default: "/invitation/{token}"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_invitation_accept"
 *                 },
 *                 index?: array{
 *                     path?: scalar|Param|null, // Default: "/admin/invitations"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_invitations"
 *                 },
 *                 new?: array{
 *                     path?: scalar|Param|null, // Default: "/admin/invitations/new"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_invitations_new"
 *                 },
 *                 resend?: array{
 *                     path?: scalar|Param|null, // Default: "/admin/invitations/{id}/resend"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_invitations_resend"
 *                 },
 *                 revoke?: array{
 *                     path?: scalar|Param|null, // Default: "/admin/invitations/{id}/revoke"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_invitations_revoke"
 *                 },
 *                 social?: array{
 *                     path?: scalar|Param|null, // Default: "/invitation/social/{provider}"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_invitation_social"
 *                 },
 *             },
 *         },
 *         mfa?: array{ // Native two-factor authentication (1.34): TOTP + recovery codes, trusted devices, role policy. Off by default.
 *             enabled?: bool|Param, // false: no MFA service, route, entity (register_mapping: auto), cookie or listener for this profile. // Default: false
 *             issuer?: scalar|Param|null, // Name shown in authenticator apps (otpauth issuer). Required when enabled. // Default: null
 *             require_encryption?: bool|Param, // true: the container refuses to compile unless nowo-tech/doctrine-encrypt-bundle is registered (the TOTP secret is #[Encrypted]). Set false only for tests / demos. // Default: true
 *             totp?: array{
 *                 digits?: int|Param, // Default: 6
 *                 period?: int|Param, // Default: 30
 *                 window?: int|Param, // Accepted clock skew in time steps on each side (RFC 6238 §5.2). // Default: 1
 *             },
 *             recovery_codes?: array{
 *                 count?: int|Param, // Default: 10
 *                 low_warning?: int|Param, // The account page warns when this many unused codes or fewer are left. // Default: 3
 *             },
 *             required_roles?: list<scalar|Param|null>,
 *             policy?: scalar|Param|null, // Service id of a Mfa\MfaPolicyInterface (host rules, e.g. organisations that require MFA), asked after required_roles. // Default: null
 *             grace_period?: int|Param, // Seconds a required user may still sign in without MFA (from the first such sign-in); 0 = enrol at the next sign-in. // Default: 604800
 *             pending_lifetime?: int|Param, // Seconds a sign-in may wait for its second step. // Default: 300
 *             recent_sign_in?: int|Param, // Seconds after a full sign-in during which the account page may set up the second factor (DD-I1); later the user signs in again first. // Default: 900
 *             max_attempts?: int|Param, // Wrong codes per pending sign-in; then the sign-in ends (the session is invalidated). // Default: 5
 *             rate_limit?: array{
 *                 account?: array{
 *                     limit?: int|Param, // Default: 10
 *                     window?: int|Param, // Default: 900
 *                 },
 *                 ip?: array{
 *                     limit?: int|Param, // Default: 30
 *                     window?: int|Param, // Default: 900
 *                 },
 *             },
 *             first_factors?: array{ // Second step per first factor: required | exempt (D-M9: qr exempt, the rest required). Exempt never skips forced enrolment.
 *                 form_login?: "required"|"exempt"|Param, // Default: "required"
 *                 login_link?: "required"|"exempt"|Param, // Default: "required"
 *                 qr?: "required"|"exempt"|Param, // Default: "exempt"
 *                 social?: "required"|"exempt"|Param, // Default: "required"
 *                 registration?: "required"|"exempt"|Param, // Default: "required"
 *                 invitation?: "required"|"exempt"|Param, // Default: "required"
 *                 webauthn?: "required"|"exempt"|Param, // Default: "exempt"
 *                 default?: "required"|"exempt"|Param, // Default: "required"
 *             },
 *             remember_me?: "trusted"|"challenge"|Param, // trusted (D-M6): a remember-me sign-in is not challenged (its cookie is only issued after the second step). challenge: challenge it unless the device is trusted. // Default: "trusted"
 *             trusted_devices?: array{
 *                 lifetime?: int|Param, // Seconds a trusted device skips the second step (0 = no "trust this device" option). // Default: 2592000
 *                 max?: int|Param, // Trusted devices per user when UserKit gives no maxTrustedDevices (the least recently used one is forgotten). // Default: 5
 *                 password_field?: scalar|Param|null, // Mapped field of the user entity holding the password hash: a change forgets the trusted devices (DD-I6). // Default: "password"
 *             },
 *             allowed_routes?: list<scalar|Param|null>,
 *             hash_secret?: scalar|Param|null, // HMAC key of recovery codes and trusted-device tokens (null: %kernel.secret% when enabled). // Default: null
 *             admin?: array{
 *                 routes?: bool|Param, // true: register the admin reset page (D-M10: off by default; MfaManager::reset() is the PHP API). // Default: false
 *                 access_roles?: list<scalar|Param|null>,
 *             },
 *             routes?: array{ // Paths and names of the MFA routes (registered only with enabled: true; admin_reset only with admin.routes: true).
 *                 challenge?: array{
 *                     path?: scalar|Param|null, // Default: "/login/mfa"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_mfa_challenge"
 *                 },
 *                 setup?: array{
 *                     path?: scalar|Param|null, // Default: "/login/mfa/setup"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_mfa_setup"
 *                 },
 *                 account?: array{
 *                     path?: scalar|Param|null, // Default: "/account/security/mfa"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_mfa_account"
 *                 },
 *                 enable?: array{
 *                     path?: scalar|Param|null, // Default: "/account/security/mfa/enable"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_mfa_enable"
 *                 },
 *                 disable?: array{
 *                     path?: scalar|Param|null, // Default: "/account/security/mfa/disable"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_mfa_disable"
 *                 },
 *                 recovery_codes?: array{
 *                     path?: scalar|Param|null, // Default: "/account/security/mfa/recovery-codes"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_mfa_recovery_codes"
 *                 },
 *                 forget_device?: array{
 *                     path?: scalar|Param|null, // Default: "/account/security/mfa/devices/{device}/forget"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_mfa_forget_device"
 *                 },
 *                 admin_reset?: array{
 *                     path?: scalar|Param|null, // Default: "/admin/mfa/{user}"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_mfa_admin_reset"
 *                 },
 *             },
 *         },
 *         multi_account?: array{ // Several accounts signed in at once with an account switcher (1.34). Off by default; needs UserKit >= 1.11 sessions.
 *             enabled?: bool|Param, // Default: false
 *             max_accounts?: int|Param, // Accounts one browser may hold. // Default: 5
 *             max_lifetime?: int|Param, // Seconds an account stays in the switcher after its last full sign-in in this browser (D10: 30 days). // Default: 2592000
 *             logout_scope?: "all"|"current"|Param, // What the firewall sign-out ends: all (D2, every account of the browser) or current (the active account; the chooser follows). // Default: "all"
 *             revive_with_remember_me?: bool|Param, // Switching to an account whose parked session expired restores its own remember-me cookie (D9). // Default: true
 *             after_switch?: scalar|Param|null, // Route after a switch; null: the profile login_success_route. // Default: null
 *             rotation_grace?: int|Param, // Seconds a rotated vault token is still accepted (concurrent tabs); later it counts as reuse (theft). // Default: 30
 *             hash_secret?: scalar|Param|null, // HMAC key of the vault tokens (null: %kernel.secret% when enabled). // Default: null
 *             cookie?: array{
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_accounts"
 *                 lifetime?: int|Param, // null (D3): a browser-session cookie; seconds: persistent. // Default: null
 *                 samesite?: "lax"|"strict"|Param, // Default: "lax"
 *                 secure?: "auto"|true|false|Param, // auto: Secure and the __Host- prefix on HTTPS requests; true: always (behind TLS termination without trusted_proxies); false: never (local HTTP only). // Default: "auto"
 *             },
 *             chooser?: array{
 *                 on_login_page?: bool|Param, // Default: true
 *                 identifier_display?: "full"|"masked"|"none"|Param, // What the login-page chooser shows next to the name (D4: masked e-mail). // Default: "masked"
 *                 cross_tab_notice?: bool|Param, // D7 (opt-in): other tabs show "you switched account" after a switch. // Default: false
 *                 other_account_avatars?: bool|Param, // 1.35: while the browser is signed in, show the presenter's avatar of its other accounts too (fetched with the active session's cookie, which the host may refuse). Never on anonymous pages (sign-in page, chooser after sign-out): initials there. Default: the active account only. // Default: false
 *             },
 *             rate_limit?: array{
 *                 switch?: array{
 *                     limit?: int|Param, // Default: 30
 *                     window?: int|Param, // Default: 600
 *                 },
 *                 add?: array{
 *                     limit?: int|Param, // Default: 10
 *                     window?: int|Param, // Default: 3600
 *                 },
 *                 invalid?: array{
 *                     limit?: int|Param, // Default: 20
 *                     window?: int|Param, // Default: 600
 *                 },
 *             },
 *             enrolment_gate?: scalar|Param|null, // Service id of a MultiAccount\EnrolmentPolicyInterface; null: a sign-in is complete once AuthKit MFA (if any) passed. // Default: null
 *             presenter?: scalar|Param|null, // Service id of a MultiAccount\AccountPresentationProviderInterface (name, secondary line, avatar); null: the identifier. // Default: null
 *             routes?: array{ // Paths and names of the account-switcher routes (registered only with enabled: true).
 *                 chooser?: array{
 *                     path?: scalar|Param|null, // Default: "/accounts"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_accounts"
 *                 },
 *                 add?: array{
 *                     path?: scalar|Param|null, // Default: "/accounts/add"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_accounts_add"
 *                 },
 *                 switch?: array{
 *                     path?: scalar|Param|null, // Default: "/accounts/{account}/switch"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_accounts_switch"
 *                 },
 *                 sign_out?: array{
 *                     path?: scalar|Param|null, // Default: "/accounts/{account}/sign-out"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_accounts_sign_out"
 *                 },
 *                 sign_out_all?: array{
 *                     path?: scalar|Param|null, // Default: "/accounts/sign-out-all"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_accounts_sign_out_all"
 *                 },
 *             },
 *         },
 *         webauthn?: array{ // Passkeys / WebAuthn (2.4.0): passwordless sign-in with conditional UI and a second factor next to TOTP. Off by default.
 *             mode?: "disabled"|"enabled"|Param, // disabled: no WebAuthn service, route, listener or script for this profile. // Default: "disabled"
 *             rp_id?: scalar|Param|null, // Relying party id (a registrable domain, e.g. "example.com"); null = the request host. Changing it later orphans every registered passkey. With a parent domain, list the origins that serve the login page in allowed_origins. 2.6.0: read by the default WebAuthnRelyingPartyProviderInterface; alias the interface to keep it elsewhere (e.g. a database setting). // Default: null
 *             allowed_origins?: list<scalar|Param|null>,
 *             allow_http_localhost?: bool|Param|null, // 2.6.0: whether http://localhost[:port] origins are accepted (development). null = kernel.debug. Every other origin must be https. Checked at runtime on the relying party of every ceremony, whoever provides it (WebAuthnRelyingPartyProviderInterface). // Default: null
 *             timeout_ms?: int|Param, // Ceremony timeout given to the browser; the server-side challenge expires 30 seconds after it. // Default: 60000
 *             attestation?: "none"|"direct"|Param, // none (default, privacy friendly) or direct: the authenticator statement (packed, tpm, android-key, apple, fido-u2f) must verify; there are no trust anchors, so it is not a model allow-list. // Default: "none"
 *             max_credentials?: int|Param, // Passkeys per account in this profile (Beacon: 10). // Default: 10
 *             recent_sign_in?: int|Param, // Seconds after a full sign-in during which the account may add, rename or delete a passkey; later it signs in again first. // Default: 900
 *             passwordless?: bool|Param, // true: "Sign in with a passkey" and the conditional UI (autocomplete="username webauthn") on the login page. // Default: true
 *             mfa?: bool|Param, // true: a passkey is a second factor next to TOTP when the profile has mfa.enabled (it satisfies a required second factor). // Default: true
 *             hash_secret?: scalar|Param|null, // HMAC key of the opaque user handle given to new passkeys (null: %kernel.secret% when enabled). Never personal data. Rotating it keeps every registered passkey working (each row keeps its handle). // Default: null
 *             rate_limit?: array{ // Attempt windows of the ceremony routes: options and assert per client IP, register per account.
 *                 options?: array{
 *                     limit?: int|Param, // Default: 30
 *                     window?: int|Param, // Default: 300
 *                 },
 *                 assert?: array{
 *                     limit?: int|Param, // Default: 20
 *                     window?: int|Param, // Default: 300
 *                 },
 *                 register?: array{
 *                     limit?: int|Param, // Default: 10
 *                     window?: int|Param, // Default: 900
 *                 },
 *             },
 *             routes?: array{ // Paths and names of the WebAuthn routes (registered only with mode: enabled; login_* only with passwordless, mfa_* only with mfa and mfa.enabled).
 *                 login_options?: array{
 *                     path?: scalar|Param|null, // Default: "/login/webauthn/options"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_webauthn_login_options"
 *                 },
 *                 login_assert?: array{
 *                     path?: scalar|Param|null, // Default: "/login/webauthn/assert"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_webauthn_login_assert"
 *                 },
 *                 mfa_options?: array{
 *                     path?: scalar|Param|null, // Default: "/login/mfa/webauthn/options"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_webauthn_mfa_options"
 *                 },
 *                 mfa_assert?: array{
 *                     path?: scalar|Param|null, // Default: "/login/mfa/webauthn/assert"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_webauthn_mfa_assert"
 *                 },
 *                 account?: array{
 *                     path?: scalar|Param|null, // Default: "/account/webauthn"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_webauthn_account"
 *                 },
 *                 register_options?: array{
 *                     path?: scalar|Param|null, // Default: "/account/webauthn/register/options"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_webauthn_register_options"
 *                 },
 *                 register?: array{
 *                     path?: scalar|Param|null, // Default: "/account/webauthn/register"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_webauthn_register"
 *                 },
 *                 rename?: array{
 *                     path?: scalar|Param|null, // Default: "/account/webauthn/{id}/rename"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_webauthn_rename"
 *                 },
 *                 delete?: array{
 *                     path?: scalar|Param|null, // Default: "/account/webauthn/{id}/delete"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_webauthn_delete"
 *                 },
 *             },
 *         },
 *         saml?: array{ // SAML 2.0 Service Provider sign-in (2.10.0, requires onelogin/php-saml): SP metadata, signed AuthnRequest (HTTP-Redirect) and Assertion Consumer Service (HTTP-POST) per provider row (auth_kit_saml_provider). SP-initiated only. Off by default.
 *             mode?: "disabled"|"enabled"|Param, // disabled: no SAML service or route for this profile. // Default: "disabled"
 *             clock_skew?: int|Param, // Seconds of clock difference accepted on NotBefore / NotOnOrAfter / SessionNotOnOrAfter (0 to 180). // Default: 60
 *             request_lifetime?: int|Param, // Seconds a sign-in started here may take at the identity provider before its response is refused. // Default: 600
 *             start_rate_limit?: int|Param, // Sign-in starts per client IP and start_rate_window, through the attempt limiter; 0 disables. // Default: 20
 *             start_rate_window?: int|Param, // Window in seconds of start_rate_limit. // Default: 60
 *             routes?: array{ // Paths and names of the SAML routes (registered only with mode: enabled). Every path holds {provider}.
 *                 start?: array{
 *                     path?: scalar|Param|null, // Default: "/login/saml/{provider}"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_saml_login_start"
 *                 },
 *                 acs?: array{
 *                     path?: scalar|Param|null, // Default: "/login/saml/{provider}/acs"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_saml_acs"
 *                 },
 *                 metadata?: array{
 *                     path?: scalar|Param|null, // Default: "/saml/{provider}/metadata"
 *                     name?: scalar|Param|null, // Default: "nowo_auth_kit_saml_metadata"
 *                 },
 *             },
 *         },
 *         routes?: array{
 *             login?: array{
 *                 path?: scalar|Param|null, // Default: "/login"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_login"
 *             },
 *             logout?: array{
 *                 path?: scalar|Param|null, // Default: "/logout"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_logout"
 *                 methods?: list<scalar|Param|null>,
 *             },
 *             register?: array{
 *                 path?: scalar|Param|null, // Default: "/register"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_register"
 *             },
 *             reset_request?: array{
 *                 path?: scalar|Param|null, // Default: "/reset-password"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_reset_password_request"
 *             },
 *             reset_password?: array{
 *                 path?: scalar|Param|null, // Default: "/reset-password/reset/{token}"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_reset_password"
 *             },
 *             reset_password_code?: array{
 *                 path?: scalar|Param|null, // Default: "/reset-password/complete"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_reset_password_code"
 *             },
 *             magic_login_request?: array{
 *                 path?: scalar|Param|null, // Default: "/magic-login"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_magic_login_request"
 *             },
 *             magic_login_check?: array{
 *                 path?: scalar|Param|null, // Default: "/magic-login/check"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_magic_login_check"
 *             },
 *             magic_login_confirm?: array{
 *                 path?: scalar|Param|null, // Default: "/magic-login/confirm"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_magic_login_confirm"
 *             },
 *             social_login_start?: array{
 *                 path?: scalar|Param|null, // Default: "/login/social/{provider}"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_social_login_start"
 *             },
 *             social_login_check?: array{
 *                 path?: scalar|Param|null, // Default: "/login/social/{provider}/check"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_social_login_check"
 *             },
 *             qr_login_start?: array{
 *                 path?: scalar|Param|null, // Default: "/login/qr"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_qr_login_start"
 *             },
 *             qr_login_show?: array{
 *                 path?: scalar|Param|null, // Default: "/login/qr/{id}"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_qr_login_show"
 *             },
 *             qr_login_status?: array{
 *                 path?: scalar|Param|null, // Default: "/login/qr/{id}/status"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_qr_login_status"
 *             },
 *             qr_login_complete?: array{
 *                 path?: scalar|Param|null, // Default: "/login/qr/{id}/complete"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_qr_login_complete"
 *             },
 *             qr_login_approve?: array{
 *                 path?: scalar|Param|null, // Default: "/login/qr/{id}/approve"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_qr_login_approve"
 *             },
 *             qr_login_deny?: array{
 *                 path?: scalar|Param|null, // Default: "/login/qr/{id}/deny"
 *                 name?: scalar|Param|null, // Default: "nowo_auth_kit_qr_login_deny"
 *             },
 *         },
 *         firewall?: scalar|Param|null, // Symfony firewall name where form_login should point (documented for security.yaml). // Default: "main"
 *         login_success_route?: scalar|Param|null, // Route name after successful login. Null uses firewall default_target_path. // Default: null
 *         ...<string, mixed>
 *     }>,
 *     locale?: array{ // Auth route localization (2.0: the root default_locale / enabled_locales / locale_in_path keys are removed).
 *         in_path?: "never"|"always"|"both"|Param, // never: /login only. always: /{_locale}/login only. both: register both (see unlocalized). // Default: "never"
 *         default?: scalar|Param|null, // Default locale for prefixed routes and bare serve/redirect. // Default: "en"
 *         enabled?: list<scalar|Param|null>,
 *         unlocalized?: "serve"|"redirect"|Param, // When in_path=both: serve bare URLs with default locale, or redirect to /{default}/… // Default: "redirect"
 *         unlocalized_route_suffix?: scalar|Param|null, // When in_path=both: suffix appended to each route name for its bare (unlocalized) twin, e.g. ".default" names it "<route>.default". // Default: "_unlocalized"
 *         localized_logout_redirect?: bool|Param, // 1.32.2, opt-in. When in_path=both and unlocalized=serve: redirect /{_locale}/logout to the bare logout URL (query string kept) so a firewall whose logout.path is the bare twin intercepts both. // Default: false
 *     },
 *     ...<string, mixed>
 * }
 * @psalm-type NowoUserKitConfig = array{
 *     default_profile?: scalar|Param|null, // Profile name used when no profile is specified explicitly. // Default: "default"
 *     profiles?: array<string, array{ // Default: []
 *         user_class?: scalar|Param|null, // FQCN of the application user entity for this profile. // Default: null
 *         account_status?: array{
 *             enabled?: bool|Param, // Register AccountStatusUserChecker for this profile when true. // Default: true
 *             field?: scalar|Param|null, // Default: "enabled"
 *             invalidate_sessions_on_disable?: bool|Param, // Default: false
 *         },
 *         last_activity?: array{
 *             enabled?: bool|Param, // Default: false
 *             field?: scalar|Param|null, // Default: "lastActivityAt"
 *             online_threshold?: int|Param, // Default: 300
 *             update_throttle?: int|Param, // Default: 30
 *         },
 *     }>,
 *     twig?: bool|Param, // Register the user_is_online and user_ui_html_attributes Twig helpers when Twig is installed. // Default: true
 *     conflict_response?: array{ // Answer to a UserKit lock conflict (deadlock, lock wait timeout, serialization failure, a lock UserKit waits for): 409 + Retry-After + X-Conflict-Code: CONFLICT_001, or CONFLICT_002 without Retry-After when part of the request was committed.
 *         status?: null|409|503|Param, // 409 or 503 (the 1.20 status). Null: nowo_transaction_doctrine.conflict_response.status when NowoTransactionDoctrineBundle is registered, else 409. // Default: null
 *         retry_after?: int|Param, // Retry-After seconds of a CONFLICT_001 answer. Null: nowo_transaction_doctrine.conflict_response.retry_after when NowoTransactionDoctrineBundle is registered, else 1. // Default: null
 *         platform_answer?: null|true|false|Param, // true: answer with the platform conflict answer of nowo-tech/transaction-doctrine (JSON {"error", "code", "message"} or the "try again" page); false: your application's error rendering (with X-Conflict-Code). Null (auto): the platform answer only when nowo_transaction_doctrine.conflict_response.map_transient_failures is true. // Default: null
 *     },
 *     personal_data?: array{ // GDPR self-service SPI: PersonalDataExporter / PersonalDataEraser and their tagged providers, erasers and guards.
 *         enabled?: bool|Param, // Register the exporter, the eraser and autoconfigure the provider / eraser / guard interfaces. // Default: false
 *         schema?: scalar|Param|null, // Value of the "schema" key of the export document. // Default: "nowo-user-kit/personal-data"
 *         version?: int|Param, // Value of the "version" key of the export document (bump it when the document shape changes). // Default: 1
 *         builtin_providers?: bool|Param, // Register the account_status, last_activity, ui_preferences and product_tour export sections. // Default: true
 *         builtin_erasers?: bool|Param, // Register the last_activity, ui_preferences and product_tour erasers. // Default: true
 *     },
 *     sessions?: array{ // Session registry: one row per signed-in session (list, revoke one / others / all, concurrent-session limit). Off by default.
 *         enabled?: bool|Param, // Register the registry, its request / login / logout listeners and the purge command (needs the user_kit_session table). // Default: false
 *         hash_secret?: scalar|Param|null, // HMAC key of the stored session id hashes (and of the "hash" IP mode). After a change, each row is re-keyed on the next request of its session. // Default: "%kernel.secret%"
 *         idle_lifetime?: int|Param, // Seconds after which an idle session is expired (keep it >= framework.session.gc_maxlifetime). Expired sessions are signed out and purged. // Default: 86400
 *         touch_interval?: int|Param, // Write last_seen_at at most once per this many seconds per session. // Default: 300
 *         remember_me_cookies?: list<scalar|Param|null>,
 *         flash?: bool|Param, // Add a "You were signed out because…" warning flash to the browser of a revoked session. // Default: true
 *         remember_me_epoch?: array{ // Per-user remember-me epoch: revokeAll / revokeOthers refuse every remember-me cookie issued before them (built-in signature and persistent handlers). Off by default.
 *             enabled?: bool|Param, // Bump the epoch on revokeAll / revokeOthers and check it on remember-me sign-in (needs the user_kit_session_epoch table, or store). // Default: false
 *             store?: scalar|Param|null, // Service id implementing Sessions\Epoch\SessionEpochStoreInterface (null = the bundle table user_kit_session_epoch). // Default: null
 *         },
 *         early_check?: array{
 *             json_response?: bool|Param, // XHR / Accept: application/json requests of a revoked, missing or idle session get 401 {"error":"session_signed_out"} from the early check instead of going on as a guest. // Default: false
 *         },
 *         purge?: array{
 *             revoked_retention?: int|Param, // Seconds a revoked row is kept by sessions:purge (null = like the other rows: idle_lifetime + touch_interval after its last activity). // Default: null
 *         },
 *         owner?: array{ // Who a session belongs to (registry rows, remember-me epoch, revocations).
 *             resolver?: scalar|Param|null, // Service id implementing Sessions\Owner\SessionOwnerResolverInterface (null = Doctrine root class + id, else class + user identifier). The security user and the entity the Doctrine listeners see must resolve to the same owner. // Default: null
 *             on_unresolved?: "log"|"exception"|Param, // A revocation (revoke*, forgetUser, password_change, user_removal, account disabled) for a user without owner: log a warning, or throw UnresolvedSessionOwnerException. // Default: "log"
 *         },
 *         user_removal?: array{
 *             delete_sessions?: bool|Param, // Delete the registry rows (and remember-me epoch) of a profile user removed through Doctrine (the table has no foreign key). // Default: false
 *         },
 *         revocation?: array{
 *             store?: "database"|"cache"|Param, // database: one indexed query per signed-in request, works everywhere. cache: no query; needs a pool shared by every web server (cache_pool); touch_interval is then the worst-case revocation delay. // Default: "database"
 *             cache_pool?: scalar|Param|null, // PSR-6 pool service id of the "cache" store, shared by every web server (e.g. a Redis or Memcached pool). Required with store: cache; per-server pools (filesystem, array, APCu, PHP files) are refused. // Default: null
 *         },
 *         client?: array{ // What is kept about the client (data minimisation).
 *             user_agent?: "label"|"none"|Param, // label: browser and OS names only (no versions, no raw user agent). none: nothing. // Default: "label"
 *             ip?: "truncate"|"hash"|"none"|Param, // truncate: the network (ipv4_prefix / ipv6_prefix). hash: keyed HMAC of that network (not shown). none: nothing. // Default: "truncate"
 *             ipv4_prefix?: 8|16|24|Param, // Default: 24
 *             ipv6_prefix?: 8|16|24|32|40|48|56|64|Param, // Default: 48
 *             device_id_resolver?: scalar|Param|null, // Service id implementing Sessions\Client\DeviceIdProviderInterface (or the deprecated DeviceIdResolverInterface): optional device id per session. // Default: null
 *             context_attributes?: list<scalar|Param|null>,
 *         },
 *         limit?: array{ // Concurrent-session limit applied at sign-in.
 *             max_sessions?: int|Param, // Live sessions a user may hold at once (null = unlimited). // Default: null
 *             policy?: "evict_oldest"|"reject_new"|Param, // evict_oldest: sign the least recently active sessions out. reject_new: refuse the sign-in. // Default: "evict_oldest"
 *             max_trusted_devices?: int|Param, // Trusted devices a user may keep (null = unlimited). Not enforced by the bundle: carried in SessionLimit for the host that keeps trusted devices. // Default: null
 *             resolver?: scalar|Param|null, // Service id implementing Sessions\Limit\SessionLimitResolverInterface (per-user limits); replaces max_sessions / policy / max_trusted_devices. // Default: null
 *         },
 *         password_change?: array{
 *             revoke_sessions?: bool|Param, // Sign out the other sessions of a profile user whose password field changes (Doctrine preUpdate). // Default: true
 *             field?: scalar|Param|null, // Mapped password field of the profile user classes. // Default: "password"
 *         },
 *         doctrine?: array{
 *             table_prefix?: scalar|Param|null, // Prefix of the bundle table and index names (e.g. "app_" → app_user_kit_session). // Default: ""
 *             entity_manager?: scalar|Param|null, // Entity manager that maps the registry entity (null = the default one). // Default: null
 *             exact_owner_collation?: bool|Param, // The owner columns (user_type, user_id) already carry a binary NO PAD collation: the session list skips its candidate scan and costs one query instead of two. Turn it on only after the ALTER of UPGRADING; the PHP re-check still runs, so a folding column signs the user out instead of matching a look-alike. // Default: false
 *         },
 *         web_ui?: array{ // Session pages (UiKit list scaffold, FormKit CSRF-only actions). Mount them with the nowo_user_kit_sessions route loader.
 *             enabled?: bool|Param, // Register the "My sessions" and administration pages (needs Twig, UiKit, FormKit and form CSRF). // Default: false
 *             path_prefix?: scalar|Param|null, // URL prefix of "My sessions" (a signed-in area of the firewall). // Default: "/account/sessions"
 *             admin?: bool|Param, // Register the administration page of the sessions of a user. // Default: true
 *             admin_path_prefix?: scalar|Param|null, // URL prefix of the administration page; protect it with security.access_control in the host. // Default: "/admin/user-sessions"
 *             layout_template?: scalar|Param|null, // Layout the pages extend (null = nowo_ui_kit.layouts.admin). // Default: null
 *             templates?: array{ // Per-page template overrides: index, admin.
 *                 index?: scalar|Param|null, // Default: null
 *                 admin?: scalar|Param|null, // Default: null
 *             },
 *         },
 *         security?: array{ // REQ-UI-002 access to the session pages.
 *             access_roles?: list<scalar|Param|null>,
 *             manage_roles?: list<scalar|Param|null>,
 *             access_checker?: scalar|Param|null, // Service id implementing Sessions\Security\SessionsAccessCheckerInterface (replaces the role checks). // Default: null
 *             allow_unauthenticated?: bool|Param, // DEV / DEMO only (refused unless kernel.debug): skip the role checks. // Default: false
 *         },
 *     },
 *     owner_images?: array{ // Owner images (1.18): one square image per subject and kind — profile pictures, organization logos. Off by default; the default storage needs nowo-tech/storage-kit-bundle 1.6+.
 *         enabled?: bool|Param, // Default: false
 *         kinds?: array<string, array{ // Default: {"avatar":{"subject":"user","read":"authenticated","shape":"circle"}}
 *             subject?: "user"|"other"|Param, // Default: "other"
 *             read?: "public"|"authenticated"|"host"|Param, // Default: "authenticated"
 *             shape?: "circle"|"square"|Param, // Default: "square"
 *             pointer?: array{ // 1.20, with pointer_store: column: the column of the owner's row that holds this kind's image id. entity: the root Doctrine entity; field: its field for the file id; subject_field: its field that holds the subject id (null: the identifier).
 *                 entity?: scalar|Param|null,
 *                 field?: scalar|Param|null,
 *                 subject_field?: scalar|Param|null, // Default: null
 *             },
 *         }>,
 *         user_class?: scalar|Param|null, // The user class (or interface) whose Doctrine identifier (else user identifier) is the subject id of its users (null: the user_class of the only profile; with several profiles none, so set it). Users of any other class get no subject id unless they implement OwnerImageSubjectInterface, so two user classes sharing an id never share an image. // Default: null
 *         avatar_kind?: scalar|Param|null, // Kind shown by the Twig function user_avatar() (a "user" kind; a name that is not configured shows the initials only). // Default: "avatar"
 *         access?: scalar|Param|null, // Service id of your OwnerImageAccessInterface (null: DefaultOwnerImageAccess — users change their own image, "other" kinds nobody). // Default: null
 *         pointer_store?: scalar|Param|null, // Service id of your OwnerImagePointerStoreInterface (null: the bundle table user_kit_owner_image; 1.20 "column": a column of the owner's row, set kinds.*.pointer). // Default: null
 *         audit?: bool|array{ // 1.20: AuditKit action log rows (by ids) for uploaded / replaced / removed images. Needs nowo-tech/audit-kit-bundle with nowo_audit_kit.action_log enabled. "audit: true" enables it.
 *             enabled?: bool|Param, // Resolved at compile time // Default: false
 *             user_id_field?: scalar|Param|null, // Action log of user relations (AbstractActionLog) only: the user field that holds the owner image subject id when it is not the identifier (e.g. uuid). Null: subject ids are the identifiers. // Default: null
 *             actions?: array{ // Actions recorded for every kind ({kind} is replaced by the kind name; at most 48 characters).
 *                 uploaded?: scalar|Param|null, // Default: "owner_image.uploaded"
 *                 replaced?: scalar|Param|null, // Default: "owner_image.replaced"
 *                 removed?: scalar|Param|null, // Default: "owner_image.removed"
 *             },
 *             kinds?: array<string, array{ // Default: []
 *                 uploaded?: scalar|Param|null, // Default: null
 *                 replaced?: scalar|Param|null, // Default: null
 *                 removed?: scalar|Param|null, // Default: null
 *             }>,
 *         },
 *         storage?: scalar|Param|null, // Service id of your OwnerImageStorageInterface (null: StorageKitBundle 1.6+). // Default: null
 *         doctrine?: array{
 *             entity_manager?: scalar|Param|null, // Entity manager that maps the user_kit_owner_image table (null: the default one). // Default: null
 *         },
 *         twig?: array{
 *             sizes?: array<string, int|Param>,
 *         },
 *     },
 *     ...<string, mixed>
 * }
 * @psalm-type NowoDoctrineEncryptConfig = array{
 *     encrypted_fields?: array<string, array{ // Default: []
 *         properties?: array<string, scalar|Param|null>,
 *         embedded?: Param|string|list<scalar|Param|null>,
 *     }>,
 *     property_access?: "auto"|"reflection"|Param, // How the listener reads and writes encrypted properties: "auto" (default) = getter/one-argument setter when there is one, reflection otherwise; "reflection" = always reflection, so domain setters never receive ciphertext during a flush. // Default: "auto"
 *     dbal_types?: bool|Param, // Register the encrypted DBAL types (encrypted_string, encrypted_text, encrypted_json, plus "<type>.<profile>" per profile) in DoctrineBundle. Encryption then happens in the DBAL conversion, without the listener or setters, and works with any mapping driver. Same ciphertext format and keys as #[Encrypted]. // Default: false
 *     connections?: Param|string|list<scalar|Param|null>,
 *     closed_manager_recovery?: bool|array{ // Reset, at the next main request, an entity manager left closed by a failed flush (its identity map still holds re-encrypted entities; needed when the kernel is not reset between requests, e.g. FrankenPHP worker mode). Only the managers the bundle encrypts for are reset, never another manager of the host.
 *         enabled?: bool|Param, // Resolved at compile time // Default: true
 *         entity_managers?: Param|string|list<scalar|Param|null>,
 *     },
 *     default_profile?: scalar|Param|null, // Profile name to use when #[Encrypted] has no alias or uses "default". // Default: "default"
 *     on_decrypt_failure?: "keep"|"null"|"throw"|Param, // What an #[Encrypted] property gets when its stored value cannot be decrypted (wrong or rotated key, corrupted ciphertext): "keep" = the raw ciphertext (2.x default, callers may take it for the secret), "null" = null (recommended; the stored ciphertext is written back unchanged on flush), "throw" = DecryptionFailedException (recommended). A warning is logged for "keep" and "null". // Default: "keep"
 *     generate_missing_key?: bool|Param|null, // Whether the Halite / Defuse encryptors may create a missing key file on first use. null (default) = only when kernel.debug is true; outside debug a missing key file is an error (a wrong path or a lost volume would otherwise encrypt new data with a throwaway key). Create keys explicitly with doctrine:encrypt:generate-secret-key. // Default: null
 *     batch_size?: int|Param, // Default batch size for doctrine:decrypt:database and doctrine:encrypt:database (raw SQL). Overridable per run via the batchSize argument. // Default: 5
 *     secret_permissions?: array{ // Filesystem hardening for file-based keys: creates missing key directories with directory_mode and chmods key files to file_mode (console: every command; HTTP: at most once per http_check_interval seconds per worker).
 *         enabled?: bool|Param, // Default: true
 *         directory_mode?: int|Param, // Mode for key directories created by the bundle (octal string "0770" or "0700", or integer). Existing directories are not changed. // Default: 504
 *         file_mode?: int|Param, // Mode enforced on key files (octal string "0600" or integer). // Default: 384
 *         http_check_interval?: int|Param, // Seconds between HTTP checks per worker (0 = every main request). // Default: 60
 *     },
 *     profiles?: array<string, array{ // Default: []
 *         encryptor_class?: scalar|Param|null, // Default: "Halite"
 *         secret_directory_path?: scalar|Param|null, // Directory for the key file. Required unless secret_key_env_var is set. // Default: null
 *         secret_key_filename?: scalar|Param|null, // Optional custom key filename (e.g. .my_app.key). Only used when secret_directory_path is set. // Default: null
 *         secret_key_env_var?: scalar|Param|null, // Key content from env: use %env(APP_ENCRYPT_KEY)% so Symfony resolves it at config load and the bundle receives the value. When set, secret_directory_path and secret_key_filename are not allowed. // Default: null
 *         ...<string, mixed>
 *     }>,
 *     ...<string, mixed>
 * }
 * @psalm-type UxIconsConfig = array{
 *     icon_dir?: scalar|Param|null, // The local directory where icons are stored. // Default: "%kernel.project_dir%/assets/icons"
 *     default_icon_attributes?: array<string, scalar|Param|null>,
 *     icon_sets?: array<string, array{ // the icon set prefix (e.g. "acme") // Default: []
 *         path?: scalar|Param|null, // The local icon set directory path. (cannot be used with 'alias')
 *         alias?: scalar|Param|null, // The remote icon set identifier. (cannot be used with 'path')
 *         icon_attributes?: array<string, scalar|Param|null>,
 *         suffixes?: array<string, array{ // The suffix name (e.g. "solid", "20-solid") // Default: []
 *             icon_attributes?: array<string, scalar|Param|null>,
 *         }>,
 *     }>,
 *     aliases?: array<string, string|Param>,
 *     iconify?: bool|array{ // Configuration for the remote icon service.
 *         enabled?: bool|Param, // Resolved at compile time // Default: true
 *         on_demand?: bool|Param, // Whether to download icons "on demand". // Default: true
 *         auto_lock?: bool|Param, // Persist "on demand" icons to the local icon directory (see "icon_dir"). Recommended in dev only. Requires "on_demand" to be enabled. // Default: false
 *         endpoint?: scalar|Param|null, // The endpoint for the Iconify icons API. // Default: "https://api.iconify.design"
 *     },
 *     ignore_not_found?: bool|Param, // Ignore error when an icon is not found. Set to 'true' to fail silently. // Default: false
 * }
 * @psalm-type NowoHotReloadConfig = array{
 *     enabled?: bool|Param, // Master switch. When false, nothing is injected even if FRANKENPHP_HOT_RELOAD is set. // Default: true
 *     auto_inject?: bool|Param, // When true, HotReloadResponseSubscriber injects assets into HTML responses. // Default: true
 *     ignore_path_prefixes?: list<scalar|Param|null>,
 *     client_mode?: "cdn"|"visibility"|"shared_worker"|"always"|Param, // Browser Mercure client strategy: cdn (default ESM), visibility (SSE while tab visible), shared_worker (one SSE for all tabs), always (SSE per tab). // Default: "cdn"
 *     require_frankenphp_env?: bool|Param, // When true (default), inject only if FRANKENPHP_HOT_RELOAD is set or mercure_url is configured. // Default: true
 *     allow_production?: bool|Param, // When false (default), enabling this bundle in the prod environment raises InvalidConfigurationException. // Default: false
 *     mercure_url?: scalar|Param|null, // Optional Mercure hub URL. When null, uses $_SERVER['FRANKENPHP_HOT_RELOAD'] when present. // Default: null
 *     idiomorph?: bool|Param, // When true, include Idiomorph for DOM morphing instead of a full page reload. // Default: true
 *     idiomorph_script_url?: scalar|Param|null, // URL of the Idiomorph script (classic script tag). Prefer a version-pinned CDN URL. // Default: "https://cdn.jsdelivr.net/npm/idiomorph@0.7.4"
 *     hot_reload_script_url?: scalar|Param|null, // URL of the frankenphp-hot-reload ESM module. Prefer a version-pinned CDN URL. // Default: "https://cdn.jsdelivr.net/npm/frankenphp-hot-reload@1.0.1/+esm"
 *     preserve_selectors?: list<scalar|Param|null>,
 *     preserve_observe?: bool|Param, // When true, the preserve boot script also uses MutationObserver for late-injected toolbar nodes. // Default: true
 *     csp_nonce_request_attribute?: scalar|Param|null, // Request attribute name that holds the CSP nonce (e.g. "_csp_nonce"). Applied to the inline preserve boot script. // Default: null
 *     csp_augment_script_src?: bool|Param, // When true, append CDN hosts to an existing Content-Security-Policy script-src on the response after injection. // Default: true
 *     csp_script_src_hosts?: list<scalar|Param|null>,
 * }
 * @psalm-type NowoTwigInspectorConfig = array{
 *     enabled_extensions?: list<scalar|Param|null>,
 *     excluded_templates?: list<scalar|Param|null>,
 *     excluded_blocks?: list<scalar|Param|null>,
 *     enable_metrics?: bool|Param, // Enable collection of template usage metrics in DataCollector // Default: true
 *     inject_on_sub_requests?: bool|Param, // When true, inject comments also during sub-requests (e.g. when main content is rendered as fragment). Enable if all templates show "sub-request" and none get inspected. // Default: false
 *     cookie_name?: scalar|Param|null, // Name of the cookie used to enable/disable the inspector // Default: "twig_inspector_is_active"
 *     max_injection_depth?: int|Param, // Maximum nesting depth for comment injection (0 = unlimited). Reduces overhead on very deep template trees. // Default: 0
 *     excluded_templates_regex?: list<scalar|Param|null>,
 *     excluded_templates_prefixes?: list<scalar|Param|null>,
 *     excluded_blocks_regex?: list<scalar|Param|null>,
 *     overlay_theme?: scalar|Param|null, // Overlay theme: "light", "dark", or "auto" (follow system preference). // Default: "light"
 *     overlay_compact?: bool|Param, // Use compact tooltip style for the overlay. // Default: false
 *     reduced_motion?: bool|Param, // Respect reduced motion (accessibility). When true or system prefers-reduced-motion, animations are minimized. // Default: false
 *     keyboard_shortcut?: scalar|Param|null, // Keyboard shortcut to toggle inspector (e.g. "Ctrl+Shift+T"). Empty to disable. // Default: "Ctrl+Shift+T"
 * }
 * @psalm-type WebProfilerConfig = array{
 *     toolbar?: bool|array{ // Profiler toolbar configuration
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *         ajax_replace?: bool|Param, // Replace toolbar on AJAX requests // Default: false
 *     },
 *     intercept_redirects?: bool|Param, // Resolved at compile time // Default: false
 *     excluded_ajax_paths?: scalar|Param|null, // Default: "^/((index|app(_[\\w]+)?)\\.php/)?_wdt"
 * }
 * @psalm-type DebugConfig = array{
 *     max_items?: int|Param, // Max number of displayed items past the first level, -1 means no limit. // Default: 2500
 *     min_depth?: int|Param, // Minimum tree depth to clone all the items, 1 is default. // Default: 1
 *     max_string_length?: int|Param, // Max length of displayed strings, -1 means no limit. // Default: -1
 *     dump_destination?: scalar|Param|null, // A stream URL where dumps should be written to. // Resolved at compile time // Default: null
 *     theme?: "dark"|"light"|Param, // Changes the color of the dump() output when rendered directly on the templating. "dark" (default) or "light". // Default: "dark"
 * }
 * @psalm-type NowoPasswordToggleConfig = array{
 *     toggle?: bool|Param, // Enable/disable toggle functionality by default // Default: true
 *     visible_icon?: scalar|Param|null, // Icon when password is hidden (default) // Default: "tabler:eye-off"
 *     hidden_icon?: scalar|Param|null, // Icon when password is visible (default) // Default: "tabler:eye"
 *     visible_label?: scalar|Param|null, // Label when password is hidden (default) // Default: "Show"
 *     hidden_label?: scalar|Param|null, // Label when password is visible (default) // Default: "Hide"
 *     button_classes?: list<scalar|Param|null>,
 *     toggle_container_classes?: list<scalar|Param|null>,
 *     use_toggle_form_theme?: bool|Param, // Use the bundle's form theme for rendering (default) // Default: true
 *     always_empty?: bool|Param, // Always render empty value (default) // Default: true
 *     trim?: bool|Param, // Trim whitespace (default) // Default: false
 *     javascript?: "web_component"|"stimulus"|"none"|Param, // How the toggle behaviour is attached (all CSP-safe, no inline handlers): "web_component" = widget emits one <script src> for nowo-password-toggle.js (with the CSP nonce); "stimulus" = no script tag, renders data-controller/data-action for the shipped Stimulus controller; "none" = no script tag, the host loads nowo-password-toggle.js itself. // Default: "web_component"
 *     stimulus_controller?: scalar|Param|null, // Stimulus controller identifier used when javascript is "stimulus". // Default: "nowo-password-toggle"
 *     csp_nonce_attribute?: scalar|Param|null, // Request attribute holding the CSP nonce; added as nonce="..." to the <script> the widget emits. Empty string disables. // Default: "csp_nonce"
 *     extend_core_password_type?: bool|Param, // 2.7: also give Symfony's own PasswordType (and RepeatedType of it) the toggle, through a form type extension. Off by default (BC); a field opts out with toggle: false. // Default: false
 *     translation_domain?: scalar|Param|null, // 2.7: translation domain of visible_label / hidden_label (null = printed as is). The bundle ships "NowoPasswordToggleBundle" (keys show / hide and Show / Hide, 7 locales). // Default: null
 *     invalid_message?: scalar|Param|null, // Invalid message (default) // Default: "The password is invalid."
 * }
 * @psalm-type NowoOtpInputConfig = array{
 *     length?: int|Param, // Default: 6
 *     numeric_only?: bool|Param, // Default: true
 *     uppercase?: bool|Param, // Default: true
 *     form_theme?: "form_div_layout.html.twig"|"form_table_layout.html.twig"|"bootstrap_5_layout.html.twig"|"bootstrap_5_horizontal_layout.html.twig"|"bootstrap_4_layout.html.twig"|"bootstrap_4_horizontal_layout.html.twig"|"bootstrap_3_layout.html.twig"|"bootstrap_3_horizontal_layout.html.twig"|"foundation_5_layout.html.twig"|"foundation_6_layout.html.twig"|"tailwind_2_layout.html.twig"|Param, // Default: "form_div_layout.html.twig"
 * }
 * @psalm-type TwigExtraConfig = array{
 *     cache?: bool|array{
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *     },
 *     html?: bool|array{
 *         enabled?: bool|Param, // Resolved at compile time // Default: true
 *     },
 *     markdown?: bool|array{
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *     },
 *     intl?: bool|array{
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *     },
 *     cssinliner?: bool|array{
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *     },
 *     inky?: bool|array{
 *         enabled?: bool|Param, // Resolved at compile time // Default: false
 *     },
 *     string?: bool|array{
 *         enabled?: bool|Param, // Resolved at compile time // Default: true
 *     },
 *     commonmark?: array{
 *         renderer?: array{ // Array of options for rendering HTML.
 *             block_separator?: scalar|Param|null,
 *             inner_separator?: scalar|Param|null,
 *             soft_break?: scalar|Param|null,
 *         },
 *         html_input?: "strip"|"allow"|"escape"|Param, // How to handle HTML input.
 *         allow_unsafe_links?: bool|Param, // Remove risky link and image URLs by setting this to false. // Default: true
 *         max_nesting_level?: int|Param, // The maximum nesting level for blocks. // Default: 9223372036854775807
 *         max_delimiters_per_line?: int|Param, // The maximum number of strong/emphasis delimiters per line. // Default: 9223372036854775807
 *         slug_normalizer?: array{ // Array of options for configuring how URL-safe slugs are created.
 *             instance?: mixed,
 *             max_length?: int|Param, // Default: 255
 *             unique?: mixed,
 *         },
 *         commonmark?: array{ // Array of options for configuring the CommonMark core extension.
 *             enable_em?: bool|Param, // Default: true
 *             enable_strong?: bool|Param, // Default: true
 *             use_asterisk?: bool|Param, // Default: true
 *             use_underscore?: bool|Param, // Default: true
 *             unordered_list_markers?: list<scalar|Param|null>,
 *         },
 *         ...<string, mixed>
 *     },
 * }
 * @psalm-type ConfigType = array{
 *     imports?: ImportsConfig,
 *     parameters?: ParametersConfig,
 *     services?: ServicesConfig,
 *     nowo_form_kit?: NowoFormKitConfig,
 *     router?: RouterConfig,
 *     cache?: CacheConfig,
 *     asset?: AssetConfig,
 *     serializer?: SerializerConfig,
 *     validation?: ValidationConfig,
 *     translation?: TranslationConfig,
 *     lock?: LockConfig,
 *     type_info?: TypeInfoConfig,
 *     property_access?: PropertyAccessConfig,
 *     property_info?: PropertyInfoConfig,
 *     uid?: UidConfig,
 *     http_client?: HttpClientConfig,
 *     framework?: FrameworkConfig,
 *     doctrine?: DoctrineConfig,
 *     doctrine_migrations?: DoctrineMigrationsConfig,
 *     security?: SecurityConfig,
 *     twig?: TwigConfig,
 *     nowo_ui_kit?: NowoUiKitConfig,
 *     nowo_auth_kit?: NowoAuthKitConfig,
 *     nowo_user_kit?: NowoUserKitConfig,
 *     nowo_doctrine_encrypt?: NowoDoctrineEncryptConfig,
 *     ux_icons?: UxIconsConfig,
 *     nowo_password_toggle?: NowoPasswordToggleConfig,
 *     nowo_otp_input?: NowoOtpInputConfig,
 *     twig_extra?: TwigExtraConfig,
 *     "when@dev"?: array{
 *         imports?: ImportsConfig,
 *         parameters?: ParametersConfig,
 *         services?: ServicesConfig,
 *         nowo_form_kit?: NowoFormKitConfig,
 *         router?: RouterConfig,
 *         cache?: CacheConfig,
 *         asset?: AssetConfig,
 *         serializer?: SerializerConfig,
 *         validation?: ValidationConfig,
 *         translation?: TranslationConfig,
 *         lock?: LockConfig,
 *         type_info?: TypeInfoConfig,
 *         property_access?: PropertyAccessConfig,
 *         property_info?: PropertyInfoConfig,
 *         uid?: UidConfig,
 *         http_client?: HttpClientConfig,
 *         framework?: FrameworkConfig,
 *         doctrine?: DoctrineConfig,
 *         doctrine_migrations?: DoctrineMigrationsConfig,
 *         security?: SecurityConfig,
 *         twig?: TwigConfig,
 *         nowo_ui_kit?: NowoUiKitConfig,
 *         nowo_auth_kit?: NowoAuthKitConfig,
 *         nowo_user_kit?: NowoUserKitConfig,
 *         nowo_doctrine_encrypt?: NowoDoctrineEncryptConfig,
 *         ux_icons?: UxIconsConfig,
 *         nowo_hot_reload?: NowoHotReloadConfig,
 *         nowo_twig_inspector?: NowoTwigInspectorConfig,
 *         web_profiler?: WebProfilerConfig,
 *         debug?: DebugConfig,
 *         nowo_password_toggle?: NowoPasswordToggleConfig,
 *         nowo_otp_input?: NowoOtpInputConfig,
 *         twig_extra?: TwigExtraConfig,
 *     },
 *     "when@prod"?: array{
 *         imports?: ImportsConfig,
 *         parameters?: ParametersConfig,
 *         services?: ServicesConfig,
 *         nowo_form_kit?: NowoFormKitConfig,
 *         router?: RouterConfig,
 *         cache?: CacheConfig,
 *         asset?: AssetConfig,
 *         serializer?: SerializerConfig,
 *         validation?: ValidationConfig,
 *         translation?: TranslationConfig,
 *         lock?: LockConfig,
 *         type_info?: TypeInfoConfig,
 *         property_access?: PropertyAccessConfig,
 *         property_info?: PropertyInfoConfig,
 *         uid?: UidConfig,
 *         http_client?: HttpClientConfig,
 *         framework?: FrameworkConfig,
 *         doctrine?: DoctrineConfig,
 *         doctrine_migrations?: DoctrineMigrationsConfig,
 *         security?: SecurityConfig,
 *         twig?: TwigConfig,
 *         nowo_ui_kit?: NowoUiKitConfig,
 *         nowo_auth_kit?: NowoAuthKitConfig,
 *         nowo_user_kit?: NowoUserKitConfig,
 *         nowo_doctrine_encrypt?: NowoDoctrineEncryptConfig,
 *         ux_icons?: UxIconsConfig,
 *         nowo_password_toggle?: NowoPasswordToggleConfig,
 *         nowo_otp_input?: NowoOtpInputConfig,
 *         twig_extra?: TwigExtraConfig,
 *     },
 *     "when@test"?: array{
 *         imports?: ImportsConfig,
 *         parameters?: ParametersConfig,
 *         services?: ServicesConfig,
 *         nowo_form_kit?: NowoFormKitConfig,
 *         router?: RouterConfig,
 *         cache?: CacheConfig,
 *         asset?: AssetConfig,
 *         serializer?: SerializerConfig,
 *         validation?: ValidationConfig,
 *         translation?: TranslationConfig,
 *         lock?: LockConfig,
 *         type_info?: TypeInfoConfig,
 *         property_access?: PropertyAccessConfig,
 *         property_info?: PropertyInfoConfig,
 *         uid?: UidConfig,
 *         http_client?: HttpClientConfig,
 *         framework?: FrameworkConfig,
 *         doctrine?: DoctrineConfig,
 *         doctrine_migrations?: DoctrineMigrationsConfig,
 *         security?: SecurityConfig,
 *         twig?: TwigConfig,
 *         nowo_ui_kit?: NowoUiKitConfig,
 *         nowo_auth_kit?: NowoAuthKitConfig,
 *         nowo_user_kit?: NowoUserKitConfig,
 *         nowo_doctrine_encrypt?: NowoDoctrineEncryptConfig,
 *         ux_icons?: UxIconsConfig,
 *         nowo_hot_reload?: NowoHotReloadConfig,
 *         nowo_twig_inspector?: NowoTwigInspectorConfig,
 *         web_profiler?: WebProfilerConfig,
 *         nowo_password_toggle?: NowoPasswordToggleConfig,
 *         nowo_otp_input?: NowoOtpInputConfig,
 *         twig_extra?: TwigExtraConfig,
 *     },
 *     ...<string, ExtensionType|array{ // extra keys must follow the when@%env% pattern or match an extension alias
 *         imports?: ImportsConfig,
 *         parameters?: ParametersConfig,
 *         services?: ServicesConfig,
 *         ...<string, ExtensionType>,
 *     }>
 * }
 */
final class App
{
    /**
     * @param ConfigType $config
     *
     * @psalm-return ConfigType
     */
    public static function config(array $config): array
    {
        /** @var ConfigType $config */
        $config = AppReference::config($config);

        return $config;
    }
}

namespace Symfony\Component\Routing\Loader\Configurator;

/**
 * This class provides array-shapes for configuring the routes of an application.
 *
 * Example:
 *
 *     ```php
 *     // config/routes.php
 *     namespace Symfony\Component\Routing\Loader\Configurator;
 *
 *     return Routes::config([
 *         'controllers' => [
 *             'resource' => 'routing.controllers',
 *         ],
 *     ]);
 *     ```
 *
 * @psalm-type RouteConfig = array{
 *     path: string|array<string,string>,
 *     controller?: string,
 *     template?: string,
 *     redirect_to_route?: string,
 *     redirect_to?: string,
 *     methods?: string|list<string>,
 *     requirements?: array<string,string>,
 *     defaults?: array<string,mixed>,
 *     options?: array<string,mixed>,
 *     host?: string|array<string,string>,
 *     schemes?: string|list<string>,
 *     condition?: string,
 *     add_condition?: string,
 *     locale?: string,
 *     format?: string,
 *     utf8?: bool,
 *     stateless?: bool,
 *     firewall?: string,
 * }
 * @psalm-type ImportConfig = array{
 *     resource: string,
 *     type?: string,
 *     exclude?: string|list<string>,
 *     prefix?: string|array<string,string>,
 *     name_prefix?: string,
 *     trailing_slash_on_root?: bool,
 *     controller?: string,
 *     methods?: string|list<string>,
 *     requirements?: array<string,string>,
 *     defaults?: array<string,mixed>,
 *     options?: array<string,mixed>,
 *     host?: string|array<string,string>,
 *     schemes?: string|list<string>,
 *     condition?: string,
 *     add_condition?: string,
 *     locale?: string,
 *     format?: string,
 *     utf8?: bool,
 *     stateless?: bool,
 *     firewall?: string,
 * }
 * @psalm-type AliasConfig = array{
 *     alias: string,
 *     deprecated?: array{package:string, version:string, message?:string},
 * }
 * @psalm-type RoutesConfig = array{
 *     "when@dev"?: array<string, RouteConfig|ImportConfig|AliasConfig>,
 *     "when@prod"?: array<string, RouteConfig|ImportConfig|AliasConfig>,
 *     "when@test"?: array<string, RouteConfig|ImportConfig|AliasConfig>,
 *     ...<string, RouteConfig|ImportConfig|AliasConfig>
 * }
 */
final class Routes
{
    /**
     * @param RoutesConfig $config
     *
     * @psalm-return RoutesConfig
     */
    public static function config(array $config): array
    {
        return $config;
    }
}
