<?php

declare(strict_types=1);

namespace OWC\Centric\WordPress;

use Throwable;
use OWC\Centric\Entities\Zaak;
use OWC\Centric\ApiClientManager;
use OWC\Centric\ApiUrlCollection;
use OWC\Centric\Support\ServiceProvider;
use OWC\Centric\Support\MetadataInspector;

class SettingsProvider extends ServiceProvider
{
    public const METADATA_CHECK_ACTION = 'centric_api_metadata_check';

    public function register(): void
    {
        add_action('cmb2_admin_init', $this->addSettingsFields(...));
        add_action('admin_post_' . self::METADATA_CHECK_ACTION, $this->handleMetadataCheck(...));
        add_action('admin_notices', $this->renderMetadataCheckResult(...));
    }

    public function addSettingsFields(): void
    {
        $options = new_cmb2_box([
            'id' => 'centric-api-settings',
            'title' => 'Centric API instellingen',
            'object_types' => ['options-page'],
            'option_key' => ClientProvider::OPTION_KEY,
            'parent_slug' => 'options-general.php',
            'capability' => 'manage_options',
        ]);

        $clients = $options->add_field([
            'id' => ClientProvider::CLIENTS_KEY,
            'type' => 'group',
            'description' => 'Configureer de koppeling met het Centric Dataplatform, één per gemeente.',
            'options' => [
                'group_title' => 'Centric client {#}',
                'add_button' => 'Voeg nog een client toe',
                'remove_button' => 'Verwijder client',
            ],
            'after_group' => $this->renderMetadataCheckButtons(...),
        ]);

        $options->add_group_field($clients, [
            'name' => 'Client naam (uniek)',
            'desc' => 'Unieke naam voor deze client. Alleen kleine letters, cijfers en koppeltekens zijn toegestaan.',
            'id' => 'name',
            'type' => 'text',
            'sanitization_cb' => function ($value) {
                return preg_replace('/[^a-z0-9-]/', '', strtolower((string) $value));
            },
        ]);

        $options->add_group_field($clients, [
            'name' => 'Client type',
            'id' => 'client_type',
            'type' => 'select',
            'default' => 'maatwerkview',
            'options' => [
                'maatwerkview' => 'Maatwerkview (één view per BSN)',
            ],
        ]);

        $options->add_group_field($clients, [
            'name' => 'Tenant',
            'desc' => 'De tenant van de gemeente op het Dataplatform, bijvoorbeeld: roo-portal',
            'id' => 'tenant',
            'type' => 'text',
            'sanitization_cb' => function ($value) {
                return preg_replace('/[^a-z0-9-]/', '', strtolower((string) $value));
            },
        ]);

        $options->add_group_field($clients, [
            'name' => 'Dataplatform URL',
            'desc' => sprintf('Laat leeg voor %s', ApiUrlCollection::DEFAULT_PLATFORM_URL),
            'attributes' => ['placeholder' => ApiUrlCollection::DEFAULT_PLATFORM_URL],
            'protocols' => ['https'],
            'id' => 'platform_url',
            'type' => 'text_url',
        ]);

        $options->add_group_field($clients, [
            'name' => 'API versie',
            'desc' => sprintf('Laat leeg voor %s', ApiUrlCollection::DEFAULT_API_VERSION),
            'attributes' => ['placeholder' => ApiUrlCollection::DEFAULT_API_VERSION],
            'id' => 'api_version',
            'type' => 'text_small',
        ]);

        $options->add_group_field($clients, [
            'name' => 'Naam van de view',
            'desc' => sprintf('Laat leeg voor %s', ApiUrlCollection::DEFAULT_VIEW_NAME),
            'attributes' => ['placeholder' => ApiUrlCollection::DEFAULT_VIEW_NAME],
            'id' => 'view_name',
            'type' => 'text',
            'sanitization_cb' => function ($value) {
                // Only allow the characters of a "[schema].[View]" name.
                return preg_replace('/[^A-Za-z0-9_.\[\]]/', '', (string) $value);
            },
        ]);

        $options->add_group_field($clients, [
            'name' => 'Token endpoint',
            'desc' => 'Het OAuth token endpoint, aangeleverd door Centric.',
            'attributes' => ['placeholder' => 'https://'],
            'protocols' => ['https'],
            'id' => 'token_endpoint',
            'type' => 'text_url',
            'sanitization_cb' => function ($value) {
                return trim((string) $value);
            },
        ]);

        $options->add_group_field($clients, [
            'name' => 'Gebruikersnaam',
            'id' => 'username',
            'type' => 'text',
            'attributes' => ['autocomplete' => 'off'],
        ]);

        $options->add_group_field($clients, [
            'name' => 'Wachtwoord',
            'id' => 'password',
            'type' => 'text',
            'attributes' => ['type' => 'password', 'autocomplete' => 'new-password'],
        ]);

        $options->add_group_field($clients, [
            'name' => 'Client ID',
            'id' => 'client_id',
            'type' => 'text',
        ]);

        $options->add_group_field($clients, [
            'name' => 'Client secret',
            'id' => 'client_secret',
            'type' => 'text',
            'attributes' => ['type' => 'password', 'autocomplete' => 'new-password'],
        ]);

        $options->add_group_field($clients, [
            'name' => 'Scope',
            'desc' => 'Optioneel, alleen invullen als Centric een scope voorschrijft.',
            'id' => 'scope',
            'type' => 'text',
        ]);

        $options->add_group_field($clients, [
            'name' => 'Clientcertificaat (.cer/.crt/.pem)',
            'desc' => 'Pad naar het clientcertificaat. Bewaar het certificaat buiten de webroot.',
            'id' => 'client_ssl_public_cert_file',
            'type' => 'text',
            'sanitization_cb' => function ($value, $fieldProps, \CMB2_Field $field) {
                return $this->sanitizeCertificatePath((string) $value, $field, true);
            },
        ]);

        $options->add_group_field($clients, [
            'name' => 'Sleutel van het clientcertificaat (.key)',
            'desc' => 'Pad naar de private key. Bewaar de sleutel buiten de webroot.',
            'id' => 'client_ssl_private_cert_file',
            'type' => 'text',
            'sanitization_cb' => function ($value, $fieldProps, \CMB2_Field $field) {
                return $this->sanitizeCertificatePath((string) $value, $field, false);
            },
        ]);

        $options->add_group_field($clients, [
            'name' => 'CA-certificaat van Centric (.cer/.crt/.pem)',
            'desc' => 'Optioneel. Alleen nodig als het servercertificaat van Centric niet door de standaard CA-bundel wordt vertrouwd.',
            'id' => 'client_ssl_supplier_cert_file',
            'type' => 'text',
            'sanitization_cb' => function ($value, $fieldProps, \CMB2_Field $field) {
                return $this->sanitizeCertificatePath((string) $value, $field, true);
            },
        ]);

        add_action('admin_notices', $this->queueAdminNotices(...));
    }

