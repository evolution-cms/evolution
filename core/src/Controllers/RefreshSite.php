<?php namespace EvolutionCMS\Controllers;

use EvolutionCMS\Interfaces\ManagerTheme;
use EvolutionCMS\Interfaces\ManagerThemeInterface;
use EvolutionCMS\Models;

class RefreshSite extends AbstractController implements ManagerTheme\PageControllerInterface
{
    protected $view = 'page.refresh_site';

    /**
     * @var \EvolutionCMS\Interfaces\DatabaseInterface
     */
    protected $database;

    public function __construct(ManagerThemeInterface $managerTheme, array $data = [])
    {
        parent::__construct($managerTheme, $data);
        $this->database = $this->managerTheme->getCore()->getDatabase();
    }

    /**
     * {@inheritdoc}
     */
    public function checkLocked(): ?string
    {
        return null;
    }

    /**
     * {@inheritdoc}
     */
    public function canView(): bool
    {
        return $this->managerTheme->getCore()->hasPermission('empty_cache') === 1;
    }

    /**
     * Updates the site: (de)publishes documents and clears the full CMS cache.
     * The full cache clear also invalidates the shared environment/configuration cache.
     */
    public function process(): bool
    {
        $core = $this->managerTheme->getCore();

        // Running the due (un)publish changes document state, so it needs
        // publish_document; empty_cache alone only clears the cache. Documents
        // past their schedule are (un)published on the front end regardless
        // (Core::runPubStatusSync()), so the cache clear below still runs.
        $time = $core->timestamp();
        $published = $unpublished = [];
        if ($core->hasPermission('publish_document') === 1) {
            $published = $this->publishDocuments($time);
            $unpublished = $this->unPublishDocuments($time);
        }
        $this->parameters = [
            'num_rows_pub' => count($published),
            'num_rows_unpub' => count($unpublished),
        ];

        ob_start();
        $core->clearCache('full', true);
        $this->parameters['cache_log'] = ob_get_contents();
        ob_end_clean();

        // the same events as the scheduled transition (Core::runPubStatusSync()), once the
        // cache no longer holds the old state, so a listener that purges or re-fetches sees the new one
        foreach ($published as $id) {
            $core->invokeEvent('OnDocPublished', ['docid' => $id]);
        }
        foreach ($unpublished as $id) {
            $core->invokeEvent('OnDocUnPublished', ['docid' => $id]);
        }

        // invoke OnSiteRefresh event
        $core->invokeEvent("OnSiteRefresh");

        return true;
    }

    /**
     * @return int[] ids of the documents published
     */
    protected function publishDocuments(int $time) : array
    {
        $ids = Models\SiteContent::publishDocuments($time)->pluck('id')->map('intval')->all();
        if ($ids !== []) {
            Models\SiteContent::whereIn('id', $ids)->update(['published' => 1, 'publishedon' => $time]);
        }

        return $ids;
    }

    /**
     * @return int[] ids of the documents unpublished
     */
    protected function unPublishDocuments(int $time) : array
    {
        $ids = Models\SiteContent::unPublishDocuments($time)->pluck('id')->map('intval')->all();
        if ($ids !== []) {
            Models\SiteContent::whereIn('id', $ids)->update(['published' => 0, 'publishedon' => 0]);
        }

        return $ids;
    }
}
