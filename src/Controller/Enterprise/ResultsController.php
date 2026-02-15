<?php
declare(strict_types=1);

namespace Vote\Controller\Enterprise;

final class ResultsController extends BasePortalController
{
    public function __invoke(): string
    {
        require_once APP_ROOT . '/app/election_service.php';

        user_require_login(false);
        user_require_role(['VOTER', 'ADMIN', 'SCRUTATEUR', 'SUPERADMIN'], false);

        $userId = user_current_id();
        if ($userId === null) {
            header('Location: ' . app_url('/enterprise/login.php'));
            exit;
        }

        $stmt = $this->pdo->query("
            SELECT *
            FROM elections
            WHERE status IN ('PUBLISHED','CLOSED','ARCHIVED')
            ORDER BY start_at DESC
        ");
        $rows = $stmt->fetchAll() ?: [];

        $cards = [];
        foreach ($rows as $el) {
            $electionId = (int)($el['id'] ?? 0);
            if ($electionId <= 0) {
                continue;
            }

            $eligible = election_is_user_eligible($this->pdo, $electionId, $userId);
            $voted = election_user_has_participated($this->pdo, $electionId, $userId);
            $status = (string)($el['status'] ?? 'DRAFT');
            $resultsAvailable = $eligible && in_array($status, ['CLOSED', 'ARCHIVED'], true);

            $cards[] = [
                'election' => $el,
                'eligible' => $eligible,
                'voted' => $voted,
                'results_available' => $resultsAvailable,
            ];
        }

        $selectedId = (int)($_GET['id'] ?? 0);
        if ($selectedId <= 0) {
            foreach ($cards as $c) {
                if (!empty($c['results_available'])) {
                    $selectedId = (int)($c['election']['id'] ?? 0);
                    break;
                }
            }
            if ($selectedId <= 0 && $cards) {
                $selectedId = (int)($cards[0]['election']['id'] ?? 0);
            }
        }

        return $this->view->render('enterprise/results', $this->portalContext() + [
            'pageTitle' => 'Résultats',
            'active' => 'results',
            'cards' => $cards,
            'selectedId' => $selectedId,
        ]);
    }
}

