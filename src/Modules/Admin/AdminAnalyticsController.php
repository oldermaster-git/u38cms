<?php

declare(strict_types=1);

/**
 * Контроллер лёгкой встроенной статистики посещений в панели администратора
 * Файл: src/Modules/Admin/AdminAnalyticsController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;

final class AdminAnalyticsController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly Database $db,
        private readonly View $view
    ) {}

    public function index(): string
    {
        $this->requireAuth();

        $days = (int)($_GET['days'] ?? 14);
        if (!in_array($days, [7, 14, 30, 90], true)) {
            $days = 14;
        }

        $sinceDate = date('Y-m-d', strtotime("-{$days} days"));

        $totals = $this->db->fetchOne(
            'SELECT COALESCE(SUM(`views`), 0) AS total_views, COALESCE(SUM(`unique_visitors`), 0) AS total_uniques
             FROM {analytics_daily}
             WHERE `visit_date` >= :since',
            ['since' => $sinceDate]
        ) ?: ['total_views' => 0, 'total_uniques' => 0];

        $todayRow = $this->db->fetchOne(
            'SELECT COALESCE(SUM(`views`), 0) AS views, COALESCE(SUM(`unique_visitors`), 0) AS uniques
             FROM {analytics_daily}
             WHERE `visit_date` = :today',
            ['today' => date('Y-m-d')]
        ) ?: ['views' => 0, 'uniques' => 0];

        $byDay = $this->db->fetchAll(
            'SELECT `visit_date`, SUM(`views`) AS views, SUM(`unique_visitors`) AS uniques
             FROM {analytics_daily}
             WHERE `visit_date` >= :since
             GROUP BY `visit_date`
             ORDER BY `visit_date` DESC',
            ['since' => $sinceDate]
        );

        $topPages = $this->db->fetchAll(
            'SELECT `path`, SUM(`views`) AS views, SUM(`unique_visitors`) AS uniques
             FROM {analytics_daily}
             WHERE `visit_date` >= :since
             GROUP BY `path`
             ORDER BY `views` DESC
             LIMIT 25',
            ['since' => $sinceDate]
        );

        return $this->view->render('admin/analytics', [
            'title'    => 'Статистика посещений',
            'days'     => $days,
            'totals'   => $totals,
            'today'    => $todayRow,
            'byDay'    => $byDay,
            'topPages' => $topPages,
            'csrf'     => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function clear(): never
    {
        $this->requireAuth();
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }

        $this->db->execute('TRUNCATE TABLE {analytics_daily}');

        header('Location: /admin/analytics');
        exit;
    }

    private function requireAuth(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }
    }
}
