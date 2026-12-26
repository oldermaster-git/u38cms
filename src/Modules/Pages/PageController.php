<?php

declare(strict_types=1);

/**
 * Контроллер статических страниц
 * Путь: src/Modules/Pages/PageController.php
 */

namespace App\Modules\Pages;

use App\Core\EventDispatcher;
use App\Core\View;
use App\Services\SchemaService;
use stdClass;

final class PageController
{
    public function __construct(
        private readonly PageRepository $pages,
        private readonly View $view,
        private readonly EventDispatcher $events,
        private readonly SchemaService $schema
    ) {}

    public function home(): ?string
    {
        return $this->show('home');
    }

    public function license(): string
    {
        $title = 'Лицензия и порядок использования u38 CMS';
        $description = 'Правила бесплатного использования, модификации и обязательное требование о сохранении баннера u38 CMS в футере сайта.';

        $this->schema->setBreadcrumbs([
            ['name' => 'Справочник', 'url' => '/reference'],
            ['name' => $title, 'url' => '/license'],
        ]);
        $this->schema->addWebPage($title, $description);

        return $this->view->render('pages/license', [
            'title'       => $title,
            'description' => $description,
            'menu'        => $this->pages->getMenuPages(),
        ]);
    }

    public function show(string $slug): ?string
    {
        $page = $this->pages->findBySlug($slug);
        if ($page === null) {
            return null;
        }

        if ($slug !== 'home') {
            $this->schema->setBreadcrumbs([
                ['name' => $page->title, 'url' => '/' . $page->slug],
            ]);
        }
        $this->schema->addWebPage($page->title, $page->description);

        $event = new stdClass();
        $event->page = $page;
        $event->extraHtml = '';
        $this->events->dispatch('page.before_render', $event);

        return $this->view->render('pages/show', [
            'title'       => $page->title,
            'description' => $page->description,
            'page'        => $page,
            'menu'        => $this->pages->getMenuPages(),
            'extraHtml'   => $event->extraHtml,
        ]);
    }
}