    protected function sanitizeCertificatePath(string $value, \CMB2_Field $field, bool $isCertificate): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        $real = realpath($value);

        if ($real === false || $real !== $value || ! is_readable($real)) {
            $this->generateFieldError($field, 'Het ingevoerde pad is ongeldig of het bestand is niet leesbaar. Gebruik een absoluut pad.');

            return '';
        }

        if ($this->isInsideWebroot($real)) {
            $this->generateFieldError($field, 'Het bestand staat in de webroot en is mogelijk via het web op te vragen. Plaats het buiten de webroot.');

            return '';
        }

        if ($isCertificate) {
            $content = @file_get_contents($real);

            if (empty($content) || openssl_x509_read($content) === false) {
                $this->generateFieldError($field, 'Het bestand is geen geldig certificaat.');

                return '';
            }
        }

        return $real;
    }

    protected function isInsideWebroot(string $path): bool
    {
        $roots = array_filter([
            defined('ABSPATH') ? realpath(ABSPATH) : false,
            isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false,
        ]);

        foreach ($roots as $root) {
            if (str_starts_with($path, rtrim((string) $root, '/') . '/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Renders a "Controleer $metadata" button per configured client, below the group.
     */
    public function renderMetadataCheckButtons(): void
    {
        $manager = $this->container->get(ApiClientManager::class);
        $names = $manager->getClientNames();

        if ($names === []) {
            return;
        }

        echo '<div class="cmb-row"><div class="cmb-th"><label>Controle veldenlijst</label></div><div class="cmb-td">';
        echo '<p class="cmb2-metabox-description">Vergelijkt de velden in $metadata van het Dataplatform met de velden die de koppeling verwacht. Sla eerst de instellingen op.</p>';

        foreach ($names as $name) {
            $url = wp_nonce_url(
                add_query_arg(['action' => self::METADATA_CHECK_ACTION, 'client' => $name], admin_url('admin-post.php')),
                self::METADATA_CHECK_ACTION
            );

            printf('<a class="button" href="%s">Controleer $metadata van "%s"</a> ', esc_url($url), esc_html($name));
        }

        echo '</div></div>';
    }

    public function handleMetadataCheck(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die('Je hebt geen toegang tot deze actie.', 403);
        }

        check_admin_referer(self::METADATA_CHECK_ACTION);

        $name = sanitize_key((string) ($_GET['client'] ?? ''));
        $result = ['client' => $name];

        try {
            $client = $this->container->get(ApiClientManager::class)->getClient($name);
            $inspector = new MetadataInspector();
            $properties = $inspector->propertiesOfTypeWith($client->zaakoverview()->metadata(), 'Zaaknr');

            $result += $properties === []
                ? ['error' => 'In $metadata is geen entiteit met het veld Zaaknr gevonden.']
                : ['types' => $properties] + $inspector->compare($properties, Zaak::FIELDS);
        } catch (Throwable $e) {
            $result['error'] = $e->getMessage();
        }

        set_transient('centric_api_metadata_check_' . get_current_user_id(), $result, 120);

        wp_safe_redirect(admin_url('options-general.php?page=' . ClientProvider::OPTION_KEY));
        exit;
    }

    protected function renderMetadataCheckResult(): void
    {
        $transientKey = 'centric_api_metadata_check_' . get_current_user_id();
        $result = get_transient($transientKey);

        if (! is_array($result)) {
            return;
        }

        delete_transient($transientKey);

        if (isset($result['error'])) {
            printf(
                '<div class="notice notice-error is-dismissible"><p><strong>Controle $metadata "%s" mislukt.</strong></p><p>%s</p></div>',
                esc_html($result['client']),
                esc_html($result['error'])
            );

            return;
        }

        $ok = $result['missing'] === [] && $result['extra'] === [];
        $types = array_map(
            fn ($field, $type) => esc_html($field . ': ' . $type),
            array_keys($result['types']),
            $result['types']
        );

        printf(
            '<div class="notice %s is-dismissible"><p><strong>Controle $metadata "%s": %s</strong></p><p>Ontbrekende velden: %s</p><p>Extra velden: %s</p><details><summary>Datatypes</summary><p>%s</p></details></div>',
            $ok ? 'notice-success' : 'notice-warning',
            esc_html($result['client']),
            $ok ? 'de veldenlijst komt overeen.' : 'de veldenlijst wijkt af.',
            esc_html(implode(', ', $result['missing']) ?: 'geen'),
            esc_html(implode(', ', $result['extra']) ?: 'geen'),
            implode('<br>', $types)
        );
    }

    protected function generateFieldError(\CMB2_Field $field, string $message): void
    {
        $transientKey = 'cmb2_errors_' . get_current_user_id();
        $current = json_decode((string) get_transient($transientKey), true);

        if (empty($current)) {
            $current = [];
        }

        $current[] = [
            'title' => sprintf('Foutmelding voor veld "%s"', $field->args['name']),
            'message' => $message,
        ];

        set_transient($transientKey, json_encode($current), 45);
    }

    protected function queueAdminNotices(): void
    {
        $transientKey = 'cmb2_errors_' . get_current_user_id();
        $current = json_decode((string) get_transient($transientKey), true);

        if (empty($current)) {
            return;
        }

        foreach ($current as $error) {
            printf(
                '<div class="notice notice-error is-dismissible"><p style="font-weight: bold;">%s</p><p>%s</p></div>',
                esc_html($error['title'] ?? ''),
                esc_html($error['message'] ?? ''),
            );
        }

        delete_transient($transientKey);
    }
}
