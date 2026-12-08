<?php

// SPDX-FileCopyrightText: 2025 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Web\Widget;

use Icinga\Application\Logger;
use Icinga\Exception\Http\HttpNotFoundException;
use Icinga\Module\Kubernetes\Common\Auth;
use Icinga\Module\Kubernetes\Common\Database;
use Icinga\Module\Kubernetes\Model\Favorite;
use ipl\Html\Form;
use ipl\Sql\Connection;
use ipl\Sql\Expression;
use ipl\Stdlib\Filter;
use ipl\Web\Common\CsrfCounterMeasure;
use LogicException;
use Ramsey\Uuid\Uuid;
use Throwable;

class MoveFavoriteForm extends Form
{
    use CsrfCounterMeasure;

    protected $defaultAttributes = ['hidden' => true];

    protected string $kind;

    /**
     * Create a new MoveFavoriteForm
     *
     * @param ?Connection $db
     */
    public function __construct(protected ?Connection $db = null)
    {
    }

    /**
     * Get the kind
     *
     * @return string
     */
    public function getKind(): string
    {
        if ($this->kind === null) {
            throw new LogicException('The form must be successfully submitted first');
        }

        return $this->kind;
    }

    protected function assemble(): void
    {
        $this->addElement('hidden', 'uuid', ['required' => true]);
        $this->addElement('hidden', 'priority', ['required' => true]);
    }

    protected function onSuccess(): void
    {
        $favoriteUuid = Uuid::fromString($this->getValue('uuid'))->getBytes();
        $newPriority = $this->getValue('priority');
        $username = Auth::getInstance()->getUser()->getUsername();

        /** @var ?Favorite $favorite */
        $favorite = Favorite::on($this->db)
            ->columns(['kind', 'priority'])
            ->filter(Filter::all(
                Filter::equal('resource_uuid', $favoriteUuid),
                Filter::equal('username', $username)
            ))
            ->first();
        if ($favorite === null) {
            throw new HttpNotFoundException('Favorite not found');
        }

        try {
            $transactionStarted = ! $this->db->inTransaction();
            if ($transactionStarted) {
                $this->db->beginTransaction();
            }

            $this->kind = $favorite->kind;

            // Free up the current priority used by the favorite in question
            $this->db->update(
                'favorite',
                ['priority' => null],
                ['resource_uuid = ?' => Database::binary($favoriteUuid, $this->db), 'username = ?' => $username]
            );

            // Update the priorities of the favorites that are affected by the move
            if ($newPriority < $favorite->priority) {
                $affectedFavorites = Favorite::on($this->db)
                    ->columns('resource_uuid')
                    ->filter(Filter::all(
                        Filter::equal('kind', $favorite->kind),
                        Filter::equal('username', $username),
                        Filter::greaterThanOrEqual('priority', $newPriority),
                        Filter::lessThan('priority', $favorite->priority)
                    ))
                    ->orderBy('priority', SORT_DESC);
                foreach ($affectedFavorites as $affectedFavorite) {
                    $this->db->update(
                        'favorite',
                        ['priority' => new Expression('priority + 1')],
                        [
                            'resource_uuid = ?' => Database::binary($affectedFavorite->resource_uuid, $this->db),
                            'username = ?'      => $username,
                        ]
                    );
                }
            } elseif ($newPriority > $favorite->priority) {
                $affectedFavorites = Favorite::on($this->db)
                    ->columns('resource_uuid')
                    ->filter(Filter::all(
                        Filter::equal('kind', $favorite->kind),
                        Filter::equal('username', $username),
                        Filter::greaterThan('priority', $favorite->priority),
                        Filter::lessThanOrEqual('priority', $newPriority)
                    ))
                    ->orderBy('priority', SORT_ASC);
                foreach ($affectedFavorites as $affectedFavorite) {
                    $this->db->update(
                        'favorite',
                        ['priority' => new Expression('priority - 1')],
                        [
                            'resource_uuid = ?' => Database::binary($affectedFavorite->resource_uuid, $this->db),
                            'username = ?'      => $username,
                        ]
                    );
                }
            }

            // Now insert the favorite at the new priority
            $this->db->update(
                'favorite',
                ['priority' => $newPriority],
                ['resource_uuid = ?' => Database::binary($favoriteUuid, $this->db), 'username = ?' => $username]
            );

            if ($transactionStarted) {
                $this->db->commitTransaction();
            }
        } catch (Throwable $e) {
            Logger::error($e);
            Logger::error($e->getTraceAsString());

            $this->db->rollBackTransaction();

            throw $e;
        }
    }
}
