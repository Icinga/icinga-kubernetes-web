<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Forms;

use Icinga\Module\Kubernetes\Common\Database;
use Icinga\Module\Kubernetes\Common\PrometheusAuthMethod;
use Icinga\Module\Kubernetes\Model\Cluster;
use Icinga\Module\Kubernetes\Model\Config as KConfig;
use Icinga\Module\Kubernetes\Web\Widget\ClusterForm;
use ipl\Html\Form;
use ipl\Html\FormElement\PasswordElement;
use ipl\Stdlib\Filter;
use ipl\Validator\CallbackValidator;
use ipl\Validator\PrivateKeyValidator;
use ipl\Validator\X509CertValidator;
use ipl\Web\Common\CalloutType;
use ipl\Web\Compat\CompatForm;
use ipl\Web\Compat\DisplayFormElement;
use ipl\Web\Widget\Callout;
use Ramsey\Uuid\Uuid;

class PrometheusConfigForm extends CompatForm
{
    /** @var string Name of the form-only element that selects the authentication method */
    protected const AUTH_METHOD = 'auth_method';

    /** @var PrometheusAuthMethod The effective authentication method, set during assembly */
    protected PrometheusAuthMethod $authMethod = PrometheusAuthMethod::None;

    public function getClusterUuid(): string
    {
        return $this->getPopulatedValue('cluster_uuid') ??
            (string) Uuid::fromBytes(Cluster::on(Database::connection())->orderBy('uuid')->first()->uuid);
    }

    public function getKConfig(string $clusterUuid): array
    {
        $kconfig = [];
        $q = KConfig::on(Database::connection())
            ->filter(Filter::equal('key', [
                KConfig::PROMETHEUS_URL,
                KConfig::PROMETHEUS_INSECURE,
                KConfig::PROMETHEUS_TLS,
                KConfig::PROMETHEUS_CA,
                KConfig::PROMETHEUS_CERT,
                KConfig::PROMETHEUS_KEY,
                KConfig::PROMETHEUS_USERNAME,
                KConfig::PROMETHEUS_PASSWORD,
                KConfig::PROMETHEUS_TOKEN,
                KConfig::PROMETHEUS_TOKEN_FILE
            ]))
            ->filter(Filter::equal('cluster_uuid', $clusterUuid));

        foreach ($q as $r) {
            $kconfig[$r['key']] = $r;
        }

        return $kconfig;
    }

    public function isLocked(): bool
    {
        $this->ensureAssembled();

        return array_reduce(
            array_map(
                fn($element) => $element->getAttributes()->get('disabled')->getValue(),
                array_filter(
                    $this->getElements(),
                    fn($element) => ! $element->isIgnored() || $element->getName() === static::AUTH_METHOD,
                ),
            ),
            fn(bool $carry, bool $item) => $carry && $item,
            true
        );
    }

    public function getValue($name, $default = null)
    {
        return parent::getValue(KConfig::transformKeyForForm($name), $default);
    }

    public function getValues(): array
    {
        $values = parent::getValues();

        // Clear the settings of the other methods, as the daemon prefers
        // username and password over a token if both are stored.
        $unused = match ($this->authMethod) {
            PrometheusAuthMethod::None   => [
                KConfig::PROMETHEUS_USERNAME,
                KConfig::PROMETHEUS_PASSWORD,
                KConfig::PROMETHEUS_TOKEN
            ],
            PrometheusAuthMethod::Basic  => [KConfig::PROMETHEUS_TOKEN],
            PrometheusAuthMethod::Bearer => [KConfig::PROMETHEUS_USERNAME, KConfig::PROMETHEUS_PASSWORD],
        };

        foreach ($unused as $key) {
            $values[KConfig::transformKeyForForm($key)] = null;
        }

        if (! $this->getElement(KConfig::transformKeyForForm(KConfig::PROMETHEUS_TLS))->isChecked()) {
            $values[KConfig::transformKeyForForm(KConfig::PROMETHEUS_CA)] = null;
            $values[KConfig::transformKeyForForm(KConfig::PROMETHEUS_CERT)] = null;
            $values[KConfig::transformKeyForForm(KConfig::PROMETHEUS_KEY)] = null;
        }

        return array_combine(array_map(KConfig::transformKeyForDb(...), array_keys($values)), $values);
    }

