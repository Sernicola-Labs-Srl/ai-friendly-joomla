<?php

/**
 * @package     AI Friendly for Joomla
 * @copyright   Copyright (C) 2026 Sernicola Labs. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace Sernicola\Plugin\Content\AiFriendly\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use Sernicola\Library\AiFriendly\Service\Factory as AiFactory;

/**
 * Adds an AI Friendly panel to the article editor.
 *
 * Exclusion was previously reachable only from the Hub content table, which is
 * the wrong place to look when you are already writing the article.
 *
 * The value does not live in #__content: it is stored against the same content
 * key the rest of the extension uses, so the Hub and the editor stay in sync
 * and toggling from either side has the same effect.
 */
final class AiFriendlyContent extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    private const CONTEXT = 'com_content.article';

    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepareForm' => 'onContentPrepareForm',
            'onContentPrepareData' => 'onContentPrepareData',
            'onContentBeforeSave' => 'onContentBeforeSave',
            'onContentAfterSave' => 'onContentAfterSave',
        ];
    }

    /** True once the override of the article being saved has been stored by onContentBeforeSave. */
    private bool $overrideSaved = false;

    /**
     * The hand-written Markdown is stored here, before the article, and not in
     * onContentAfterSave: the system plugin regenerates the static file in its own
     * onContentAfterSave, which runs earlier than ours and would otherwise write the
     * file from the previous text. A new article has no id yet, so it is handled in
     * onContentAfterSave.
     */
    public function onContentBeforeSave(EventInterface $event): void
    {
        $arguments = $event->getArguments();
        $context = $arguments['context'] ?? ($arguments[0] ?? '');
        $article = $arguments['subject'] ?? ($arguments[1] ?? null);

        if ($context !== self::CONTEXT || !is_object($article) || empty($article->id)) {
            return;
        }

        $this->persistOverride($this->contentKey((int) $article->id, (string) ($article->language ?? '')));
    }

    private function persistOverride(string $key): void
    {
        $form = $this->getApplication()->getInput()->get('jform', [], 'array');
        $panel = $form['aifriendly'] ?? null;

        // Absent means the article was saved by something other than the editor form.
        if (!is_array($panel) || !array_key_exists('override_md', $panel)) {
            return;
        }

        try {
            AiFactory::repository()->saveOverride($key, (string) $panel['override_md'], (string) ($panel['override_mode'] ?? 'replace'));
            $this->overrideSaved = true;
        } catch (\Throwable) {
            // Never block saving an article over our own bookkeeping.
        }
    }

    public function onContentPrepareForm(EventInterface $event): void
    {
        $arguments = $event->getArguments();
        $form = $arguments['subject'] ?? ($arguments[0] ?? null);

        if (!$form instanceof Form || $form->getName() !== self::CONTEXT) {
            return;
        }

        Form::addFormPath(dirname(__DIR__, 2) . '/forms');
        $form->loadFile('article');

        // The "generate from content" button belongs to the backend editor only.
        try {
            $app = $this->getApplication();
            if ($app->isClient('administrator') && $app->getDocument() instanceof HtmlDocument) {
                Text::script('PLG_CONTENT_AIFRIENDLY_OVERRIDE_GENERATE');
                Text::script('PLG_CONTENT_AIFRIENDLY_OVERRIDE_GENERATE_CONFIRM');
                Text::script('PLG_CONTENT_AIFRIENDLY_OVERRIDE_GENERATE_ERROR');
                // Joomla registers only the asset file of the running component
                // (com_content here), so ours has to be added before it can be used.
                $wa = $app->getDocument()->getWebAssetManager();
                $wa->getRegistry()->addExtensionRegistryFile('com_aifriendly');
                $wa->useScript('com_aifriendly.override-editor');
            }
        } catch (\Throwable) {
            // The field works without the button.
        }
    }

    public function onContentPrepareData(EventInterface $event): void
    {
        $arguments = $event->getArguments();
        $context = $arguments['context'] ?? ($arguments[0] ?? '');
        // Joomla 5 passes the article in "data" and an empty object in "subject";
        // Joomla 4 passes it as the second positional argument.
        $data = $arguments['data'] ?? ($arguments['subject'] ?? ($arguments[1] ?? null));

        if ($context !== self::CONTEXT || !is_object($data) || empty($data->id)) {
            return;
        }

        try {
            $repository = AiFactory::repository();
            $key = $this->contentKey((int) $data->id, (string) ($data->language ?? ''));
            $state = $repository->getState($key);

            $override = $repository->getOverride($key);

            $data->aifriendly = [
                'exclude' => $repository->isExcluded($key) ? 1 : 0,
                'last_generated' => (string) ($state['last_generated'] ?? ''),
                'override_md' => (string) ($override['text'] ?? ''),
                'override_mode' => (string) ($override['mode'] ?? 'replace'),
                'override_status' => $this->overrideStatus($override, (string) ($data->modified ?? '')),
            ];
        } catch (\Throwable) {
            // The editor must open even if our tables are missing.
        }
    }

    public function onContentAfterSave(EventInterface $event): void
    {
        $arguments = $event->getArguments();
        $context = $arguments['context'] ?? ($arguments[0] ?? '');
        $article = $arguments['subject'] ?? ($arguments[1] ?? null);

        if ($context !== self::CONTEXT || !is_object($article) || empty($article->id)) {
            return;
        }

        // A new article: its id exists only now, so its override could not be stored before.
        if (!$this->overrideSaved) {
            $newKey = $this->contentKey((int) $article->id, (string) ($article->language ?? ''));
            $this->persistOverride($newKey);
            // The system plugin has already written this article's static file, from
            // the text before the override existed, and the endpoint serves that file
            // first. Forgetting it sends the endpoint to the live conversion; the file
            // is rewritten at the next save or regeneration.
            try {
                $repository = AiFactory::repository();
                if ($repository->getOverride($newKey) !== null) {
                    $repository->saveState($newKey, ['version_path' => '', 'checksum' => '']);
                }
            } catch (\Throwable) {
                // Bookkeeping only.
            }
        }

        $form = $this->getApplication()->getInput()->get('jform', [], 'array');

        // Absent means the article was saved by something other than the editor
        // form, e.g. a batch action: leaving the flag alone is the safe choice.
        if (!array_key_exists('aifriendly', $form) || !is_array($form['aifriendly'])) {
            return;
        }

        try {
            $repository = AiFactory::repository();
            $key = $this->contentKey((int) $article->id, (string) ($article->language ?? ''));
            $exclude = !empty($form['aifriendly']['exclude']);

            if ($repository->isExcluded($key) === $exclude) {
                return;
            }

            $repository->saveState($key, ['excluded' => $exclude ? 1 : 0]);
            $repository->addEvent('content_exclusion_toggle', ['key' => $key, 'excluded' => $exclude, 'source' => 'editor']);
        } catch (\Throwable) {
            // Never block saving an article over our own bookkeeping.
        }
    }

    /**
     * One line under the manual text: when it was saved, and a warning when the
     * article changed after it. Saving the article moves `modified` a moment after
     * the override, so a minute of difference is not a change.
     *
     * @param array{text: string, mode: string, modified: string}|null $override
     */
    private function overrideStatus(?array $override, string $articleModified): string
    {
        if ($override === null || $override['modified'] === '') {
            return '';
        }

        $saved = Factory::getDate($override['modified'])->format('d/m/Y H:i');
        $changedLater = $articleModified !== ''
            && Factory::getDate($articleModified)->toUnix() > Factory::getDate($override['modified'])->toUnix() + 60;

        return $changedLater
            ? Text::sprintf('PLG_CONTENT_AIFRIENDLY_OVERRIDE_STALE', $saved)
            : Text::sprintf('PLG_CONTENT_AIFRIENDLY_OVERRIDE_SAVED', $saved);
    }

    /**
     * Mirrors ContentItem::key() for Joomla articles.
     */
    private function contentKey(int $id, string $language): string
    {
        return 'joomla:article:' . $id . ':' . ($language !== '' ? $language : '*');
    }
}
