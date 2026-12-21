<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Extension;
defined('_JEXEC') or die;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Document\FeedDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\Router;
use Joomla\CMS\Router\SiteRouter;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\EventInterface;
use Joomla\Event\Priority;
use Joomla\Event\SubscriberInterface;
use BlackBrix\Plugin\System\RssEnclosures\Service\{ArticleRepository,ImagePaths,RouteObserver,RssProcessor,Settings,Url};

final class RssEnclosures extends CMSPlugin implements SubscriberInterface
{
    private ?RouteObserver $observer = null;
    private array $mapping = [];
    private array $errors = [];
    private string $origin = '';
    private string $base = '';
    private bool $active = false;
    private SiteRouter $router;
    public static function getSubscribedEvents(): array
    {
        return [
            // Start early to catch routes that will later be returned from Joomla's router cache.
            'onAfterRoute'=>['startEarly',Priority::HIGH],
            'onAfterInitialiseDocument'=>['start',Priority::HIGH],
            'onAfterDispatch'=>['capture',Priority::LOW],
            'onAfterRender'=>['renderFeed',Priority::LOW],
        ];
    }
    private function isRssRequest(): bool
    {
        $app=$this->getApplication();
        if (!$app->isClient('site')) return false;
        $input=$app->getInput();
        return $input->getCmd('format','html')==='feed'
            && in_array($input->getCmd('type','rss'),['rss',''],true)
            && $input->getCmd('option')==='com_content'
            && in_array($input->getCmd('view'),['category','featured'],true);
    }
    public function startEarly(EventInterface $event): void
    {
        if ($this->isRssRequest()) $this->start($event);
    }
    public function start(EventInterface $event): void
    {
        if ($this->observer || !$this->isRssRequest()) return;
        $s=new Settings($this->params);
        if (!$s->generate && !$s->fix && !$s->descriptionImage && !$s->clean) return;
        try {
            $this->origin=Url::origin(Uri::root()) ?? throw new \RuntimeException('origin');
            $this->base=rtrim(Uri::root(true),'/');
            $this->router=Factory::getContainer()->get(SiteRouter::class);
            $this->observer=new RouteObserver($this->origin,$this->base);
            $this->router->attachBuildRule([$this->observer,'before'],Router::PROCESS_BEFORE);
            $this->router->attachBuildRule([$this->observer,'after'],Router::PROCESS_AFTER);
        } catch (\Throwable) { $this->stop(); $this->report('PROCESSING_FAILED'); $this->flush(); }
    }
    private function stop(): void
    {
        if (!$this->observer) return;
        try {
            $this->router->detachRule('build',[$this->observer,'before'],Router::PROCESS_BEFORE);
            $this->router->detachRule('build',[$this->observer,'after'],Router::PROCESS_AFTER);
        } catch (\Throwable) { /* Observer is passive. */ }
        $this->observer=null;
    }
    public function capture(EventInterface $event): void
    {
        if (!$this->observer) return;
        try {
            $app=$this->getApplication();
            $doc=$app->getDocument();
            if (!$this->isRssRequest() || !$doc instanceof FeedDocument) return;
            $featured=$app->getInput()->getCmd('view')==='featured';
            $seen=[];
            foreach ($doc->items as $item) {
                $link=(string)$item->link;
                $key=$this->observer->key($link,true);
                if ($key===null) { $this->report('ARTICLE_MAPPING_FAILED'); continue; }
                if (isset($seen[$key])) { unset($this->mapping[$key]); $this->report('ARTICLE_MAPPING_FAILED'); continue; }
                $seen[$key]=true;
                $id=$this->observer->resolve($link);
                if ($id===null) { $this->report('ARTICLE_MAPPING_FAILED'); continue; }
                $this->mapping[$key]=['id'=>$id,'title'=>strip_tags((string)$item->title),'description'=>(string)$item->description,'featured'=>$featured];
            }
            $this->active=true;
        } catch (\Throwable) { $this->mapping=[]; $this->report('PROCESSING_FAILED'); }
        finally { $this->stop(); }
    }
    public function renderFeed(EventInterface $event): void
    {
        if (!$this->active) return;
        $this->active=false;
        $app=$this->getApplication();
        try {
            if (!$this->isRssRequest() || !$app->getDocument() instanceof FeedDocument || !$this->mapping) return;
            if (!class_exists(\DOMDocument::class)) { $this->report('PROCESSING_FAILED'); return; }
            $s=new Settings($this->params);
            if (!$s->generate && !$s->fix && !$s->descriptionImage && !$s->clean) return;
            // Unusual split public/private Joomla layouts are deliberately not inferred in this version.
            if (defined('JPATH_PUBLIC') && realpath(JPATH_PUBLIC)!==realpath(JPATH_ROOT)) { $this->report('DIRECTORY_LAYOUT_UNSUPPORTED'); return; }
            $paths=new ImagePaths(JPATH_ROOT,$this->origin,$this->base,$s->roots);
            if (!$paths->statuses()) $this->report('DIRECTORY_EMPTY');
            foreach ($paths->statuses() as $row) if (!$row['ok']) $this->report($row['reason']);
            $levels=array_intersect(Access::getAuthorisedViewLevels(0),$app->getIdentity()->getAuthorisedViewLevels());
            // The guest ACL is an additional restriction, not a substitute for the current identity.
            $articles=(new ArticleRepository(Factory::getContainer()->get(DatabaseInterface::class)))->load(array_column($this->mapping,'id'),$levels,Multilanguage::isEnabled()?$app->getLanguage()->getTag():null,gmdate('Y-m-d H:i:s'));
            $xml=$app->getBody();
            $result=(new RssProcessor($s,$paths,$this->origin,$this->base))->process($xml,$this->mapping,$articles,[$this,'report']);
            if ($result!==$xml) $app->setBody($result);
        } catch (\Throwable) { $this->report('PROCESSING_FAILED'); }
        finally { $this->mapping=[]; $this->flush(); }
    }
    public function report(string $code): void
    {
        $this->errors[$code]=($this->errors[$code]??0)+1;
    }
    private function flush(): void
    {
        if (!$this->errors) return;
        try {
            if (!(new Settings($this->params))->log) return;
            $this->loadLanguage();
            Log::addLogger(['text_file'=>'blackbrixrssenclosures.php','text_entry_format'=>"{DATETIME}\t{PRIORITY}\t{CATEGORY}\t{MESSAGE}"],Log::WARNING,['blackbrixrssenclosures']);
            foreach ($this->errors as $code=>$count) {
                Log::add($code.' ('.$count.'): '.Text::_('PLG_SYSTEM_BLACKBRIXRSSENCLOSURES_'.$code),Log::WARNING,'blackbrixrssenclosures');
            }
        } catch (\Throwable) { /* Never break a feed through logging. */ }
        finally { $this->errors=[]; }
    }
}