    /**
     * Keep the stored secret of a password element that is submitted untouched
     *
     * The element renders a dummy instead of a stored secret and, if the dummy is
     * submitted, falls back to its previous value candidate. A value from the element
     * options is not a candidate, so the stored secret is put before the submitted ones.
     *
     * @param string $key Config key of the password element
     * @param array<string, KConfig> $kconfig Stored config of the cluster, indexed by key
     *
     * @return void
     */
    protected function keepStoredSecret(string $key, array $kconfig): void
    {
        if (! isset($kconfig[$key])) {
            return;
        }

        $element = $this->getElement(KConfig::transformKeyForForm($key));
        if ($element instanceof PasswordElement) {
            // Without a submitted value, pretend the dummy was submitted, so it is
            // rendered after an autosubmit too and resolves to the stored secret.
            $candidates = $element->getValueCandidates();
            if (empty($candidates)) {
                $element->setValue(PasswordElement::DUMMYPASSWORD);
                $candidates = [PasswordElement::DUMMYPASSWORD];
            }

            $element->setValueCandidates([$kconfig[$key]->value, ...$candidates]);
        }
    }

    protected function assemble(): void
    {
        $clusterUuid = $this->getPopulatedValue('cluster_uuid') ??
            (string) Uuid::fromBytes(Cluster::on(Database::connection())->orderBy('uuid')->first()->uuid);

        if ($clusterUuid !== $this->getPopulatedValue('old_cluster_uuid', $clusterUuid)) {
            $this->clearPopulatedValue('old_cluster_uuid');
            $this->clearPopulatedValue(static::AUTH_METHOD);
            $this->clearPopulatedValue('prometheus_url');
            $this->clearPopulatedValue(KConfig::transformKeyForForm(KConfig::PROMETHEUS_INSECURE));
            $this->clearPopulatedValue(KConfig::transformKeyForForm(KConfig::PROMETHEUS_TLS));
            $this->clearPopulatedValue(KConfig::transformKeyForForm(KConfig::PROMETHEUS_CA));
            $this->clearPopulatedValue(KConfig::transformKeyForForm(KConfig::PROMETHEUS_CERT));
            $this->clearPopulatedValue(KConfig::transformKeyForForm(KConfig::PROMETHEUS_KEY));
            $this->clearPopulatedValue('prometheus_username');
            $this->clearPopulatedValue('prometheus_password');
            $this->clearPopulatedValue('prometheus_token');
        }

        $this->addElement('hidden', 'old_cluster_uuid', ['value' => $clusterUuid, 'ignore' => true]);

        $this->addElement(
            'select',
            'cluster_uuid',
            [
                'required' => true,
                'class'    => 'autosubmit',
                'label'    => $this->translate('Cluster'),
                'options'  => iterator_to_array(ClusterForm::yieldClusters()),
                'value'    => $clusterUuid,
                'ignore'   => true
            ],
        );

        $kconfig = $this->getKConfig($clusterUuid);

        $this->addElement(
            'text',
            KConfig::transformKeyForForm(KConfig::PROMETHEUS_URL),
            [
                'label'    => $this->translate('URL'),
                'value'    => $kconfig[KConfig::PROMETHEUS_URL]->value ?? null,
                'disabled' => $kconfig[KConfig::PROMETHEUS_URL]->locked ?? false,
                'ignore'   => $kconfig[KConfig::PROMETHEUS_URL]->locked ?? false,
            ]
        );

        $this->addElement(
            'checkbox',
            KConfig::transformKeyForForm(KConfig::PROMETHEUS_INSECURE),
            [
                'label'          => $this->translate('Insecure'),
                'description'    => $this->translate('Skip verification of the Prometheus server certificate.'),
                'checkedValue'   => 'true',
                'uncheckedValue' => 'false',
                'value'          => $kconfig[KConfig::PROMETHEUS_INSECURE]->value ?? 'false',
                'disabled'       => $kconfig[KConfig::PROMETHEUS_INSECURE]->locked ?? false,
                'ignore'         => $kconfig[KConfig::PROMETHEUS_INSECURE]->locked ?? false,
            ]
        );

        $this->addElement(
            'checkbox',
            KConfig::transformKeyForForm(KConfig::PROMETHEUS_TLS),
            [
                'class'          => 'autosubmit',
                'label'          => $this->translate('Use custom TLS'),
                'description'    => $this->translate(
                    'Use custom TLS certificates to connect to the Prometheus server.',
                ),
                'checkedValue'   => 'true',
                'uncheckedValue' => 'false',
                'value'          => $kconfig[KConfig::PROMETHEUS_TLS]->value ?? 'false',
                'disabled'       => $kconfig[KConfig::PROMETHEUS_TLS]->locked ?? false,
                'ignore'         => $kconfig[KConfig::PROMETHEUS_TLS]->locked ?? false,
                'validators'     => [new CallbackValidator(function ($_, CallbackValidator $validator): bool {
                    $url = $this->getValue(KConfig::PROMETHEUS_URL);
                    // Without a URL, the daemon auto-detects an http:// URL and ignores the certificates.
                    if ($url === null || ! str_starts_with(strtolower($url), 'https://')) {
                        $validator->addMessage(
                            $this->translate('Custom TLS requires a URL that starts with "https://"'),
                        );

                        return false;
                    }

                    return true;
                })],
            ],
        );

        if ($this->getElement(KConfig::transformKeyForForm(KConfig::PROMETHEUS_TLS))->isChecked()) {
            $this->addHtml(new DisplayFormElement(new Callout(CalloutType::Info, $this->translate(
                'To use certificate and key files instead, set "ca", "cert" and "key"'
                . ' in the Prometheus section of the daemon configuration.',
            ))));

            $caLocked = $kconfig[KConfig::PROMETHEUS_CA]->locked ?? false;
            $this->addElement(
                'textarea',
                KConfig::transformKeyForForm(KConfig::PROMETHEUS_CA),
                [
                    'label'       => $this->translate('CA Certificate'),
                    'description' => $this->translate(
                        'Verify the Prometheus server using this PEM-encoded CA certificate.'
                        . ' If empty, the system\'s CA certificates are used.',
                    ),
                    'value'       => $kconfig[KConfig::PROMETHEUS_CA]->value ?? null,
                    'disabled'    => $caLocked,
                    'ignore'      => $caLocked,
                    'rows'        => 3,
                    // Locked values come from the daemon configuration, which also accepts file paths.
                    'validators'  => $caLocked ? [] : [new X509CertValidator()]
                ],
            );

            $certLocked = $kconfig[KConfig::PROMETHEUS_CERT]->locked ?? false;
            $this->addElement(
                'textarea',
                KConfig::transformKeyForForm(KConfig::PROMETHEUS_CERT),
                [
                    'label'       => $this->translate('Client Certificate'),
                    'description' => $this->translate('Authenticate using this PEM-encoded client certificate.'),
                    'value'       => $kconfig[KConfig::PROMETHEUS_CERT]->value ?? null,
                    'disabled'    => $certLocked,
                    'ignore'      => $certLocked,
                    'rows'        => 3,
                    // Locked values come from the daemon configuration, which also accepts file paths.
                    'validators'  => $certLocked ? [] : [
                        new X509CertValidator(),
                        new CallbackValidator(function ($_, CallbackValidator $validator): bool {
                            if (Form::isEmptyValue($this->getValue(KConfig::PROMETHEUS_KEY))) {
                                $validator->addMessage(
                                    $this->translate('Either both a client certificate and its private key'
                                        . ' or none of them must be specified'),
                                );

                                return false;
                            }

                            return true;
                        }),
                    ],
                ],
            );

            $keyLocked = $kconfig[KConfig::PROMETHEUS_KEY]->locked ?? false;
            $this->addElement(
                'textarea',
                KConfig::transformKeyForForm(KConfig::PROMETHEUS_KEY),
                [
                    'label'       => $this->translate('Client Key'),
                    'description' => $this->translate('Authenticate using this PEM-encoded private key.'),
                    'value'       => $kconfig[KConfig::PROMETHEUS_KEY]->value ?? null,
                    'disabled'    => $keyLocked,
                    'ignore'      => $keyLocked,
                    'rows'        => 3,
                    // Locked values come from the daemon configuration, which also accepts file paths.
                    'validators'  => $keyLocked ? [] : [
                        new PrivateKeyValidator(),
                        new CallbackValidator(function ($key, CallbackValidator $validator): bool {
                            $cert = $this->getValue(KConfig::PROMETHEUS_CERT);
                            if (Form::isEmptyValue($cert)) {
                                $validator->addMessage(
                                    $this->translate('Either both a client certificate and its private key'
                                        . ' or none of them must be specified'),
                                );

                                return false;
                            }

                            if (! openssl_x509_check_private_key($cert, $key)) {
                                $validator->addMessage(
                                    $this->translate('The private key does not match the client certificate'),
                                );

                                return false;
                            }

                            return true;
                        }),
                    ],
                ],
            );
        }

        $usernameLocked = $kconfig[KConfig::PROMETHEUS_USERNAME]->locked ?? false;
        $passwordLocked = $kconfig[KConfig::PROMETHEUS_PASSWORD]->locked ?? false;
        $tokenLocked = $kconfig[KConfig::PROMETHEUS_TOKEN]->locked ?? false;
        $tokenFileLocked = $kconfig[KConfig::PROMETHEUS_TOKEN_FILE]->locked ?? false;
        // Authentication settings from the daemon configuration also fix the method.
        $authMethodLocked = $usernameLocked || $tokenLocked || $tokenFileLocked;

        // Locked rows come first: the daemon removes only locked rows, so a leftover
        // unlocked row of another method must not override them.
        $storedAuthMethod = match (true) {
            $usernameLocked                               => PrometheusAuthMethod::Basic,
            $tokenLocked || $tokenFileLocked              => PrometheusAuthMethod::Bearer,
            isset($kconfig[KConfig::PROMETHEUS_USERNAME]) => PrometheusAuthMethod::Basic,
            isset($kconfig[KConfig::PROMETHEUS_TOKEN])    => PrometheusAuthMethod::Bearer,
            default                                       => PrometheusAuthMethod::None,
        };

        $this->addElement(
            'select',
            static::AUTH_METHOD,
            [
                'label'    => $this->translate('Authentication'),
                'class'    => 'autosubmit',
                'options'  => [
                    PrometheusAuthMethod::None->value   => $this->translate('None'),
                    PrometheusAuthMethod::Basic->value  => $this->translate('Username and Password'),
                    PrometheusAuthMethod::Bearer->value => $this->translate('Bearer Token'),
                ],
                'value'    => $storedAuthMethod->value,
                // Not disabledOptions, as the validator rejects the value of a disabled option.
                'disabled' => $authMethodLocked,
                'ignore'   => true,
            ],
        );

        // Browsers do not submit disabled elements, so a value sent anyway is forged.
        if ($authMethodLocked) {
            $this->authMethod = $storedAuthMethod;
        } else {
            $authMethod = $this->getValue(static::AUTH_METHOD);
            // An unknown value shows no authentication fields, and the select's validator rejects it on submit.
            $this->authMethod = is_string($authMethod)
                ? PrometheusAuthMethod::tryFrom($authMethod) ?? PrometheusAuthMethod::None
                : PrometheusAuthMethod::None;
        }

        if ($this->authMethod === PrometheusAuthMethod::Basic) {
            $this->addElement(
                'text',
                KConfig::transformKeyForForm(KConfig::PROMETHEUS_USERNAME),
                [
                    'label'    => $this->translate('Username'),
                    'value'    => $kconfig[KConfig::PROMETHEUS_USERNAME]->value ?? null,
                    'required' => ! $usernameLocked,
                    'disabled' => $usernameLocked,
                    'ignore'   => $usernameLocked,
                ],
            );

            // Value is set by keepStoredSecret().
            $this->addElement(
                'password',
                KConfig::transformKeyForForm(KConfig::PROMETHEUS_PASSWORD),
                [
                    'label'    => $this->translate('Password'),
                    'required' => ! $passwordLocked,
                    'disabled' => $passwordLocked,
                    'ignore'   => $passwordLocked,
                ],
            );
            $this->keepStoredSecret(KConfig::PROMETHEUS_PASSWORD, $kconfig);
        } elseif ($this->authMethod === PrometheusAuthMethod::Bearer) {
            // The daemon only honors a token file from its own configuration, since
            // one set here could send any file the daemon can read to a Prometheus
            // URL of the editor's choice.
            if ($tokenFileLocked) {
                $this->addHtml(new DisplayFormElement(new Callout(CalloutType::Info, $this->translate(
                    'A token file is set via "token_file" in the Prometheus section of the daemon configuration.',
                ))));
            } else {
                // Value is set by keepStoredSecret().
                $this->addElement(
                    'password',
                    KConfig::transformKeyForForm(KConfig::PROMETHEUS_TOKEN),
                    [
                        'label'    => $this->translate('Bearer Token'),
                        'required' => ! $tokenLocked,
                        'disabled' => $tokenLocked,
                        'ignore'   => $tokenLocked,
                    ],
                );
                $this->keepStoredSecret(KConfig::PROMETHEUS_TOKEN, $kconfig);

                if (! $authMethodLocked) {
                    $this->addHtml(new DisplayFormElement(new Callout(CalloutType::Info, $this->translate(
                        'To read the bearer token from a file, such as a Kubernetes service account token,'
                        . ' set "token_file" in the Prometheus section of the daemon configuration.',
                    ))));
                }
            }
        }

        $this->addElement(
            'submit',
            'submit',
            [
                'label'    => $this->translate('Save Changes'),
                'disabled' => $this->isLocked(),
            ]
        );
    }
}
