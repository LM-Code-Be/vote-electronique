<?php
declare(strict_types=1);

namespace Vote\Controller\Enterprise;

final class ElectionsController extends BasePortalController
{
    private function computePhase(array $election): string
    {
        $status = (string)($election['status'] ?? 'DRAFT');
        if (in_array($status, ['CLOSED', 'ARCHIVED'], true)) {
            return 'past';
        }

        try {
            $tz = new \DateTimeZone((string)($election['timezone'] ?? 'UTC'));
        } catch (\Throwable $e) {
            $tz = new \DateTimeZone('UTC');
        }

        $now = new \DateTimeImmutable('now', $tz);
        $start = new \DateTimeImmutable((string)$election['start_at'], $tz);
        $end = new \DateTimeImmutable((string)$election['end_at'], $tz);

        if ($now < $start) {
            return 'upcoming';
        }
        if ($now > $end) {
            return 'past';
        }
        return 'ongoing';
    }

    public function __invoke(): string
    {
        require_once APP_ROOT . '/app/election_service.php';

        user_require_login(false);
        user_require_role(['VOTER', 'ADMIN', 'SCRUTATEUR', 'SUPERADMIN'], false);

        $pageTitle = 'Scrutins';
        $userId = user_current_id();
        if ($userId === null) {
            header('Location: ' . app_url('/enterprise/login.php'));
            exit;
        }

        $stmt = $this->pdo->query("SELECT * FROM elections WHERE status IN ('PUBLISHED','CLOSED','ARCHIVED') ORDER BY start_at DESC");
        $elections = $stmt->fetchAll() ?: [];

        $cards = ['ongoing' => [], 'upcoming' => [], 'past' => []];
        foreach ($elections as $el) {
            $electionId = (int)($el['id'] ?? 0);
            $open = election_is_open($el);
            $eligible = $electionId > 0 ? election_is_user_eligible($this->pdo, $electionId, $userId) : false;
            $voted = $electionId > 0 ? election_user_has_participated($this->pdo, $electionId, $userId) : false;
            $phase = $this->computePhase($el);

            $card = [
                'election' => $el,
                'phase' => $phase,
                'open' => $open,
                'eligible' => $eligible,
                'voted' => $voted,
                'can_results' => $eligible && in_array((string)($el['status'] ?? ''), ['CLOSED', 'ARCHIVED'], true),
            ];
            $cards[$phase][] = $card;
        }

        return $this->view->render('enterprise/elections', $this->portalContext() + [
            'pageTitle' => $pageTitle,
            'active' => 'elections',
            'cards' => $cards,
        ]);
    }
}
