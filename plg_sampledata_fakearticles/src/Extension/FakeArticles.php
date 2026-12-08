<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Sampledata.fakearticles
 * @copyright   (C) 2026 Brian Teeman
 * @license     GNU General Public License version 2 or later
 */

namespace Teeman\Plugin\SampleData\FakeArticles\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Event\Plugin\AjaxEvent;
use Joomla\CMS\Event\SampleData\GetOverviewEvent;
use Joomla\CMS\Filter\OutputFilter;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Workflow\Workflow;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;

/**
 * Sample Data plugin for generating dummy articles.
 */
final class FakeArticles extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return [
            'onSampledataGetOverview'    => 'onSampledataGetOverview',
            'onAjaxSampledataApplyStep1' => 'onAjaxSampledataApplyStep1',
        ];
    }

    /**
     * Add Fake Articles to the Sample Data module.
     */
    public function onSampledataGetOverview(GetOverviewEvent $event): void
    {
        if (!$this->getApplication()->getIdentity()->authorise('core.create', 'com_content')) {
            return;
        }

        $data = new \stdClass();
        $data->name = $this->_name;
        $data->title = Text::_('PLG_SAMPLEDATA_FAKEARTICLES_OVERVIEW_TITLE');
        $data->description = Text::_('PLG_SAMPLEDATA_FAKEARTICLES_OVERVIEW_DESC');
        $data->icon = 'file-alt';
        $data->steps = 1;

        $event->addResult($data);
    }

    /**
     * Generate articles when the Sample Data module applies this sample data.
     */
    public function onAjaxSampledataApplyStep1(AjaxEvent $event): void
    {
        $input = $this->getApplication()->getInput();

        if ($input->get('type') !== $this->_name) {
            return;
        }

        if (!Session::checkToken('get')) {
            $event->addResult([
                'success' => false,
                'message' => Text::_('JINVALID_TOKEN'),
            ]);

            return;
        }

        if (!$this->getApplication()->getIdentity()->authorise('core.create', 'com_content')) {
            $event->addResult([
                'success' => false,
                'message' => Text::_('JERROR_ALERTNOAUTHOR'),
            ]);

            return;
        }

        try {
            $result = $this->generateArticles();
            $event->addResult([
                'success' => $result['failed'] === 0,
                'message' => Text::sprintf(
                    'PLG_SAMPLEDATA_FAKEARTICLES_RESULT',
                    $result['created'],
                    $result['failed']
                ),
            ]);
        } catch (\Throwable $e) {
            $event->addResult([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Generate and save the configured number of articles.
     */
    private function generateArticles(): array
    {
        $categoryId = (int) $this->params->get('category_id');
        $count = max(1, min(5000, (int) $this->params->get('article_count', 50)));
        $minParagraphs = max(1, min(20, (int) $this->params->get('min_paragraphs', 3)));
        $maxParagraphs = max($minParagraphs, min(30, (int) $this->params->get('max_paragraphs', 8)));
        $introMinParagraphs = max(1, min(10, (int) $this->params->get('intro_min_paragraphs', 1)));
        $introMaxParagraphs = max($introMinParagraphs, min(10, (int) $this->params->get('intro_max_paragraphs', 2)));
        $introMinSentences = max(1, min(10, (int) $this->params->get('intro_min_sentences', 2)));
        $introMaxSentences = max($introMinSentences, min(20, (int) $this->params->get('intro_max_sentences', 3)));

        if ($categoryId < 1 || !$this->categoryExists($categoryId)) {
            throw new \RuntimeException(Text::_('PLG_SAMPLEDATA_FAKEARTICLES_ERROR_CATEGORY'));
        }

        $sentences = $this->getSourceSentences();

        if (count($sentences) < 20) {
            throw new \RuntimeException(Text::_('PLG_SAMPLEDATA_FAKEARTICLES_ERROR_SOURCE'));
        }

        $created = 0;
        $failed = 0;
        $usedAliases = [];

        for ($i = 0; $i < $count; $i++) {
            try {
                $title = $this->generateArticleTitle($sentences, $usedAliases, $categoryId);
                $paragraphCount = random_int($minParagraphs, $maxParagraphs);
                $introParagraphCount = random_int($introMinParagraphs, $introMaxParagraphs);
                $introtext = $this->buildArticleText($sentences, $introParagraphCount, $introMinSentences, $introMaxSentences);
                $fulltext = $this->buildArticleText($sentences, $paragraphCount, 3, 6);
                $article = $this->getApplication()
                    ->bootComponent('com_content')
                    ->getMVCFactory()
                    ->createTable('Article', 'Administrator', ['dbo' => $this->getDatabase()]);

                if (!$article->bind([
                    'title' => $title,
                    'alias' => OutputFilter::stringURLSafe($title),
                    'introtext' => $introtext,
                    'note' => 'Test content generated automatically for display testing.',
                    'fulltext' => $fulltext,
                    'state' => 1,
                    'catid' => $categoryId,
                    'access' => 1,
                    'language' => '*',
                    'created' => \Joomla\CMS\Factory::getDate()->toSql(),
                    'created_by' => (int) $this->getApplication()->getIdentity()->id,
                    'publish_up' => \Joomla\CMS\Factory::getDate()->toSql(),
                    'attribs' => '{}',
                    'metadata' => '{}',
                    'images' => '{}',
                    'urls' => '{}',
                    'version' => 1,
                    'ordering' => 0,
                ])) {
                    throw new \RuntimeException($article->getError());
                }

                if (!$article->check() || !$article->store(true)) {
                    throw new \RuntimeException($article->getError());
                }

                $workflow = new Workflow('com_content.article', $this->getApplication(), $this->getDatabase());
                $stageId = $workflow->getDefaultStageByCategory($categoryId);

                if (!$stageId || !$workflow->createAssociation((int) $article->get('id'), (int) $stageId)) {
                    throw new \RuntimeException('Unable to create the workflow association for the article.');
                }

                $created++;
            } catch (\Throwable $e) {
                $failed++;
            }
        }

        return ['created' => $created, 'failed' => $failed];
    }

    /**
     * Check that the selected category is an article category.
     */
    private function categoryExists(int $categoryId): bool
    {
        $query = $this->getDatabase()->getQuery(true)
            ->select($this->getDatabase()->quoteName('id'))
            ->from($this->getDatabase()->quoteName('#__categories'))
            ->where($this->getDatabase()->quoteName('id') . ' = ' . $categoryId)
            ->where($this->getDatabase()->quoteName('extension') . ' = ' . $this->getDatabase()->quote('com_content'));

        $this->getDatabase()->setQuery($query);

        return (bool) $this->getDatabase()->loadResult();
    }

    /**
     * Check whether an article alias already exists in the selected category.
     */
    private function aliasExists(int $categoryId, string $alias): bool
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__content'))
            ->where($db->quoteName('catid') . ' = :categoryId')
            ->where($db->quoteName('alias') . ' = :alias')
            ->bind(':categoryId', $categoryId)
            ->bind(':alias', $alias);

        return (bool) $db->setQuery($query)->loadResult();
    }

    /**
     * Read and split the public-domain source text from the language string.
     */
    private function getSourceSentences(): array
    {
        $source = Text::_('PLG_SAMPLEDATA_FAKEARTICLES_FAKE_TEXT');
        $source = html_entity_decode(strip_tags($source), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $source = preg_replace('/\s+/u', ' ', trim($source));

        if (!$source || $source === 'PLG_SAMPLEDATA_FAKEARTICLES_FAKE_TEXT') {
            return [];
        }

        $sentences = preg_split('/(?<=[.!?])\s+(?=[A-Z“"‘\'])/u', $source, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_filter(array_map('trim', $sentences ?: []), static fn ($sentence) => mb_strlen($sentence) > 20));
    }

    /**
     * Assemble randomly selected sentences into HTML paragraphs.
     */
    private function buildArticleText(array $sentences, int $paragraphCount, int $minSentences, int $maxSentences): string
    {
        $available = $sentences;
        shuffle($available);

        $paragraphs = [];
        $cursor = 0;

        for ($paragraph = 0; $paragraph < $paragraphCount; $paragraph++) {
            $sentenceCount = random_int($minSentences, $maxSentences);
            $selected = array_slice($available, $cursor, $sentenceCount);
            $cursor += count($selected);

            if (!$selected) {
                break;
            }

            $paragraphs[] = '<p>' . htmlspecialchars(implode(' ', $selected), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
        }

        return implode("\n", $paragraphs);
    }

    /**
     * Generate a unique title from two to four consecutive words in the source text.
     */
    private function generateArticleTitle(array $sentences, array &$usedAliases, int $categoryId): string
    {
        for ($attempt = 0; $attempt < 100; $attempt++) {
            $sentence = $sentences[array_rand($sentences)];
            $words = preg_split('/\\s+/u', trim(preg_replace("/[^\\p{L}\\p{N}']+/u", ' ', $sentence)));

            if (count($words) < 2) {
                continue;
            }

            $wordCount = random_int(2, min(4, count($words)));
            $start = random_int(0, count($words) - $wordCount);
            $title = mb_convert_case(implode(' ', array_slice($words, $start, $wordCount)), MB_CASE_TITLE, 'UTF-8');
            $alias = OutputFilter::stringURLSafe($title);

            if ($alias !== '' && !isset($usedAliases[$alias]) && !$this->aliasExists($categoryId, $alias)) {
                $usedAliases[$alias] = true;

                return $title;
            }
        }

        throw new \RuntimeException('Unable to generate a unique article title from the sample text.');
    }
}
