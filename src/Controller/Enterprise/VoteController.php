<?php
declare(strict_types=1);

namespace Vote\Controller\Enterprise;

use Throwable;

final class VoteController extends BasePortalController
{
    public function __invoke(): string
    {
        require_once APP_ROOT . '/app/election_service.php';

        user_require_login(false);

        $pageTitle = 'Voter';
        $userId = user_current_id();
        if ($userId === null) {
            header('Location: ' . app_url('/enterprise/login.php'));
            exit;
        }

        $electionId = (int)($_GET['id'] ?? 0);
        if ($electionId <= 0) {
            http_response_code(404);
            return 'Scrutin introuvable';
        }

        $election = election_get($this->pdo, $electionId);
        if (!$election) {
            http_response_code(404);
            return 'Scrutin introuvable';
        }

        $error = null;
        $success = null;
        $receipt = null;

        $open = election_is_open($election);
        $eligible = election_is_user_eligible($this->pdo, $electionId, $userId);
        $voted = election_user_has_participated($this->pdo, $electionId, $userId);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            csrf_require_post(false);
            if (!$open) {
                $error = 'Vote fermé';
            } elseif (!$eligible) {
                $error = 'Non éligible';
            } else {
                $payload = [
                    'choice' => $_POST['choice'] ?? null,
                    'choices' => $_POST['choices'] ?? null,
                    'yesno' => $_POST['yesno'] ?? null,
                    'ranking' => $_POST['ranking'] ?? null,
                ];
                try {
                    $res = election_cast_ballot($this->pdo, $election, $userId, $payload);
                    $success = 'Vote enregistré';
                    $receipt = $res['receipt'] ?? null;
                    $voted = true;
                } catch (Throwable $e) {
                    $error = $e->getMessage();
                }
            }
        }

        $type = (string)($election['type'] ?? 'SINGLE');
        $candidates = in_array($type, ['SINGLE', 'MULTI', 'RANKED'], true) ? election_candidates($this->pdo, $electionId, true) : [];
        if ($candidates && (($election['display_order_mode'] ?? 'MANUAL') === 'RANDOM')) {
            shuffle($candidates);
        }

        return $this->view->render('enterprise/vote', $this->portalContext() + [
            'pageTitle' => $pageTitle,
            'active' => 'elections',
            'election' => $election,
            'open' => $open,
            'eligible' => $eligible,
            'voted' => $voted,
            'error' => $error,
            'success' => $success,
            'receipt' => $receipt,
            'type' => $type,
            'candidates' => $candidates,
        ]);
    }
}

