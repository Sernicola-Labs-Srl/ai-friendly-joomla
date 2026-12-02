<?php

/**
 * @package     AI Friendly for Joomla
 * @copyright   Copyright (C) 2026 Sernicola Labs. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace Sernicola\Library\AiFriendly\Storage;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Sernicola\Library\AiFriendly\Support\Lang;

final class Repository
{
    private $db;

    public function __construct()
    {
        $this->db = Factory::getContainer()->get('DatabaseDriver');
    }

    public function isExcluded(string $contentKey): bool
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('excluded'))
            ->from($this->db->quoteName('#__aifriendly_content_state'))
            ->where($this->db->quoteName('content_key') . ' = ' . $this->db->quote($contentKey));

        return (bool) $this->db->setQuery($query)->loadResult();
    }

    public function toggleExcluded(string $contentKey): bool
    {
        $excluded = !$this->isExcluded($contentKey);
        $this->saveState($contentKey, ['excluded' => $excluded ? 1 : 0]);

        return $excluded;
    }

    public function saveState(string $contentKey, array $values): void
    {
        $existing = $this->getState($contentKey);
        $row = (object) array_merge([
            'content_key' => $contentKey,
            'excluded' => 0,
            'checksum' => '',
            'version_path' => '',
            'last_generated' => null,
            'last_error' => '',
        ], $existing ?: [], $values);

        if ($existing) {
            // Nulls are written: the row is the stored one merged with the new values,
            // so a null is a real value (an override cleared, a date unset), not a gap.
            $this->db->updateObject('#__aifriendly_content_state', $row, 'content_key', true);
        } else {
            $this->db->insertObject('#__aifriendly_content_state', $row);
        }
    }

    public function getState(string $contentKey): array
    {
        $query = $this->db->getQuery(true)
            ->select('*')
            ->from($this->db->quoteName('#__aifriendly_content_state'))
            ->where($this->db->quoteName('content_key') . ' = ' . $this->db->quote($contentKey));
        $row = $this->db->setQuery($query)->loadAssoc();

        return is_array($row) ? $row : [];
    }

    /**
     * The hand-written Markdown of a content item, or null when there is none.
     * Never throws: the columns do not exist until the 2.8.0 update has run, and
     * the Markdown must still be generated meanwhile.
     *
     * @return array{text: string, mode: string, modified: string}|null
     */
    public function getOverride(string $contentKey): ?array
    {
        try {
            $state = $this->getState($contentKey);
        } catch (\Throwable) {
            return null;
        }
        $text = (string) ($state['override_md'] ?? '');
        if (trim($text) === '') {
            return null;
        }

        return [
            'text' => $text,
            'mode' => self::normalizeOverride($text, (string) ($state['override_mode'] ?? ''))['mode'],
            'modified' => (string) ($state['override_modified'] ?? ''),
        ];
    }

    public function saveOverride(string $contentKey, string $text, string $mode): void
    {
        $clean = self::normalizeOverride($text, $mode);
        // Every editor save sends the field back: an unchanged text must keep its
        // date, or the "article changed after the manual text" notice never shows.
        if (self::sameOverride($this->getOverride($contentKey), $clean)) {
            return;
        }
        $empty = $clean['text'] === '';
        $this->saveState($contentKey, [
            'override_md' => $empty ? null : $clean['text'],
            'override_mode' => $clean['mode'],
            'override_modified' => $empty ? null : Factory::getDate()->toSql(),
        ]);
    }

    /**
     * @param array{text: string, mode: string, modified: string}|null $current
     * @param array{text: string, mode: string} $clean Output of normalizeOverride()
     */
    public static function sameOverride(?array $current, array $clean): bool
    {
        if ($current === null) {
            return $clean['text'] === '';
        }

        return $current['text'] === $clean['text'] && $current['mode'] === $clean['mode'];
    }

    /**
     * @return array{text: string, mode: string}
     */
    public static function normalizeOverride(string $text, string $mode): array
    {
        return [
            'text' => trim(str_replace(["\r\n", "\r"], "\n", $text)),
            'mode' => $mode === 'append' ? 'append' : 'replace',
        ];
    }

    public function addEvent(string $type, array $payload = [], string $level = 'info'): void
    {
        $row = (object) [
            'event_type' => substr($type, 0, 80),
            'level' => substr($level, 0, 20),
            'payload' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'created' => Factory::getDate()->toSql(),
        ];
        $this->db->insertObject('#__aifriendly_events', $row);
        $query = $this->db->getQuery(true)
            ->delete($this->db->quoteName('#__aifriendly_events'))
            ->where($this->db->quoteName('id') . ' NOT IN (SELECT id FROM (SELECT id FROM ' . $this->db->quoteName('#__aifriendly_events') . ' ORDER BY id DESC LIMIT 200) recent)');
        try {
            $this->db->setQuery($query)->execute();
        } catch (\Throwable) {
            // Retention failure must never break public output.
        }
    }

    public function events(int $limit = 30): array
    {
        $query = $this->db->getQuery(true)
            ->select('*')
            ->from($this->db->quoteName('#__aifriendly_events'))
            ->order($this->db->quoteName('id') . ' DESC');
        $rows = $this->db->setQuery($query, 0, max(1, min(200, $limit)))->loadAssocList() ?: [];
        foreach ($rows as &$row) {
            $row['payload'] = json_decode((string) $row['payload'], true) ?: [];
        }

        return $rows;
    }

    public function createSnapshot(string $content, string $reason = 'manual'): array
    {
        $row = (object) [
            'reason' => substr($reason, 0, 80),
            'content' => $content,
            'content_hash' => hash('sha256', $content),
            'line_count' => substr_count($content, "\n") + 1,
            'token_estimate' => (int) ceil(mb_strlen($content) / 4),
            'created' => Factory::getDate()->toSql(),
        ];
        $this->db->insertObject('#__aifriendly_snapshots', $row, 'id');
        $this->addEvent('llms_snapshot_create', ['id' => (int) $row->id, 'reason' => $reason]);

        return (array) $row;
    }

    public function snapshots(int $limit = 30): array
    {
        $query = $this->db->getQuery(true)
            ->select([$this->db->quoteName('id'), $this->db->quoteName('reason'), $this->db->quoteName('content_hash'), $this->db->quoteName('line_count'), $this->db->quoteName('token_estimate'), $this->db->quoteName('created')])
            ->from($this->db->quoteName('#__aifriendly_snapshots'))
            ->order($this->db->quoteName('id') . ' DESC');

        return $this->db->setQuery($query, 0, max(1, min(100, $limit)))->loadAssocList() ?: [];
    }

    public function snapshot(int $id): ?array
    {
        $query = $this->db->getQuery(true)
            ->select('*')
            ->from($this->db->quoteName('#__aifriendly_snapshots'))
            ->where($this->db->quoteName('id') . ' = ' . $id);
        $row = $this->db->setQuery($query)->loadAssoc();

        return $row ?: null;
    }

    public function diffSnapshots(int $leftId, int $rightId): array
    {
        $left = $this->snapshot($leftId);
        $right = $this->snapshot($rightId);
        if (!$left || !$right) {
            throw new \RuntimeException(Lang::text('COM_AIFRIENDLY_ERR_SNAPSHOT_MISSING', 'The snapshot is no longer available.'));
        }
        $leftLines = preg_split('/\R/u', (string) $left['content']) ?: [];
        $rightLines = preg_split('/\R/u', (string) $right['content']) ?: [];
        $count = max(count($leftLines), count($rightLines));
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $a = $leftLines[$i] ?? '';
            $b = $rightLines[$i] ?? '';
            $rows[] = ['line' => $i + 1, 'left' => $a, 'right' => $b, 'changed' => $a !== $b];
        }

        return ['left' => $left, 'right' => $right, 'rows' => $rows];
    }
}

